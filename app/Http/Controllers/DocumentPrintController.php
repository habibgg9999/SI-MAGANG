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

        $student = $document->student;
        if (!$student) {
            abort(404, 'Data mahasiswa pemilik dokumen tidak ditemukan.');
        }

        $activeGroup  = $student->currentActiveGroup();
        $groupMembers = $activeGroup
            ? $activeGroup->activeMembers()->with('user')->get()->pluck('user')->filter()
                ->sortByDesc(fn ($member) => (int) $member->id === (int) $student->id)
                ->values()
            : collect([$student]);
        $companyName  = $document->application?->company?->name
            ?? $activeGroup?->latestApplication?->company?->name
            ?? 'Instansi / Perusahaan Mitra';

        // Gunakan catatan verifikasi eksisting untuk dokumen ini agar GET preview tidak membuat kode ganda
        $existingVerif = DocumentVerification::where('document_type', 'surat_pengantar')
            ->where('user_id', $student->id)
            ->where('company_name', $companyName)
            ->latest('id')
            ->first();

        $verifyCode     = $existingVerif?->verification_code ?? Str::upper(Str::random(12));
        $documentNumber = $existingVerif?->document_number ?? ('SPM/CDC/' . now()->format('Ymd') . '/' . ($student->nim ?: $document->id));
        $signatoryTitle = $existingVerif?->signatory_title ?? (Auth::user()->jabatan ?: (Auth::user()->isCdc() ? 'Staff CDC Kampus' : 'Koordinator Program Magang'));
        $verifyUrl      = url("/verify-letter/{$verifyCode}");

        // QR SVG Base64 — tidak butuh ext-gd
        $qrCode = QrCodeService::svgBase64($verifyUrl, 95);

        $pdf = Pdf::loadView('pdf.surat_pengantar', [
            'student'        => $student,
            'document'       => $document,
            'companyName'    => $companyName,
            'groupMembers'   => $groupMembers,
            'documentNumber' => $documentNumber,
            'signatoryTitle' => $signatoryTitle,
            'verifyCode'     => $verifyCode,
            'verifyUrl'      => $verifyUrl,
            'qrCode'         => $qrCode,
            'issuedAt'       => ($existingVerif?->issued_at ?? now())->translatedFormat('d F Y'),
            'issuedBy'       => $existingVerif?->signatory_name ?? Auth::user()->name,
            'kota'           => config('app.kota_kampus', 'Lhokseumawe'),
            'nipCoordinator' => $existingVerif?->signatory_nip ?? Auth::user()->nip ?? null,
        ])->setPaper('a4', 'portrait');

        $filename = 'surat-pengantar-' . Str::slug($student->name) . '-' . now()->format('Ymd') . '.pdf';

        if (!$existingVerif) {
            DocumentVerification::firstOrCreate(
                ['verification_code' => $verifyCode],
                [
                    'document_type'   => 'surat_pengantar',
                    'document_title'  => 'Surat Pengantar Magang CDC',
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
                ]
            );
        }

        return response($pdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }

    // ── Surat Tugas DPL ─────────────────────────────────────────────────────

    /**
     * Cetak Surat Tugas DPL ber-QR (Koordinator, TU, Kaprodi, atau DPL yang ditugaskan).
     */
    public function suratTugasDpl(InternshipApplication $application): mixed
    {
        $user = Auth::user();
        $isAssignedDpl = $user->isDpl() && (int) $application->dpl_id === (int) $user->id;
        if (!in_array($user->role, ['koordinator', 'tu', 'kaprodi'], true) && !$isAssignedDpl) {
            abort(403);
        }

        if (!$application->dpl_id) {
            return back()->with('error', 'DPL belum ditugaskan pada pengajuan ini.');
        }

        $dpl     = $application->dpl;
        $company = $application->company;
        $group   = $application->group()->with(['activeUsers', 'activeMembers.user', 'leader'])->first();

        $existingVerif = DocumentVerification::where('document_type', 'surat_tugas_dpl')
            ->where('user_id', $dpl->id)
            ->where('company_name', $company?->name ?? 'Mitra Industri')
            ->latest('id')
            ->first();

        $verifyCode     = $existingVerif?->verification_code ?? Str::upper(Str::random(12));
        $documentNumber = $existingVerif?->document_number ?? ('ST-DPL/' . now()->format('Ymd') . "/{$application->id}");
        $verifyUrl      = url("/verify-letter/{$verifyCode}");
        $qrCode         = QrCodeService::svgBase64($verifyUrl, 95);

        $pdf = Pdf::loadView('pdf.surat_tugas_dpl', [
            'application'    => $application,
            'dpl'            => $dpl,
            'company'        => $company,
            'group'          => $group,
            'documentNumber' => $documentNumber,
            'verifyCode'     => $verifyCode,
            'verifyUrl'      => $verifyUrl,
            'qrCode'         => $qrCode,
            'issuedAt'       => ($existingVerif?->issued_at ?? now())->translatedFormat('d F Y'),
            'issuedBy'       => $existingVerif?->signatory_name ?? $user->name,
            'kota'           => config('app.kota_kampus', 'Lhokseumawe'),
            'nipCoordinator' => $existingVerif?->signatory_nip ?? $user->nip ?? null,
        ])->setPaper('a4', 'portrait');

        $filename = 'surat-tugas-dpl-' . Str::slug($dpl->name) . '-' . now()->format('Ymd') . '.pdf';

        if (!$existingVerif) {
            DocumentVerification::firstOrCreate(
                ['verification_code' => $verifyCode],
                [
                    'document_type'   => 'surat_tugas_dpl',
                    'document_title'  => 'Surat Tugas Dosen Pembimbing Lapangan',
                    'document_number' => $documentNumber,
                    'user_id'         => $dpl->id,
                    'student_name'    => $group?->leader?->name ?? 'Kelompok Magang',
                    'student_nim'     => $group?->leader?->nim ?? '-',
                    'student_prodi'   => $dpl->prodi ?? 'D4 Teknik Informatika',
                    'company_name'    => $company?->name ?? 'Mitra Industri',
                    'signatory_name'  => $user->name,
                    'signatory_nip'   => $user->nip ?? null,
                    'signatory_title' => $user->jabatan ?? 'Koordinator Program Magang',
                    'issued_at'       => now(),
                ]
            );
        }

        return response($pdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }
}
