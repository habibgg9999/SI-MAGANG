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
        $document = $user->initialDocument;

        // Jika sudah approved, tidak perlu upload ulang
        if ($document && $document->status === InitialStudentDocument::STATUS_APPROVED_CDC) {
            return back()->with('info', 'Dokumen persyaratan Anda sudah disetujui CDC. Tidak perlu unggah ulang.');
        }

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
        $document = $user->initialDocument
            ?? new InitialStudentDocument(['user_id' => $user->id, 'status' => 'draft']);

        // Jangan izinkan edit jika sudah dalam proses review
        if (in_array($document->status, ['submitted', 'verified_koordinator', 'approved_cdc'])) {
            return back()->with('error', 'Dokumen sedang dalam proses review dan tidak dapat diubah.');
        }

        // Simpan tiap file yang diunggah
        $fields = ['krs_file', 'cv_file', 'proposal_file', 'ukt_proof_file'];
        foreach ($fields as $field) {
            if ($request->hasFile($field)) {
                // Hapus file lama jika ada
                if ($document->$field) {
                    Storage::disk('public')->delete($document->$field);
                }
                $document->$field = $request->file($field)->store(
                    "documents/{$user->id}", 'public'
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
        $document = $user->initialDocument;

        if (!$document || !$document->isComplete()) {
            return back()->with('error', 'Lengkapi semua 4 berkas terlebih dahulu sebelum mengajukan.');
        }

        if ($document->status !== InitialStudentDocument::STATUS_DRAFT) {
            return back()->with('error', 'Dokumen hanya bisa diajukan saat masih berstatus Draft.');
        }

        $document->status = InitialStudentDocument::STATUS_SUBMITTED;
        $document->save();

        return redirect()->route('documents.upload')
            ->with('success', 'Dokumen berhasil diajukan! Koordinator akan memeriksa berkas Anda segera.');
    }

    /**
     * [KOORDINATOR] Verifikasi dokumen mahasiswa.
     */
    public function verifyByKoordinator(InitialStudentDocument $document): RedirectResponse
    {
        $this->authorizeRole(['koordinator']);

        if ($document->status !== InitialStudentDocument::STATUS_SUBMITTED) {
            return back()->with('error', 'Dokumen hanya bisa diverifikasi saat berstatus "Diajukan".');
        }

        $document->status = InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR;
        $document->rejection_note = null;
        $document->save();

        return back()->with('success', "Dokumen {$document->student->name} berhasil diverifikasi dan diteruskan ke CDC.");
    }

    /**
     * [KOORDINATOR] Tolak dokumen mahasiswa.
     */
    public function rejectByKoordinator(Request $request, InitialStudentDocument $document): RedirectResponse
    {
        $this->authorizeRole(['koordinator']);

        $request->validate(['rejection_note' => ['required', 'string', 'max:500']]);

        $document->status = InitialStudentDocument::STATUS_REJECTED;
        $document->rejection_note = $request->rejection_note;
        $document->save();

        return back()->with('success', "Dokumen {$document->student->name} ditolak dan mahasiswa diberitahu.");
    }

    // ── Helper ───────────────────────────────────────────────────────────────

    private function authorizeRole(array $roles): void
    {
        if (!in_array(Auth::user()->role, $roles)) {
            abort(403);
        }
    }
}
