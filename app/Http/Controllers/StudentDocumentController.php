<?php

namespace App\Http\Controllers;

use App\Models\InitialStudentDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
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

        return view('documents.upload', compact('user', 'document'));
    }

    /**
     * Simpan / perbarui berkas yang diunggah mahasiswa.
     */
    public function upload(Request $request): RedirectResponse
    {
        $request->validate([
            'krs_file'      => ['nullable', 'file', 'mimes:pdf,jpg,png', 'max:4096'],
            'cv_file'       => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:4096'],
            'proposal_file' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:4096'],
            'ukt_proof_file' => ['nullable', 'file', 'mimes:pdf,jpg,png', 'max:4096'],
        ], [
            'krs_file.mimes'       => 'KRS harus berformat PDF, JPG, atau PNG.',
            'cv_file.mimes'        => 'CV harus berformat PDF, DOC, atau DOCX.',
            'proposal_file.mimes'  => 'Proposal harus berformat PDF, DOC, atau DOCX.',
            'ukt_proof_file.mimes' => 'Bukti UKT harus berformat PDF, JPG, atau PNG.',
            '*.max'                => 'Ukuran file maksimal 4 MB.',
        ]);

        $user     = Auth::user();
        $document = InitialStudentDocument::where('user_id', $user->id)->latest()->first()
            ?? new InitialStudentDocument(['user_id' => $user->id, 'status' => 'draft']);

        $latestAppStatus = $user->currentActiveGroup()?->latestApplication?->status;
        $canReapplyAfterReject = $document->status === 'approved_cdc' && in_array($latestAppStatus, ['ditolak', 'dibatalkan']);

        // Jangan izinkan edit jika sudah dalam proses review (kecuali mengulang untuk instansi baru setelah ditolak/batal)
        if (in_array($document->status, ['submitted', 'verified_koordinator', 'approved_cdc']) && !$canReapplyAfterReject) {
            return back()->with('error', 'Dokumen sedang dalam proses review dan tidak dapat diubah.');
        }

        // Simpan tiap file yang diunggah
        $fields = ['krs_file', 'cv_file', 'proposal_file', 'ukt_proof_file'];
        foreach ($fields as $field) {
            if ($request->hasFile($field)) {
                // Hapus file lama jika ada
                if ($document->$field) {
                    Storage::disk('local')->delete($document->$field);
                    Storage::disk('public')->delete($document->$field);
                }
                $document->$field = $request->file($field)->store(
                    "documents/{$user->id}", 'local'
                );
            }
        }

        $document->status = 'draft';
        $document->rejection_note = null;
        $document->save();

        return redirect()->route('documents.upload')
            ->with('success', 'Berkas berhasil diunggah. Periksa kembali semua berkas, lalu klik "Ajukan ke Koordinator".');
    }

    /**
     * Mahasiswa mengajukan dokumen ke koordinator untuk diperiksa.
     */
    public function submit(Request $request): RedirectResponse
    {
        $user     = Auth::user();
        $document = InitialStudentDocument::where('user_id', $user->id)->latest()->first();

        if (!$document || !$document->isComplete()) {
            return back()->with('error', 'Unggah minimal Proposal Magang (atau lengkapi KRS, CV, dan Bukti UKT) terlebih dahulu sebelum mengajukan.');
        }

        if (!in_array($document->status, [InitialStudentDocument::STATUS_DRAFT, InitialStudentDocument::STATUS_REJECTED])) {
            return back()->with('error', 'Dokumen hanya bisa diajukan saat berstatus Draft atau Revisi.');
        }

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

        if (!in_array($document->status, [InitialStudentDocument::STATUS_SUBMITTED, InitialStudentDocument::STATUS_DRAFT])) {
            return back()->with('error', 'Dokumen hanya bisa diverifikasi saat berstatus "Diajukan" atau "Draft".');
        }

        $document->status = InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR;
        $document->rejection_note = null;
        $document->tu_letter_path = null;
        $document->tu_letter_issued_at = null;
        $document->save();

        \App\Models\AppNotification::notifyUser(
            $document->user_id,
            'Berkas Diverifikasi Koordinator',
            'Berkas Anda lolos verifikasi Koordinator dan diteruskan ke Admin Tata Usaha (TU) untuk pembuatan Surat Pengantar ke CDC.',
            'success',
            route('documents.upload')
        );

        \App\Models\User::where('role', 'tu')->pluck('id')->each(function ($tuId) use ($document) {
            \App\Models\AppNotification::notifyUser(
                $tuId,
                'Buat Surat Pengantar ke CDC',
                "Berkas {$document->student->name} lolos verifikasi Koordinator. Silakan terbitkan Surat Pengantar ke CDC.",
                'info',
                route('tu.documents')
            );
        });

        return back()->with('success', "Berkas {$document->student->name} diverifikasi Koordinator dan diteruskan ke Admin TU untuk dibuatkan Surat Pengantar ke CDC.");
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

        $document->status = InitialStudentDocument::STATUS_REJECTED;
        $document->rejection_note = $note;
        $document->tu_letter_issued_at = null;
        $document->save();

        \App\Models\AppNotification::notifyUser(
            $document->user_id,
            'Revisi Berkas Magang dari Koordinator',
            "Koordinator meminta revisi: {$note}. Silakan unggah ulang proposal atau ganti instansi tujuan.",
            'warning',
            route('documents.upload')
        );

        return back()->with('success', "Berkas {$document->student->name} dikembalikan untuk revisi.");
    }

    /**
     * [MAHASISWA] Batalkan pengajuan yang masih MENUNGGU saat dokumen ditolak (revisi ganti instansi).
     */
    public function switchCompanyForRevision(\App\Services\ApplicationSubmissionService $submissionService): RedirectResponse
    {
        $user = Auth::user();
        $document = InitialStudentDocument::where('user_id', $user->id)->latest()->first();
        $group = $user->currentActiveGroup();

        if (!$group || $group->leader_id !== $user->id) {
            return back()->with('error', 'Hanya ketua kelompok yang dapat mengganti instansi tujuan.');
        }

        if (!$document || $document->status !== InitialStudentDocument::STATUS_REJECTED) {
            return back()->with('error', 'Penggantian instansi langsung hanya berlaku saat berkas berstatus Perlu Revisi (Ditolak).');
        }

        $pendingApp = \App\Models\InternshipApplication::where('group_id', $group->id)
            ->where('status', 'menunggu')
            ->latest('id')
            ->first();

        if ($pendingApp) {
            $submissionService->updateApplicationStatus(
                application: $pendingApp,
                targetStatus: 'dibatalkan',
                reason: 'Ketua kelompok mengganti instansi tujuan sesuai catatan revisi berkas.',
                actor: $user
            );
        }

        return redirect()->route('companies.index')
            ->with('success', 'Pengajuan instansi sebelumnya dibatalkan. Silakan pilih instansi baru di Radar Kuota dan unggah proposal revisi.');
    }

    public function downloadFile(InitialStudentDocument $document, string $field): mixed
    {
        $allowedFields = ['krs_file', 'cv_file', 'proposal_file', 'ukt_proof_file'];
        if (!in_array($field, $allowedFields, true)) {
            abort(404);
        }

        $user = Auth::user();
        $isStaff = in_array($user->role, ['koordinator', 'cdc', 'tu', 'kaprodi']);
        if (!$isStaff && $document->user_id !== $user->id) {
            abort(403);
        }

        $path = $document->$field;
        if (!$path) {
            return back()->with('error', 'Berkas belum diunggah.');
        }

        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->response($path);
        }
        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->response($path);
        }

        return back()->with('error', 'File tidak ditemukan.');
    }

    // ── Helper ───────────────────────────────────────────────────────────────

    private function authorizeRole(array $roles): void
    {
        if (!in_array(Auth::user()->role, $roles)) {
            abort(403);
        }
    }
}
