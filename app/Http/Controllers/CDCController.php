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
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
        $pendingDocuments = InitialStudentDocument::forPrimaryApplicants()
            ->with(['student.mentorCompany', 'application.company'])
            ->where('status', InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR)
            ->orderByRaw('CASE WHEN tu_letter_issued_at IS NOT NULL THEN 0 ELSE 1 END')
            ->latest()
            ->paginate(15, ['*'], 'pending_page')
            ->withQueryString();

        $approvedDocuments = InitialStudentDocument::forPrimaryApplicants()
            ->with(['student', 'application.company'])
            ->where('status', InitialStudentDocument::STATUS_APPROVED_CDC)
            ->latest()
            ->paginate(10, ['*'], 'approved_page')
            ->withQueryString();

        $stats = [
            // Hanya hitung dokumen yang benar-benar siap disetujui CDC (Surat Pengantar TU sudah terbit)
            'menunggu_cdc'     => InitialStudentDocument::forPrimaryApplicants()
                ->where('status', InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR)
                ->whereNotNull('tu_letter_issued_at')
                ->count(),
            'menunggu_tu'      => InitialStudentDocument::forPrimaryApplicants()
                ->where('status', InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR)
                ->whereNull('tu_letter_issued_at')
                ->count(),
            'disetujui_cdc'    => InitialStudentDocument::forPrimaryApplicants()
                ->where('status', InitialStudentDocument::STATUS_APPROVED_CDC)
                ->count(),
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
        if (!in_array(Auth::user()->role, ['cdc', 'koordinator'], true)) {
            abort(403);
        }

        $errorMessage = null;
        $student = null;
        $activeGroup = null;
        $companyName = null;

        DB::transaction(function () use ($document, &$errorMessage, &$student, &$activeGroup, &$companyName): void {
            $lockedDoc = InitialStudentDocument::where('id', $document->id)->lockForUpdate()->firstOrFail();

            if ($lockedDoc->status !== InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR) {
                $errorMessage = 'Surat pengantar hanya bisa diterbitkan untuk dokumen yang sudah diverifikasi koordinator.';
                return;
            }

            if ($lockedDoc->tu_letter_issued_at === null) {
                $errorMessage = 'Surat Permohonan Magang CDC belum dapat diterbitkan sebelum Admin TU menerbitkan Surat Pengantar TU ke CDC.';
                return;
            }

            $student = $lockedDoc->student;
            if (!$student) {
                $errorMessage = 'Data mahasiswa pemilik berkas tidak ditemukan.';
                return;
            }

            $activeGroup = $student->currentActiveGroup();
            if ($activeGroup && (int) $activeGroup->leader_id !== (int) $student->id) {
                $errorMessage = 'Surat Permohonan Magang CDC hanya dapat diterbitkan untuk berkas pengaju utama / Ketua Kelompok.';
                return;
            }

            $activeApp = $lockedDoc->application ?: $activeGroup?->pendingApplication();
            if (!$activeApp || $activeApp->status !== 'menunggu' || !$activeApp->company) {
                $errorMessage = 'Surat Permohonan Magang CDC tidak dapat diterbitkan karena mahasiswa belum memiliki pengajuan instansi magang aktif (status Menunggu).';
                return;
            }

            $groupMembers = $activeGroup
                ? $activeGroup->activeMembers()->with('user')->get()->pluck('user')->filter()
                    ->sortByDesc(fn ($member) => (int) $member->id === (int) $student->id)
                    ->values()
                : collect([$student])->filter()->values();
            $companyName    = $activeApp->company->name;
            $verifyCode     = "SPM-DOC-{$lockedDoc->id}-APP-{$activeApp->id}";
            $verifyUrl      = url("/verify-letter/{$verifyCode}");
            $documentNumber = 'SPM/CDC/' . now()->format('Ymd') . '/' . ($student->nim ?: $lockedDoc->id);
            $signatoryTitle = Auth::user()->jabatan ?: (Auth::user()->isCdc() ? 'Kepala / Staff CDC Kampus' : 'Koordinator Program Magang');

            // QR Code SVG Base64 (bebas ext-gd / Imagick)
            $qrCode = QrCodeService::svgBase64($verifyUrl, 95);

            // Generate PDF menggunakan template murni HTML Table (anti-crash Dompdf)
            $pdf = Pdf::loadView('pdf.surat_pengantar', [
                'student'        => $student,
                'document'       => $lockedDoc,
                'companyName'    => $companyName,
                'groupMembers'   => $groupMembers,
                'documentNumber' => $documentNumber,
                'signatoryTitle' => $signatoryTitle,
                'verifyCode'     => $verifyCode,
                'verifyUrl'      => $verifyUrl,
                'qrCode'         => $qrCode,
                'issuedAt'       => now()->translatedFormat('d F Y'),
                'issuedBy'       => Auth::user()->name,
                'kota'           => config('app.kota_kampus', 'Lhokseumawe'),
                'nipCoordinator' => Auth::user()->nip ?? null,
            ])->setPaper('a4', 'portrait');

            // Simpan ke storage privat agar hanya terunduh lewat route terotorisasi
            $safeNim     = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($student->nim ?? $student->id)) ?: (string) $student->id;
            $filename    = "surat-permohonan-{$safeNim}-app-{$activeApp->id}-" . now()->format('YmdHis') . '.pdf';
            $storagePath = "letters/{$student->id}/{$filename}";

            if ($lockedDoc->introduction_letter_path && $lockedDoc->introduction_letter_path !== $storagePath) {
                FileResponseService::safeDelete($lockedDoc->introduction_letter_path);
            } else {
                FileResponseService::safeDelete($storagePath, ['public']);
            }

            Storage::disk('local')->put($storagePath, $pdf->output());

            $lockedDoc->application_id           = $activeApp->id;
            $lockedDoc->status                   = InitialStudentDocument::STATUS_APPROVED_CDC;
            $lockedDoc->introduction_letter_path = $storagePath;
            $lockedDoc->cdc_verified_at          = now();
            $lockedDoc->save();

            // Rekam ke basis data verifikasi dokumen resmi (QR Verify) secara deterministik
            DocumentVerification::updateOrCreate(
                ['verification_code' => $verifyCode],
                [
                    'document_type'   => 'surat_pengantar',
                    'document_title'  => 'Surat Permohonan Magang CDC',
                    'document_number' => $documentNumber,
                    'user_id'         => $student->id,
                    'student_name'    => $student->name,
                    'student_nim'     => $student->nim,
                    'student_prodi'   => $student->prodi ?? 'D4 Teknik Informatika',
                    'company_name'    => $companyName,
                    'signatory_name'  => Auth::user()->name,
                    'signatory_nip'   => Auth::user()->nip ?? null,
                    'signatory_title' => $signatoryTitle,
                    'issued_at'       => now(),
                    'metadata'        => [
                        'document_id'    => $lockedDoc->id,
                        'application_id' => $activeApp->id,
                        'file_path'      => $storagePath,
                    ],
                ]
            );
        });

        if ($errorMessage !== null) {
            return back()->with('error', $errorMessage);
        }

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
        if (!in_array(Auth::user()->role, ['cdc', 'koordinator'], true)) {
            abort(403);
        }

        $request->validate([
            'rejection_note' => ['required', 'string', 'max:500'],
        ]);

        $errorMessage = null;
        $student = null;

        DB::transaction(function () use ($document, $request, &$errorMessage, &$student): void {
            $lockedDoc = InitialStudentDocument::where('id', $document->id)->lockForUpdate()->firstOrFail();

            if ($lockedDoc->status !== InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR || $lockedDoc->tu_letter_issued_at === null) {
                $errorMessage = 'CDC hanya dapat menolak/meminta revisi untuk berkas yang telah terverifikasi Koordinator dan sudah diterbitkan Surat Pengantar TU.';
                return;
            }

            $lockedDoc->clearIssuedLetters();
            $lockedDoc->status = InitialStudentDocument::STATUS_REJECTED;
            $lockedDoc->rejection_note = '[CDC] ' . $request->rejection_note;
            $lockedDoc->save();

            $student = $lockedDoc->student;
        });

        if ($errorMessage !== null) {
            return back()->with('error', $errorMessage);
        }

        $activeGroup = $student?->currentActiveGroup();
        $recipientIds = collect([$document->user_id]);
        if ($activeGroup) {
            $recipientIds = $recipientIds->merge($activeGroup->activeMembers()->pluck('user_id'));
        }
        $recipientIds->filter()->unique()->each(function ($recipientId) use ($request) {
            \App\Models\AppNotification::notifyUser(
                (int) $recipientId,
                'Revisi Proposal dari CDC',
                "Pemeriksaan CDC meminta revisi: {$request->rejection_note}. Silakan perbaiki proposal atau ganti instansi tujuan.",
                'warning',
                route('documents.upload')
            );
        });

        $studentName = $student?->name ?? 'Mahasiswa';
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
