<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\DocumentVerification;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\InitialStudentDocument;
use App\Models\InternshipApplication;
use App\Models\InternshipEvaluation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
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
            ['username' => 'mhs_alpha1', 'name' => 'Muhammad Rizki Pratama', 'nim' => '2022001001', 'email' => 'rizki.pratama@simagang.test', 'semester' => 7, 'sks_lulus' => 125, 'ipk' => 3.85, 'angkatan' => '2022'],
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
        // PHASE 6: Kelompok, Dokumen, Pengajuan, dan Evaluasi
        // =====================================================================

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
        // PHASE 8: Demo Document Verifications (QR Code Digital Seal)
        // =====================================================================
        DocumentVerification::updateOrCreate(
            ['verification_code' => 'SPM-ALPHA-2026'],
            [
                'document_type'   => 'surat_pengantar',
                'document_title'  => 'Surat Pengantar Magang CDC',
                'document_number' => 'SPM/CDC/20261120/2022001001',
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

        // Create documents for all members including leader
        foreach (array_merge([$leader], $members) as $user) {
            InitialStudentDocument::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'krs_file'                 => 'documents/demo/krs_' . $user->nim . '.pdf',
                    'cv_file'                  => 'documents/demo/cv_' . $user->nim . '.pdf',
                    'proposal_file'            => 'documents/demo/proposal_' . $user->nim . '.pdf',
                    'ukt_proof_file'           => 'documents/demo/ukt_' . $user->nim . '.pdf',
                    'status'                   => $docStatus,
                    'introduction_letter_path' => null,
                    'cdc_verified_at'          => in_array($docStatus, ['approved_cdc']) ? now()->subDays(5) : null,
                ]
            );
        }

        return $group;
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
