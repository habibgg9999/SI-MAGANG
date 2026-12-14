<?php

namespace App\Console\Commands;

use App\Models\CompanyRequest;
use App\Models\DocumentVerification;
use App\Models\EmergencyComplaint;
use App\Models\InitialStudentDocument;
use App\Models\InternshipApplication;
use App\Models\InternshipReport;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FillDummyDocuments extends Command
{
    protected $signature = 'simagang:fill-dummy-documents
        {--dry-run : Tampilkan rencana perbaikan tanpa mengubah file atau database}
        {--preserve-partial-drafts : Jangan mengisi kolom NULL pada draf yang sudah memiliki unggahan asli mahasiswa}';

    protected $description = 'Buat file PDF dummy valid dan sinkronkan dokumen pengajuan demo yang masih kosong/inkonsisten secara non-destruktif.';

    /**
     * Definisi file PDF dummy valid pada disk local (storage/app/private).
     *
     * @var array<string, array{path: string, title: string, subtitle: string, body: string}>
     */
    private const DUMMY_FILES = [
        'proposal' => [
            'path'     => 'documents/dummy/proposal_dummy.pdf',
            'title'    => 'PROPOSAL MAGANG INDUSTRI',
            'subtitle' => 'Program Studi Teknik Informatika — Politeknik Negeri Lhokseumawe',
            'body'     => 'Dokumen ini merupakan contoh resmi Proposal Pengajuan Magang Industri yang digunakan untuk keperluan peninjauan berkas oleh Koordinator Magang, Admin Tata Usaha (TU), dan Career Development Center (CDC) pada sistem SI-MAGANG. Proposal mencakup latar belakang, tujuan pelaksanaan magang, rencana kegiatan mingguan, serta kompetensi teknis tim mahasiswa.',
        ],
        'cv' => [
            'path'     => 'documents/dummy/cv_dummy.pdf',
            'title'    => 'CURRICULUM VITAE (CV) MAHASISWA',
            'subtitle' => 'Daftar Riwayat Hidup Peserta Program Magang Industri',
            'body'     => 'Dokumen contoh Curriculum Vitae (CV) mahasiswa peserta program magang industri SI-MAGANG. Mencakup ringkasan profil akademik, keahlian teknis (Laravel, PHP, SQL, UI/UX, Pengembangan Web & Mobile), pengalaman proyek kampus, serta kontak aktif mahasiswa.',
        ],
        'krs' => [
            'path'     => 'documents/dummy/krs_dummy.pdf',
            'title'    => 'KARTU RENCANA STUDI (KRS) AKTIF',
            'subtitle' => 'Bukti Registrasi Akademik Semester Berjalan (Minimal Semester 5)',
            'body'     => 'Dokumen contoh Kartu Rencana Studi (KRS) semester berjalan yang menunjukkan mahasiswa berstatus aktif dan telah memenuhi persyaratan minimal Semester 5 untuk mengikuti program Magang Industri SI-MAGANG.',
        ],
        'ukt' => [
            'path'     => 'documents/dummy/ukt_dummy.pdf',
            'title'    => 'BUKTI PEMBAYARAN UKT SEMESTER AKTIF',
            'subtitle' => 'Tanda Terima Lunas Uang Kuliah Tunggal (UKT)',
            'body'     => 'Dokumen contoh bukti pelunasan Uang Kuliah Tunggal (UKT) semester berjalan sebagai kelengkapan administrasi pengajuan program magang mahasiswa pada sistem SI-MAGANG.',
        ],
        'tu_letter' => [
            'path'     => 'tu-letters/dummy/surat_pengantar_tu_dummy.pdf',
            'title'    => 'SURAT PENGANTAR TATA USAHA KE CDC',
            'subtitle' => 'Tata Usaha Jurusan Teknologi Informasi dan Komputer — PNL',
            'body'     => 'Berdasarkan hasil verifikasi berkas oleh Koordinator Program Magang, Admin Tata Usaha (TU) meneruskan berkas dan proposal magang kelompok mahasiswa ini kepada Career Development Center (CDC) untuk penerbitan Surat Permohonan Magang ke instansi mitra tujuan.',
        ],
        'cdc_letter' => [
            'path'     => 'letters/dummy/surat_permohonan_cdc_dummy.pdf',
            'title'    => 'SURAT PERMOHONAN & PENGANTAR MAGANG (CDC)',
            'subtitle' => 'Career Development Center (CDC) — Politeknik Negeri Lhokseumawe',
            'body'     => 'Surat resmi permohonan penempatan Praktik Kerja Lapangan / Magang Industri yang diterbitkan oleh Career Development Center (CDC) Politeknik Negeri Lhokseumawe kepada pimpinan instansi mitra tujuan.',
        ],
        'loa' => [
            'path'     => 'loa/dummy/loa_mitra_dummy.pdf',
            'title'    => 'LETTER OF ACCEPTANCE (LoA) INSTANSI MITRA',
            'subtitle' => 'Surat Keterangan Penerimaan Magang Industri',
            'body'     => 'Dengan ini pimpinan instansi mitra menyatakan menerima kelompok mahasiswa Politeknik Negeri Lhokseumawe untuk melaksanakan kegiatan Magang Industri sesuai jadwal dan ketentuan pembimbingan lapangan yang berlaku.',
        ],
        'report' => [
            'path'     => 'reports/dummy/laporan_akhir_dummy.pdf',
            'title'    => 'LAPORAN AKHIR MAGANG INDUSTRI',
            'subtitle' => 'Naskah Pertanggungjawaban Pelaksanaan Magang & Sidang Akhir',
            'body'     => 'Dokumen contoh naskah Laporan Akhir Magang Industri yang merangkum hasil implementasi sistem, logbook harian, evaluasi pembimbing lapangan, dan kesimpulan akhir pelaksanaan magang.',
        ],
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $this->info($dryRun
            ? '[DRY-RUN] Memeriksa file dummy dan sinkronisasi dokumen SI-MAGANG...'
            : 'Menyiapkan file PDF dummy valid & menyinkronkan dokumen SI-MAGANG...');

        $generatedPdfs = $this->ensureDummyPdfsExist($dryRun);
        $createdDocs = $this->ensureMemberDocumentRecordsExist($dryRun);
        $patchedDocs = $this->fillMissingInitialDocumentFiles($dryRun);
        $syncedApps = $this->syncAcceptedApplications($dryRun);
        $patchedReports = $this->fillMissingReportFiles($dryRun);
        $removedOrphans = $this->cleanZeroByteOrphans($dryRun);

        $this->table(
            ['Komponen', 'Jumlah'],
            [
                ['File PDF dummy dibuat/diperbaiki', $generatedPdfs],
                ['Record dokumen mahasiswa baru dibuat', $createdDocs],
                ['Record initial_student_documents dilengkapi', $patchedDocs],
                ['Pengajuan diterima/selesai disinkronkan (TU/CDC/LoA)', $syncedApps],
                ['Record internship_reports dilengkapi', $patchedReports],
                ['File yatim 0-byte dibersihkan', $removedOrphans],
            ]
        );

        $this->info($dryRun ? 'Dry-run selesai (tidak ada perubahan disimpan).' : 'Sinkronisasi file dummy selesai tanpa merusak data pengguna lokal.');

        return self::SUCCESS;
    }

    private function ensureDummyPdfsExist(bool $dryRun): int
    {
        $count = 0;

        foreach (self::DUMMY_FILES as $key => $spec) {
            if ($this->isPhysicalFileValid($spec['path'])) {
                continue;
            }

            $count++;
            if ($dryRun) {
                continue;
            }

            $html = $this->buildDummyPdfHtml(
                $spec['title'],
                $spec['subtitle'],
                $spec['body'],
                strtoupper($key)
            );

            $binary = Pdf::loadHTML($html)->setPaper('a4', 'portrait')->output();
            Storage::disk('local')->put($spec['path'], $binary);
        }

        return $count;
    }

    private function ensureMemberDocumentRecordsExist(bool $dryRun): int
    {
        $created = 0;

        $students = User::where('role', 'mahasiswa')
            ->where(function ($q) {
                $q->whereHas('activeGroups')
                    ->orWhereHas('initialDocument');
            })
            ->with('initialDocument')
            ->get();

        foreach ($students as $student) {
            if ($student->initialDocument) {
                continue;
            }

            $created++;
            if ($dryRun) {
                continue;
            }

            InitialStudentDocument::create([
                'user_id'        => $student->id,
                'krs_file'       => self::DUMMY_FILES['krs']['path'],
                'cv_file'        => self::DUMMY_FILES['cv']['path'],
                'ukt_proof_file' => self::DUMMY_FILES['ukt']['path'],
                'proposal_file'  => self::DUMMY_FILES['proposal']['path'],
                'status'         => InitialStudentDocument::STATUS_DRAFT,
            ]);
        }

        return $created;
    }

    private function fillMissingInitialDocumentFiles(bool $dryRun): int
    {
        $patched = 0;

        $fieldMap = [
            'krs_file'       => self::DUMMY_FILES['krs']['path'],
            'cv_file'        => self::DUMMY_FILES['cv']['path'],
            'ukt_proof_file' => self::DUMMY_FILES['ukt']['path'],
            'proposal_file'  => self::DUMMY_FILES['proposal']['path'],
        ];

        $documents = InitialStudentDocument::all();

        $preservePartialDrafts = (bool) $this->option('preserve-partial-drafts');

        foreach ($documents as $doc) {
            $dirty = false;

            // Bila --preserve-partial-drafts aktif, lewati pengisian kolom NULL pada draf asli mahasiswa
            $hasRealUserUploads = false;
            if ($preservePartialDrafts && $doc->status === InitialStudentDocument::STATUS_DRAFT) {
                foreach ($fieldMap as $col => $dummyPath) {
                    $val = $doc->$col;
                    if (
                        is_string($val)
                        && $val !== ''
                        && !\App\Services\FileResponseService::isProtectedSharedAsset($val)
                        && $this->isPhysicalFileValid($val)
                    ) {
                        $hasRealUserUploads = true;
                        break;
                    }
                }
            }

            foreach ($fieldMap as $column => $dummyPath) {
                if ($hasRealUserUploads && empty($doc->$column)) {
                    continue;
                }
                if (!$this->isPhysicalFileValid($doc->$column)) {
                    $doc->$column = $dummyPath;
                    $dirty = true;
                }
            }

            // Jika sudah disetujui CDC atau surat TU pernah terbit, pastikan file fisik surat valid
            if ($doc->status === InitialStudentDocument::STATUS_APPROVED_CDC) {
                if (!$this->isPhysicalFileValid($doc->tu_letter_path)) {
                    $doc->tu_letter_path = self::DUMMY_FILES['tu_letter']['path'];
                    $doc->tu_letter_issued_at = $doc->tu_letter_issued_at ?? $doc->updated_at ?? now();
                    $dirty = true;
                }
                if (!$this->isPhysicalFileValid($doc->introduction_letter_path)) {
                    $doc->introduction_letter_path = self::DUMMY_FILES['cdc_letter']['path'];
                    $doc->cdc_verified_at = $doc->cdc_verified_at ?? $doc->updated_at ?? now();
                    $dirty = true;
                }
            } elseif ($doc->tu_letter_issued_at !== null && !$this->isPhysicalFileValid($doc->tu_letter_path)) {
                $doc->tu_letter_path = self::DUMMY_FILES['tu_letter']['path'];
                $dirty = true;
            }

            if ($dirty) {
                $patched++;
                if (!$dryRun) {
                    $doc->save();
                }
            }
        }

        return $patched;
    }

    private function syncAcceptedApplications(bool $dryRun): int
    {
        $synced = 0;

        $apps = InternshipApplication::whereIn('status', ['diterima', 'selesai'])
            ->with(['group.leader', 'company'])
            ->get();

        foreach ($apps as $app) {
            $appChanged = false;

            if (!$this->isPhysicalFileValid($app->loa_file)) {
                $app->loa_file = self::DUMMY_FILES['loa']['path'];
                $app->loa_uploaded_at = $app->loa_uploaded_at ?? $app->responded_at ?? $app->applied_at ?? now();
                $appChanged = true;
            }

            $leader = $app->group?->leader;
            $docChanged = false;

            if ($leader) {
                $doc = InitialStudentDocument::where('user_id', $leader->id)->latest('id')->first();

                if (!$doc && !$dryRun) {
                    $doc = InitialStudentDocument::create([
                        'user_id'        => $leader->id,
                        'application_id' => $app->id,
                        'krs_file'       => self::DUMMY_FILES['krs']['path'],
                        'cv_file'        => self::DUMMY_FILES['cv']['path'],
                        'ukt_proof_file' => self::DUMMY_FILES['ukt']['path'],
                        'proposal_file'  => self::DUMMY_FILES['proposal']['path'],
                        'status'         => InitialStudentDocument::STATUS_APPROVED_CDC,
                    ]);
                    $docChanged = true;
                }

                if ($doc) {
                    if ($doc->application_id === null) {
                        $doc->application_id = $app->id;
                        $docChanged = true;
                    }
                    if ($doc->status !== InitialStudentDocument::STATUS_APPROVED_CDC) {
                        $doc->status = InitialStudentDocument::STATUS_APPROVED_CDC;
                        $doc->rejection_note = null;
                        $docChanged = true;
                    }
                    if (!$this->isPhysicalFileValid($doc->tu_letter_path)) {
                        $doc->tu_letter_path = self::DUMMY_FILES['tu_letter']['path'];
                        $docChanged = true;
                    }
                    if ($doc->tu_letter_issued_at === null) {
                        $doc->tu_letter_issued_at = $app->applied_at ?? now();
                        $docChanged = true;
                    }
                    if (!$this->isPhysicalFileValid($doc->introduction_letter_path)) {
                        $doc->introduction_letter_path = self::DUMMY_FILES['cdc_letter']['path'];
                        $docChanged = true;
                    }
                    if ($doc->cdc_verified_at === null) {
                        $doc->cdc_verified_at = $app->responded_at ?? $app->applied_at ?? now();
                        $docChanged = true;
                    }

                    if ($docChanged && !$dryRun) {
                        $doc->save();

                        $hasVerification = DocumentVerification::where('document_type', 'surat_pengantar')
                            ->where('user_id', $leader->id)
                            ->exists();

                        if (!$hasVerification) {
                            DocumentVerification::create([
                                'verification_code' => Str::upper(Str::random(12)),
                                'document_type'     => 'surat_pengantar',
                                'document_title'    => 'Surat Permohonan & Pengantar Magang (CDC)',
                                'document_number'   => 'SP/' . now()->format('Y') . '/' . str_pad((string) $doc->id, 4, '0', STR_PAD_LEFT),
                                'user_id'           => $leader->id,
                                'student_name'      => $leader->name,
                                'student_nim'       => $leader->nim,
                                'student_prodi'     => $leader->prodi ?? 'Teknik Informatika',
                                'company_name'      => $app->company?->name ?? 'Instansi Mitra',
                                'signatory_name'    => 'Tim Career Development Center (CDC)',
                                'signatory_title'   => 'Kepala Career Development Center (CDC)',
                                'issued_at'         => $doc->cdc_verified_at ?? now(),
                            ]);
                        }
                    }
                }
            }

            if ($appChanged || $docChanged) {
                $synced++;
                if ($appChanged && !$dryRun) {
                    $app->save();
                }
            }
        }

        return $synced;
    }

    private function fillMissingReportFiles(bool $dryRun): int
    {
        $patched = 0;

        foreach (InternshipReport::all() as $report) {
            if (!$this->isPhysicalFileValid($report->report_file)) {
                $patched++;
                if (!$dryRun) {
                    $report->report_file = self::DUMMY_FILES['report']['path'];
                    $report->save();
                }
            }
        }

        return $patched;
    }

    private function cleanZeroByteOrphans(bool $dryRun): int
    {
        $referenced = collect()
            ->merge(InitialStudentDocument::pluck('krs_file'))
            ->merge(InitialStudentDocument::pluck('cv_file'))
            ->merge(InitialStudentDocument::pluck('ukt_proof_file'))
            ->merge(InitialStudentDocument::pluck('proposal_file'))
            ->merge(InitialStudentDocument::pluck('tu_letter_path'))
            ->merge(InitialStudentDocument::pluck('introduction_letter_path'))
            ->merge(InternshipApplication::pluck('loa_file'))
            ->merge(InternshipReport::pluck('report_file'))
            ->merge(CompanyRequest::pluck('offer_letter_file'))
            ->merge(EmergencyComplaint::pluck('attachment_file'))
            ->filter()
            ->map(fn ($p) => ltrim(str_replace('\\', '/', trim((string) $p)), '/'))
            ->unique()
            ->flip();

        $removed = 0;
        $directories = ['documents', 'loa', 'reports', 'tu-letters', 'letters'];

        foreach ($directories as $dir) {
            if (!Storage::disk('local')->exists($dir)) {
                continue;
            }

            foreach (Storage::disk('local')->allFiles($dir) as $relPath) {
                $normalized = ltrim(str_replace('\\', '/', $relPath), '/');
                if ($referenced->has($normalized)) {
                    continue;
                }

                $absPath = Storage::disk('local')->path($normalized);
                if (is_file($absPath) && filesize($absPath) === 0) {
                    $removed++;
                    if (!$dryRun) {
                        Storage::disk('local')->delete($normalized);
                    }
                }
            }
        }

        return $removed;
    }

    private function isPhysicalFileValid(?string $path): bool
    {
        if (!$path || trim($path) === '') {
            return false;
        }

        $cleanPath = ltrim(str_replace('\\', '/', trim($path)), '/');
        if (str_contains($cleanPath, '..')) {
            return false;
        }

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($cleanPath)) {
                $abs = Storage::disk($disk)->path($cleanPath);
                if (is_file($abs) && filesize($abs) > 0) {
                    return true;
                }
            }
        }

        $fallback = storage_path('app/' . $cleanPath);

        return is_file($fallback) && filesize($fallback) > 0;
    }

    private function buildDummyPdfHtml(string $title, string $subtitle, string $body, string $code): string
    {
        $institution = e((string) config('app.institution_name', 'Politeknik Negeri Lhokseumawe'));
        $department  = e((string) config('app.institution_department', 'Jurusan Teknologi Informasi dan Komputer'));
        $address     = e((string) config('app.institution_address', 'Jl. Banda Aceh - Medan Km. 280, Buketrata, Lhokseumawe'));
        $date        = now()->translatedFormat('d F Y');
        $safeTitle   = e($title);
        $safeSub     = e($subtitle);
        $safeBody    = e($body);
        $safeCode    = e($code);

        return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>{$safeTitle}</title>
<style>
  @page { margin: 22mm 20mm; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10.5pt; color: #0f172a; line-height: 1.6; }
  .kop { border-bottom: 3px double #1e293b; padding-bottom: 10px; margin-bottom: 18px; text-align: center; }
  .kop .inst { font-size: 13pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.4px; }
  .kop .dept { font-size: 10.5pt; font-weight: bold; color: #312e81; margin-top: 2px; }
  .kop .addr { font-size: 8.5pt; color: #475569; margin-top: 3px; }
  .badge { display: inline-block; background: #eef2ff; color: #3730a3; border: 1px solid #c7d2fe; padding: 4px 10px; font-size: 8.5pt; font-weight: bold; border-radius: 4px; margin-bottom: 12px; }
  .title { font-size: 14pt; font-weight: bold; color: #0f172a; margin: 0 0 4px 0; }
  .sub { font-size: 10pt; color: #475569; margin: 0 0 18px 0; }
  .box { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 14px 16px; margin-bottom: 18px; }
  table.meta { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 9.5pt; }
  table.meta td { padding: 6px 8px; border: 1px solid #e2e8f0; }
  table.meta td.lbl { width: 32%; background: #f1f5f9; font-weight: bold; color: #334155; }
  .footer { margin-top: 32px; border-top: 1px solid #e2e8f0; padding-top: 10px; font-size: 8.5pt; color: #64748b; }
</style>
</head>
<body>
  <div class="kop">
    <div class="inst">{$institution}</div>
    <div class="dept">{$department}</div>
    <div class="addr">{$address}</div>
  </div>

  <div class="badge">DOKUMEN CONTOH / DUMMY RESMI SI-MAGANG ({$safeCode})</div>
  <h1 class="title">{$safeTitle}</h1>
  <p class="sub">{$safeSub}</p>

  <div class="box">
    <p style="margin: 0;">{$safeBody}</p>
  </div>

  <table class="meta">
    <tr><td class="lbl">Sistem</td><td>SI-MAGANG — Academic Internship OS</td></tr>
    <tr><td class="lbl">Kategori Dokumen</td><td>{$safeTitle}</td></tr>
    <tr><td class="lbl">Status Berkas</td><td>Valid &amp; Siap Ditinjau (Pratinjau Inline PDF)</td></tr>
    <tr><td class="lbl">Tanggal Dibuat</td><td>{$date}</td></tr>
  </table>

  <div class="footer">
    Dokumen ini dibuat otomatis oleh perintah <strong>simagang:fill-dummy-documents</strong> untuk keperluan verifikasi dan simulasi alur magang SI-MAGANG tanpa mengubah berkas unggahan asli pengguna.
  </div>
</body>
</html>
HTML;
    }
}
