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

        if ($request->hasFile('proposal_file')) {
            $proposalPath = $request->file('proposal_file')->store("documents/{$user->id}", 'local');
            $doc = $existingDoc ?? new \App\Models\InitialStudentDocument(['user_id' => $user->id]);
            if ($doc->proposal_file) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete($doc->proposal_file);
            }
            $doc->proposal_file = $proposalPath;
            if (!$doc->status || in_array($doc->status, [
                \App\Models\InitialStudentDocument::STATUS_DRAFT,
                \App\Models\InitialStudentDocument::STATUS_REJECTED,
                \App\Models\InitialStudentDocument::STATUS_APPROVED_CDC,
            ])) {
                $doc->status = \App\Models\InitialStudentDocument::STATUS_SUBMITTED;
                $doc->rejection_note = null;
                $doc->tu_letter_path = null;
                $doc->tu_letter_issued_at = null;
                $doc->introduction_letter_path = null;
                $doc->cdc_verified_at = null;
            }
            $doc->save();
        } elseif ($request->boolean('require_proposal') && !($existingDoc && $existingDoc->proposal_file)) {
            return back()->with('error', 'Silakan unggah Proposal Magang terlebih dahulu sebelum mengajukan ke instansi.');
        }

        $applyType = $validated['apply_type'] ?? 'kelompok';

        $application = $this->submissionService->submitApplication(
            groupId: isset($validated['group_id']) ? (int) $validated['group_id'] : null,
            companyId: (int) $validated['company_id'],
            notes: $validated['notes'] ?? null,
            actor: $user,
            idempotencyKey: $idempotencyKey,
            applyType: $applyType
        );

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
