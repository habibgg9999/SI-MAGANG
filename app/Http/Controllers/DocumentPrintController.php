<?php

namespace App\Http\Controllers;

use App\Models\DocumentVerification;
use App\Models\InitialStudentDocument;
use App\Models\InternshipApplication;
use App\Models\User;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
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
            ->where(function ($q) use ($document, $companyName) {
                $q->where('verification_code', "SPM-DOC-{$document->id}")
                    ->orWhere('metadata->document_id', $document->id)
                    ->orWhere('company_name', $companyName);
            })
            ->latest('id')
            ->first();

        [$signatoryName, $signatoryNip, $signatoryTitle] = $this->resolveInstitutionalSignatory(
            $user,
            ['cdc', 'koordinator'],
            'Career Development Center (CDC)',
            'Kepala Unit Career Development Center (CDC)'
        );

        $verifyCode     = $existingVerif?->verification_code ?? "SPM-DOC-{$document->id}";
        $documentNumber = $existingVerif?->document_number ?? ('SPM/CDC/' . now()->format('Ymd') . '/' . ($student->nim ?: $document->id));
        $resolvedTitle  = $existingVerif?->signatory_title ?: $signatoryTitle;
        $resolvedName   = $existingVerif?->signatory_name ?: $signatoryName;
        $resolvedNip    = $existingVerif?->signatory_nip ?? $signatoryNip;
        $verifyUrl      = url("/verify-letter/{$verifyCode}");

        // QR SVG Base64 — tidak butuh ext-gd
        $qrCode = QrCodeService::svgBase64($verifyUrl, 95);

        $pdf = Pdf::loadView('pdf.surat_pengantar', [
            'student'        => $student,
            'document'       => $document,
            'companyName'    => $companyName,
            'groupMembers'   => $groupMembers,
            'documentNumber' => $documentNumber,
            'signatoryTitle' => $resolvedTitle,
            'verifyCode'     => $verifyCode,
            'verifyUrl'      => $verifyUrl,
            'qrCode'         => $qrCode,
            'issuedAt'       => ($existingVerif?->issued_at ?? $document->cdc_verified_at ?? now())->translatedFormat('d F Y'),
            'issuedBy'       => $resolvedName,
            'kota'           => config('app.kota_kampus', 'Lhokseumawe'),
            'nipCoordinator' => $resolvedNip,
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
                    'signatory_name'  => $resolvedName,
                    'signatory_nip'   => $resolvedNip,
                    'signatory_title' => $resolvedTitle,
                    'issued_at'       => $document->cdc_verified_at ?? now(),
                    'metadata'        => [
                        'document_id'    => $document->id,
                        'application_id' => $document->application_id,
                    ],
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

        if ($user->isKaprodi() && filled($user->prodi)) {
            $members = $group?->activeUsers ?? collect();
            $matches = $members->contains(fn ($m) => User::matchesProdi($m->prodi, $user->prodi))
                || User::matchesProdi($group?->leader?->prodi, $user->prodi);
            if (!$matches) {
                abort(403, 'Anda hanya dapat mencetak surat tugas DPL untuk Program Studi Anda.');
            }
        }

        $deterministicCode = "ST-DPL-APP-{$application->id}";
        $existingVerif = DocumentVerification::where('document_type', 'surat_tugas_dpl')
            ->where(function ($q) use ($deterministicCode, $application) {
                $q->where('verification_code', $deterministicCode)
                    ->orWhere('metadata->application_id', $application->id);
            })
            ->latest('id')
            ->first();

        [$signatoryName, $signatoryNip, $signatoryTitle] = $this->resolveInstitutionalSignatory(
            $user,
            ['koordinator'],
            'Koordinator Program Magang',
            'Koordinator Program Magang'
        );

        $verifyCode     = $existingVerif?->verification_code ?? $deterministicCode;
        $documentNumber = $existingVerif?->document_number ?? ('ST-DPL/' . now()->format('Ymd') . "/{$application->id}");
        $resolvedName   = $existingVerif?->signatory_name ?: $signatoryName;
        $resolvedNip    = $existingVerif?->signatory_nip ?? $signatoryNip;
        $resolvedTitle  = $existingVerif?->signatory_title ?: $signatoryTitle;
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
            'issuedBy'       => $resolvedName,
            'kota'           => config('app.kota_kampus', 'Lhokseumawe'),
            'nipCoordinator' => $resolvedNip,
        ])->setPaper('a4', 'portrait');

        $filename = 'surat-tugas-dpl-' . Str::slug($dpl?->name ?? 'dpl') . '-' . now()->format('Ymd') . '.pdf';

        if (!$existingVerif) {
            DocumentVerification::firstOrCreate(
                ['verification_code' => $verifyCode],
                [
                    'document_type'   => 'surat_tugas_dpl',
                    'document_title'  => 'Surat Tugas Dosen Pembimbing Lapangan',
                    'document_number' => $documentNumber,
                    'user_id'         => $dpl->id,
                    'student_name'    => $group?->leader?->name ?? ($group?->name ?? 'Kelompok Magang'),
                    'student_nim'     => $group?->leader?->nim ?? '-',
                    'student_prodi'   => $group?->leader?->prodi ?? $dpl->prodi ?? 'D4 Teknik Informatika',
                    'company_name'    => $company?->name ?? 'Mitra Industri',
                    'signatory_name'  => $resolvedName,
                    'signatory_nip'   => $resolvedNip,
                    'signatory_title' => $resolvedTitle,
                    'issued_at'       => now(),
                    'metadata'        => [
                        'application_id' => $application->id,
                        'dpl_id'         => $dpl->id,
                    ],
                ]
            );
        }

        return response($pdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Resolusi pejabat pengesah institusi yang sah (mencegah mahasiswa/DPL tercatat sebagai penandatangan surat).
     *
     * @param  array<int, string>  $preferredRoles
     * @return array{0: string, 1: string|null, 2: string}
     */
    private function resolveInstitutionalSignatory(
        User $currentUser,
        array $preferredRoles,
        string $fallbackName,
        string $fallbackTitle
    ): array {
        if (in_array($currentUser->role, $preferredRoles, true)) {
            $title = $currentUser->jabatan
                ?: ($currentUser->isCdc() ? 'Staff CDC Kampus' : $fallbackTitle);

            return [$currentUser->name, $currentUser->nip ?? null, $title];
        }

        foreach ($preferredRoles as $role) {
            $official = User::where('role', $role)
                ->where('is_active', true)
                ->orderBy('id')
                ->first();
            if ($official) {
                $title = $official->jabatan
                    ?: ($official->isCdc() ? 'Staff CDC Kampus' : $fallbackTitle);

                return [$official->name, $official->nip ?? null, $title];
            }
        }

        return [$fallbackName, null, $fallbackTitle];
    }
}
