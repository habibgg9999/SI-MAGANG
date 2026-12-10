<?php

namespace App\Http\Controllers;

use App\Models\DocumentVerification;
use App\Models\InitialStudentDocument;
use App\Models\User;
use App\Services\FileResponseService;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CDCController extends Controller
{
    /**
     * Dashboard CDC — daftar dokumen yang sudah diverifikasi koordinator.
     */
    public function dashboard(): View
    {
        $pendingDocuments = InitialStudentDocument::with('student.mentorCompany')
            ->where('status', InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR)
            ->orderByRaw('CASE WHEN tu_letter_issued_at IS NOT NULL THEN 0 ELSE 1 END')
            ->latest()
            ->paginate(15);

        $approvedDocuments = InitialStudentDocument::with('student')
            ->where('status', InitialStudentDocument::STATUS_APPROVED_CDC)
            ->latest()
            ->paginate(10);

        $stats = [
            'menunggu_cdc'     => InitialStudentDocument::where('status', 'verified_koordinator')->count(),
            'disetujui_cdc'    => InitialStudentDocument::where('status', 'approved_cdc')->count(),
            'total_mahasiswa'  => User::where('role', 'mahasiswa')->count(),
        ];

        return view('cdc.dashboard', compact('pendingDocuments', 'approvedDocuments', 'stats'));
    }

    /**
     * Terbitkan Surat Pengantar Magang ber-QR Code.
     * Status dokumen → approved_cdc, PDF disimpan di storage.
     */
    public function issueIntroductionLetter(InitialStudentDocument $document): RedirectResponse
    {
        if (!in_array(Auth::user()->role, ['cdc', 'koordinator'])) {
            abort(403);
        }

        if ($document->status !== InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR) {
            return back()->with('error', 'Surat pengantar hanya bisa diterbitkan untuk dokumen yang sudah diverifikasi koordinator.');
        }

        if ($document->tu_letter_issued_at === null) {
            return back()->with('error', 'Surat Permohonan Magang CDC belum dapat diterbitkan sebelum Admin TU menerbitkan Surat Pengantar TU ke CDC.');
        }

        $student     = $document->student;
        if (!$student) {
            return back()->with('error', 'Data mahasiswa pemilik berkas tidak ditemukan.');
        }

        $activeGroup = $student->currentActiveGroup();
        $groupMembers = $activeGroup
            ? $activeGroup->activeMembers()->with('user')->get()->pluck('user')->filter()
                ->sortByDesc(fn ($member) => (int) $member->id === (int) $student->id)
                ->values()
            : collect();
        $companyName = $activeGroup?->latestApplication?->company?->name ?? 'Mitra Program Magang';
        $verifyCode  = Str::upper(Str::random(12));
        $verifyUrl   = url("/verify-letter/{$verifyCode}");

        // QR Code SVG Base64 (bebas ext-gd / Imagick)
        $qrCode = QrCodeService::svgBase64($verifyUrl, 95);

        // Generate PDF menggunakan template murni HTML Table (anti-crash Dompdf)
        $pdf = Pdf::loadView('pdf.surat_pengantar', [
            'student'        => $student,
            'document'       => $document,
            'companyName'    => $companyName,
            'groupMembers'   => $groupMembers,
            'verifyCode'     => $verifyCode,
            'verifyUrl'      => $verifyUrl,
            'qrCode'         => $qrCode,
            'issuedAt'       => now()->translatedFormat('d F Y'),
            'issuedBy'       => Auth::user()->name,
            'kota'           => config('app.kota_kampus', 'Kota Kampus'),
            'nipCoordinator' => Auth::user()->nip ?? null,
        ])->setPaper('a4', 'portrait');

        // Simpan ke storage privat agar hanya terunduh lewat route terotorisasi
        $safeNim     = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($student->nim ?? $student->id)) ?: (string) $student->id;
        $filename    = "surat-permohonan-{$safeNim}-" . now()->format('Ymd') . '.pdf';
        $storagePath = "letters/{$student->id}/{$filename}";

        if ($document->introduction_letter_path && $document->introduction_letter_path !== $storagePath) {
            Storage::disk('local')->delete($document->introduction_letter_path);
            Storage::disk('public')->delete($document->introduction_letter_path);
        } else {
            Storage::disk('public')->delete($storagePath);
        }

        Storage::disk('local')->put($storagePath, $pdf->output());

        $document->status                   = InitialStudentDocument::STATUS_APPROVED_CDC;
        $document->introduction_letter_path = $storagePath;
        $document->cdc_verified_at          = now();
        $document->save();

        // Rekam ke basis data verifikasi dokumen resmi (QR Verify)
        DocumentVerification::updateOrCreate(
            ['verification_code' => $verifyCode],
            [
                'document_type'   => 'surat_pengantar',
                'document_title'  => 'Surat Permohonan Magang CDC',
                'document_number' => 'SPM/CDC/' . now()->format('Ymd') . "/{$student->nim}",
                'user_id'         => $student->id,
                'student_name'    => $student->name,
                'student_nim'     => $student->nim,
                'student_prodi'   => $student->prodi ?? 'D4 Teknik Informatika',
                'company_name'    => $companyName,
                'signatory_name'  => Auth::user()->name,
                'signatory_nip'   => Auth::user()->nip ?? null,
                'signatory_title' => Auth::user()->jabatan ?? 'Staff CDC Kampus',
                'issued_at'       => now(),
                'metadata'        => [
                    'document_id' => $document->id,
                    'file_path'   => $storagePath,
                ],
            ]
        );

        $recipientIds = collect([$student->id]);
        if ($activeGroup) {
            $recipientIds = $recipientIds->merge($activeGroup->activeMembers()->pluck('user_id'));
        }
        $recipientIds->filter()->unique()->each(function ($recipientId) use ($companyName) {
            \App\Models\AppNotification::notifyUser(
                (int) $recipientId,
                'Surat Permohonan Magang CDC Terbit',
                "Proposal Anda disetujui CDC! Silakan unduh Surat Permohonan Magang ke {$companyName} dan serahkan ke instansi tujuan.",
                'success',
                route('documents.upload')
            );
        });

        return back()->with('success', "Surat Permohonan Magang untuk {$student->name} berhasil diterbitkan dan dapat diunduh mahasiswa.");
    }

    /**
     * [CDC] Tolak proposal/berkas saat pemeriksaan ulang → kembalikan mahasiswa ke tahap revisi (ubah proposal atau ganti tempat magang).
     */
    public function rejectDocument(Request $request, InitialStudentDocument $document): RedirectResponse
    {
        if (!in_array(Auth::user()->role, ['cdc', 'koordinator'])) {
            abort(403);
        }

        $request->validate([
            'rejection_note' => ['required', 'string', 'max:500'],
        ]);

        $document->status = InitialStudentDocument::STATUS_REJECTED;
        $document->rejection_note = '[CDC] ' . $request->rejection_note;
        $document->tu_letter_issued_at = null;
        $document->save();

        \App\Models\AppNotification::notifyUser(
            $document->user_id,
            'Revisi Proposal dari CDC',
            "Pemeriksaan CDC meminta revisi: {$request->rejection_note}. Silakan perbaiki proposal atau ganti instansi tujuan.",
            'warning',
            route('documents.upload')
        );

        $studentName = $document->student?->name ?? 'Mahasiswa';
        User::whereIn('role', ['koordinator', 'tu'])->get(['id', 'role'])->each(function ($staff) use ($studentName, $request) {
            \App\Models\AppNotification::notifyUser(
                $staff->id,
                'Berkas Dikembalikan CDC ke Revisi',
                "Berkas {$studentName} dikembalikan CDC ke tahap revisi. Alasan: {$request->rejection_note}",
                'warning',
                $staff->role === 'koordinator' ? route('admin.dashboard') : route('tu.documents')
            );
        });

        return back()->with('success', "Berkas {$studentName} dikembalikan CDC ke tahap revisi.");
    }

    /**
     * Download PDF surat pengantar (mahasiswa pemilik/anggota kelompok atau staf kampus).
     */
    public function downloadLetter(InitialStudentDocument $document): mixed
    {
        $user = Auth::user();

        if (!$document->isAccessibleBy($user, ['cdc', 'koordinator', 'tu', 'kaprodi'])) {
            abort(403);
        }

        if (!$document->introduction_letter_path) {
            return back()->with('error', 'File surat pengantar belum tersedia.');
        }

        $nim = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($document->student?->nim ?? $document->user_id)) ?: (string) $document->user_id;

        return FileResponseService::streamFile($document->introduction_letter_path, "Surat_Permohonan_CDC_{$nim}")
            ?? back()->with('error', 'File surat pengantar belum tersedia.');
    }

    /**
     * Halaman publik verifikasi keaslian surat (dari QR Code).
     */
    public function verifyLetter(string $code): View
    {
        $verification = DocumentVerification::where('verification_code', Str::upper($code))->first();

        return view('documents.verify_letter', compact('verification', 'code'));
    }
}
