<?php

namespace App\Http\Controllers;

use App\Models\DocumentVerification;
use App\Models\InitialStudentDocument;
use App\Models\InternshipApplication;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * DocumentPrintController
 *
 * Bertanggung jawab mencetak semua dokumen resmi PDF:
 *  - Surat Pengantar Magang (CDC)
 *  - Surat Tugas DPL (Koordinator)
 *
 * Template PDF menggunakan HTML Table + Inline CSS murni (kompatibel Dompdf).
 * QR Code di-generate sebagai SVG Base64 (bebas ext-gd / Imagick).
 */
class DocumentPrintController extends Controller
{
    // ── Surat Pengantar ─────────────────────────────────────────────────────

    /**
     * Cetak / download Surat Pengantar Magang ber-QR.
     */
    public function suratPengantar(InitialStudentDocument $document): mixed
    {
        $user = Auth::user();

        if (!$document->isAccessibleBy($user, ['cdc', 'koordinator', 'tu', 'kaprodi'])) {
            abort(403);
        }

        if ($document->status !== InitialStudentDocument::STATUS_APPROVED_CDC) {
            return back()->with('error', 'Surat pengantar hanya tersedia setelah disetujui CDC.');
        }

        $student      = $document->student;
        $activeGroup  = $student?->currentActiveGroup();
        $groupMembers = $activeGroup
            ? $activeGroup->activeMembers()->with('user')->get()->pluck('user')->filter()
                ->sortByDesc(fn ($member) => (int) $member->id === (int) $student->id)
                ->values()
            : collect();
        $companyName  = $activeGroup?->latestApplication?->company?->name ?? 'Instansi / Perusahaan Mitra';
        $verifyCode   = Str::upper(Str::random(12));
        $verifyUrl    = url("/verify-letter/{$verifyCode}");

        // QR SVG Base64 — tidak butuh ext-gd
        $qrCode = QrCodeService::svgBase64($verifyUrl, 95);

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

        $filename = 'surat-pengantar-' . Str::slug($student->name) . '-' . now()->format('Ymd') . '.pdf';

        DocumentVerification::firstOrCreate(
            ['verification_code' => $verifyCode],
            [
                'document_type'   => 'surat_pengantar',
                'document_title'  => 'Surat Pengantar Magang CDC',
                'document_number' => 'SPM/CDC/' . now()->format('Ymd') . "/{$student->nim}",
                'user_id'         => $student->id,
                'student_name'    => $student->name,
                'student_nim'     => $student->nim,
                'student_prodi'   => $student->prodi ?? 'D4 Teknik Informatika',
                'company_name'    => $companyName,
                'signatory_name'  => Auth::user()->name,
                'signatory_nip'   => Auth::user()->nip ?? null,
                'signatory_title' => Auth::user()->jabatan ?? 'Koordinator Program Magang',
                'issued_at'       => now(),
            ]
        );

        return response($pdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }

    // ── Surat Tugas DPL ─────────────────────────────────────────────────────

    /**
     * Cetak Surat Tugas DPL ber-QR (koordinator only).
     */
    public function suratTugasDpl(InternshipApplication $application): mixed
    {
        if (!in_array(Auth::user()->role, ['koordinator', 'admin'])) {
            abort(403);
        }

        if (!$application->dpl_id) {
            return back()->with('error', 'DPL belum ditugaskan pada pengajuan ini.');
        }

        $dpl     = $application->dpl;
        $company = $application->company;
        $group   = $application->group()->with(['activeUsers', 'activeMembers.user', 'leader'])->first();

        $verifyCode = Str::upper(Str::random(12));
        $verifyUrl  = url("/verify-letter/{$verifyCode}");
        $qrCode     = QrCodeService::svgBase64($verifyUrl, 95);

        $pdf = Pdf::loadView('pdf.surat_tugas_dpl', [
            'application'    => $application,
            'dpl'            => $dpl,
            'company'        => $company,
            'group'          => $group,
            'verifyCode'     => $verifyCode,
            'verifyUrl'      => $verifyUrl,
            'qrCode'         => $qrCode,
            'issuedAt'       => now()->translatedFormat('d F Y'),
            'issuedBy'       => Auth::user()->name,
            'kota'           => config('app.kota_kampus', 'Kota Kampus'),
            'nipCoordinator' => Auth::user()->nip ?? null,
        ])->setPaper('a4', 'portrait');

        $filename = 'surat-tugas-dpl-' . Str::slug($dpl->name) . '-' . now()->format('Ymd') . '.pdf';

        // Simpan ke storage privat agar terlindung dari akses publik langsung
        $storagePath = "dpl-letters/{$application->id}/{$filename}";
        Storage::disk('local')->put($storagePath, $pdf->output());

        DocumentVerification::firstOrCreate(
            ['verification_code' => $verifyCode],
            [
                'document_type'   => 'surat_tugas_dpl',
                'document_title'  => 'Surat Tugas Dosen Pembimbing Lapangan',
                'document_number' => 'ST/DPL/' . now()->format('Ymd') . "/{$dpl->id}",
                'user_id'         => $dpl->id,
                'student_name'    => $group?->leader?->name ?? 'Kelompok Magang',
                'student_nim'     => $group?->leader?->nim ?? '-',
                'student_prodi'   => $dpl->prodi ?? 'D4 Teknik Informatika',
                'company_name'    => $company?->name ?? 'Mitra Industri',
                'signatory_name'  => Auth::user()->name,
                'signatory_nip'   => Auth::user()->nip ?? null,
                'signatory_title' => Auth::user()->jabatan ?? 'Koordinator Program Magang',
                'issued_at'       => now(),
            ]
        );

        return response($pdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }
}
