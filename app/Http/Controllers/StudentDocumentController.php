<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\InitialStudentDocument;
use App\Models\User;
use App\Services\FileResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StudentDocumentController extends Controller
{
    /**
     * Tampilkan form unggah 4 berkas persyaratan awal.
     */
    public function showUploadForm(): View|RedirectResponse
    {
        $user     = Auth::user();
        $document = InitialStudentDocument::where('user_id', $user->id)->latest()->first();

        $activeGroup    = $user->currentActiveGroup();
        $leaderDocument = null;
        $isNonLeaderMember = false;
        if ($activeGroup && (int) $activeGroup->leader_id !== (int) $user->id) {
            $isNonLeaderMember = true;
            $leaderDocument = InitialStudentDocument::with('student')
                ->where('user_id', $activeGroup->leader_id)
                ->latest()
                ->first();

            // Self-heal bila anggota non-ketua memiliki berkas pribadi nyangkut di status submitted sebelum bergabung kelompok
            if ($document && $document->status === InitialStudentDocument::STATUS_SUBMITTED) {
                $document->status = InitialStudentDocument::STATUS_DRAFT;
                $document->save();
            }
        }

        $pendingApp = $activeGroup?->pendingApplication();
        $latestAppStatus = $activeGroup?->latestApplication?->status;
        $canReapplyAfterReject = !$isNonLeaderMember
            && $document
            && in_array($document->status, [
                InitialStudentDocument::STATUS_SUBMITTED,
                InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR,
                InitialStudentDocument::STATUS_APPROVED_CDC,
            ], true)
            && (!$pendingApp && in_array($latestAppStatus, ['ditolak', 'dibatalkan'], true));

        return view('documents.upload', compact('user', 'document', 'leaderDocument', 'activeGroup', 'isNonLeaderMember', 'pendingApp', 'canReapplyAfterReject'));
    }

    /**
     * Simpan / perbarui berkas yang diunggah mahasiswa.
     */
    public function upload(Request $request): RedirectResponse
    {
        $fileRule = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:5120'];

        $request->validate([
            'krs_file'       => $fileRule,
            'cv_file'        => $fileRule,
            'proposal_file'  => $fileRule,
            'ukt_proof_file' => $fileRule,
        ], [
            'krs_file.mimes'       => 'KRS harus berformat PDF, JPG, JPEG, PNG, WEBP, DOC, atau DOCX.',
            'cv_file.mimes'        => 'CV harus berformat PDF, JPG, JPEG, PNG, WEBP, DOC, atau DOCX.',
            'proposal_file.mimes'  => 'Proposal harus berformat PDF, JPG, JPEG, PNG, WEBP, DOC, atau DOCX.',
            'ukt_proof_file.mimes' => 'Bukti UKT harus berformat PDF, JPG, JPEG, PNG, WEBP, DOC, atau DOCX.',
            '*.max'                => 'Ukuran file maksimal 5 MB.',
        ]);

        $user     = Auth::user();
        $document = InitialStudentDocument::where('user_id', $user->id)->latest()->first()
            ?? new InitialStudentDocument(['user_id' => $user->id, 'status' => 'draft']);

        $activeGroup = $user->currentActiveGroup();
        $isNonLeaderMember = $activeGroup && (int) $activeGroup->leader_id !== (int) $user->id;
        $hasPendingApp = (bool) $activeGroup?->pendingApplication();
        $latestAppStatus = $activeGroup?->latestApplication?->status;
        $canReapplyAfterReject = !$hasPendingApp
            && in_array($document->status, [
                InitialStudentDocument::STATUS_SUBMITTED,
                InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR,
                InitialStudentDocument::STATUS_APPROVED_CDC,
            ], true)
            && in_array($latestAppStatus, ['ditolak', 'dibatalkan'], true);

        // Jangan izinkan edit jika sudah dalam proses review aktif (kecuali anggota non-ketua atau pasca penolakan/pembatalan)
        if (!$isNonLeaderMember && in_array($document->status, ['submitted', 'verified_koordinator', 'approved_cdc'], true) && !$canReapplyAfterReject) {
            return back()->with('error', 'Dokumen sedang dalam proses review dan tidak dapat diubah.');
        }

        if ($canReapplyAfterReject || ($isNonLeaderMember && $document->status !== InitialStudentDocument::STATUS_DRAFT)) {
            $document->clearIssuedLetters();
            $document->application_id = null;
        }

        // Simpan tiap file yang diunggah
        $fields = ['krs_file', 'cv_file', 'proposal_file', 'ukt_proof_file'];
        foreach ($fields as $field) {
            if ($request->hasFile($field)) {
                // Hapus file lama secara aman tanpa menghapus aset dummy/demo bersama
                if ($document->$field) {
                    FileResponseService::safeDelete($document->$field);
                }
                $document->$field = FileResponseService::storePrivateFile(
                    $request->file($field),
                    "documents/{$user->id}",
                    ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx']
                );
            }
        }

        // Pertahankan status rejected bila masih terkait pengajuan menunggu agar tombol "Ganti Instansi" tetap bekerja
        if ($document->status !== InitialStudentDocument::STATUS_REJECTED || !$hasPendingApp || $isNonLeaderMember) {
            $document->status = InitialStudentDocument::STATUS_DRAFT;
            $document->rejection_note = null;
        }
        $document->save();

        $successMessage = $isNonLeaderMember
            ? 'Berkas pribadi Anda berhasil disimpan. Pengajuan verifikasi resmi kelompok ke Koordinator dilakukan oleh Ketua Kelompok.'
            : 'Berkas berhasil diunggah. Periksa kembali semua berkas, lalu klik "Ajukan ke Koordinator".';

        return redirect()->route('documents.upload')
            ->with('success', $successMessage);
    }

    /**
     * Mahasiswa mengajukan dokumen ke koordinator untuk diperiksa.
     */
    public function submit(Request $request): RedirectResponse
    {
        $user     = Auth::user();
        $activeGroup = $user->currentActiveGroup();
        if ($activeGroup && (int) $activeGroup->leader_id !== (int) $user->id) {
            return back()->with('error', 'Untuk anggota kelompok (non-ketua), berkas individu cukup disimpan menggunakan tombol "Simpan Berkas". Pengajuan verifikasi resmi ke Koordinator dilakukan oleh Ketua Kelompok.');
        }

        $document = InitialStudentDocument::where('user_id', $user->id)->latest()->first();

        if (!$document || !$document->isComplete()) {
            return back()->with('error', 'Lengkapi seluruh 4 berkas wajib (KRS, CV, Bukti UKT, dan Proposal Magang) terlebih dahulu sebelum mengajukan ke Koordinator.');
        }

        $pendingApp = $activeGroup?->pendingApplication();
        if (!$pendingApp || !$pendingApp->company_id) {
            return back()->with('error', 'Pilih dan ajukan instansi tujuan melalui Radar Kuota terlebih dahulu sebelum mengirim berkas ke Koordinator.');
        }

        if (!in_array($document->status, [InitialStudentDocument::STATUS_DRAFT, InitialStudentDocument::STATUS_REJECTED])) {
            return back()->with('error', 'Dokumen hanya bisa diajukan saat berstatus Draft atau Revisi.');
        }

        $document->clearIssuedLetters();
        $document->application_id = $pendingApp->id;
        $document->status = InitialStudentDocument::STATUS_SUBMITTED;
        $document->rejection_note = null;
        $document->save();

        \App\Models\User::where('role', 'koordinator')->pluck('id')->each(function ($coordId) use ($user) {
            \App\Models\AppNotification::notifyUser(
                $coordId,
                'Berkas Magang Baru Diajukan',
                "{$user->name} mengajukan berkas/revisi persyaratan magang untuk diverifikasi.",
                'info',
                route('admin.dashboard')
            );
        });

        return redirect()->route('documents.upload')
            ->with('success', 'Dokumen berhasil diajukan! Koordinator akan memeriksa berkas Anda segera.');
    }

    /**
     * [KOORDINATOR] Verifikasi dokumen mahasiswa → teruskan ke Admin TU untuk dibuatkan Surat Pengantar ke CDC.
     */
    public function verifyByKoordinator(InitialStudentDocument $document): RedirectResponse
    {
        $this->authorizeRole(['koordinator']);

        $errorMessage = null;
        $docOwner = null;
        $activeGroup = null;

        DB::transaction(function () use ($document, &$errorMessage, &$docOwner, &$activeGroup): void {
            $lockedDoc = InitialStudentDocument::where('id', $document->id)->lockForUpdate()->firstOrFail();

            if ($lockedDoc->status !== InitialStudentDocument::STATUS_SUBMITTED) {
                $errorMessage = 'Dokumen hanya bisa diverifikasi saat berstatus "Menunggu Verifikasi Koordinator" (Diajukan).';
                return;
            }

            if (!$lockedDoc->isComplete()) {
                $errorMessage = 'Berkas belum lengkap. Pastikan KRS, CV, Bukti UKT, dan Proposal Magang sudah diunggah sebelum menyetujui.';
                return;
            }

            $docOwner = $lockedDoc->student;
            $activeGroup = $docOwner?->currentActiveGroup();
            if ($activeGroup && (int) $activeGroup->leader_id !== (int) $docOwner->id) {
                $errorMessage = 'Verifikasi berkas hanya berlaku untuk pengaju utama / Ketua Kelompok.';
                return;
            }

            $pendingApp = $lockedDoc->application ?: $activeGroup?->pendingApplication();
            if (!$pendingApp || $pendingApp->status !== 'menunggu' || !$pendingApp->company_id) {
                $errorMessage = 'Berkas belum terkait dengan pengajuan instansi magang yang aktif (status Menunggu).';
                return;
            }

            $lockedDoc->clearIssuedLetters();
            $lockedDoc->application_id = $pendingApp->id;
            $lockedDoc->status = InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR;
            $lockedDoc->rejection_note = null;
            $lockedDoc->save();
        });

        if ($errorMessage !== null) {
            return back()->with('error', $errorMessage);
        }

        $recipientIds = collect([$document->user_id]);
        if ($activeGroup) {
            $recipientIds = $recipientIds->merge($activeGroup->activeMembers()->pluck('user_id'));
        }
        $recipientIds->filter()->unique()->each(function ($recipientId) {
            AppNotification::notifyUser(
                (int) $recipientId,
                'Berkas Diverifikasi Koordinator',
                'Berkas Anda lolos verifikasi Koordinator dan diteruskan ke Admin Tata Usaha (TU) untuk pembuatan Surat Pengantar ke CDC.',
                'success',
                route('documents.upload')
            );
        });

        $studentName = $docOwner?->name ?? 'Mahasiswa';
        User::where('role', 'tu')->pluck('id')->each(function ($tuId) use ($studentName) {
            AppNotification::notifyUser(
                $tuId,
                'Buat Surat Pengantar ke CDC',
                "Berkas {$studentName} lolos verifikasi Koordinator. Silakan terbitkan Surat Pengantar ke CDC.",
                'info',
                route('tu.documents')
            );
        });

        return back()->with('success', "Berkas {$studentName} diverifikasi Koordinator dan diteruskan ke Admin TU untuk dibuatkan Surat Pengantar ke CDC.");
    }

    /**
     * [KOORDINATOR] Tolak dokumen mahasiswa → minta revisi (ganti instansi atau revisi proposal).
     */
    public function rejectByKoordinator(Request $request, InitialStudentDocument $document): RedirectResponse
    {
        $this->authorizeRole(['koordinator']);

        $request->validate([
            'rejection_note' => ['required_without:reason', 'nullable', 'string', 'max:500'],
            'reason'         => ['required_without:rejection_note', 'nullable', 'string', 'max:500'],
        ]);

        $note = $request->input('rejection_note') ?: $request->input('reason');
        $errorMessage = null;
        $wasTuIssued = false;
        $docOwner = null;

        DB::transaction(function () use ($document, $note, &$errorMessage, &$wasTuIssued, &$docOwner): void {
            $lockedDoc = InitialStudentDocument::where('id', $document->id)->lockForUpdate()->firstOrFail();

            if (!in_array($lockedDoc->status, [InitialStudentDocument::STATUS_SUBMITTED, InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR], true)) {
                $errorMessage = 'Hanya berkas yang sedang diajukan atau terverifikasi Koordinator yang dapat dikembalikan untuk revisi.';
                return;
            }

            $wasTuIssued = $lockedDoc->tu_letter_issued_at !== null;
            $lockedDoc->clearIssuedLetters();
            $lockedDoc->status = InitialStudentDocument::STATUS_REJECTED;
            $lockedDoc->rejection_note = $note;
            $lockedDoc->save();

            $docOwner = $lockedDoc->student;
        });

        if ($errorMessage !== null) {
            return back()->with('error', $errorMessage);
        }

        $activeGroup = $docOwner?->currentActiveGroup();
        $recipientIds = collect([$document->user_id]);
        if ($activeGroup) {
            $recipientIds = $recipientIds->merge($activeGroup->activeMembers()->pluck('user_id'));
        }
        $recipientIds->filter()->unique()->each(function ($recipientId) use ($note) {
            AppNotification::notifyUser(
                (int) $recipientId,
                'Revisi Berkas Magang dari Koordinator',
                "Koordinator meminta revisi: {$note}. Silakan unggah ulang proposal atau ganti instansi tujuan.",
                'warning',
                route('documents.upload')
            );
        });

        $studentName = $docOwner?->name ?? 'Mahasiswa';
        if ($wasTuIssued) {
            User::whereIn('role', ['tu', 'cdc'])->get(['id', 'role'])->each(function ($staff) use ($studentName, $note) {
                AppNotification::notifyUser(
                    $staff->id,
                    'Berkas Ditarik Koordinator untuk Revisi',
                    "Koordinator mengembalikan berkas {$studentName} ke tahap revisi (Surat Pengantar TU dibatalkan). Alasan: {$note}",
                    'warning',
                    $staff->role === 'cdc' ? route('cdc.dashboard') : route('tu.documents')
                );
            });
        }

        return back()->with('success', "Berkas {$studentName} dikembalikan untuk revisi.");
    }

    /**
     * [MAHASISWA] Batalkan pengajuan yang masih MENUNGGU saat dokumen ditolak (revisi ganti instansi).
     */
    public function switchCompanyForRevision(\App\Services\ApplicationSubmissionService $submissionService): RedirectResponse
    {
        $user = Auth::user();
        $document = InitialStudentDocument::where('user_id', $user->id)->latest()->first();
        $group = $user->currentActiveGroup();

        if (!$group || (int) $group->leader_id !== (int) $user->id) {
            return back()->with('error', 'Hanya ketua kelompok yang dapat mengganti instansi tujuan.');
        }

        if (!$document || !in_array($document->status, [InitialStudentDocument::STATUS_REJECTED, InitialStudentDocument::STATUS_DRAFT], true)) {
            return back()->with('error', 'Penggantian instansi langsung hanya berlaku saat berkas berstatus Perlu Revisi (Ditolak) atau Draft.');
        }

        $pendingApp = \App\Models\InternshipApplication::with('company')
            ->where('group_id', $group->id)
            ->where('status', 'menunggu')
            ->latest('id')
            ->first();

        if (!$pendingApp) {
            return redirect()->route('companies.index')
                ->with('info', 'Tidak ada pengajuan aktif berstatus Menunggu untuk dibatalkan. Silakan pilih instansi baru di Radar Kuota.');
        }

        $oldCompanyName = $pendingApp->company?->name ?? 'instansi sebelumnya';
        $submissionService->updateApplicationStatus(
            application: $pendingApp,
            targetStatus: 'dibatalkan',
            reason: 'Ketua kelompok mengganti instansi tujuan sesuai catatan revisi berkas.',
            actor: $user
        );

        $document->clearIssuedLetters();
        if ($document->proposal_file) {
            FileResponseService::safeDelete($document->proposal_file);
            $document->proposal_file = null;
        }
        $document->application_id = null;
        $document->status = InitialStudentDocument::STATUS_DRAFT;
        $document->rejection_note = null;
        $document->save();

        // Beri tahu seluruh anggota aktif kelompok tentang pembatalan untuk ganti instansi
        $group->activeMembers()->where('user_id', '!=', $user->id)->pluck('user_id')->each(function ($memberId) use ($oldCompanyName) {
            AppNotification::notifyUser(
                (int) $memberId,
                'Pengajuan Instansi Dibatalkan untuk Revisi',
                "Ketua kelompok membatalkan pengajuan ke {$oldCompanyName} guna mengganti instansi tujuan sesuai catatan revisi.",
                'warning',
                route('companies.index')
            );
        });

        return redirect()->route('companies.index')
            ->with('success', 'Pengajuan instansi sebelumnya dibatalkan. Silakan pilih instansi baru di Radar Kuota dan unggah proposal revisi.');
    }

    public function downloadFile(InitialStudentDocument $document, string $field): mixed
    {
        $prefixMap = [
            'krs_file'       => 'KRS',
            'cv_file'        => 'CV',
            'proposal_file'  => 'Proposal',
            'ukt_proof_file' => 'Bukti_UKT',
        ];
        if (!array_key_exists($field, $prefixMap)) {
            abort(404);
        }

        $user = Auth::user();
        if (!$document->isAccessibleBy($user, ['koordinator', 'cdc', 'tu', 'kaprodi'])) {
            abort(403);
        }

        $path = $document->$field;
        if (!$path) {
            return back()->with('error', 'Berkas belum diunggah.');
        }

        $nim = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($document->student?->nim ?? $document->user_id)) ?: (string) $document->user_id;

        return FileResponseService::streamFile($path, "{$prefixMap[$field]}_{$nim}")
            ?? back()->with('error', 'File fisik tidak ditemukan di penyimpanan.');
    }

    // ── Helper ───────────────────────────────────────────────────────────────

    private function authorizeRole(array $roles): void
    {
        if (!in_array(Auth::user()->role, $roles)) {
            abort(403);
        }
    }
}
