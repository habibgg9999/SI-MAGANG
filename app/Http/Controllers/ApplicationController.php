<?php

namespace App\Http\Controllers;

use App\Exceptions\IllegalStateTransitionException;
use App\Exceptions\QuotaExceededException;
use App\Http\Requests\StoreApplicationRequest;
use App\Http\Requests\UpdateApplicationStatusRequest;
use App\Models\Company;
use App\Models\Group;
use App\Models\InternshipApplication;
use App\Services\ApplicationSubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class ApplicationController extends Controller
{
    public function __construct(
        protected ApplicationSubmissionService $submissionService
    ) {
    }

    /**
     * Ajukan pendaftaran magang kelompok ke suatu instansi.
     * Terlindungi dari Concurrency, Double Submission via Distributed Cache Lock, DB Transaction Retry, dan Idempotency Engine.
     */
    public function store(StoreApplicationRequest $request): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        $validated = $request->validated();
        $idempotencyKey = $request->header('X-Idempotency-Key');

        $existingDoc = \App\Models\InitialStudentDocument::where('user_id', $user->id)->latest()->first();

        // 1. Validasi 3 berkas dasar wajib (KRS, CV, Bukti UKT) milik pengaju (ketua / individu)
        if (!$existingDoc || !$existingDoc->hasBasicDocuments()) {
            $missingMsg = 'Lengkapi 3 berkas dasar wajib (KRS, CV, dan Bukti UKT) di menu Berkas Magang terlebih dahulu sebelum mengajukan ke instansi.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $missingMsg], 422);
            }
            return redirect()->route('documents.upload')->with('error', $missingMsg);
        }

        // 2. Cek apakah proposal baru wajib diunggah (server-side guard, tidak bergantung input client)
        $needsFreshProposal = empty($existingDoc->proposal_file)
            || $existingDoc->status === \App\Models\InitialStudentDocument::STATUS_REJECTED
            || $existingDoc->status === \App\Models\InitialStudentDocument::STATUS_APPROVED_CDC
            || $existingDoc->application_id !== null;

        if (!$request->hasFile('proposal_file') && $needsFreshProposal) {
            $propMsg = empty($existingDoc->proposal_file)
                ? 'Silakan unggah Proposal Magang terlebih dahulu sebelum mengajukan ke instansi.'
                : 'Silakan unggah ulang Proposal Magang baru yang sesuai dengan instansi tujuan ini.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $propMsg], 422);
            }
            return back()->with('error', $propMsg);
        }

        $applyType = $validated['apply_type'] ?? 'kelompok';

        // 3. Simpan proposal baru terlebih dahulu (bila diunggah), lalu jalankan submitApplication()
        // agar bila penyimpanan file gagal, pengajuan DB tidak ikut terbuat.
        $newProposalPath = null;
        $oldProposalPath = $existingDoc->proposal_file;
        if ($request->hasFile('proposal_file')) {
            $newProposalPath = \App\Services\FileResponseService::storePrivateFile(
                $request->file('proposal_file'),
                "documents/{$user->id}",
                ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx']
            );
        }

        try {
            $application = $this->submissionService->submitApplication(
                groupId: isset($validated['group_id']) ? (int) $validated['group_id'] : null,
                companyId: (int) $validated['company_id'],
                notes: $validated['notes'] ?? null,
                actor: $user,
                idempotencyKey: $idempotencyKey,
                applyType: $applyType
            );
        } catch (\Throwable $e) {
            if ($newProposalPath) {
                \App\Services\FileResponseService::safeDelete($newProposalPath, ['local']);
            }
            throw $e;
        }

        $isIdempotentReplay = (bool) $application->getAttribute('_idempotent_replay');
        unset($application['_idempotent_replay']);

        if ($isIdempotentReplay && $newProposalPath) {
            \App\Services\FileResponseService::safeDelete($newProposalPath, ['local']);
        }

        // 4. Jalankan mutasi dokumen & notifikasi HANYA untuk submission baru (bukan replay idempotency)
        if (!$isIdempotentReplay) {
            \Illuminate\Support\Facades\DB::transaction(function () use ($existingDoc, $application, $newProposalPath): void {
                $lockedDoc = \App\Models\InitialStudentDocument::where('id', $existingDoc->id)->lockForUpdate()->firstOrFail();
                if ($newProposalPath !== null) {
                    $lockedDoc->proposal_file = $newProposalPath;
                }
                $lockedDoc->clearIssuedLetters();
                $lockedDoc->application_id = $application->id;
                $lockedDoc->rejection_note = null;
                $lockedDoc->status = \App\Models\InitialStudentDocument::STATUS_SUBMITTED;
                $lockedDoc->save();
            }, 5);

            if ($newProposalPath && $oldProposalPath && $oldProposalPath !== $newProposalPath) {
                \App\Services\FileResponseService::safeDelete($oldProposalPath);
            }

            // Kirim notifikasi ke seluruh Koordinator agar segera memverifikasi berkas pengajuan baru
            $companyNameForNotif = Company::find($validated['company_id'])?->name ?? 'Instansi Mitra';
            \App\Models\User::where('role', 'koordinator')->pluck('id')->each(function ($coordId) use ($user, $companyNameForNotif) {
                \App\Models\AppNotification::notifyUser(
                    $coordId,
                    'Pengajuan & Berkas Magang Baru',
                    "{$user->name} mengajukan magang ke {$companyNameForNotif} beserta berkas persyaratan untuk diverifikasi.",
                    'info',
                    route('admin.dashboard')
                );
            });
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Permohonan magang berhasil diajukan.',
                'data' => $application,
            ], 201);
        }

        $company = Company::find($validated['company_id']);
        $group = $application->group;

        $fallbackRedirect = $request->route('company') 
            ? redirect()->route('companies.show', $validated['company_id']) 
            : redirect()->route('groups.show', $group->id);

        $jalurLabel = $application->apply_type === 'individu'
            ? 'jalur individu (Solo)'
            : "kelompok '{$group->name}'";
        $successMsg = "Permohonan magang {$jalurLabel} ke {$company->name} berhasil dikirim! Status: MENUNGGU.";
        if ($company->quota_status['level'] === 'red') {
            $successMsg .= " (Catatan: Instansi berstatus Merah, konfirmasi seleksi mungkin memerlukan waktu ekstra).";
        }

        return $fallbackRedirect->with('success', $successMsg);
    }

    /**
     * Update status pengajuan magang ('menunggu' -> 'diterima' / 'ditolak' / 'dibatalkan').
     * Dilindungi Finite State Machine (FSM), Pessimistic Quota Guard, Cryptographic Audit Trail, dan Idempotency Engine.
     */
    public function updateStatus(UpdateApplicationStatusRequest $request, InternshipApplication $application): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        $validated = $request->validated();
        $newStatus = $validated['status'];
        $reason = $validated['reason'];
        $idempotencyKey = $request->header('X-Idempotency-Key');

        $updatedApp = $this->submissionService->updateApplicationStatus(
            application: $application,
            targetStatus: $newStatus,
            reason: $reason,
            actor: $user,
            idempotencyKey: $idempotencyKey
        );

        // Bila ditolak/dibatalkan, reset berkas & proposal instansi lama agar pengajuan baru wajib proposal baru
        if (in_array($newStatus, ['ditolak', 'dibatalkan'], true) && $updatedApp->group?->leader_id) {
            $leaderDoc = \App\Models\InitialStudentDocument::where('user_id', $updatedApp->group->leader_id)->latest()->first();
            if ($leaderDoc && ($leaderDoc->application_id === null || (int) $leaderDoc->application_id === (int) $updatedApp->id)) {
                $leaderDoc->clearIssuedLetters();
                if ($leaderDoc->proposal_file) {
                    \App\Services\FileResponseService::safeDelete($leaderDoc->proposal_file);
                    $leaderDoc->proposal_file = null;
                }
                $leaderDoc->application_id = null;
                $leaderDoc->status = \App\Models\InitialStudentDocument::STATUS_DRAFT;
                $leaderDoc->rejection_note = null;
                $leaderDoc->save();
            }
        }

        $statusLabels = [
            'diterima' => 'DITERIMA',
            'ditolak' => 'DITOLAK',
            'dibatalkan' => 'DIBATALKAN',
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Status pengajuan berhasil diubah menjadi: {$statusLabels[$newStatus]}.",
                'data' => $updatedApp,
            ]);
        }

        return back()->with('success', "Status pengajuan magang ke {$application->company->name} berhasil diubah menjadi: {$statusLabels[$newStatus]}. Riwayat status telah dicatat secara tamper-evident.");
    }
}
