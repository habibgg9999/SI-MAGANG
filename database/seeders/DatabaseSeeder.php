<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\DailyLogbook;
use App\Models\DocumentVerification;
use App\Models\EmergencyComplaint;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\InitialStudentDocument;
use App\Models\InternshipApplication;
use App\Models\InternshipEvaluation;
use App\Models\InternshipReport;
use App\Models\User;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    /** @var array<string, string> */
    private array $demoDocPaths = [];

    private ?User $cdcDemoUser = null;

    private ?User $tuDemoUser = null;

    /**
     * Seed the application's database.
     * SIMAGANG v3.0 — Akun Demo Lengkap untuk SEMUA 7 ROLE
     */
    /**
     * Helper upsert aman terhadap duplicate username atau email
     */
    private function upsertUser(string $username, string $email, array $data): User
    {
        $user = User::where('email', $email)->orWhere('username', $username)->first();
        $payload = array_merge(['username' => $username, 'email' => $email], $data);

        if ($user) {
            $user->update($payload);
            return $user;
        }

        return User::create($payload);
    }

    public function run(): void
    {
        // =====================================================================
        // PHASE 1: Seeder Dasar (Companies & Legacy Users)
        // =====================================================================
        $this->call([
            CompanySeeder::class,
            UserSeeder::class,
        ]);

        // =====================================================================
        // PHASE 2: Staff Kampus (Kaprodi, Koordinator, CDC, TU)
        // =====================================================================

        // 1. KAPRODI
        $kaprodi = $this->upsertUser('kaprodi', 'kaprodi@simagang.test', [
            'name'     => 'Dr. Ahmad Fauzi, M.Kom',
            'nip'      => '197801012010011001',
            'jabatan'  => 'Kepala Program Studi Teknik Informatika',
            'phone'    => '081200000001',
            'prodi'    => 'D4 Teknik Informatika',
            'role'     => 'kaprodi',
            'password' => Hash::make('password'),
            'avatar'   => null,
        ]);

        // 2. KOORDINATOR (Official Ibu Radhiyatammardhiyyah)
        $koordinator = $this->upsertUser('koordinator', 'admin.magang@simagang.ac.id', [
            'name'     => 'Radhiyatammardhiyyah, S.S.T., M.Sc',
            'nip'      => '199001012015041001',
            'jabatan'  => 'Koordinator Program Magang',
            'phone'    => '081200000002',
            'prodi'    => 'D4 Teknik Informatika',
            'role'     => 'koordinator',
            'password' => Hash::make('password'),
            'avatar'   => null,
        ]);

        // 3. CDC
        $cdc = $this->upsertUser('cdc', 'cdc@simagang.test', [
            'name'     => 'Dewi Ratnasari, S.E.',
            'nip'      => '199205152016042001',
            'jabatan'  => 'Staff CDC',
            'phone'    => '081200000003',
            'prodi'    => 'Administrasi Bisnis',
            'role'     => 'cdc',
            'password' => Hash::make('password'),
            'avatar'   => null,
        ]);

        // 4. TU (Tata Usaha)
        $tu = $this->upsertUser('tu', 'tu@simagang.test', [
            'name'     => 'Budi Santoso, S.Sos.',
            'nip'      => '197512102000031001',
            'jabatan'  => 'Kepala Tata Usaha',
            'phone'    => '081200000004',
            'prodi'    => 'Administrasi Negara',
            'role'     => 'tu',
            'password' => Hash::make('password'),
            'avatar'   => null,
        ]);

        // =====================================================================
        // PHASE 3: DPL (Dosen Pembimbing Lapangan) — 3 orang
        // =====================================================================

        $dplData = [
            [
                'username' => 'dpl1',
                'name'     => 'Dr. Rina Handayani, M.T.',
                'email'    => 'dpl1@simagang.test',
                'nip'      => '198003152005012001',
                'jabatan'  => 'Dosen Pembimbing Lapangan',
                'phone'    => '081200000011',
            ],
            [
                'username' => 'dpl2',
                'name'     => 'Ir. Hendra Susanto, M.Eng.',
                'email'    => 'dpl2@simagang.test',
                'nip'      => '197711202003121002',
                'jabatan'  => 'Dosen Pembimbing Lapangan',
                'phone'    => '081200000012',
            ],
            [
                'username' => 'dpl3',
                'name'     => 'Dr. Yuli Astuti, S.Kom., M.Cs.',
                'email'    => 'dpl3@simagang.test',
                'nip'      => '198507102010012003',
                'jabatan'  => 'Dosen Pembimbing Lapangan',
                'phone'    => '081200000013',
            ],
        ];

        $dpls = [];
        foreach ($dplData as $d) {
            $username = $d['username'];
            $email = $d['email'];
            unset($d['username'], $d['email']);
            $dpls[] = $this->upsertUser(
                $username,
                $email,
                array_merge($d, [
                    'prodi'    => 'D4 Teknik Informatika',
                    'role'     => 'dpl',
                    'password' => Hash::make('password'),
                    'avatar'   => null,
                ])
            );
        }

        // =====================================================================
        // PHASE 4: Mentor Mitra — 3 orang dari 3 company berbeda
        // =====================================================================

        $company1 = Company::firstOrCreate(
            ['name' => 'PT Telkom Indonesia (Persero) Tbk - Digital Service Division'],
            [
                'address'         => 'Telkom Landmark Tower, Lt. 28, Jl. Jend. Gatot Subroto Kav. 52',
                'type'            => 'BUMN',
                'field'           => 'Telekomunikasi, Cloud & Software Engineering',
                'city'            => 'Jakarta Selatan',
                'quota'           => 10,
                'contact_person'  => 'Raditya Pratama',
                'contact_phone'   => '081233445566',
                'is_active'       => true,
                'is_approved'     => true,
            ]
        );

        $company2 = Company::firstOrCreate(
            ['name' => 'PT GoTo Gojek Tokopedia Tbk'],
            [
                'address'         => 'Pasaraya Blok M Gedung B Lt. 6-7, Jl. Iskandarsyah II No. 2',
                'type'            => 'swasta',
                'field'           => 'E-Commerce, Logistics & Fullstack Engineering',
                'city'            => 'Jakarta Selatan',
                'quota'           => 12,
                'contact_person'  => 'Kevin Sanjaya',
                'contact_phone'   => '081399887766',
                'is_active'       => true,
                'is_approved'     => true,
            ]
        );

        $company3 = Company::firstOrCreate(
            ['name' => 'PT Gamatechno Indonesia'],
            [
                'address'         => 'Jl. Kaliurang KM 5, Gang Pandega Padma No. 7',
                'type'            => 'swasta',
                'field'           => 'Teknologi',
                'city'            => 'Sleman',
                'quota'           => 8,
                'contact_person'  => 'Raditya Nugraha',
                'contact_phone'   => '081322114455',
                'is_active'       => true,
                'is_approved'     => true,
            ]
        );

        $mentorData = [
            [
                'username'   => 'mentor1',
                'name'       => 'Agus Prasetyo, S.T.',
                'email'      => 'mentor1@simagang.test',
                'jabatan'    => 'Senior Software Engineer',
                'phone'      => '081200000021',
                'company_id' => $company1->id,
            ],
            [
                'username'   => 'mentor2',
                'name'       => 'Sari Dewi Kusumawardani, S.Kom.',
                'email'      => 'mentor2@simagang.test',
                'jabatan'    => 'Product Manager',
                'phone'      => '081200000022',
                'company_id' => $company2->id,
            ],
            [
                'username'   => 'mentor3',
                'name'       => 'Bagas Wicaksono, M.T.',
                'email'      => 'mentor3@simagang.test',
                'jabatan'    => 'Tech Lead',
                'phone'      => '081200000023',
                'company_id' => $company3->id,
            ],
        ];

        $mentors = [];
        foreach ($mentorData as $m) {
            $username = $m['username'];
            $email = $m['email'];
            unset($m['username'], $m['email']);
            $mentors[] = $this->upsertUser(
                $username,
                $email,
                array_merge($m, [
                    'prodi'    => null,
                    'role'     => 'mentor_mitra',
                    'password' => Hash::make('password'),
                    'avatar'   => null,
                ])
            );
        }

        // =====================================================================
        // PHASE 5: Mahasiswa — 15 orang (5 kelompok @ 3 orang)
        // Berbagai tahap proses magang
        // =====================================================================

        $mahasiswaData = [
            // Kelompok 1 — Alpha (Tahap: approved_cdc, siap mendaftar)
            ['username' => 'mhs_alpha1', 'name' => 'Muhammad Habib Hanafi', 'nim' => '2024573010093', 'email' => 'rizki.pratama@simagang.test', 'semester' => 7, 'sks_lulus' => 125, 'ipk' => 3.85, 'angkatan' => '2022'],
            ['username' => 'mhs_alpha2', 'name' => 'Annisa Fitri Rahayu',    'nim' => '2022001002', 'email' => 'annisa.fitri@simagang.test',   'semester' => 7, 'sks_lulus' => 118, 'ipk' => 3.72, 'angkatan' => '2022'],
            ['username' => 'mhs_alpha3', 'name' => 'Dafa Ardiansyah',        'nim' => '2022001003', 'email' => 'dafa.ardi@simagang.test',       'semester' => 7, 'sks_lulus' => 112, 'ipk' => 3.60, 'angkatan' => '2022'],

            // Kelompok 2 — Beta (Tahap: diterima di perusahaan, magang aktif)
            ['username' => 'mhs_beta1', 'name' => 'Kevin Ramadhani',         'nim' => '2022002001', 'email' => 'kevin.rama@simagang.test',      'semester' => 6, 'sks_lulus' => 100, 'ipk' => 3.45, 'angkatan' => '2022'],
            ['username' => 'mhs_beta2', 'name' => 'Laila Nurul Hidayah',     'nim' => '2022002002', 'email' => 'laila.nurul@simagang.test',     'semester' => 6, 'sks_lulus' => 97,  'ipk' => 3.55, 'angkatan' => '2022'],
            ['username' => 'mhs_beta3', 'name' => 'Rafi Alfarizi',           'nim' => '2022002003', 'email' => 'rafi.alfarizi@simagang.test',   'semester' => 6, 'sks_lulus' => 95,  'ipk' => 3.30, 'angkatan' => '2022'],

            // Kelompok 3 — Gamma (Tahap: selesai magang, nilai masuk)
            ['username' => 'mhs_gamma1', 'name' => 'Putri Oktaviani Dewi',   'nim' => '2022003001', 'email' => 'putri.okt@simagang.test',       'semester' => 7, 'sks_lulus' => 130, 'ipk' => 3.90, 'angkatan' => '2022'],
            ['username' => 'mhs_gamma2', 'name' => 'Farhan Maulana',         'nim' => '2022003002', 'email' => 'farhan.maulana@simagang.test',   'semester' => 7, 'sks_lulus' => 122, 'ipk' => 3.65, 'angkatan' => '2022'],
            ['username' => 'mhs_gamma3', 'name' => 'Siti Nurhaliza Zahra',   'nim' => '2022003003', 'email' => 'siti.zahra@simagang.test',       'semester' => 7, 'sks_lulus' => 119, 'ipk' => 3.78, 'angkatan' => '2022'],

            // Kelompok 4 — Delta (Tahap: dokumen diajukan, menunggu verifikasi)
            ['username' => 'mhs_delta1', 'name' => 'Bima Sakti Wibowo',      'nim' => '2023001001', 'email' => 'bima.sakti@simagang.test',      'semester' => 5, 'sks_lulus' => 88,  'ipk' => 3.10, 'angkatan' => '2023'],
            ['username' => 'mhs_delta2', 'name' => 'Citra Ayu Lestari',      'nim' => '2023001002', 'email' => 'citra.ayu@simagang.test',       'semester' => 5, 'sks_lulus' => 85,  'ipk' => 3.22, 'angkatan' => '2023'],
            ['username' => 'mhs_delta3', 'name' => 'Dimas Prayoga',          'nim' => '2023001003', 'email' => 'dimas.prayoga@simagang.test',   'semester' => 5, 'sks_lulus' => 82,  'ipk' => 2.95, 'angkatan' => '2023'],

            // Kelompok 5 — Epsilon (Tahap: draft dokumen, belum submit)
            ['username' => 'mhs_eps1', 'name' => 'Elsa Puspita Sari',        'nim' => '2023002001', 'email' => 'elsa.puspita@simagang.test',    'semester' => 5, 'sks_lulus' => 84,  'ipk' => 3.40, 'angkatan' => '2023'],
            ['username' => 'mhs_eps2', 'name' => 'Faiz Ramadhan Putra',      'nim' => '2023002002', 'email' => 'faiz.ramadhan@simagang.test',   'semester' => 5, 'sks_lulus' => 80,  'ipk' => 2.85, 'angkatan' => '2023'],
            ['username' => 'mhs_eps3', 'name' => 'Gita Maharani',            'nim' => '2023002003', 'email' => 'gita.maharani@simagang.test',   'semester' => 5, 'sks_lulus' => 83,  'ipk' => 3.15, 'angkatan' => '2023'],
        ];

        $mahasiswaUsers = [];
        foreach ($mahasiswaData as $mhs) {
            $username = $mhs['username'];
            $email = $mhs['email'];
            unset($mhs['username'], $mhs['email']);
            $mahasiswaUsers[] = $this->upsertUser(
                $username,
                $email,
                [
                    'name'      => $mhs['name'],
                    'nim'       => $mhs['nim'],
                    'phone'     => '0821' . rand(10000000, 99999999),
                    'prodi'     => 'D4 Teknik Informatika',
                    'angkatan'  => $mhs['angkatan'],
                    'semester'  => $mhs['semester'],
                    'sks_lulus' => $mhs['sks_lulus'],
                    'ipk'       => $mhs['ipk'],
                    'role'      => 'mahasiswa',
                    'password'  => Hash::make('password'),
                    'avatar'    => null,
                ]
            );
        }

        // =====================================================================
        // PHASE 6: File Fisik Dokumen Demo, Kelompok, Dokumen, Pengajuan, dan Evaluasi
        // =====================================================================
        $this->cdcDemoUser = $cdc;
        $this->tuDemoUser = $tu;
        $this->demoDocPaths = $this->prepareDemoDocumentFiles($mahasiswaUsers[0]);

        // Kelompok 1 — Alpha: dokumen approved_cdc, belum ada pengajuan
        $this->createGroupWithDocuments(
            $mahasiswaUsers[0], [$mahasiswaUsers[1], $mahasiswaUsers[2]],
            'Tim Alpha Innovate', 'approved_cdc',
            null, null, null
        );

        // Kelompok 2 — Beta: magang aktif di Telkom, DPL assigned, mentor assigned
        $this->createGroupWithApplication(
            $mahasiswaUsers[3], [$mahasiswaUsers[4], $mahasiswaUsers[5]],
            'Tim Beta CloudOps', $company1->id, 'diterima',
            $dpls[0]->id, $mentors[0]->id
        );

        // Kelompok 3 — Gamma: magang selesai, nilai sudah diinput
        $this->createGroupWithEvaluation(
            $mahasiswaUsers[6], [$mahasiswaUsers[7], $mahasiswaUsers[8]],
            'Tim Gamma DataSpark', $company2->id,
            $dpls[1]->id, $mentors[1]->id
        );

        // Kelompok 4 — Delta: dokumen submitted, menunggu verifikasi koordinator
        $this->createGroupWithDocuments(
            $mahasiswaUsers[9], [$mahasiswaUsers[10], $mahasiswaUsers[11]],
            'Tim Delta Pioneer', 'submitted',
            null, null, null
        );

        // Kelompok 5 — Epsilon: dokumen masih draft
        $this->createGroupWithDocuments(
            $mahasiswaUsers[12], [$mahasiswaUsers[13], $mahasiswaUsers[14]],
            'Tim Epsilon Start', 'draft',
            null, null, null
        );

        // =====================================================================
        // PHASE 7: Panggil interaction seeder untuk forum / legacy
        // =====================================================================
        $this->call([
            MagangInteractionSeeder::class,
        ]);

        // =====================================================================
        // PHASE 7B: Dokumen & Surat PDF Fisik Tambahan (Total >= 10 mahasiswa approved_cdc)
        // =====================================================================
        $extraIssuedEmails = [
            'aditya@mahasiswa.ac.id', // Tim Cakrawala (Ketua) -> approved_cdc (#10)
            'nadia@mahasiswa.ac.id',  // Tim Cakrawala (Anggota) -> approved_cdc (#11)
            'habib@mahasiswa.ac.id',  // DevForce Alpha (Ketua) -> approved_cdc (#12)
        ];

        foreach ($extraIssuedEmails as $idx => $extraEmail) {
            $extraStudent = User::where('email', $extraEmail)->first();
            if (!$extraStudent) {
                continue;
            }

            $activeGroup = $extraStudent->currentActiveGroup();
            $groupMembers = $activeGroup
                ? $activeGroup->activeMembers()->with('user')->get()->pluck('user')->filter()->values()
                : collect([$extraStudent]);
            $targetCompany = $activeGroup?->latestApplication?->company?->name
                ?? $company1->name;

            $doc = InitialStudentDocument::updateOrCreate(
                ['user_id' => $extraStudent->id],
                [
                    'krs_file'            => $this->demoDocPaths['krs_file'],
                    'cv_file'             => $this->demoDocPaths['cv_file'],
                    'proposal_file'       => $this->demoDocPaths['proposal_file'],
                    'ukt_proof_file'      => $this->demoDocPaths['ukt_proof_file'],
                    'status'              => InitialStudentDocument::STATUS_APPROVED_CDC,
                    'tu_letter_issued_at' => now()->subDays(4 - min($idx, 2)),
                    'cdc_verified_at'     => now()->subDays(3 - min($idx, 2)),
                ]
            );

            $this->issueOfficialDemoLetters($doc, $extraStudent, $groupMembers, $targetCompany);
        }

        // 1 contoh berkas terverifikasi Koordinator yang siap diterbitkan Surat Pengantar TU -> CDC
        if ($pendingTuStudent = User::where('email', 'fauzi@mahasiswa.ac.id')->first()) {
            InitialStudentDocument::updateOrCreate(
                ['user_id' => $pendingTuStudent->id],
                [
                    'krs_file'                 => $this->demoDocPaths['krs_file'],
                    'cv_file'                  => $this->demoDocPaths['cv_file'],
                    'proposal_file'            => $this->demoDocPaths['proposal_file'],
                    'ukt_proof_file'           => $this->demoDocPaths['ukt_proof_file'],
                    'status'                   => InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR,
                    'tu_letter_issued_at'      => null,
                    'tu_letter_path'           => null,
                    'cdc_verified_at'          => null,
                    'introduction_letter_path' => null,
                ]
            );
        }

        // Data demo lanjutan: antrean siap CDC, E-Logbook, Laporan Akhir/Sidang, Verifikasi LoA, & Pengaduan Darurat
        $this->seedExtendedDemoWorkflows();

        // =====================================================================
        // PHASE 8: Demo Document Verifications (QR Code Digital Seal)
        // =====================================================================
        DocumentVerification::updateOrCreate(
            ['verification_code' => 'SPM-ALPHA-2026'],
            [
                'document_type'   => 'surat_pengantar',
                'document_title'  => 'Surat Pengantar Magang CDC',
                'document_number' => 'SPM/CDC/20261120/' . $mahasiswaUsers[0]->nim,
                'user_id'         => $mahasiswaUsers[0]->id,
                'student_name'    => $mahasiswaUsers[0]->name,
                'student_nim'     => $mahasiswaUsers[0]->nim,
                'student_prodi'   => 'D4 Teknik Informatika',
                'company_name'    => $company1->name,
                'signatory_name'  => $cdc->name,
                'signatory_nip'   => $cdc->nip,
                'signatory_title' => $cdc->jabatan,
                'issued_at'       => now()->subDays(5),
            ]
        );

        DocumentVerification::updateOrCreate(
            ['verification_code' => 'ST-DPL-BETA-2026'],
            [
                'document_type'   => 'surat_tugas_dpl',
                'document_title'  => 'Surat Tugas Dosen Pembimbing Lapangan',
                'document_number' => 'ST/DPL/20261120/198003152005012001',
                'user_id'         => $dpls[0]->id,
                'student_name'    => 'Kevin Ramadhani (Tim Beta CloudOps)',
                'student_nim'     => '2022002001',
                'student_prodi'   => 'D4 Teknik Informatika',
                'company_name'    => $company1->name,
                'signatory_name'  => $koordinator->name,
                'signatory_nip'   => $koordinator->nip,
                'signatory_title' => $koordinator->jabatan,
                'issued_at'       => now()->subDays(10),
            ]
        );

        DocumentVerification::updateOrCreate(
            ['verification_code' => 'BA-NILAI-GAMMA-2026'],
            [
                'document_type'   => 'berita_acara_nilai',
                'document_title'  => 'Berita Acara Rekapitulasi Nilai Magang',
                'document_number' => 'BA-NILAI/20261120/GAMMA',
                'user_id'         => $kaprodi->id,
                'student_name'    => 'Putri Oktaviani Dewi (Tim Gamma DataSpark)',
                'student_nim'     => '2022003001',
                'student_prodi'   => 'D4 Teknik Informatika',
                'company_name'    => $company2->name,
                'signatory_name'  => $kaprodi->name,
                'signatory_nip'   => $kaprodi->nip,
                'signatory_title' => $kaprodi->jabatan,
                'issued_at'       => now()->subDays(2),
            ]
        );
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function createGroupWithDocuments(
        User $leader,
        array $members,
        string $groupName,
        string $docStatus,
        ?int $dplId,
        ?int $mentorId,
        ?int $companyId
    ): Group {
        $group = Group::firstOrCreate(
            ['name' => $groupName],
            [
                'leader_id'   => $leader->id,
                'max_members' => 3,
                'is_open'     => false,
                'is_active'   => true,
            ]
        );

        // Leader membership
        GroupMember::firstOrCreate(
            ['group_id' => $group->id, 'user_id' => $leader->id],
            ['status' => 'aktif', 'joined_at' => now()->subDays(30)]
        );

        // Other members
        foreach ($members as $member) {
            GroupMember::firstOrCreate(
                ['group_id' => $group->id, 'user_id' => $member->id],
                ['status' => 'aktif', 'joined_at' => now()->subDays(28)]
            );
        }

        $demoPaths = $this->demoDocPaths;
        if (empty($demoPaths)) {
            $demoPaths = $this->prepareDemoDocumentFiles($leader);
        }

        $companyName = $companyId
            ? (Company::find($companyId)?->name ?? 'Mitra Program Magang')
            : 'PT Telkom Indonesia (Persero) Tbk - Digital Service Division';
        $activeGroupMembers = $group->activeMembers()->with('user')->get()->pluck('user')->filter()->values();

        // Create documents for all members including leader
        foreach (array_merge([$leader], $members) as $user) {
            $doc = InitialStudentDocument::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'krs_file'            => $demoPaths['krs_file'],
                    'cv_file'             => $demoPaths['cv_file'],
                    'proposal_file'       => $demoPaths['proposal_file'],
                    'ukt_proof_file'      => $demoPaths['ukt_proof_file'],
                    'status'              => $docStatus,
                    'tu_letter_issued_at' => $docStatus === InitialStudentDocument::STATUS_APPROVED_CDC ? now()->subDays(6) : null,
                    'cdc_verified_at'     => $docStatus === InitialStudentDocument::STATUS_APPROVED_CDC ? now()->subDays(5) : null,
                ]
            );

            if ($docStatus === InitialStudentDocument::STATUS_APPROVED_CDC) {
                $this->issueOfficialDemoLetters($doc, $user, $activeGroupMembers, $companyName);
            }
        }

        return $group;
    }

    /**
     * Lengkapi data demo lanjutan secara idempoten agar seluruh portal 7 role memiliki
     * antrean, berkas PDF fisik privat ('local' disk), dan aksi UI yang dapat diklik.
     */
    private function seedExtendedDemoWorkflows(): void
    {
        // 1. Portal CDC: 1 berkas terverifikasi Koordinator yang SUDAH memiliki Surat Pengantar TU ke CDC
        if ($spbeLeader = User::where('email', 'spbe1@mahasiswa.ac.id')->first()) {
            $spbeGroup = Group::where('name', 'Tim Nusantara SPBE')
                ->with(['activeMembers.user', 'latestApplication.company'])
                ->first();
            $spbeMembers = $spbeGroup?->activeMembers->pluck('user')->filter()->values();
            if (!$spbeMembers || $spbeMembers->isEmpty()) {
                $spbeMembers = collect([$spbeLeader]);
            }

            $spbeCompanyName = $spbeGroup?->latestApplication?->company?->name
                ?? 'Dinas Komunikasi Informatika dan Statistik Provinsi';
            $safeNim = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($spbeLeader->nim ?? $spbeLeader->id))
                ?: (string) $spbeLeader->id;
            $tuCdcPath = "tu-letters/{$spbeLeader->id}/surat-pengantar-cdc-{$safeNim}.pdf";
            $tuIssuedAt = Carbon::now()->subHours(4);

            $spbeDoc = InitialStudentDocument::updateOrCreate(
                ['user_id' => $spbeLeader->id],
                [
                    'krs_file'                 => $this->demoDocPaths['krs_file'],
                    'cv_file'                  => $this->demoDocPaths['cv_file'],
                    'proposal_file'            => $this->demoDocPaths['proposal_file'],
                    'ukt_proof_file'           => $this->demoDocPaths['ukt_proof_file'],
                    'status'                   => InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR,
                    'tu_letter_issued_at'      => $tuIssuedAt,
                    'tu_letter_path'           => $tuCdcPath,
                    'cdc_verified_at'          => null,
                    'introduction_letter_path' => null,
                ]
            );

            if (!Storage::disk('local')->exists($tuCdcPath)) {
                $tuPdf = Pdf::loadView('pdf.surat_pengantar_cdc', [
                    'student'      => $spbeLeader,
                    'document'     => $spbeDoc,
                    'groupMembers' => $spbeMembers,
                    'companyName'  => $spbeCompanyName,
                    'issuedAt'     => $tuIssuedAt->translatedFormat('d F Y'),
                    'issuedBy'     => $this->tuDemoUser?->name ?? 'Budi Santoso, S.Sos.',
                ])->setPaper('a4', 'portrait');

                Storage::disk('local')->put($tuCdcPath, $tuPdf->output());
                Storage::disk('public')->delete($tuCdcPath);
            }
        }

        $dpl3 = User::where('email', 'dpl3@simagang.test')->first();
        $appBeta = Group::where('name', 'Tim Beta CloudOps')->first()?->applications()->where('status', 'diterima')->first();
        $appDataGov = Group::where('name', 'DataGov Analytics')->first()?->applications()->where('status', 'diterima')->first();
        $appFintech = Group::where('name', 'FinTech Innovators')->first()?->applications()->where('status', 'diterima')->first();
        $appGamma = Group::where('name', 'Tim Gamma DataSpark')->first()?->applications()->where('status', 'selesai')->first();

        // 2. E-Logbook Harian: isi riwayat tervalidasi & menunggu konfirmasi mentor untuk Tim Beta CloudOps
        if ($appBeta) {
            $betaUsers = User::whereIn('email', [
                'kevin.rama@simagang.test',
                'laila.nurul@simagang.test',
                'rafi.alfarizi@simagang.test',
            ])->get()->keyBy('email');

            $logbookRows = [
                [
                    'email' => 'kevin.rama@simagang.test',
                    'days_ago' => 5,
                    'in' => '08:00',
                    'out' => '17:00',
                    'status' => 'hadir',
                    'ack' => true,
                    'desc' => 'Setup environment Docker & CI/CD pipeline staging untuk layanan microservice Telkom CloudOps.',
                ],
                [
                    'email' => 'kevin.rama@simagang.test',
                    'days_ago' => 3,
                    'in' => '08:05',
                    'out' => '17:10',
                    'status' => 'hadir',
                    'ack' => false,
                    'desc' => 'Implementasi endpoint health-check REST API dan integrasi metrik Prometheus & Grafana.',
                ],
                [
                    'email' => 'kevin.rama@simagang.test',
                    'days_ago' => 1,
                    'in' => '08:00',
                    'out' => '17:00',
                    'status' => 'hadir',
                    'ack' => false,
                    'desc' => 'Optimasi indeks kueri PostgreSQL dan penyusunan dokumentasi teknis OpenAPI v3.',
                ],
                [
                    'email' => 'laila.nurul@simagang.test',
                    'days_ago' => 4,
                    'in' => '08:10',
                    'out' => '17:00',
                    'status' => 'hadir',
                    'ack' => true,
                    'desc' => 'Audit konfigurasi IAM dan otomasi provisioning infrastruktur sandbox menggunakan Terraform.',
                ],
                [
                    'email' => 'laila.nurul@simagang.test',
                    'days_ago' => 2,
                    'in' => '09:00',
                    'out' => '13:00',
                    'status' => 'izin',
                    'ack' => false,
                    'desc' => 'Mengikuti sesi bimbingan akademik progres magang bersama DPL di kampus.',
                ],
                [
                    'email' => 'rafi.alfarizi@simagang.test',
                    'days_ago' => 2,
                    'in' => '08:00',
                    'out' => '17:05',
                    'status' => 'hadir',
                    'ack' => false,
                    'desc' => 'Pengujian load-testing API gateway dengan k6 serta analisis bottleneck latensi.',
                ],
            ];

            foreach ($logbookRows as $row) {
                $student = $betaUsers->get($row['email']);
                if (!$student) {
                    continue;
                }

                $dateStr = Carbon::today()->subDays($row['days_ago'])->toDateString();
                $payload = [
                    'application_id'       => $appBeta->id,
                    'user_id'              => $student->id,
                    'date'                 => $dateStr,
                    'time_in'              => $row['in'],
                    'time_out'             => $row['out'],
                    'attendance_status'    => $row['status'],
                    'activity_description' => $row['desc'],
                    'photo_proof'          => null,
                    'is_acknowledged'      => $row['ack'],
                ];

                $existingLog = DailyLogbook::where('application_id', $appBeta->id)
                    ->where('user_id', $student->id)
                    ->whereDate('date', $dateStr)
                    ->first();

                if ($existingLog) {
                    $existingLog->update($payload);
                } else {
                    DailyLogbook::create($payload);
                }
            }
        }

        // 3. Laporan Akhir & Jadwal Sidang (belum_daftar, terdaftar, terjadwal, selesai)
        foreach ([$appDataGov, $appFintech] as $dpl3App) {
            if ($dpl3App && !$dpl3App->dpl_id && $dpl3) {
                $dpl3App->update(['dpl_id' => $dpl3->id]);
            }
        }

        // Pastikan seluruh kelompok yang sudah memiliki DPL mengantongi PDF fisik Surat Tugas DPL
        $this->ensureDplAssignmentLetters(
            collect([$appBeta, $appDataGov, $appFintech, $appGamma])->filter()->values()
        );

        $reportScenarios = [
            [
                'app' => $appBeta,
                'user_email' => 'kevin.rama@simagang.test',
                'filename' => 'laporan-akhir-tim-beta-cloudops.pdf',
                'title' => 'Implementasi Observability & Automasi CI/CD Microservice pada Layanan Telkom CloudOps',
                'repo_url' => 'https://github.com/simagang-demo/beta-cloudops-observability',
                'demo_url' => 'https://cloudops-demo.simagang.local',
                'mentor_approval_status' => 'pending',
                'mentor_feedback' => null,
                'mentor_approved_at' => null,
                'dpl_approval_status' => 'pending',
                'dpl_feedback' => null,
                'dpl_approved_at' => null,
                'defense_status' => 'belum_daftar',
                'defense_date' => null,
                'defense_room' => null,
            ],
            [
                'app' => $appDataGov,
                'user_email' => 'reza@mahasiswa.ac.id',
                'filename' => 'laporan-akhir-datagov-analytics.pdf',
                'title' => 'Perancangan Dashboard Analitik Perencanaan Wilayah SPBE Berbasis Data Spasial Bappeda',
                'repo_url' => 'https://github.com/simagang-demo/datagov-spbe-analytics',
                'demo_url' => 'https://spbe-analytics.simagang.local',
                'mentor_approval_status' => 'approved',
                'mentor_feedback' => 'Laporan telah sesuai dengan implementasi dashboard analitik pada divisi SPBE Bappeda.',
                'mentor_approved_at' => Carbon::now()->subDays(2),
                'dpl_approval_status' => 'approved',
                'dpl_feedback' => 'Struktur bab, metodologi, dan hasil pengujian sistem sudah layak diseminarkan.',
                'dpl_approved_at' => Carbon::now()->subDay(),
                'defense_status' => 'terdaftar',
                'defense_date' => null,
                'defense_room' => null,
            ],
            [
                'app' => $appFintech,
                'user_email' => 'dimas@mahasiswa.ac.id',
                'filename' => 'laporan-akhir-fintech-innovators.pdf',
                'title' => 'Arsitektur Open API Rekonsiliasi Transaksi Digital Banking Berbasis Event-Driven',
                'repo_url' => 'https://github.com/simagang-demo/fintech-open-api',
                'demo_url' => 'https://fintech-demo.simagang.local',
                'mentor_approval_status' => 'approved',
                'mentor_feedback' => 'Dokumentasi kontrak API dan skenario mitigasi idempotency sudah lengkap.',
                'mentor_approved_at' => Carbon::now()->subDays(4),
                'dpl_approval_status' => 'approved',
                'dpl_feedback' => 'Disetujui untuk mengikuti jadwal sidang seminar hasil magang.',
                'dpl_approved_at' => Carbon::now()->subDays(3),
                'defense_status' => 'terjadwal',
                'defense_date' => Carbon::now()->addDays(4)->setTime(13, 0),
                'defense_room' => 'Ruang Sidang TI-204 / Gd. Kuliah Utama',
            ],
            [
                'app' => $appGamma,
                'user_email' => 'putri.okt@simagang.test',
                'filename' => 'laporan-akhir-tim-gamma-dataspark.pdf',
                'title' => 'Optimasi Pipeline ETL & Segmentasi Pelanggan Real-Time Menggunakan Apache Spark',
                'repo_url' => 'https://github.com/simagang-demo/gamma-dataspark-etl',
                'demo_url' => 'https://dataspark-demo.simagang.local',
                'mentor_approval_status' => 'approved',
                'mentor_feedback' => 'Implementasi pipeline ETL stabil dan menurunkan latensi batch hingga 42%.',
                'mentor_approved_at' => Carbon::now()->subDays(7),
                'dpl_approval_status' => 'approved',
                'dpl_feedback' => 'Sidang telah terlaksana dengan baik, revisi minor telah diselesaikan.',
                'dpl_approved_at' => Carbon::now()->subDays(6),
                'defense_status' => 'selesai',
                'defense_date' => Carbon::now()->subDays(3)->setTime(10, 0),
                'defense_room' => 'Ruang Sidang Utama TI-301',
            ],
        ];

        foreach ($reportScenarios as $item) {
            $app = $item['app'];
            $author = User::where('email', $item['user_email'])->first() ?? $app?->group?->leader;
            if (!$app || !$author) {
                continue;
            }

            $reportPath = "reports/{$app->id}/{$item['filename']}";
            $this->ensurePrivatePdfFromHtml(
                relativePath: $reportPath,
                title: 'DRAF LAPORAN AKHIR MAGANG INDUSTRI',
                subtitle: $item['title'],
                metaRows: [
                    'Kelompok / Tim' => $app->group?->name ?? '-',
                    'Penulis Utama'  => "{$author->name} (" . ($author->nim ?? '-') . ')',
                    'Instansi Mitra' => $app->company?->name ?? '-',
                    'Status Sidang'  => strtoupper($item['defense_status']),
                ],
                bodyHtml: '<p><strong>Abstrak Eksekutif:</strong> Dokumen laporan akhir ini mendokumentasikan perancangan, implementasi, pengujian sistem, serta evaluasi pencapaian kompetensi selama pelaksanaan Praktik Kerja Lapangan / Magang Industri pada unit kerja mitra terkait.</p>'
                    . '<p><strong>Daftar Ringkas Bab:</strong> (1) Pendahuluan &amp; Profil Mitra, (2) Analisis Kebutuhan &amp; Arsitektur Sistem, (3) Implementasi Modul Utama &amp; Integrasi Pengujian, serta (4) Kesimpulan dan Rekomendasi Pengembangan Lanjutan.</p>'
            );

            InternshipReport::updateOrCreate(
                ['application_id' => $app->id],
                [
                    'user_id'                => $author->id,
                    'title'                  => $item['title'],
                    'report_file'            => $reportPath,
                    'repo_url'               => $item['repo_url'],
                    'demo_url'               => $item['demo_url'],
                    'mentor_approval_status' => $item['mentor_approval_status'],
                    'mentor_feedback'        => $item['mentor_feedback'],
                    'mentor_approved_at'     => $item['mentor_approved_at'],
                    'dpl_approval_status'    => $item['dpl_approval_status'],
                    'dpl_feedback'           => $item['dpl_feedback'],
                    'dpl_approved_at'        => $item['dpl_approved_at'],
                    'defense_status'         => $item['defense_status'],
                    'defense_date'           => $item['defense_date'],
                    'defense_room'           => $item['defense_room'],
                ]
            );
        }

        // 4. Verifikasi LoA (Koordinator): Tim Alpha Innovate menunggu verifikasi LoA & aktivasi mentor
        $alphaGroup = Group::where('name', 'Tim Alpha Innovate')->first();
        $appAlpha = $alphaGroup?->applications()->where('status', 'menunggu')->first();
        if (!$appAlpha && $alphaGroup && !$alphaGroup->applications()->exists()) {
            $gotoCompany = Company::where('name', 'LIKE', '%GoTo%')->first();
            if ($gotoCompany) {
                $appAlpha = InternshipApplication::create([
                    'group_id'          => $alphaGroup->id,
                    'company_id'        => $gotoCompany->id,
                    'status'            => 'menunggu',
                    'applied_at'        => Carbon::now()->subDays(2),
                    'deadline_reminder' => Carbon::now()->addDays(12),
                    'notes'             => 'Pengajuan magang Tim Alpha Innovate untuk posisi Platform & Cloud Engineering.',
                ]);
            }
        }
        if ($appAlpha && $appAlpha->mentor_id === null) {
            $loaPath = "loa/{$appAlpha->id}/loa-penerimaan-resmi-tim-alpha.pdf";
            $this->ensurePrivatePdfFromHtml(
                relativePath: $loaPath,
                title: 'LETTER OF ACCEPTANCE (LOA) MAGANG',
                subtitle: $appAlpha->company?->name ?? 'PT GoTo Gojek Tokopedia Tbk',
                metaRows: [
                    'Nomor Referensi'  => 'HR/INT-GOTO/2026/' . str_pad((string) $appAlpha->id, 4, '0', STR_PAD_LEFT),
                    'Kelompok Diterima' => 'Tim Alpha Innovate (3 Mahasiswa)',
                    'Divisi Penempatan' => 'Platform & Cloud Engineering',
                    'Calon Mentor'     => 'Hendrik Widjaja, S.Kom. (hendrik.widjaja@goto-demo.test)',
                ],
                bodyHtml: '<p>Dengan ini manajemen <strong>PT GoTo Gojek Tokopedia Tbk</strong> menyatakan bahwa kelompok mahasiswa <strong>Tim Alpha Innovate</strong> (Muhammad Habib Hanafi, Annisa Fitri Rahayu, dan Bagus Setiawan) <strong>DITERIMA</strong> untuk melaksanakan program magang industri periode semester berjalan.</p>'
                    . '<p>Surat penerimaan resmi (LoA) ini diterbitkan untuk diproses verifikasi oleh Koordinator Magang Program Studi serta aktivasi akun Pembimbing Lapangan Industri.</p>'
            );

            $mentorTag = '[MENTOR_DATA]:' . json_encode([
                'name'    => 'Hendrik Widjaja, S.Kom.',
                'email'   => 'hendrik.widjaja@goto-demo.test',
                'phone'   => '081398765011',
                'jabatan' => 'Engineering Manager - Platform',
            ]);
            $baseNotes = 'Pengajuan magang Tim Alpha Innovate telah memperoleh LoA resmi dari PT GoTo Gojek Tokopedia Tbk.';
            $cleanNotes = preg_replace('/\s*\[MENTOR_DATA\]:\{.+?\}/', '', (string) $appAlpha->notes);
            $notesPrefix = trim($cleanNotes) !== '' ? trim($cleanNotes) : $baseNotes;

            $appAlpha->update([
                'loa_file'        => $loaPath,
                'loa_uploaded_at' => Carbon::now()->subHours(6),
                'notes'           => "{$notesPrefix}\n{$mentorTag}",
            ]);
        }

        // 5. Pengaduan Darurat (Koordinator): 1 laporan terbuka dengan lampiran PDF privat
        $betaComplainant = User::where('email', 'rafi.alfarizi@simagang.test')->first();
        if ($betaComplainant && $appBeta) {
            $complaintPath = "complaints/{$betaComplainant->id}/kronologi-pengaduan-darurat.pdf";
            $this->ensurePrivatePdfFromHtml(
                relativePath: $complaintPath,
                title: 'LAMPIRAN BUKTI PENGADUAN DARURAT MAHASISWA',
                subtitle: 'Kanal Pengaduan Rahasia Koordinator Magang',
                metaRows: [
                    'Nama Pelapor'   => "{$betaComplainant->name} ({$betaComplainant->nim})",
                    'Instansi Mitra' => $appBeta->company?->name ?? 'PT Telkom Indonesia',
                    'Kelompok'       => 'Tim Beta CloudOps',
                    'Tanggal Lapor'  => Carbon::now()->subHours(3)->translatedFormat('d F Y H:i'),
                ],
                bodyHtml: '<p><strong>Ringkasan Kronologi:</strong> Mahasiswa pelapor menerima penjadwalan jaga operasional malam (pukul 21.00 - 03.00 WIB) pada akhir pekan di luar jam kerja magang yang disepakati pada proposal awal dan tanpa pendampingan pembimbing lapangan.</p>'
                    . '<p><strong>Permohonan Tindak Lanjut:</strong> Mohon mediasi resmi dari Koordinator Magang Program Studi kepada HR/Mentor mitra agar beban kerja kembali disesuaikan dengan kesepakatan kurikulum magang.</p>'
            );

            EmergencyComplaint::updateOrCreate(
                [
                    'user_id'    => $betaComplainant->id,
                    'company_id' => $appBeta->company_id,
                    'title'      => 'Ketidaksesuaian Jam Kerja & Tugas di Luar Ruang Lingkup Proposal',
                ],
                [
                    'description'          => "Yth. Koordinator Magang,\nSaya melaporkan adanya penugasan shift pemeliharaan server tengah malam pada akhir pekan yang diwajibkan tanpa pendampingan mentor maupun kesesuaian dengan jam kerja resmi pada proposal magang kami. Mohon mediasi dan arahan tindak lanjut dari Program Studi.",
                    'attachment_file'      => $complaintPath,
                    'status'               => EmergencyComplaint::STATUS_OPEN,
                    'coordinator_response' => null,
                    'resolved_at'          => null,
                ]
            );
        }
    }

    /**
     * Terbitkan PDF Surat Tugas DPL ber-QR Code di disk privat ('local') dan tautkan ke tag [DPL_LETTER].
     *
     * @param \Illuminate\Support\Collection<int, InternshipApplication> $applications
     */
    private function ensureDplAssignmentLetters($applications): void
    {
        $koordinator = User::where('role', 'koordinator')->orderBy('id')->first();

        foreach ($applications as $app) {
            $app->loadMissing(['dpl', 'company', 'group.activeUsers', 'group.activeMembers.user', 'group.leader']);
            if (!$app->dpl) {
                continue;
            }

            $verifyCode = "ST-DPL-APP-{$app->id}";
            $verifyUrl  = url("/verify-letter/{$verifyCode}");
            $dplPath    = "dpl-letters/surat-tugas-dpl-{$app->dpl_id}-app-{$app->id}.pdf";
            $leader     = $app->group?->leader;

            DocumentVerification::updateOrCreate(
                ['verification_code' => $verifyCode],
                [
                    'document_type'   => 'surat_tugas_dpl',
                    'document_title'  => 'Surat Tugas Dosen Pembimbing Lapangan',
                    'document_number' => 'ST-DPL/' . now()->format('Y') . '/' . str_pad((string) $app->id, 4, '0', STR_PAD_LEFT),
                    'user_id'         => $app->dpl_id,
                    'student_name'    => $leader?->name ?? ($app->group?->name ?? '-'),
                    'student_nim'     => $leader?->nim ?? '-',
                    'student_prodi'   => $leader?->prodi ?? 'Teknik Informatika',
                    'company_name'    => $app->company?->name ?? '-',
                    'signatory_name'  => $koordinator?->name ?? 'Koordinator Program Magang',
                    'signatory_nip'   => $koordinator?->nip ?? '-',
                    'signatory_title' => 'Koordinator Program Magang',
                    'issued_at'       => Carbon::now()->subDays(5),
                ]
            );

            Storage::disk('public')->delete($dplPath);
            if (!Storage::disk('local')->exists($dplPath)) {
                $pdf = Pdf::loadView('pdf.surat_tugas_dpl', [
                    'application'    => $app,
                    'dpl'            => $app->dpl,
                    'company'        => $app->company,
                    'group'          => $app->group,
                    'verifyCode'     => $verifyCode,
                    'verifyUrl'      => $verifyUrl,
                    'qrCode'         => QrCodeService::svgBase64($verifyUrl, 95),
                    'issuedAt'       => Carbon::now()->subDays(5)->translatedFormat('d F Y'),
                    'issuedBy'       => $koordinator?->name ?? 'Koordinator Program Magang',
                    'kota'           => config('app.kota_kampus', 'Kota Kampus'),
                    'nipCoordinator' => $koordinator?->nip ?? null,
                ])->setPaper('a4', 'portrait');

                Storage::disk('local')->put($dplPath, $pdf->output());
            }

            $tag = "[DPL_LETTER]:{$dplPath}";
            $currentNotes = (string) ($app->notes ?? '');
            if (preg_match('/\[DPL_LETTER\]:.+/', $currentNotes)) {
                $updatedNotes = (string) preg_replace('/\[DPL_LETTER\]:.+/', $tag, $currentNotes, 1);
            } else {
                $updatedNotes = trim($currentNotes) !== '' ? trim($currentNotes) . "\n{$tag}" : $tag;
            }

            if ($updatedNotes !== $currentNotes) {
                $app->update(['notes' => $updatedNotes]);
            }
        }
    }

    /**
     * Generate file PDF formal sederhana ke disk privat ('local') secara idempoten.
     *
     * @param array<string, string> $metaRows
     */
    private function ensurePrivatePdfFromHtml(
        string $relativePath,
        string $title,
        string $subtitle,
        array $metaRows,
        string $bodyHtml
    ): void {
        Storage::disk('public')->delete($relativePath);
        if (Storage::disk('local')->exists($relativePath)) {
            return;
        }

        $rowsHtml = '';
        foreach ($metaRows as $label => $value) {
            $rowsHtml .= '<tr><td style="padding:5px 8px;border:1px solid #cbd5e1;background:#f8fafc;width:32%;font-weight:bold;">'
                . e($label)
                . '</td><td style="padding:5px 8px;border:1px solid #cbd5e1;">'
                . e($value)
                . '</td></tr>';
        }

        $html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><style>'
            . '@page{margin:20mm 22mm;}'
            . 'body{font-family:DejaVu Sans,Arial,sans-serif;font-size:10.5pt;color:#1e293b;line-height:1.55;}'
            . '.hdr{border-bottom:2px solid #0f172a;padding-bottom:10px;margin-bottom:16px;}'
            . '.ttl{font-size:13pt;font-weight:bold;color:#0f172a;margin:0;}'
            . '.sub{font-size:9.5pt;color:#475569;margin-top:4px;}'
            . 'table{width:100%;border-collapse:collapse;margin:14px 0;}'
            . '</style></head><body>'
            . '<div class="hdr"><div class="ttl">' . e($title) . '</div><div class="sub">' . e($subtitle) . '</div></div>'
            . '<table>' . $rowsHtml . '</table>'
            . '<div>' . $bodyHtml . '</div>'
            . '<p style="margin-top:24px;font-size:8.5pt;color:#64748b;">Dokumen demo resmi Sistem Informasi Magang (SI-MAGANG) &bull; Dihasilkan otomatis pada ' . Carbon::now()->translatedFormat('d F Y H:i') . '</p>'
            . '</body></html>';

        $pdf = Pdf::loadHTML($html)->setPaper('a4', 'portrait');
        Storage::disk('local')->put($relativePath, $pdf->output());
    }

    /**
     * Generate file fisik PDF Surat Pengantar TU ke CDC & Surat Permohonan Magang CDC
     * pada disk privat ('local') beserta rekam jejak verifikasi QR Code.
     *
     * @param \Illuminate\Support\Collection<int, User> $activeGroupMembers
     */
    private function issueOfficialDemoLetters(
        InitialStudentDocument $doc,
        User $user,
        $activeGroupMembers,
        string $companyName
    ): void {
        $safeNim = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($user->nim ?? $user->id)) ?: (string) $user->id;
        $members = collect($activeGroupMembers)->filter()->values();
        if ($members->isEmpty()) {
            $members = collect([$user]);
        }

        // 1. Surat Pengantar TU ke CDC (disimpan privat di disk 'local')
        $expectedTuPath = "tu-letters/{$user->id}/surat-pengantar-cdc-{$safeNim}.pdf";
        $shouldGenerateTuLetter = empty($doc->tu_letter_path)
            || !Storage::disk('local')->exists($doc->tu_letter_path)
            || $doc->tu_letter_path !== $expectedTuPath
            || empty($doc->tu_letter_issued_at);

        if ($shouldGenerateTuLetter) {
            if ($doc->tu_letter_path && $doc->tu_letter_path !== $expectedTuPath) {
                Storage::disk('local')->delete($doc->tu_letter_path);
                Storage::disk('public')->delete($doc->tu_letter_path);
            }
            Storage::disk('public')->delete($expectedTuPath);

            $tuPdf = Pdf::loadView('pdf.surat_pengantar_cdc', [
                'student'      => $user,
                'document'     => $doc,
                'groupMembers' => $members,
                'companyName'  => $companyName,
                'issuedAt'     => now()->subDays(6)->translatedFormat('d F Y'),
                'issuedBy'     => $this->tuDemoUser?->name ?? 'Budi Santoso, S.Sos.',
            ])->setPaper('a4', 'portrait');

            Storage::disk('local')->put($expectedTuPath, $tuPdf->output());

            $doc->tu_letter_path = $expectedTuPath;
            $doc->tu_letter_issued_at = $doc->tu_letter_issued_at ?? now()->subDays(6);
        }

        // 2. Surat Permohonan Magang CDC ber-QR Code (disimpan privat di disk 'local')
        $expectedLetterPath = "letters/{$user->id}/surat-permohonan-{$safeNim}.pdf";
        $shouldGenerateLetter = empty($doc->introduction_letter_path)
            || !Storage::disk('local')->exists($doc->introduction_letter_path)
            || $doc->introduction_letter_path !== $expectedLetterPath
            || str_starts_with((string) $user->username, 'mhs_alpha');

        $verifyCode = ($user->username === 'mhs_alpha1')
            ? 'SPM-ALPHA-2026'
            : "SPM-{$safeNim}-2026";

        if ($shouldGenerateLetter) {
            if ($doc->introduction_letter_path && $doc->introduction_letter_path !== $expectedLetterPath) {
                Storage::disk('local')->delete($doc->introduction_letter_path);
                Storage::disk('public')->delete($doc->introduction_letter_path);
            }
            Storage::disk('public')->delete($expectedLetterPath);

            $verifyUrl = url("/verify-letter/{$verifyCode}");
            $qrCode    = QrCodeService::svgBase64($verifyUrl, 95);

            $letterPdf = Pdf::loadView('pdf.surat_pengantar', [
                'student'        => $user,
                'document'       => $doc,
                'companyName'    => $companyName,
                'groupMembers'   => $members,
                'verifyCode'     => $verifyCode,
                'verifyUrl'      => $verifyUrl,
                'qrCode'         => $qrCode,
                'issuedAt'       => now()->subDays(5)->translatedFormat('d F Y'),
                'issuedBy'       => $this->cdcDemoUser?->name ?? 'Dewi Ratnasari, S.E.',
                'kota'           => config('app.kota_kampus', 'Lhokseumawe'),
                'nipCoordinator' => $this->cdcDemoUser?->nip ?? '199205152016042001',
            ])->setPaper('a4', 'portrait');

            Storage::disk('local')->put($expectedLetterPath, $letterPdf->output());

            $doc->introduction_letter_path = $expectedLetterPath;
            $doc->cdc_verified_at = $doc->cdc_verified_at ?? now()->subDays(5);
        }

        $doc->save();

        DocumentVerification::updateOrCreate(
            ['verification_code' => $verifyCode],
            [
                'document_type'   => 'surat_pengantar',
                'document_title'  => 'Surat Permohonan Magang CDC',
                'document_number' => 'SPM/CDC/' . now()->format('Ymd') . "/{$safeNim}",
                'user_id'         => $user->id,
                'student_name'    => $user->name,
                'student_nim'     => $user->nim,
                'student_prodi'   => $user->prodi ?? 'D4 Teknik Informatika',
                'company_name'    => $companyName,
                'signatory_name'  => $this->cdcDemoUser?->name ?? 'Dewi Ratnasari, S.E.',
                'signatory_nip'   => $this->cdcDemoUser?->nip ?? '199205152016042001',
                'signatory_title' => $this->cdcDemoUser?->jabatan ?? 'Staff CDC',
                'issued_at'       => $doc->cdc_verified_at ?? now()->subDays(5),
                'metadata'        => [
                    'document_id' => $doc->id,
                    'file_path'   => $doc->introduction_letter_path,
                ],
            ]
        );
    }

    /**
     * Salin file PDF asli dari root ke storage/app/private/documents/demo/
     * serta generate Bukti Pembayaran UKT demo via Dompdf (dengan fallback aman).
     *
     * @return array<string, string>
     */
    private function prepareDemoDocumentFiles(User $sampleStudent): array
    {
        $sourceFiles = [
            'cv_file' => [
                'source' => base_path('cvhabib.pdf'),
                'dest'   => 'documents/demo/cv_habib.pdf',
                'title'  => 'Curriculum Vitae (CV) Demo',
            ],
            'proposal_file' => [
                'source' => base_path('PROPOSAL MAGANG mascitra.pdf'),
                'dest'   => 'documents/demo/proposal_mascitra.pdf',
                'title'  => 'Proposal Magang Demo',
            ],
            'krs_file' => [
                'source' => base_path('Kartu Rencana Studi (KRS) - Politeknik Negeri Lhokseumawe.pdf'),
                'dest'   => 'documents/demo/krs_pnl.pdf',
                'title'  => 'Kartu Rencana Studi (KRS) Demo',
            ],
        ];

        $paths = [];
        foreach ($sourceFiles as $field => $meta) {
            $copied = false;
            if (is_file($meta['source'])) {
                $bytes = file_get_contents($meta['source']);
                if ($bytes !== false && $bytes !== '') {
                    Storage::disk('local')->put($meta['dest'], $bytes);
                    $copied = true;
                }
            }

            if (!$copied) {
                $fallbackPdf = Pdf::loadHTML(
                    '<html><body style="font-family:DejaVu Sans,sans-serif;padding:24px;color:#1e293b;">'
                    . '<h2 style="margin-bottom:8px;">' . e($meta['title']) . '</h2>'
                    . '<p>Dokumen prasyarat magang resmi Sistem Informasi Magang (SI-MAGANG).</p>'
                    . '<p><strong>Nama:</strong> ' . e($sampleStudent->name) . ' | <strong>NIM:</strong> ' . e($sampleStudent->nim ?? '-') . '</p>'
                    . '</body></html>'
                )->setPaper('a4', 'portrait');
                Storage::disk('local')->put($meta['dest'], $fallbackPdf->output());
            }

            $paths[$field] = $meta['dest'];
        }

        $uktPath = 'documents/demo/ukt_demo.pdf';
        $uktHtml = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><style>'
            . 'body{font-family:DejaVu Sans,sans-serif;font-size:11pt;color:#0f172a;padding:20px;}'
            . '.header{border-bottom:3px solid #1e3a8a;padding-bottom:10px;margin-bottom:16px;}'
            . 'table{width:100%;border-collapse:collapse;margin-top:12px;}'
            . 'td,th{border:1px solid #cbd5e1;padding:8px 10px;text-align:left;}'
            . 'th{background:#f1f5f9;}'
            . '.lunas{display:inline-block;padding:4px 12px;background:#dcfce7;color:#166534;font-weight:bold;border:1px solid #86efac;}'
            . '</style></head><body>'
            . '<div class="header">'
            . '<div style="font-size:14pt;font-weight:bold;color:#1e3a8a;">POLITEKNIK NEGERI LHOKSEUMAWE</div>'
            . '<div style="font-size:10pt;color:#475569;">Bukti Pembayaran Uang Kuliah Tunggal (UKT) Mahasiswa</div>'
            . '</div>'
            . '<table>'
            . '<tr><th width="35%">Nama Mahasiswa</th><td>' . e($sampleStudent->name) . '</td></tr>'
            . '<tr><th>NIM</th><td>' . e($sampleStudent->nim ?? '-') . '</td></tr>'
            . '<tr><th>Program Studi</th><td>' . e($sampleStudent->prodi ?? 'D4 Teknik Informatika') . '</td></tr>'
            . '<tr><th>Semester Aktif</th><td>Semester ' . e((string) ($sampleStudent->semester ?? 7)) . '</td></tr>'
            . '<tr><th>Nominal UKT</th><td><strong>Rp 5.500.000</strong></td></tr>'
            . '<tr><th>Status Pembayaran</th><td><span class="lunas">LUNAS</span></td></tr>'
            . '<tr><th>Tanggal Verifikasi</th><td>' . e(now()->translatedFormat('d F Y')) . '</td></tr>'
            . '</table>'
            . '<p style="margin-top:18px;font-size:9.5pt;color:#475569;">Dokumen ini diterbitkan secara elektronik oleh Bagian Keuangan / Tata Usaha SI-MAGANG sebagai bukti lunas UKT yang sah.</p>'
            . '</body></html>';

        $uktPdf = Pdf::loadHTML($uktHtml)->setPaper('a4', 'portrait');
        Storage::disk('local')->put($uktPath, $uktPdf->output());
        $paths['ukt_proof_file'] = $uktPath;

        return $paths;
    }

    private function createGroupWithApplication(
        User $leader,
        array $members,
        string $groupName,
        int $companyId,
        string $appStatus,
        ?int $dplId,
        ?int $mentorId
    ): Group {
        $group = $this->createGroupWithDocuments(
            $leader, $members, $groupName, 'approved_cdc', $dplId, $mentorId, $companyId
        );

        $application = InternshipApplication::firstOrCreate(
            ['group_id' => $group->id, 'company_id' => $companyId],
            [
                'status'     => $appStatus,
                'apply_type' => 'kelompok',
                'dpl_id'     => $dplId,
                'mentor_id'  => $mentorId,
                'applied_at' => now()->subDays(45),
                'responded_at' => now()->subDays(40),
                'notes'      => 'Pengajuan magang aktif — diterima oleh perusahaan mitra.',
            ]
        );

        return $group;
    }

    private function createGroupWithEvaluation(
        User $leader,
        array $members,
        string $groupName,
        int $companyId,
        ?int $dplId,
        ?int $mentorId
    ): Group {
        $group = $this->createGroupWithApplication(
            $leader, $members, $groupName, $companyId, 'selesai', $dplId, $mentorId
        );

        $application = InternshipApplication::where('group_id', $group->id)->first();

        if ($application) {
            $allMembers = array_merge([$leader], $members);
            $scores = [
                [88, 90, 89.0, 85, 88, 92, 88.0, 88.50, 'A', 20],
                [82, 84, 83.0, 80, 82, 86, 82.5, 82.75, 'A', 20],
                [76, 78, 77.0, 75, 76, 80, 77.0, 77.00, 'B', 20],
            ];
            foreach ($allMembers as $i => $user) {
                [$soft, $hard, $mentFin, $log, $rep, $def, $dplFin, $combined, $grade, $mbkm] = $scores[$i] ?? $scores[0];
                InternshipEvaluation::firstOrCreate(
                    ['application_id' => $application->id, 'student_id' => $user->id],
                    [
                        'mentor_softskills_score' => $soft,
                        'mentor_hardskills_score' => $hard,
                        'mentor_final_score'      => $mentFin,
                        'mentor_evaluated_at'     => now()->subDays(5),
                        'dpl_logbook_score'       => $log,
                        'dpl_report_score'        => $rep,
                        'dpl_defense_score'       => $def,
                        'dpl_final_score'         => $dplFin,
                        'dpl_evaluated_at'        => now()->subDays(3),
                        'final_combined_score'    => $combined,
                        'grade_letter'            => $grade,
                        'mbkm_credits_converted'  => $mbkm,
                    ]
                );
            }
        }

        return $group;
    }
}
