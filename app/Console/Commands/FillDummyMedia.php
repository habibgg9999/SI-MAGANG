<?php

namespace App\Console\Commands;

use App\Models\CompanyRequest;
use App\Models\DailyLogbook;
use App\Models\DocumentVerification;
use App\Models\DplConsultation;
use App\Models\EmergencyComplaint;
use App\Models\InternshipApplication;
use App\Models\InternshipEvaluation;
use App\Models\InternshipReport;
use App\Models\User;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FillDummyMedia extends Command
{
    protected $signature = 'simagang:fill-dummy-media {--dry-run : Tampilkan rencana pengisian media dummy tanpa mengubah file atau database}';

    protected $description = 'Buat avatar, foto bukti logbook, lampiran pengaduan, dan dokumen dummy valid lintas seluruh 7 role secara idempoten dan non-destruktif.';

    /**
     * Konfigurasi avatar dummy per role (disimpan pada disk public).
     *
     * @var array<string, array{path: string, code: string, label: string, top: array{int,int,int}, bottom: array{int,int,int}, accent: array{int,int,int}}>
     */
    private const ROLE_AVATARS = [
        'mahasiswa' => [
            'path'   => 'avatars/dummy/avatar_mahasiswa.png',
            'code'   => 'MHS',
            'label'  => 'Mahasiswa',
            'top'    => [79, 70, 229],
            'bottom' => [49, 46, 129],
            'accent' => [165, 180, 252],
        ],
        'koordinator' => [
            'path'   => 'avatars/dummy/avatar_koordinator.png',
            'code'   => 'KRD',
            'label'  => 'Koordinator',
            'top'    => [217, 119, 6],
            'bottom' => [120, 53, 15],
            'accent' => [253, 230, 138],
        ],
        'tu' => [
            'path'   => 'avatars/dummy/avatar_tu.png',
            'code'   => 'TU',
            'label'  => 'Admin TU',
            'top'    => [2, 132, 199],
            'bottom' => [12, 74, 110],
            'accent' => [186, 230, 253],
        ],
        'cdc' => [
            'path'   => 'avatars/dummy/avatar_cdc.png',
            'code'   => 'CDC',
            'label'  => 'Admin CDC',
            'top'    => [13, 148, 136],
            'bottom' => [19, 78, 74],
            'accent' => [153, 246, 228],
        ],
        'dpl' => [
            'path'   => 'avatars/dummy/avatar_dpl.png',
            'code'   => 'DPL',
            'label'  => 'Dosen DPL',
            'top'    => [124, 58, 237],
            'bottom' => [76, 29, 149],
            'accent' => [221, 214, 254],
        ],
        'mentor_mitra' => [
            'path'   => 'avatars/dummy/avatar_mentor_mitra.png',
            'code'   => 'MTR',
            'label'  => 'Mentor',
            'top'    => [234, 88, 12],
            'bottom' => [124, 45, 18],
            'accent' => [254, 215, 170],
        ],
        'kaprodi' => [
            'path'   => 'avatars/dummy/avatar_kaprodi.png',
            'code'   => 'KPR',
            'label'  => 'Kaprodi',
            'top'    => [5, 150, 105],
            'bottom' => [6, 78, 59],
            'accent' => [167, 243, 208],
        ],
    ];

    /**
     * Foto bukti logbook dummy (disimpan pada disk public).
     *
     * @var array<string, array{path: string, variant: string, title: string, subtitle: string}>
     */
    private const LOGBOOK_PHOTOS = [
        'coding_session' => [
            'path'     => 'logbooks/dummy/coding_session.jpg',
            'variant'  => 'coding',
            'title'    => 'IMPLEMENTASI MODUL BACKEND & REST API',
            'subtitle' => 'Pengembangan endpoint Laravel, migrasi basis data, dan pengujian otomatis',
        ],
        'standup_meeting' => [
            'path'     => 'logbooks/dummy/standup_meeting.jpg',
            'variant'  => 'standup',
            'title'    => 'DAILY STANDUP & KOORDINASI SPRINT TIM',
            'subtitle' => 'Review progres mingguan bersama Mentor Industri & pemetaan backlog proyek',
        ],
        'ui_testing' => [
            'path'     => 'logbooks/dummy/ui_testing.jpg',
            'variant'  => 'testing',
            'title'    => 'PENGUJIAN ANTARMUKA & VERIFIKASI QA',
            'subtitle' => 'Validasi responsivitas layar, aksesibilitas formulir, dan alur pengguna akhir',
        ],
    ];

    private const EMERGENCY_IMAGE_PATH = 'emergencies/dummy/bukti_pengaduan_dummy.jpg';
    private const OFFER_LETTER_PDF_PATH = 'company-requests/dummy/surat_penawaran_dummy.pdf';
    private const DPL_LETTER_PDF_PATH = 'dpl-letters/dummy/surat_tugas_dpl_dummy.pdf';
    private const REPORT_PDF_PATH = 'reports/dummy/laporan_akhir_dummy.pdf';
    private const CONSULTATION_ATTACHMENT_PDF_PATH = 'consultations/dummy/draf_bimbingan_bab_dummy.pdf';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $this->info($dryRun
            ? '[DRY-RUN] Memeriksa aset gambar & data media dummy lintas 7 role SI-MAGANG...'
            : 'Menyiapkan media gambar dummy & menyinkronkan data demo lintas 7 role SI-MAGANG...');

        // Pastikan seluruh PDF dummy dokumen dasar juga tersedia
        if (!$dryRun) {
            $this->callSilently('simagang:fill-dummy-documents');
        }

        $generatedAvatars = $this->ensureRoleAvatarsExist($dryRun);
        $assignedAvatars = $this->backfillUserAvatars($dryRun);
        $generatedLogbookPhotos = $this->ensureLogbookPhotosExist($dryRun);
        $generatedEmergencyImg = $this->ensureEmergencyAttachmentImageExists($dryRun);
        $generatedExtraPdfs = $this->ensureExtraDummyPdfsExist($dryRun);
        $syncedDplApps = $this->ensureDplAssignmentsAndLetters($dryRun);
        $seededLogbooks = $this->ensureDemoLogbooks($dryRun);
        $seededConsultations = $this->ensureDemoConsultations($dryRun);
        $seededReports = $this->ensureDemoReports($dryRun);
        $seededEvaluations = $this->ensureDemoEvaluations($dryRun);
        $seededEmergencies = $this->ensureDemoEmergencyComplaint($dryRun);
        $patchedCompanyReqs = $this->fillMissingCompanyRequestLetters($dryRun);

        $this->table(
            ['Komponen Media & Data Demo', 'Jumlah'],
            [
                ['File avatar dummy dibuat/diperbaiki (PNG)', $generatedAvatars],
                ['Akun pengguna dilengkapi avatar', $assignedAvatars],
                ['Foto bukti logbook dummy dibuat/diperbaiki (JPG)', $generatedLogbookPhotos],
                ['Gambar bukti pengaduan dummy dibuat/diperbaiki (JPG)', $generatedEmergencyImg],
                ['PDF tambahan (Surat Tugas DPL & Penawaran) dibuat', $generatedExtraPdfs],
                ['Pengajuan DPL & Surat Tugas disinkronkan', $syncedDplApps],
                ['Entri logbook harian dilengkapi/dibuat', $seededLogbooks],
                ['Sesi bimbingan DPL & Kartu Kendali dibuat/dilengkapi', $seededConsultations],
                ['Laporan akhir demo dibuat/dilengkapi', $seededReports],
                ['Evaluasi nilai akhir demo dibuat', $seededEvaluations],
                ['Pengaduan darurat berlampiran gambar dibuat/dilengkapi', $seededEmergencies],
                ['Usulan instansi dilengkapi PDF surat penawaran', $patchedCompanyReqs],
            ]
        );

        $this->info($dryRun
            ? 'Dry-run selesai (tidak ada perubahan disimpan).'
            : 'Sinkronisasi media & data dummy lintas 7 role selesai secara non-destruktif.');

        return self::SUCCESS;
    }

    private function ensureRoleAvatarsExist(bool $dryRun): int
    {
        $count = 0;

        foreach (self::ROLE_AVATARS as $spec) {
            if ($this->isFileValidOnDisk('public', $spec['path'])) {
                continue;
            }

            $count++;
            if ($dryRun) {
                continue;
            }

            $bytes = $this->renderAvatarPng($spec['code'], $spec['top'], $spec['bottom'], $spec['accent']);
            Storage::disk('public')->put($spec['path'], $bytes);
        }

        return $count;
    }

    private function backfillUserAvatars(bool $dryRun): int
    {
        $count = 0;

        User::query()->orderBy('id')->chunkById(100, function ($users) use ($dryRun, &$count): void {
            foreach ($users as $user) {
                if ($this->isFileValidOnDisk('public', $user->avatar)) {
                    continue;
                }

                $roleKey = array_key_exists($user->role, self::ROLE_AVATARS) ? $user->role : 'mahasiswa';
                $targetPath = self::ROLE_AVATARS[$roleKey]['path'];

                $count++;
                if (!$dryRun) {
                    $user->avatar = $targetPath;
                    $user->save();
                }
            }
        });

        return $count;
    }

    private function ensureLogbookPhotosExist(bool $dryRun): int
    {
        $count = 0;

        foreach (self::LOGBOOK_PHOTOS as $spec) {
            if ($this->isFileValidOnDisk('public', $spec['path'])) {
                continue;
            }

            $count++;
            if ($dryRun) {
                continue;
            }

            $bytes = $this->renderLogbookCardJpg($spec['variant'], $spec['title'], $spec['subtitle']);
            Storage::disk('public')->put($spec['path'], $bytes);
        }

        return $count;
    }

    private function ensureEmergencyAttachmentImageExists(bool $dryRun): int
    {
        if ($this->isFileValidOnDisk('local', self::EMERGENCY_IMAGE_PATH)) {
            return 0;
        }

        if (!$dryRun) {
            $bytes = $this->renderEmergencyEvidenceJpg();
            Storage::disk('local')->put(self::EMERGENCY_IMAGE_PATH, $bytes);
        }

        return 1;
    }

    private function ensureExtraDummyPdfsExist(bool $dryRun): int
    {
        $specs = [
            [
                'path'     => self::OFFER_LETTER_PDF_PATH,
                'code'     => 'PENAWARAN-MITRA',
                'title'    => 'SURAT PENAWARAN / MoU INSTANSI MITRA',
                'subtitle' => 'Dokumen Usulan Kerja Sama Penempatan Magang Industri',
                'body'     => 'Surat resmi pernyataan kesediaan dan penawaran kuota penempatan magang industri yang dilampirkan mahasiswa sebagai syarat verifikasi usulan instansi mitra baru oleh Koordinator Magang SI-MAGANG.',
            ],
            [
                'path'     => self::DPL_LETTER_PDF_PATH,
                'code'     => 'SURAT-TUGAS-DPL',
                'title'    => 'SURAT TUGAS DOSEN PEMBIMBING LAPANGAN (DPL)',
                'subtitle' => 'Penugasan Resmi Pembimbingan & Evaluasi Magang Industri — PNL',
                'body'     => 'Koordinator Program Magang Jurusan Teknologi Informasi dan Komputer menugaskan Dosen Pembimbing Lapangan (DPL) untuk membimbing, memantau logbook harian, mereview laporan akhir, serta melaksanakan evaluasi sidang magang kelompok mahasiswa bersangkutan.',
            ],
            [
                'path'     => self::REPORT_PDF_PATH,
                'code'     => 'LAPORAN-AKHIR',
                'title'    => 'LAPORAN AKHIR MAGANG INDUSTRI',
                'subtitle' => 'Naskah Pertanggungjawaban Pelaksanaan Magang & Sidang Akhir',
                'body'     => 'Dokumen contoh naskah Laporan Akhir Magang Industri yang merangkum hasil implementasi proyek lapangan, rekap logbook harian, evaluasi mentor industri, dan simpulan akhir pelaksanaan magang.',
            ],
            [
                'path'     => self::CONSULTATION_ATTACHMENT_PDF_PATH,
                'code'     => 'LAMPIRAN-BIMBINGAN',
                'title'    => 'DRAF BAB LAPORAN & PROGRES BIMBINGAN MAGANG',
                'subtitle' => 'Lampiran Konsultasi Berkala Mahasiswa kepada Dosen Pembimbing Lapangan',
                'body'     => 'Dokumen draf pembahasan bab laporan magang industri beserta diagram arsitektur modul individu yang dilampirkan mahasiswa pada sesi konsultasi berkala kepada Dosen Pembimbing Lapangan (DPL).',
            ],
        ];

        $count = 0;
        foreach ($specs as $spec) {
            if ($this->isFileValidOnDisk('local', $spec['path'])) {
                continue;
            }

            $count++;
            if ($dryRun) {
                continue;
            }

            $html = $this->buildDummyPdfHtml($spec['title'], $spec['subtitle'], $spec['body'], $spec['code']);
            $pdf = Pdf::loadHTML($html)->setPaper('a4', 'portrait');
            Storage::disk('local')->put($spec['path'], $pdf->output());
        }

        return $count;
    }

    private function ensureDplAssignmentsAndLetters(bool $dryRun): int
    {
        $count = 0;

        // Pastikan DPL utama (dpl1 atau DPL aktif pertama yang belum punya kelompok) memiliki minimal 1 pengajuan diterima
        $preferredDpl = User::where('role', 'dpl')->where('username', 'dpl1')->first()
            ?? User::where('role', 'dpl')->where('is_active', true)->orderBy('id')->first();

        if ($preferredDpl) {
            $hasAcceptedApp = InternshipApplication::whereIn('status', ['diterima', 'selesai'])
                ->where('dpl_id', $preferredDpl->id)
                ->exists();

            if (!$hasAcceptedApp) {
                $targetApp = InternshipApplication::whereIn('status', ['diterima', 'selesai'])
                    ->whereNull('dpl_id')
                    ->orderByDesc('id')
                    ->first();

                if ($targetApp) {
                    $count++;
                    if (!$dryRun) {
                        $targetApp->dpl_id = $preferredDpl->id;
                        $targetApp->save();
                    }
                }
            }
        }

        // Pastikan setiap pengajuan diterima/selesai yang punya DPL memiliki tag [DPL_LETTER]: resmi (ber-QR & template surat_tugas_dpl)
        $coordinator = User::where('role', 'koordinator')->whereNotNull('nip')->orderBy('id')->first()
            ?? User::where('role', 'koordinator')->orderBy('id')->first();
        $assignedApps = InternshipApplication::with(['group.leader', 'group.activeUsers', 'group.activeMembers.user', 'company', 'dpl'])
            ->whereIn('status', ['diterima', 'selesai'])
            ->whereNotNull('dpl_id')
            ->orderBy('id')
            ->get();

        foreach ($assignedApps as $app) {
            if (!$app->dpl) {
                continue;
            }

            $notes = (string) ($app->notes ?? '');
            $existingPath = null;
            if (preg_match('/\[DPL_LETTER\]:(.+)/', $notes, $match)) {
                $existingPath = trim($match[1]);
            }

            // Anggap belum valid jika file tidak ada/0-byte atau masih memakai file generik lama surat_tugas_dpl_dummy.pdf
            $isOldGenericDummy = $existingPath === self::DPL_LETTER_PDF_PATH;
            $hasValidOfficialLetter = $existingPath !== null
                && !$isOldGenericDummy
                && ($this->isFileValidOnDisk('local', $existingPath) || $this->isFileValidOnDisk('public', $existingPath));

            $deterministicCode = "ST-DPL-APP-{$app->id}";
            $verification = DocumentVerification::where('document_type', 'surat_tugas_dpl')
                ->where(function ($q) use ($deterministicCode, $app) {
                    $q->where('verification_code', $deterministicCode)
                        ->orWhere('metadata->application_id', $app->id);
                })
                ->latest('id')
                ->first();

            if ($hasValidOfficialLetter && $verification) {
                continue;
            }

            $count++;
            if ($dryRun) {
                continue;
            }

            $verifyCode = $verification?->verification_code ?: $deterministicCode;
            $verifyUrl  = url("/verify-letter/{$verifyCode}");
            $docNumber  = $verification?->document_number ?: ('ST-DPL/' . now()->format('Ymd') . '/' . $app->id);
            $officialPath = "dpl-letters/surat-tugas-dpl-{$app->dpl_id}-app-{$app->id}.pdf";

            $qrCode = QrCodeService::svgBase64($verifyUrl, 95);
            $pdf = Pdf::loadView('pdf.surat_tugas_dpl', [
                'application'    => $app,
                'dpl'            => $app->dpl,
                'company'        => $app->company,
                'group'          => $app->group,
                'documentNumber' => $docNumber,
                'verifyCode'     => $verifyCode,
                'verifyUrl'      => $verifyUrl,
                'qrCode'         => $qrCode,
                'issuedAt'       => now()->translatedFormat('d F Y'),
                'issuedBy'       => $coordinator?->name ?? 'Koordinator Program Magang',
                'kota'           => config('app.kota_kampus', 'Lhokseumawe'),
                'nipCoordinator' => $coordinator?->nip ?? null,
            ])->setPaper('a4', 'portrait');

            Storage::disk('local')->put($officialPath, $pdf->output());

            $tag = "[DPL_LETTER]:{$officialPath}";
            if (preg_match('/\[DPL_LETTER\]:.+/', $notes)) {
                $app->notes = preg_replace('/\[DPL_LETTER\]:.+/', $tag, $notes, 1);
            } else {
                $app->notes = $notes !== '' ? ($notes . "\n" . $tag) : $tag;
            }
            $app->save();

            DocumentVerification::updateOrCreate(
                ['verification_code' => $verifyCode],
                [
                    'document_type'   => 'surat_tugas_dpl',
                    'document_title'  => 'Surat Tugas Dosen Pembimbing Lapangan',
                    'document_number' => $docNumber,
                    'user_id'         => $app->dpl_id,
                    'student_name'    => $app->group?->leader?->name ?? ($app->group?->name ?? 'Kelompok Magang'),
                    'student_nim'     => $app->group?->leader?->nim ?? '-',
                    'student_prodi'   => $app->group?->leader?->prodi ?? $app->dpl?->prodi ?? 'Teknik Informatika',
                    'company_name'    => $app->company?->name ?? 'Mitra Industri',
                    'signatory_name'  => $coordinator?->name ?? 'Koordinator Program Magang',
                    'signatory_nip'   => $coordinator?->nip ?? null,
                    'signatory_title' => $coordinator?->jabatan ?? 'Koordinator Program Magang',
                    'issued_at'       => now(),
                    'metadata'        => [
                        'application_id' => $app->id,
                        'dpl_id'         => $app->dpl_id,
                        'file_path'      => $officialPath,
                    ],
                ]
            );
        }

        return $count;
    }

    private function ensureDemoLogbooks(bool $dryRun): int
    {
        $photoCycle = array_values(array_map(fn ($spec) => $spec['path'], self::LOGBOOK_PHOTOS));
        $count = 0;

        // 1. Perbaiki photo_proof yang hilang/0-byte pada logbook yang sudah ada
        $existingBroken = DailyLogbook::whereNotNull('photo_proof')->get();
        foreach ($existingBroken as $idx => $log) {
            if ($this->isFileValidOnDisk('public', $log->photo_proof)) {
                continue;
            }
            $count++;
            if (!$dryRun) {
                $log->photo_proof = $photoCycle[$idx % count($photoCycle)];
                $log->save();
            }
        }

        // 1b. Bersihkan entri logbook DUMMY yang terlanjur jatuh di akhir pekan (Sabtu/Minggu) dari seed lama
        //     (hanya menyentuh entri dengan photo_proof di logbooks/dummy/, tidak menyentuh unggahan asli pengguna)
        foreach (DailyLogbook::where('photo_proof', 'like', 'logbooks/dummy/%')->get() as $dummyLog) {
            if (\Carbon\Carbon::parse($dummyLog->date)->isWeekend()) {
                $count++;
                if (!$dryRun) {
                    $dummyLog->delete();
                }
            }
        }

        // 2. Lengkapi contoh kehadiran harian realistis lintas 2 bulan (bulan lalu + bulan berjalan)
        //    bagi mahasiswa pada pengajuan diterima yang dibimbing DPL/Mentor (idempoten per tanggal, tidak menimpa data asli)
        $targetApps = InternshipApplication::with(['group.activeMembers.user'])
            ->whereIn('status', ['diterima', 'selesai'])
            ->where(function ($q): void {
                $q->whereNotNull('dpl_id')->orWhereNotNull('mentor_id');
            })
            ->orderBy('id')
            ->get();

        if ($targetApps->isEmpty()) {
            $targetApps = InternshipApplication::with(['group.activeMembers.user'])
                ->whereIn('status', ['diterima', 'selesai'])
                ->orderBy('id')
                ->limit(2)
                ->get();
        }

        $hadirActivities = [
            ['desc' => 'Melakukan analisis kebutuhan sistem, pemetaan alur pengguna, serta penyusunan ERD dan migrasi basis data bersama tim teknis.', 'photo' => self::LOGBOOK_PHOTOS['coding_session']['path'], 'in' => '08:00', 'out' => '16:30'],
            ['desc' => 'Mengimplementasikan modul REST API autentikasi, validasi request, dan sinkronisasi data operasional menggunakan Laravel.', 'photo' => self::LOGBOOK_PHOTOS['coding_session']['path'], 'in' => '08:05', 'out' => '16:45'],
            ['desc' => 'Mengikuti daily standup meeting bersama Mentor Industri untuk evaluasi progres sprint, pemecahan kendala integrasi, dan pemetaan backlog.', 'photo' => self::LOGBOOK_PHOTOS['standup_meeting']['path'], 'in' => '08:15', 'out' => '17:00'],
            ['desc' => 'Merancang komponen antarmuka responsif menggunakan Blade & Tailwind CSS serta merapikan tata letak tabel untuk layar desktop dan mobile.', 'photo' => self::LOGBOOK_PHOTOS['ui_testing']['path'], 'in' => '08:00', 'out' => '16:30'],
            ['desc' => 'Mengembangkan fitur unggah berkas privat, pratinjau dokumen PDF inline, dan proteksi hak akses antar peran pengguna.', 'photo' => self::LOGBOOK_PHOTOS['coding_session']['path'], 'in' => '08:10', 'out' => '16:50'],
            ['desc' => 'Melakukan code review bersama tim engineering mitra, refactoring service layer, serta optimasi query basis data.', 'photo' => self::LOGBOOK_PHOTOS['standup_meeting']['path'], 'in' => '08:00', 'out' => '16:40'],
            ['desc' => 'Menulis pengujian fitur otomatis (PHPUnit Feature Tests) dan memverifikasi alur ujung-ke-ujung pada lingkungan staging.', 'photo' => self::LOGBOOK_PHOTOS['ui_testing']['path'], 'in' => '08:05', 'out' => '16:35'],
            ['desc' => 'Melakukan pengujian antarmuka pengguna (UI/UX QA), verifikasi pratinjau media lightbox, serta penyusunan dokumentasi teknis proyek.', 'photo' => self::LOGBOOK_PHOTOS['ui_testing']['path'], 'in' => '08:00', 'out' => '16:45'],
        ];

        $izinDescriptions = [
            'Izin menghadiri bimbingan akademik serta pengurusan administrasi magang di kampus Politeknik Negeri Lhokseumawe (atas persetujuan Mentor).',
            'Izin keperluan keluarga mendesak selama 1 hari kerja dengan pemberitahuan resmi kepada pembimbing lapangan.',
        ];

        $sakitDescriptions = [
            'Sakit demam ringan dan istirahat sesuai anjuran dokter (surat keterangan sakit telah disampaikan ke Mentor Industri).',
            'Kurang sehat (flu & kelelahan), izin beristirahat di rumah agar pemulihan optimal sebelum kembali bekerja.',
        ];

        $today       = now()->startOfDay();
        $rangeStart  = $today->copy()->subMonthNoOverflow()->startOfMonth();
        $workdays    = [];
        for ($cursor = $rangeStart->copy(); $cursor->lte($today); $cursor->addDay()) {
            if ($cursor->isWeekend()) {
                continue;
            }
            $workdays[] = $cursor->copy();
        }

        // Batasi agar tidak menimpa tanggal yang sudah tercatat; beri variasi hadir / izin / sakit yang realistis
        $pendingThresholdDate = $today->copy()->subDays(3);

        foreach ($targetApps as $app) {
            $members = $app->group?->activeMembers?->pluck('user')->filter()->values() ?? collect();
            foreach ($members as $memberIdx => $student) {
                $existingDates = DailyLogbook::where('application_id', $app->id)
                    ->where('user_id', $student->id)
                    ->pluck('date')
                    ->map(fn ($d) => \Carbon\Carbon::parse($d)->toDateString())
                    ->flip();

                $rowsToInsert = [];
                $nowTs = now();

                foreach ($workdays as $dayIdx => $dateObj) {
                    $dateStr = $dateObj->toDateString();
                    if ($existingDates->has($dateStr)) {
                        continue;
                    }

                    // Tentukan 1 hari Izin dan 1 hari Sakit per bulan secara deterministik per mahasiswa
                    $dayOfMonth = (int) $dateObj->day;
                    $izinDay    = 4 + (($memberIdx * 3) % 7);   // rentang tgl 4..10
                    $sakitDay   = 18 + (($memberIdx * 2) % 6);  // rentang tgl 18..23 (atau tgl 9 utk bulan berjalan)
                    $curMonthSakitDay = 7 + (($memberIdx * 2) % 4); // tgl 7..10 pada bulan berjalan

                    $isCurrentMonth = $dateObj->format('Y-m') === $today->format('Y-m');
                    $status = 'hadir';
                    if ($dayOfMonth === $izinDay) {
                        $status = 'izin';
                    } elseif (!$isCurrentMonth && $dayOfMonth === $sakitDay) {
                        $status = 'sakit';
                    } elseif ($isCurrentMonth && $memberIdx % 2 === 0 && $dayOfMonth === $curMonthSakitDay && $curMonthSakitDay !== $izinDay) {
                        $status = 'sakit';
                    }

                    $isAck = $dateObj->lt($pendingThresholdDate);

                    if ($status === 'izin') {
                        $timeIn  = null;
                        $timeOut = null;
                        $desc    = $izinDescriptions[($memberIdx + $dayIdx) % count($izinDescriptions)];
                        $photo   = null;
                    } elseif ($status === 'sakit') {
                        $timeIn  = null;
                        $timeOut = null;
                        $desc    = $sakitDescriptions[($memberIdx + $dayIdx) % count($sakitDescriptions)];
                        $photo   = null;
                    } else {
                        $tpl     = $hadirActivities[($dayIdx + $memberIdx) % count($hadirActivities)];
                        $timeIn  = $tpl['in'];
                        $timeOut = $tpl['out'];
                        $desc    = $tpl['desc'];
                        $photo   = $tpl['photo'];
                    }

                    $count++;
                    if (!$dryRun) {
                        $rowsToInsert[] = [
                            'application_id'       => $app->id,
                            'user_id'              => $student->id,
                            'date'                 => $dateStr,
                            'time_in'              => $timeIn,
                            'time_out'             => $timeOut,
                            'attendance_status'    => $status,
                            'activity_description' => $desc,
                            'photo_proof'          => $photo,
                            'is_acknowledged'      => $isAck,
                            'created_at'           => $nowTs,
                            'updated_at'           => $nowTs,
                        ];
                    }
                }

                if (!$dryRun && !empty($rowsToInsert)) {
                    DailyLogbook::insertOrIgnore($rowsToInsert);
                }
            }
        }

        return $count;
    }

    private function ensureDemoConsultations(bool $dryRun): int
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('dpl_consultations')) {
            return 0;
        }

        $count = 0;

        // 1. Perbaiki file lampiran bimbingan yang hilang/0-byte pada data yang sudah ada
        foreach (DplConsultation::whereNotNull('attachment_file')->get() as $existing) {
            if ($this->isFileValidOnDisk('local', $existing->attachment_file)) {
                continue;
            }
            $count++;
            if (!$dryRun) {
                $existing->attachment_file = self::CONSULTATION_ATTACHMENT_PDF_PATH;
                $existing->save();
            }
        }

        // 2. Lengkapi riwayat 4 sesi bimbingan kronologis per mahasiswa pada pengajuan diterima yang sudah memiliki DPL
        $targetApps = InternshipApplication::with(['group.activeMembers.user', 'company', 'dpl'])
            ->whereIn('status', ['diterima', 'selesai'])
            ->whereNotNull('dpl_id')
            ->orderBy('id')
            ->get();

        foreach ($targetApps as $app) {
            $members = $app->group?->activeMembers?->pluck('user')->filter()->values() ?? collect();
            $companyName = $app->company?->name ?? 'Mitra Industri';

            foreach ($members as $memberIdx => $student) {
                $hasAny = DplConsultation::where('application_id', $app->id)
                    ->where('student_id', $student->id)
                    ->exists();

                if ($hasAny) {
                    continue;
                }

                $sessions = [
                    [
                        'days_ago'        => 26,
                        'method'          => 'tatap_muka',
                        'category'        => 'orientasi',
                        'topic'           => "Konsultasi Orientasi Magang & Pembagian Ruang Lingkup Modul Individu di {$companyName}",
                        'student_notes'   => "Melaporkan hasil onboarding minggu pertama di {$companyName}, pembagian tanggung jawab teknis dalam tim, serta pengajuan kerangka topik laporan akhir individu untuk disetujui DPL.",
                        'attachment_file' => null,
                        'status'          => DplConsultation::STATUS_APPROVED,
                        'dpl_feedback'    => 'Ruang lingkup topik individu sudah tepat dan terukur. Pastikan setiap tahapan implementasi dicatat rutin pada E-Logbook harian.',
                    ],
                    [
                        'days_ago'        => 18,
                        'method'          => 'daring',
                        'category'        => 'bab_1_2',
                        'topic'           => 'Bimbingan Penyusunan Draf BAB I Pendahuluan & BAB II Profil Instansi / Landasan Teori',
                        'student_notes'   => 'Mengirimkan draf BAB I (latar belakang masalah, rumusan masalah, batasan modul individu) dan BAB II (struktur organisasi mitra serta tinjauan pustaka teknologi yang digunakan).',
                        'attachment_file' => self::CONSULTATION_ATTACHMENT_PDF_PATH,
                        'status'          => DplConsultation::STATUS_APPROVED,
                        'dpl_feedback'    => 'Sistematika BAB I dan BAB II sudah sesuai pedoman Program Studi Teknik Informatika PNL. Lanjutkan ke perancangan sistem di BAB III.',
                    ],
                    [
                        'days_ago'        => 9,
                        'method'          => 'tatap_muka',
                        'category'        => 'bab_3_4',
                        'topic'           => 'Review Perancangan Sistem (BAB III) & Pembahasan Hasil Implementasi Modul (BAB IV)',
                        'student_notes'   => 'Mempresentasikan diagram alir sistem, skema basis data yang berkaitan dengan modul individu, serta tangkapan layar pengujian fungsionalitas pada lingkungan staging mitra.',
                        'attachment_file' => self::CONSULTATION_ATTACHMENT_PDF_PATH,
                        'status'          => ($memberIdx === 2) ? DplConsultation::STATUS_REVISION : DplConsultation::STATUS_APPROVED,
                        'dpl_feedback'    => ($memberIdx === 2)
                            ? 'Tambahkan penjelasan skenario pengujian batas (edge-case) dan keterkaitan tabel pada sub-bab 4.2 sebelum dilanjutkan ke finalisasi.'
                            : 'Pembahasan teknis BAB III dan BAB IV sudah tajam dan didukung bukti pengujian yang lengkap. ACC untuk masuk tahap finalisasi laporan.',
                    ],
                    [
                        'days_ago'        => 2,
                        'method'          => 'daring',
                        'category'        => 'revisi_laporan',
                        'topic'           => 'Pemeriksaan Kelengkapan Naskah Akhir & Persiapan Pendaftaran Seminar Sidang',
                        'student_notes'   => 'Mengajukan pemeriksaan akhir tata tulis naskah lengkap (Cover TI PNL, Lembar Pengesahan, BAB I–V, dan Lampiran Logbook) sebelum pengajuan jadwal ujian sidang magang.',
                        'attachment_file' => self::CONSULTATION_ATTACHMENT_PDF_PATH,
                        'status'          => ($memberIdx % 2 === 1) ? DplConsultation::STATUS_PENDING : DplConsultation::STATUS_APPROVED,
                        'dpl_feedback'    => ($memberIdx % 2 === 1)
                            ? null
                            : 'Seluruh komponen naskah laporan akhir telah lengkap dan memenuhi standar akademik jurusan. Silakan unggah naskah final di menu Laporan & Sidang.',
                    ],
                ];

                foreach ($sessions as $s) {
                    $count++;
                    if ($dryRun) {
                        continue;
                    }

                    $sessionDate = now()->subDays($s['days_ago']);
                    if ($sessionDate->isWeekend()) {
                        $sessionDate = $sessionDate->previousWeekday();
                    }

                    DplConsultation::create([
                        'application_id'    => $app->id,
                        'student_id'        => $student->id,
                        'dpl_id'            => $app->dpl_id,
                        'consultation_date' => $sessionDate->toDateString(),
                        'method'            => $s['method'],
                        'category'          => $s['category'],
                        'topic'             => $s['topic'],
                        'student_notes'     => $s['student_notes'],
                        'attachment_file'   => $s['attachment_file'],
                        'dpl_feedback'      => $s['dpl_feedback'],
                        'status'            => $s['status'],
                        'reviewed_at'       => $s['status'] === DplConsultation::STATUS_PENDING ? null : $sessionDate->copy()->addHours(15),
                    ]);
                }
            }
        }

        return $count;
    }

    private function ensureDemoReports(bool $dryRun): int
    {
        $count = 0;

        $topicTemplates = [
            'Rancang Bangun Arsitektur Backend & Layanan REST API Operasional pada %s',
            'Implementasi Antarmuka Pengguna Responsif & Pengalaman Pengguna (UI/UX) pada %s',
            'Perancangan Basis Data Relasional, Optimasi Query, dan Pelaporan Analitik pada %s',
            'Otomasi Pengujian Perangkat Lunak (QA), Keamanan Akses RBAC, dan Deployment pada %s',
            'Pengembangan Modul Monitoring Kehadiran Real-Time & Dokumentasi Digital pada %s',
        ];

        // 1. Pastikan setiap mahasiswa aktif pada pengajuan diterima yang dibimbing DPL/Mentor
        //    memiliki laporan akhir individu masing-masing (idempoten & tidak menimpa laporan asli)
        $targetApps = InternshipApplication::with(['group.leader', 'group.activeMembers.user', 'company', 'dpl', 'mentor'])
            ->whereIn('status', ['diterima', 'selesai'])
            ->where(function ($q): void {
                $q->whereNotNull('dpl_id')->orWhereNotNull('mentor_id');
            })
            ->orderBy('id')
            ->get();

        foreach ($targetApps as $appIdx => $app) {
            $members = $app->group?->activeMembers?->pluck('user')->filter()->values() ?? collect();
            if ($members->isEmpty() && $app->group?->leader) {
                $members = collect([$app->group->leader]);
            }

            $companyLabel = $app->company?->name ?? 'Mitra Industri';

            foreach ($members as $memberIdx => $student) {
                $alreadyHasReport = InternshipReport::where('application_id', $app->id)
                    ->where('user_id', $student->id)
                    ->exists();

                if ($alreadyHasReport) {
                    continue;
                }

                $count++;
                if ($dryRun) {
                    continue;
                }

                $isAlphaDemo = ($student->username === 'mhs_alpha1');
                $isScheduledSample = (!$isAlphaDemo && $appIdx === 0 && $memberIdx === 0);
                $isRegisteredSample = (!$isAlphaDemo && $appIdx > 0 && $memberIdx === 1);
                $isApproved = $isAlphaDemo || $isScheduledSample || $isRegisteredSample;

                $defenseStatus = 'belum_daftar';
                $defenseDate   = null;
                $defenseRoom   = null;
                if ($isScheduledSample) {
                    $defenseStatus = 'terjadwal';
                    $defenseDate   = now()->addDays(7)->setTime(10, 0);
                    $defenseRoom   = 'Ruang Sidang TIK 204 / Zoom Meeting';
                } elseif ($isRegisteredSample) {
                    $defenseStatus = 'terdaftar';
                }

                $tailoredPath = "reports/dummy/laporan_akhir_cover_app_{$app->id}_user_{$student->id}.pdf";
                $individualTitle = sprintf($topicTemplates[$memberIdx % count($topicTemplates)], $companyLabel);

                $report = InternshipReport::create([
                    'application_id'         => $app->id,
                    'user_id'                => $student->id,
                    'title'                  => $individualTitle,
                    'report_file'            => $tailoredPath,
                    'repo_url'               => null,
                    'demo_url'               => null,
                    'mentor_approval_status' => $isApproved ? 'approved' : 'pending',
                    'mentor_feedback'        => $isApproved ? 'Dokumentasi teknis modul individu dan implementasi fitur sesuai standar produksi mitra.' : null,
                    'mentor_approved_at'     => $isApproved ? now()->subDay() : null,
                    'dpl_approval_status'    => $isApproved ? 'approved' : 'pending',
                    'dpl_feedback'           => $isApproved ? 'Format penulisan akademik dan pembahasan kontribusi individu telah sesuai pedoman jurusan.' : null,
                    'dpl_approved_at'        => $isApproved ? now()->subHours(12) : null,
                    'defense_status'         => $defenseStatus,
                    'defense_date'           => $defenseDate,
                    'defense_room'           => $defenseRoom,
                ]);

                $report->repo_url = route('reports.repository', $report);
                $report->demo_url = null;
                $report->save();

                Storage::disk('local')->put($tailoredPath, $this->renderAcademicCoverReportPdf($report));
            }
        }

        // 2. Sinkronkan laporan yang sudah ada (perbaiki file hilang atau tingkatkan PDF dummy kelompok lama ke cover individu)
        $reports = InternshipReport::with(['user', 'application.group.leader', 'application.group.activeMembers.user', 'application.company', 'application.dpl', 'application.mentor'])
            ->orderBy('id')
            ->get();

        foreach ($reports as $report) {
            $dirty = false;
            $tailoredPath = "reports/dummy/laporan_akhir_cover_app_{$report->application_id}_user_{$report->user_id}.pdf";
            $legacyGroupDummyPath = "reports/dummy/laporan_akhir_cover_app_{$report->application_id}.pdf";

            $needsRepoUpgrade = empty($report->repo_url) || str_contains((string) $report->repo_url, 'simagang-demo');
            $hasLegacyDemo = !empty($report->demo_url)
                && (str_contains((string) $report->demo_url, 'demo.simagang.local') || str_contains((string) $report->demo_url, '/demo'));

            if ($needsRepoUpgrade) {
                $report->repo_url = route('reports.repository', $report);
                $dirty = true;
            }
            if ($hasLegacyDemo) {
                $report->demo_url = null;
                $dirty = true;
            }

            $isOldGenericDummy = in_array($report->report_file, [self::REPORT_PDF_PATH, $legacyGroupDummyPath], true);
            $isMissingFile = !$this->isFileValidOnDisk('local', $report->report_file);
            $isTailoredMissing = ($report->report_file === $tailoredPath) && !$this->isFileValidOnDisk('local', $tailoredPath);

            if ($report->report_file === $legacyGroupDummyPath && str_starts_with((string) $report->title, 'Implementasi Sistem Informasi Operasional Magang pada ')) {
                $companyLabel = $report->application?->company?->name ?? 'Mitra Industri';
                $memberPos = ($report->application?->group?->activeMembers?->pluck('user_id')->values()->search($report->user_id));
                $topicIdx = is_int($memberPos) ? $memberPos : ((int) $report->user_id % count($topicTemplates));
                $report->title = sprintf($topicTemplates[$topicIdx % count($topicTemplates)], $companyLabel);
                $dirty = true;
            }

            if ($isOldGenericDummy || $isMissingFile || $isTailoredMissing) {
                $report->report_file = $tailoredPath;
                $dirty = true;
                if (!$dryRun) {
                    Storage::disk('local')->put($tailoredPath, $this->renderAcademicCoverReportPdf($report));
                }
            }

            if ($dirty) {
                $count++;
                if (!$dryRun) {
                    $report->save();
                }
            }
        }

        return $count;
    }

    /**
     * Render naskah Laporan Akhir Magang individu dengan cover resmi Laporan Praktikum TI PNL.
     */
    private function renderAcademicCoverReportPdf(InternshipReport $report): string
    {
        $report->loadMissing(['user', 'application.group.leader', 'application.group.activeMembers.user', 'application.company', 'application.dpl', 'application.mentor']);
        $app         = $report->application;
        $group       = $app?->group;
        $company     = $app?->company;
        $author      = $report->user;
        $coordinator = User::where('role', 'koordinator')->whereNotNull('nip')->orderBy('id')->first()
            ?? User::where('role', 'koordinator')->orderBy('id')->first();

        $members = ($group?->activeMembers?->pluck('user')->filter()->values() ?? collect())
            ->map(fn (User $u) => [
                'name'  => $u->name,
                'nim'   => $u->nim ?: '-',
                'prodi' => $u->prodi ?: 'Teknik Informatika',
            ])
            ->all();

        if (empty($members)) {
            $members = [['name' => 'Tim Mahasiswa Magang', 'nim' => '-', 'prodi' => 'Teknik Informatika']];
        }

        $logoDataUri = null;
        foreach ([public_path('images/logo_ti_pnl.jpg'), public_path('images/logo_ti_pnl.png')] as $logoFile) {
            if (is_file($logoFile) && filesize($logoFile) > 0) {
                $mime = str_ends_with(strtolower($logoFile), '.png') ? 'image/png' : 'image/jpeg';
                $logoDataUri = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($logoFile));
                break;
            }
        }

        $screenshots = [];
        $shotSpecs = [
            ['path' => 'logbooks/dummy/coding_session.jpg',  'caption' => 'Implementasi Modul Backend, REST API, dan Verifikasi PHPUnit'],
            ['path' => 'logbooks/dummy/standup_meeting.jpg', 'caption' => 'Koordinasi Daily Standup & Pemetaan Progres Sprint Tim'],
            ['path' => 'logbooks/dummy/ui_testing.jpg',      'caption' => 'Pengujian Antarmuka Responsif & QA Lintas 7 Peran Pengguna'],
        ];
        foreach ($shotSpecs as $s) {
            if ($this->isFileValidOnDisk('public', $s['path'])) {
                $raw = Storage::disk('public')->get($s['path']);
                if ($raw !== null && $raw !== '') {
                    $screenshots[] = [
                        'caption'  => $s['caption'],
                        'data_uri' => 'data:image/jpeg;base64,' . base64_encode($raw),
                    ];
                }
            }
        }

        $pdf = Pdf::loadView('pdf.laporan_akhir_dummy', [
            'title'             => $report->title,
            'authorName'        => $author?->name ?? ($members[0]['name'] ?? 'Mahasiswa Magang'),
            'authorNim'         => $author?->nim ?: ($members[0]['nim'] ?? '-'),
            'authorProdi'       => $author?->prodi ?: ($members[0]['prodi'] ?? 'Teknik Informatika'),
            'groupName'         => $group?->name ?? 'Kelompok Magang',
            'members'           => $members,
            'companyName'       => $company?->name ?? 'Instansi Mitra Industri',
            'companyField'      => $company?->field ?? 'Teknologi Informasi & Rekayasa Perangkat Lunak',
            'companyCity'       => $company?->city ?? 'Indonesia',
            'companyWorkSystem' => $company?->work_system ?? 'hybrid',
            'dplName'           => $app?->dpl?->name ?? 'Dosen Pembimbing Lapangan',
            'dplNip'            => $app?->dpl?->nip ?? '-',
            'mentorName'        => $app?->mentor?->name ?? 'Pembimbing Lapangan Mitra',
            'coordinatorName'   => $coordinator?->name ?? 'Koordinator Program Magang',
            'submittedDate'     => now()->translatedFormat('d F Y'),
            'year'              => now()->format('Y'),
            'repoUrl'           => $report->repo_url ?: route('reports.repository', $report),
            'logoDataUri'       => $logoDataUri,
            'screenshots'       => $screenshots,
        ])->setPaper('a4', 'portrait');

        return $pdf->output();
    }

    private function ensureDemoEvaluations(bool $dryRun): int
    {
        if (InternshipEvaluation::count() > 0) {
            return 0;
        }

        $apps = InternshipApplication::with(['group.activeMembers.user', 'group.leader'])
            ->whereIn('status', ['diterima', 'selesai'])
            ->whereNotNull('dpl_id')
            ->orderBy('id')
            ->get();

        $count = 0;
        foreach ($apps as $app) {
            $members = $app->group?->activeMembers?->pluck('user')->filter()->values() ?? collect();
            if ($members->isEmpty()) {
                continue;
            }

            // Prioritaskan mhs_alpha1 (akun demo login cepat) atau ketua kelompok untuk evaluasi lengkap,
            // biarkan anggota lain belum dievaluasi agar Mentor & DPL tetap bisa membuka halaman form + foto logbook.
            $targetStudent = $members->firstWhere('username', 'mhs_alpha1')
                ?? $members->firstWhere('id', $app->group?->leader_id)
                ?? $members->first();

            if (!$targetStudent) {
                continue;
            }

            $count++;
            if ($dryRun) {
                continue;
            }

            $eval = new InternshipEvaluation([
                'application_id'          => $app->id,
                'student_id'              => $targetStudent->id,
                'mentor_softskills_score' => 90,
                'mentor_hardskills_score' => 88,
                'mentor_notes'            => 'Menunjukkan disiplin kerja, kolaborasi tim, serta ketuntasan implementasi teknis yang sangat baik.',
                'mentor_evaluated_at'     => now()->subDays(2),
                'dpl_logbook_score'       => 90,
                'dpl_report_score'        => 88,
                'dpl_defense_score'       => 92,
                'dpl_evaluated_at'        => now()->subDay(),
                'mbkm_credits_converted'  => 20,
                'is_synced_to_siakad'     => false,
            ]);
            $eval->calculateAndSave();
        }

        return $count;
    }

    private function ensureDemoEmergencyComplaint(bool $dryRun): int
    {
        if (EmergencyComplaint::count() > 0) {
            $fixed = 0;
            foreach (EmergencyComplaint::whereNotNull('attachment_file')->get() as $complaint) {
                if ($this->isFileValidOnDisk('local', $complaint->attachment_file)) {
                    continue;
                }
                $fixed++;
                if (!$dryRun) {
                    $complaint->attachment_file = self::EMERGENCY_IMAGE_PATH;
                    $complaint->save();
                }
            }
            return $fixed;
        }

        $app = InternshipApplication::with(['group.activeMembers.user', 'company'])
            ->whereIn('status', ['diterima', 'selesai'])
            ->orderBy('id')
            ->first();

        if (!$app || !$app->company_id) {
            return 0;
        }

        $members = $app->group?->activeMembers?->pluck('user')->filter() ?? collect();
        $reporter = $members->firstWhere('username', 'mhs_alpha1')
            ?? $members->first()
            ?? User::where('role', 'mahasiswa')->first();

        if (!$reporter) {
            return 0;
        }

        if (!$dryRun) {
            EmergencyComplaint::create([
                'user_id'         => $reporter->id,
                'company_id'      => $app->company_id,
                'title'           => 'Kendala Penyesuaian Jadwal Pembimbingan & Akses Server Staging',
                'description'     => 'Mohon bantuan koordinasi dari Koordinator Magang terkait penyesuaian jadwal bimbingan rutin mingguan dan pemberian akses lingkungan staging agar pengujian proyek lapangan tim dapat diselesaikan tepat waktu.',
                'attachment_file' => self::EMERGENCY_IMAGE_PATH,
                'status'          => EmergencyComplaint::STATUS_OPEN,
            ]);
        }

        return 1;
    }

    private function fillMissingCompanyRequestLetters(bool $dryRun): int
    {
        $count = 0;

        foreach (CompanyRequest::orderBy('id')->get() as $req) {
            if ($this->isFileValidOnDisk('local', $req->offer_letter_file)) {
                continue;
            }

            $count++;
            if (!$dryRun) {
                $req->offer_letter_file = self::OFFER_LETTER_PDF_PATH;
                $req->save();
            }
        }

        return $count;
    }

    private function isFileValidOnDisk(string $disk, ?string $path): bool
    {
        if (!$path || trim($path) === '') {
            return false;
        }

        $clean = ltrim(str_replace('\\', '/', trim($path)), '/');
        if (str_contains($clean, '..')) {
            return false;
        }

        if (!Storage::disk($disk)->exists($clean)) {
            return false;
        }

        $abs = Storage::disk($disk)->path($clean);

        return is_file($abs) && filesize($abs) > 0;
    }

    /**
     * Render avatar ilustrasi modern (PNG 256x256) menggunakan PHP GD.
     *
     * @param  array{int,int,int}  $topRgb
     * @param  array{int,int,int}  $bottomRgb
     * @param  array{int,int,int}  $accentRgb
     */
    private function renderAvatarPng(string $code, array $topRgb, array $bottomRgb, array $accentRgb): string
    {
        if (!function_exists('imagecreatetruecolor') || !function_exists('imagepng')) {
            return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        }

        $size = 256;
        $im = imagecreatetruecolor($size, $size);
        imagealphablending($im, true);
        imagesavealpha($im, true);

        // Gradien vertikal halus
        for ($y = 0; $y < $size; $y++) {
            $t = $y / ($size - 1);
            $r = (int) round($topRgb[0] + ($bottomRgb[0] - $topRgb[0]) * $t);
            $g = (int) round($topRgb[1] + ($bottomRgb[1] - $topRgb[1]) * $t);
            $b = (int) round($topRgb[2] + ($bottomRgb[2] - $topRgb[2]) * $t);
            $col = imagecolorallocate($im, $r, $g, $b);
            imageline($im, 0, $y, $size, $y, $col);
        }

        // Lingkaran aksen lembut di latar belakang
        $halo = imagecolorallocatealpha($im, $accentRgb[0], $accentRgb[1], $accentRgb[2], 95);
        imagefilledellipse($im, 128, 108, 176, 176, $halo);

        $ring = imagecolorallocatealpha($im, 255, 255, 255, 105);
        imagefilledellipse($im, 212, 36, 110, 110, $ring);

        // Siluet figur pengguna modern (kepala & bahu)
        $white = imagecolorallocate($im, 255, 255, 255);
        $softWhite = imagecolorallocatealpha($im, 255, 255, 255, 16);
        imagefilledellipse($im, 128, 92, 68, 68, $white);
        imagefilledellipse($im, 128, 208, 148, 122, $softWhite);

        // Pill badge kode role di bagian bawah (opaque agar sudut mulus tanpa overlap alpha)
        $badgeBg = imagecolorallocate($im, 15, 23, 42);
        $this->drawRoundedRect($im, 76, 198, 180, 234, 14, $badgeBg);
        $badgeBorder = imagecolorallocate($im, $accentRgb[0], $accentRgb[1], $accentRgb[2]);
        $this->drawRoundedRectOutline($im, 76, 198, 180, 234, 14, $badgeBorder);

        $this->drawCenteredText($im, $code, 128, 223, 18, $white, true);

        ob_start();
        imagepng($im, null, 6);
        $bytes = (string) ob_get_clean();
        imagedestroy($im);

        return $bytes;
    }

    /**
     * Render kartu dokumentasi foto bukti logbook (JPEG 800x500) menggunakan PHP GD.
     */
    private function renderLogbookCardJpg(string $variant, string $title, string $subtitle): string
    {
        if (!function_exists('imagecreatetruecolor') || !function_exists('imagejpeg')) {
            return $this->minimalValidJpeg();
        }

        $w = 800;
        $h = 500;
        $im = imagecreatetruecolor($w, $h);
        imagealphablending($im, true);

        [$bgTop, $bgBottom, $accent] = match ($variant) {
            'coding'  => [[15, 23, 42], [30, 27, 75], [99, 102, 241]],
            'standup' => [[30, 41, 59], [49, 46, 129], [56, 189, 248]],
            default   => [[6, 78, 59], [15, 23, 42], [16, 185, 129]],
        };

        for ($y = 0; $y < $h; $y++) {
            $t = $y / ($h - 1);
            $r = (int) round($bgTop[0] + ($bgBottom[0] - $bgTop[0]) * $t);
            $g = (int) round($bgTop[1] + ($bgBottom[1] - $bgTop[1]) * $t);
            $b = (int) round($bgTop[2] + ($bgBottom[2] - $bgTop[2]) * $t);
            imageline($im, 0, $y, $w, $y, imagecolorallocate($im, $r, $g, $b));
        }

        $white = imagecolorallocate($im, 255, 255, 255);
        $slateLight = imagecolorallocate($im, 203, 213, 225);
        $accentCol = imagecolorallocate($im, $accent[0], $accent[1], $accent[2]);
        $panelBg = imagecolorallocate($im, 30, 41, 59);
        $cardWhite = imagecolorallocate($im, 248, 250, 252);
        $darkCard = imagecolorallocate($im, 15, 23, 42);
        $mutedBar = imagecolorallocate($im, 51, 65, 85);
        $emerald = imagecolorallocate($im, 16, 185, 129);
        $amber = imagecolorallocate($im, 245, 158, 11);
        $rose = imagecolorallocate($im, 244, 63, 94);

        // Header bar stempel resmi
        $this->drawRoundedRect($im, 32, 26, 376, 62, 14, $accentCol);
        $this->drawText($im, 'DOKUMENTASI LOGBOOK SI-MAGANG', 50, 50, 12, $white, true);

        $this->drawRoundedRect($im, 608, 26, 768, 62, 14, $panelBg);
        $this->drawCenteredText($im, 'E-LOGBOOK VALID', 688, 50, 11, $white, true);

        // Area ilustrasi tengah (wireframe aplikasi / board / QA)
        $this->drawRoundedRect($im, 32, 82, 768, 374, 18, $darkCard);
        $this->drawRoundedRectOutline($im, 32, 82, 768, 374, 18, $accentCol);

        // Window traffic lights
        imagefilledellipse($im, 58, 106, 12, 12, $rose);
        imagefilledellipse($im, 78, 106, 12, 12, $amber);
        imagefilledellipse($im, 98, 106, 12, 12, $emerald);
        imageline($im, 32, 124, 768, 124, $mutedBar);

        if ($variant === 'coding') {
            // Sidebar editor
            imagefilledrectangle($im, 34, 125, 195, 372, imagecolorallocate($im, 22, 32, 54));
            $this->drawText($im, 'app/Http/Controllers', 46, 152, 10, $slateLight, false);
            $this->drawText($im, 'DailyLogbook.php', 54, 178, 10, $accentCol, true);
            $this->drawText($im, 'FileResponse.php', 54, 202, 10, $slateLight, false);
            $this->drawText($im, 'resources/views', 46, 232, 10, $slateLight, false);
            $this->drawText($im, 'tests/Feature', 46, 258, 10, $emerald, false);

            // Syntax lines
            $lineSpecs = [
                [150, 240, $accentCol], [176, 390, $slateLight], [202, 320, $emerald],
                [228, 430, $amber], [254, 280, $slateLight], [280, 360, $accentCol],
            ];
            foreach ($lineSpecs as [$ly, $len, $col]) {
                $this->drawRoundedRect($im, 222, $ly, 222 + $len, $ly + 12, 5, $col);
            }

            // Terminal footer
            $this->drawRoundedRect($im, 218, 314, 744, 358, 10, imagecolorallocate($im, 6, 78, 59));
            $this->drawText($im, 'PASS  Tests\\Feature\\InternshipWorkflowTest  —  OK (0 failures)', 236, 342, 11, $white, true);
        } elseif ($variant === 'standup') {
            $cols = [
                ['TO DO', 54, $amber],
                ['IN PROGRESS', 290, $accentCol],
                ['DONE', 526, $emerald],
            ];
            foreach ($cols as [$colLabel, $cx, $barCol]) {
                $this->drawRoundedRect($im, $cx, 140, $cx + 218, 356, 12, imagecolorallocate($im, 30, 41, 59));
                $this->drawRoundedRect($im, $cx + 12, 152, $cx + 120, 176, 8, $barCol);
                $this->drawText($im, $colLabel, $cx + 20, 169, 10, $white, true);
                for ($c = 0; $c < 3; $c++) {
                    $cy = 190 + ($c * 52);
                    $this->drawRoundedRect($im, $cx + 12, $cy, $cx + 206, $cy + 40, 8, $cardWhite);
                    $this->drawRoundedRect($im, $cx + 22, $cy + 10, $cx + 135, $cy + 18, 4, $mutedBar);
                    $this->drawRoundedRect($im, $cx + 22, $cy + 24, $cx + 95, $cy + 30, 3, $barCol);
                }
            }
        } else {
            // Browser QA dashboard mockup
            $this->drawRoundedRect($im, 130, 96, 560, 116, 8, imagecolorallocate($im, 30, 41, 59));
            $this->drawText($im, 'http://127.0.0.1:8000/dashboard  •  200 OK', 146, 111, 10, $emerald, false);

            // 3 KPI cards
            $kpis = [
                ['GAMBAR', '100% LOADED', 54, $emerald],
                ['CONSOLE', '0 ERRORS', 290, $accentCol],
                ['NETWORK', 'HTTP 200', 526, $amber],
            ];
            foreach ($kpis as [$kLbl, $kVal, $kx, $kCol]) {
                $this->drawRoundedRect($im, $kx, 144, $kx + 218, 224, 12, imagecolorallocate($im, 30, 41, 59));
                $this->drawText($im, $kLbl, $kx + 18, 170, 10, $slateLight, true);
                $this->drawText($im, $kVal, $kx + 18, 204, 15, $kCol, true);
            }

            // Checklist rows
            $checks = [
                'Verifikasi Lightbox & Pratinjau Foto Bukti Logbook — LOLOS',
                'Verifikasi Pratinjau PDF Inline & Hak Akses 7 Role — LOLOS',
                'Verifikasi Layout Responsif Desktop & Mobile — LOLOS',
            ];
            foreach ($checks as $ci => $cText) {
                $cy = 244 + ($ci * 38);
                $this->drawRoundedRect($im, 54, $cy, 744, $cy + 30, 8, imagecolorallocate($im, 20, 35, 48));
                imagefilledellipse($im, 74, $cy + 15, 14, 14, $emerald);
                $this->drawText($im, $cText, 94, $cy + 20, 11, $white, false);
            }
        }

        // Footer caption
        $this->drawText($im, $title, 34, 414, 15, $white, true);
        $this->drawText($im, $subtitle, 34, 444, 11, $slateLight, false);
        $this->drawText($im, 'SI-MAGANG • Academic Internship OS • Politeknik Negeri Lhokseumawe', 34, 474, 10, $accentCol, false);

        ob_start();
        imagejpeg($im, null, 90);
        $bytes = (string) ob_get_clean();
        imagedestroy($im);

        return $bytes;
    }

    /**
     * Render gambar bukti lampiran pengaduan darurat (JPEG 800x500) menggunakan PHP GD.
     */
    private function renderEmergencyEvidenceJpg(): string
    {
        if (!function_exists('imagecreatetruecolor') || !function_exists('imagejpeg')) {
            return $this->minimalValidJpeg();
        }

        $w = 800;
        $h = 500;
        $im = imagecreatetruecolor($w, $h);
        imagealphablending($im, true);

        for ($y = 0; $y < $h; $y++) {
            $t = $y / ($h - 1);
            $r = (int) round(30 + (69 - 30) * $t);
            $g = (int) round(27 + (10 - 27) * $t);
            $b = (int) round(45 + (30 - 45) * $t);
            imageline($im, 0, $y, $w, $y, imagecolorallocate($im, $r, $g, $b));
        }

        $white = imagecolorallocate($im, 255, 255, 255);
        $rose = imagecolorallocate($im, 225, 29, 72);
        $roseSoft = imagecolorallocate($im, 254, 205, 211);
        $slate = imagecolorallocate($im, 248, 250, 252);
        $slateDark = imagecolorallocate($im, 30, 41, 59);
        $slateMuted = imagecolorallocate($im, 100, 116, 139);

        $this->drawRoundedRect($im, 32, 26, 480, 64, 14, $rose);
        $this->drawText($im, 'BUKTI LAMPIRAN PENGADUAN DARURAT — SI-MAGANG', 48, 51, 11, $white, true);

        $this->drawRoundedRect($im, 560, 26, 768, 64, 14, imagecolorallocate($im, 76, 29, 55));
        $this->drawRoundedRectOutline($im, 560, 26, 768, 64, 14, $rose);
        $this->drawCenteredText($im, 'RAHASIA KOORDINATOR', 664, 51, 10, $roseSoft, true);

        // Kartu bukti dokumen visual
        $this->drawRoundedRect($im, 32, 86, 768, 410, 18, $slate);
        $this->drawRoundedRect($im, 56, 112, 744, 166, 12, imagecolorallocate($im, 255, 241, 242));
        $this->drawText($im, 'TANGKAPAN LAYAR KENDALA OPERASIONAL MAGANG', 76, 145, 13, $rose, true);

        $rows = [
            ['Jenis Bukti', 'Dokumentasi Kendala Akses & Jadwal Pembimbingan Lapangan'],
            ['Hak Akses', 'Privat (Hanya Dapat Diakses Role Koordinator Magang)'],
            ['Status Berkas', 'Valid & Terenkripsi di Penyimpanan Privat SI-MAGANG'],
            ['Verifikasi', 'Tersedia Pratinjau Lightbox & Tab Baru (HTTP 200 Inline)'],
        ];
        foreach ($rows as $ri => [$lbl, $val]) {
            $ry = 192 + ($ri * 48);
            $this->drawRoundedRect($im, 56, $ry, 744, $ry + 38, 8, imagecolorallocate($im, 241, 245, 249));
            $this->drawText($im, $lbl . ':', 72, $ry + 24, 11, $slateDark, true);
            $this->drawText($im, $val, 220, $ry + 24, 11, $slateMuted, false);
        }

        $this->drawText($im, 'Lampiran contoh valid untuk pengujian pratinjau gambar role Koordinator (/admin/emergencies).', 34, 456, 11, $roseSoft, false);

        ob_start();
        imagejpeg($im, null, 90);
        $bytes = (string) ob_get_clean();
        imagedestroy($im);

        return $bytes;
    }

    private function drawRoundedRect(\GdImage $im, int $x1, int $y1, int $x2, int $y2, int $r, int $color): void
    {
        imagefilledrectangle($im, $x1 + $r, $y1, $x2 - $r, $y2, $color);
        imagefilledrectangle($im, $x1, $y1 + $r, $x2, $y2 - $r, $color);
        imagefilledellipse($im, $x1 + $r, $y1 + $r, $r * 2, $r * 2, $color);
        imagefilledellipse($im, $x2 - $r, $y1 + $r, $r * 2, $r * 2, $color);
        imagefilledellipse($im, $x1 + $r, $y2 - $r, $r * 2, $r * 2, $color);
        imagefilledellipse($im, $x2 - $r, $y2 - $r, $r * 2, $r * 2, $color);
    }

    private function drawRoundedRectOutline(\GdImage $im, int $x1, int $y1, int $x2, int $y2, int $r, int $color): void
    {
        imageline($im, $x1 + $r, $y1, $x2 - $r, $y1, $color);
        imageline($im, $x1 + $r, $y2, $x2 - $r, $y2, $color);
        imageline($im, $x1, $y1 + $r, $x1, $y2 - $r, $color);
        imageline($im, $x2, $y1 + $r, $x2, $y2 - $r, $color);
        imagearc($im, $x1 + $r, $y1 + $r, $r * 2, $r * 2, 180, 270, $color);
        imagearc($im, $x2 - $r, $y1 + $r, $r * 2, $r * 2, 270, 360, $color);
        imagearc($im, $x1 + $r, $y2 - $r, $r * 2, $r * 2, 90, 180, $color);
        imagearc($im, $x2 - $r, $y2 - $r, $r * 2, $r * 2, 0, 90, $color);
    }

    private function resolveTtfFont(bool $bold): ?string
    {
        $candidates = $bold
            ? [
                'C:\\Windows\\Fonts\\segoeuib.ttf',
                'C:\\Windows\\Fonts\\arialbd.ttf',
                '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            ]
            : [
                'C:\\Windows\\Fonts\\segoeui.ttf',
                'C:\\Windows\\Fonts\\arial.ttf',
                '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
            ];

        foreach ($candidates as $font) {
            if (is_file($font)) {
                return $font;
            }
        }

        return null;
    }

    private function drawText(\GdImage $im, string $text, int $x, int $y, int $size, int $color, bool $bold): void
    {
        $font = $this->resolveTtfFont($bold);
        if ($font && function_exists('imagettftext')) {
            @imagettftext($im, $size, 0, $x, $y, $color, $font, $text);
            return;
        }

        $gdFont = $size >= 14 ? 5 : ($size >= 11 ? 4 : 3);
        imagestring($im, $gdFont, $x, max(0, $y - 14), $text, $color);
    }

    private function drawCenteredText(\GdImage $im, string $text, int $centerX, int $baselineY, int $size, int $color, bool $bold): void
    {
        $font = $this->resolveTtfFont($bold);
        if ($font && function_exists('imagettfbbox') && function_exists('imagettftext')) {
            $box = @imagettfbbox($size, 0, $font, $text);
            if ($box !== false) {
                $textWidth = (int) abs($box[4] - $box[0]);
                $x = (int) round($centerX - ($textWidth / 2));
                @imagettftext($im, $size, 0, $x, $baselineY, $color, $font, $text);
                return;
            }
        }

        $gdFont = $size >= 14 ? 5 : 4;
        $textWidth = imagefontwidth($gdFont) * strlen($text);
        imagestring($im, $gdFont, (int) round($centerX - ($textWidth / 2)), max(0, $baselineY - 14), $text, $color);
    }

    private function minimalValidJpeg(): string
    {
        return base64_decode(
            '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA='
        );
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
  <div class="box"><p style="margin: 0;">{$safeBody}</p></div>
  <table class="meta">
    <tr><td class="lbl">Sistem</td><td>SI-MAGANG — Academic Internship OS</td></tr>
    <tr><td class="lbl">Kategori Dokumen</td><td>{$safeTitle}</td></tr>
    <tr><td class="lbl">Status Berkas</td><td>Valid &amp; Siap Ditinjau (Pratinjau Inline PDF)</td></tr>
    <tr><td class="lbl">Tanggal Dibuat</td><td>{$date}</td></tr>
  </table>
  <div class="footer">
    Dokumen ini dibuat otomatis oleh perintah <strong>simagang:fill-dummy-media</strong> untuk keperluan verifikasi dan simulasi lintas 7 role SI-MAGANG tanpa mengubah berkas unggahan asli pengguna.
  </div>
</body>
</html>
HTML;
    }
}
