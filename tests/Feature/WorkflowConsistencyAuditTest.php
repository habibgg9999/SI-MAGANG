<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\ForumPost;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\InternshipApplication;
use App\Models\InternshipEvaluation;
use App\Models\InternshipReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkflowConsistencyAuditTest extends TestCase
{
    use RefreshDatabase;

    private function createStudent(string $name, string $nim): User
    {
        return User::factory()->create([
            'name'      => $name,
            'role'      => 'mahasiswa',
            'nim'       => $nim,
            'prodi'     => 'D4 Teknik Informatika',
            'angkatan'  => '2022',
            'semester'  => 6,
            'sks_lulus' => 110,
        ]);
    }

    private function createCompany(string $name = 'PT Audit Magang'): Company
    {
        return Company::create([
            'name'           => $name,
            'address'        => 'Jl. Medan - Banda Aceh No. 1',
            'type'           => 'swasta',
            'field'          => 'Teknologi Informasi',
            'city'           => 'Lhokseumawe',
            'quota'          => 10,
            'occupied_slots' => 0,
            'is_active'      => true,
            'is_approved'    => true,
        ]);
    }

    public function test_group_disappears_from_open_recruitment_and_forum_after_applying_or_accepted(): void
    {
        $koor = User::factory()->create(['role' => 'koordinator']);
        $leaderA = $this->createStudent('Ketua Apply A', '2022573010101');
        $leaderB = $this->createStudent('Ketua Accept B', '2022573010102');
        $visitor = $this->createStudent('Mahasiswa Pencari', '2022573010199');
        $company = $this->createCompany('PT AutoClose Recruitment');

        $groupA = Group::create([
            'name'        => 'Kelompok ApplyMenunggu',
            'leader_id'   => $leaderA->id,
            'max_members' => 3,
            'is_open'     => true,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $groupA->id, 'user_id' => $leaderA->id, 'status' => 'aktif']);

        $forumA = ForumPost::create([
            'user_id'      => $leaderA->id,
            'group_id'     => $groupA->id,
            'type'         => 'cari_anggota',
            'title'        => 'Rekrutmen Post ApplyMenunggu',
            'body'         => 'Butuh anggota frontend dan QA.',
            'slots_needed' => 2,
            'is_fulfilled' => false,
        ]);

        // Sebelum mengajukan: kelompok dan postingan forum tampil bagi mahasiswa lain
        $this->actingAs($visitor)
            ->get(route('groups.index', ['status' => 'open']))
            ->assertStatus(200)
            ->assertSee('Kelompok ApplyMenunggu');
        $this->actingAs($visitor)
            ->get(route('forum.index', ['type' => 'cari_anggota']))
            ->assertStatus(200)
            ->assertSee('Rekrutmen Post ApplyMenunggu');

        \App\Models\InitialStudentDocument::create([
            'user_id'        => $leaderA->id,
            'krs_file'       => 'documents/wca_krs.pdf',
            'cv_file'        => 'documents/wca_cv.pdf',
            'ukt_proof_file' => 'documents/wca_ukt.pdf',
            'proposal_file'  => 'documents/wca_prop.pdf',
            'status'         => \App\Models\InitialStudentDocument::STATUS_DRAFT,
        ]);

        // 1. Saat submitApplication -> menunggu: is_open & forum otomatis tertutup
        $this->actingAs($leaderA)
            ->post(route('companies.apply', $company), [
                'group_id' => $groupA->id,
                'notes'    => 'Pengajuan magang kelompok A',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        session()->forget(['success', 'error', 'info']);

        $this->assertDatabaseHas('internship_applications', [
            'group_id' => $groupA->id,
            'status'   => 'menunggu',
        ]);
        $this->assertFalse((bool) $groupA->fresh()->is_open);
        $this->assertTrue((bool) $forumA->fresh()->is_fulfilled);

        $openGroupsRes = $this->actingAs($visitor)->get(route('groups.index', ['status' => 'open']));
        $openGroupsRes->assertStatus(200);
        $this->assertFalse($openGroupsRes->viewData('groups')->contains('id', $groupA->id));
        $openGroupsRes->assertDontSee('Kelompok ApplyMenunggu');

        $this->actingAs($visitor)
            ->get(route('forum.index', ['type' => 'cari_anggota']))
            ->assertStatus(200)
            ->assertDontSee('Rekrutmen Post ApplyMenunggu');

        // 2. Kelompok dengan pengajuan menunggu -> diterima juga otomatis tertutup dari rekrutmen & forum
        $groupB = Group::create([
            'name'        => 'Kelompok AcceptDiterima',
            'leader_id'   => $leaderB->id,
            'max_members' => 3,
            'is_open'     => true,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $groupB->id, 'user_id' => $leaderB->id, 'status' => 'aktif']);

        $forumB = ForumPost::create([
            'user_id'      => $leaderB->id,
            'group_id'     => $groupB->id,
            'type'         => 'cari_anggota',
            'title'        => 'Rekrutmen Post AcceptDiterima',
            'body'         => 'Butuh anggota backend.',
            'slots_needed' => 2,
            'is_fulfilled' => false,
        ]);

        $appB = InternshipApplication::create([
            'group_id'   => $groupB->id,
            'company_id' => $company->id,
            'status'     => 'menunggu',
            'applied_at' => now(),
        ]);

        $this->actingAs($koor)
            ->patch(route('applications.update-status', $appB), [
                'status' => 'diterima',
                'reason' => 'Diterima oleh instansi mitra.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        session()->forget(['success', 'error', 'info']);

        $this->assertSame('diterima', $appB->fresh()->status);
        $this->assertFalse((bool) $groupB->fresh()->is_open);
        $this->assertTrue((bool) $forumB->fresh()->is_fulfilled);

        $openGroupsResAfter = $this->actingAs($visitor)->get(route('groups.index', ['status' => 'open']));
        $openGroupsResAfter->assertStatus(200);
        $this->assertFalse($openGroupsResAfter->viewData('groups')->contains('id', $groupB->id));
        $openGroupsResAfter->assertDontSee('Kelompok AcceptDiterima');

        $this->actingAs($visitor)
            ->get(route('forum.index', ['type' => 'cari_anggota']))
            ->assertStatus(200)
            ->assertDontSee('Rekrutmen Post AcceptDiterima');
    }

    public function test_mentor_and_dpl_dashboards_show_report_review_controls_and_unlock_defense_registration(): void
    {
        Storage::fake('local');

        $company = $this->createCompany('PT Evaluasi Laporan');
        $mentor = User::factory()->create([
            'role'       => 'mentor_mitra',
            'company_id' => $company->id,
        ]);
        $dpl = User::factory()->create(['role' => 'dpl']);
        $student = $this->createStudent('Mahasiswa Laporan', '2022573010103');

        $group = Group::create([
            'name'        => 'Kelompok Laporan Audit',
            'leader_id'   => $student->id,
            'max_members' => 2,
            'is_open'     => false,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);

        $application = InternshipApplication::create([
            'group_id'     => $group->id,
            'company_id'   => $company->id,
            'status'       => 'diterima',
            'applied_at'   => now()->subDays(10),
            'responded_at' => now()->subDays(8),
            'mentor_id'    => $mentor->id,
            'dpl_id'       => $dpl->id,
        ]);

        Storage::disk('local')->put('reports/audit_final_report.pdf', '%PDF-1.4 dummy report');
        $report = InternshipReport::create([
            'application_id'         => $application->id,
            'user_id'                => $student->id,
            'title'                  => 'Implementasi Audit Sistem Magang PNL',
            'report_file'            => 'reports/audit_final_report.pdf',
            'mentor_approval_status' => 'pending',
            'dpl_approval_status'    => 'pending',
        ]);

        // Mentor dashboard menampilkan panel review laporan & tautan download/review
        $mentorDash = $this->actingAs($mentor)->get(route('mentor.dashboard'));
        $mentorDash->assertStatus(200);
        $mentorDash->assertSee('Implementasi Audit Sistem Magang PNL');
        $mentorDash->assertSee(route('reports.download', $report), false);
        $mentorDash->assertSee(route('mentor.reports.review', $report), false);
        $mentorDash->assertSee('Setujui Laporan');
        $mentorDash->assertSee('Minta Revisi');

        // DPL dashboard menampilkan panel review laporan & tautan download/review
        $dplDash = $this->actingAs($dpl)->get(route('dpl.dashboard'));
        $dplDash->assertStatus(200);
        $dplDash->assertSee('Implementasi Audit Sistem Magang PNL');
        $dplDash->assertSee(route('reports.download', $report), false);
        $dplDash->assertSee(route('dpl.reports.review', $report), false);
        $dplDash->assertSee('Setujui Laporan');
        $dplDash->assertSee('Minta Revisi');

        // Mentor & DPL dapat mengunduh file PDF laporan akhir
        $this->actingAs($mentor)->get(route('reports.download', $report))->assertStatus(200);
        $this->actingAs($dpl)->get(route('reports.download', $report))->assertStatus(200);

        // Mentor meminta revisi terlebih dahulu beserta feedback
        $this->actingAs($mentor)
            ->post(route('mentor.reports.review', $report), [
                'status'   => 'revision',
                'feedback' => 'Tambahkan diagram arsitektur di Bab 3.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('revision', $report->fresh()->mentor_approval_status);
        $this->assertSame('Tambahkan diagram arsitektur di Bab 3.', $report->fresh()->mentor_feedback);

        // Sebelum disetujui kedua pembimbing, pendaftaran sidang masih diblokir
        $this->actingAs($student)
            ->post(route('reports.register-defense', $report))
            ->assertRedirect()
            ->assertSessionHas('error');

        // Mentor menyetujui laporan -> masih butuh persetujuan DPL
        $this->actingAs($mentor)
            ->post(route('mentor.reports.review', $report), [
                'status'   => 'approved',
                'feedback' => 'Isi laporan sesuai pelaksanaan di mitra.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('approved', $report->fresh()->mentor_approval_status);

        // Hanya DPL disetujui belum cukup jika mentor wajib disetujui, di sini cek sebelum DPL approve masih gagal
        $this->actingAs($student)
            ->post(route('reports.register-defense', $report))
            ->assertRedirect()
            ->assertSessionHas('error');

        // DPL menyetujui laporan -> pendaftaran sidang terbuka
        $this->actingAs($dpl)
            ->post(route('dpl.reports.review', $report), [
                'status'   => 'approved',
                'feedback' => 'Struktur akademik sudah sesuai pedoman.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('approved', $report->fresh()->dpl_approval_status);
        $this->assertTrue($report->fresh()->isFullyApproved());

        // Sekarang mahasiswa berhasil mendaftar sidang
        $this->actingAs($student)
            ->post(route('reports.register-defense', $report))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('terdaftar', $report->fresh()->defense_status);
    }

    public function test_dpl_can_submit_evaluation_independently_before_mentor(): void
    {
        $company = $this->createCompany('PT Penilaian Independen');
        $mentor = User::factory()->create([
            'role'       => 'mentor_mitra',
            'company_id' => $company->id,
        ]);
        $dpl = User::factory()->create(['role' => 'dpl']);
        $student = $this->createStudent('Mahasiswa Nilai Independen', '2022573010104');

        $group = Group::create([
            'name'        => 'Kelompok Nilai Independen',
            'leader_id'   => $student->id,
            'max_members' => 2,
            'is_open'     => false,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);

        $application = InternshipApplication::create([
            'group_id'     => $group->id,
            'company_id'   => $company->id,
            'status'       => 'diterima',
            'applied_at'   => now()->subDays(15),
            'responded_at' => now()->subDays(12),
            'mentor_id'    => $mentor->id,
            'dpl_id'       => $dpl->id,
        ]);

        // DPL dashboard tidak mengunci input nilai meskipun mentor belum menilai
        $dplDash = $this->actingAs($dpl)->get(route('dpl.dashboard'));
        $dplDash->assertStatus(200);
        $dplDash->assertDontSee('Tunggu nilai mentor dulu');
        $dplDash->assertSee('Input Nilai DPL');

        // DPL mengisi nilai lebih dulu
        $this->actingAs($dpl)
            ->get(route('dpl.evaluate', [$application, $student]))
            ->assertStatus(200);

        $this->actingAs($dpl)
            ->post(route('dpl.evaluate.submit', [$application, $student]), [
                'dpl_logbook_score' => 86,
                'dpl_report_score'  => 90,
                'dpl_defense_score' => 88,
            ])
            ->assertRedirect(route('dpl.dashboard'))
            ->assertSessionHas('success');

        $eval = InternshipEvaluation::where('application_id', $application->id)
            ->where('student_id', $student->id)
            ->firstOrFail();

        $this->assertNotNull($eval->dpl_evaluated_at);
        $this->assertNotNull($eval->dpl_final_score);
        $this->assertNull($eval->mentor_evaluated_at);
        $this->assertNull($eval->final_combined_score);

        // Setelah Mentor mengisi nilai belakangan, nilai akhir gabungan & huruf mutu otomatis dihitung
        $this->actingAs($mentor)
            ->post(route('mentor.evaluate.submit', [$application, $student]), [
                'mentor_softskills_score' => 92,
                'mentor_hardskills_score' => 88,
                'mentor_notes'            => 'Sangat disiplin dan cepat beradaptasi.',
            ])
            ->assertRedirect(route('mentor.dashboard'))
            ->assertSessionHas('success');

        $eval->refresh();
        $this->assertNotNull($eval->mentor_evaluated_at);
        $this->assertEquals(90.0, (float) $eval->mentor_final_score);
        $this->assertNotNull($eval->final_combined_score);
        $this->assertNotNull($eval->grade_letter);
    }

    public function test_tu_applications_search_respects_status_filter(): void
    {
        $tu = User::factory()->create(['role' => 'tu']);
        $company = $this->createCompany('PT Filter TU Konsisten');

        $leaderPending = $this->createStudent('Ketua Filter Menunggu', '2022573010105');
        $groupPending = Group::create([
            'name'        => 'Kelompok SamaKeyword Menunggu',
            'leader_id'   => $leaderPending->id,
            'max_members' => 2,
            'is_open'     => false,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $groupPending->id, 'user_id' => $leaderPending->id, 'status' => 'aktif']);
        $appPending = InternshipApplication::create([
            'group_id'   => $groupPending->id,
            'company_id' => $company->id,
            'status'     => 'menunggu',
            'applied_at' => now(),
        ]);

        $leaderAccepted = $this->createStudent('Ketua Filter Diterima', '2022573010106');
        $groupAccepted = Group::create([
            'name'        => 'Kelompok SamaKeyword Diterima',
            'leader_id'   => $leaderAccepted->id,
            'max_members' => 2,
            'is_open'     => false,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $groupAccepted->id, 'user_id' => $leaderAccepted->id, 'status' => 'aktif']);
        $appAccepted = InternshipApplication::create([
            'group_id'     => $groupAccepted->id,
            'company_id'   => $company->id,
            'status'       => 'diterima',
            'applied_at'   => now()->subDay(),
            'responded_at' => now(),
        ]);

        $resAccepted = $this->actingAs($tu)->get(route('tu.applications', [
            'status' => 'diterima',
            'search' => 'SamaKeyword',
        ]));
        $resAccepted->assertStatus(200);
        $resAccepted->assertSee('Kelompok SamaKeyword Diterima');
        $resAccepted->assertDontSee('Kelompok SamaKeyword Menunggu');
        $this->assertTrue($resAccepted->viewData('applications')->contains('id', $appAccepted->id));
        $this->assertFalse($resAccepted->viewData('applications')->contains('id', $appPending->id));

        $resPending = $this->actingAs($tu)->get(route('tu.applications', [
            'status' => 'menunggu',
            'search' => 'SamaKeyword',
        ]));
        $resPending->assertStatus(200);
        $resPending->assertSee('Kelompok SamaKeyword Menunggu');
        $resPending->assertDontSee('Kelompok SamaKeyword Diterima');
        $this->assertTrue($resPending->viewData('applications')->contains('id', $appPending->id));
        $this->assertFalse($resPending->viewData('applications')->contains('id', $appAccepted->id));
    }

    public function test_submit_evaluation_blocks_non_group_student_and_approve_loa_blocks_cross_company_mentor_overwrite(): void
    {
        $koor = User::factory()->create(['role' => 'koordinator']);
        $companyA = $this->createCompany('PT Mitra Pertama');
        $companyB = $this->createCompany('PT Mitra Kedua');

        $mentorA = User::factory()->create([
            'name'       => 'Mentor Mitra A',
            'email'      => 'mentor.a@mitra-pertama.test',
            'role'       => 'mentor_mitra',
            'company_id' => $companyA->id,
        ]);
        $dpl = User::factory()->create(['role' => 'dpl']);

        $memberStudent = $this->createStudent('Anggota Sah', '2022573010107');
        $outsiderStudent = $this->createStudent('Mahasiswa Luar Kelompok', '2022573010108');

        $groupA = Group::create([
            'name'        => 'Kelompok Sah A',
            'leader_id'   => $memberStudent->id,
            'max_members' => 2,
            'is_open'     => false,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $groupA->id, 'user_id' => $memberStudent->id, 'status' => 'aktif']);

        $appA = InternshipApplication::create([
            'group_id'     => $groupA->id,
            'company_id'   => $companyA->id,
            'status'       => 'diterima',
            'applied_at'   => now()->subDays(5),
            'responded_at' => now()->subDays(4),
            'mentor_id'    => $mentorA->id,
            'dpl_id'       => $dpl->id,
        ]);

        // 1. Mentor & DPL dilarang menilai mahasiswa yang bukan anggota kelompok pengajuan
        $this->actingAs($mentorA)
            ->post(route('mentor.evaluate.submit', [$appA, $outsiderStudent]), [
                'mentor_softskills_score' => 90,
                'mentor_hardskills_score' => 90,
            ])
            ->assertStatus(403);

        $this->actingAs($dpl)
            ->post(route('dpl.evaluate.submit', [$appA, $outsiderStudent]), [
                'dpl_logbook_score' => 90,
                'dpl_report_score'  => 90,
                'dpl_defense_score' => 90,
            ])
            ->assertStatus(403);

        $this->assertDatabaseMissing('internship_evaluations', [
            'application_id' => $appA->id,
            'student_id'     => $outsiderStudent->id,
        ]);

        // 2. Approve LOA pada perusahaan B tidak boleh menimpa company_id mentor yang sudah terikat di perusahaan A
        $groupB = Group::create([
            'name'        => 'Kelompok Konflik Mentor B',
            'leader_id'   => $outsiderStudent->id,
            'max_members' => 2,
            'is_open'     => false,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $groupB->id, 'user_id' => $outsiderStudent->id, 'status' => 'aktif']);

        $mentorPayload = json_encode([
            'name'    => 'Mentor Mitra A',
            'email'   => 'mentor.a@mitra-pertama.test',
            'phone'   => '081299990001',
            'jabatan' => 'Lead Engineer',
        ]);

        $appB = InternshipApplication::create([
            'group_id'   => $groupB->id,
            'company_id' => $companyB->id,
            'status'     => 'menunggu',
            'loa_file'   => 'loa/dummy_loa_b.pdf',
            'notes'      => "Pengajuan B\n[MENTOR_DATA]:{$mentorPayload}",
            'applied_at' => now(),
        ]);

        $this->actingAs($koor)
            ->post(route('admin.applications.approve-loa', $appB))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('menunggu', $appB->fresh()->status);
        $this->assertNull($appB->fresh()->mentor_id);
        $this->assertSame($companyA->id, $mentorA->fresh()->company_id);
    }

    public function test_dashboard_cancel_card_emergencies_defenses_and_tu_layout_render_cleanly(): void
    {
        $koor = User::factory()->create(['role' => 'koordinator']);
        $tu = User::factory()->create(['role' => 'tu']);
        $student = $this->createStudent('Mahasiswa Audit UI', '2022573010188');
        $company = $this->createCompany('PT Audit UI & Logic');

        $group = Group::create([
            'name'        => 'Kelompok Audit UI',
            'leader_id'   => $student->id,
            'max_members' => 2,
            'is_open'     => false,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);

        $app = InternshipApplication::create([
            'group_id'     => $group->id,
            'company_id'   => $company->id,
            'status'       => 'diterima',
            'applied_at'   => now()->subDays(5),
            'responded_at' => now()->subDays(2),
        ]);

        // 1. Dashboard mahasiswa menampilkan panel pembatalan untuk ketua kelompok ($myGroup)
        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Ajukan Pembatalan');

        // 2. Halaman admin emergencies menampilkan nama pelapor dari relasi student dan tautan lampiran privat
        $complaint = \App\Models\EmergencyComplaint::create([
            'user_id'         => $student->id,
            'company_id'      => $company->id,
            'title'           => 'Kendala Teknis Lapangan',
            'description'     => 'Deskripsi kendala minimal dua puluh karakter untuk verifikasi.',
            'attachment_file' => 'complaints/test.pdf',
            'status'          => 'open',
        ]);

        $this->actingAs($koor)
            ->get(route('admin.emergencies.index'))
            ->assertStatus(200)
            ->assertSee('Mahasiswa Audit UI')
            ->assertSee(route('admin.emergencies.attachment', $complaint), false);

        // 3. Halaman admin defenses memakai route private reports.download dan menyediakan tombol Tandai Selesai
        $report = InternshipReport::create([
            'application_id' => $app->id,
            'user_id'        => $student->id,
            'title'          => 'Laporan Akhir Audit',
            'report_file'    => 'reports/test.pdf',
            'defense_status' => 'terjadwal',
            'defense_date'   => now()->addDays(3),
            'defense_room'   => 'Ruang TI-101',
        ]);

        $this->actingAs($koor)
            ->get(route('admin.defenses.index'))
            ->assertStatus(200)
            ->assertSee(route('reports.download', $report), false)
            ->assertSee(route('admin.defenses.complete', $report), false);

        // 4. Dashboard TU menumpuk tabel secara vertikal penuh agar kolom tidak terpotong
        $this->actingAs($tu)
            ->get(route('tu.dashboard'))
            ->assertStatus(200)
            ->assertSee('Dokumen Terbaru')
            ->assertSee('Pengajuan Terbaru')
            ->assertSee('Antrean Surat Pengantar TU ke CDC')
            ->assertDontSee('grid-cols-1 lg:grid-cols-2');
    }

    public function test_tu_dashboard_displays_pending_letter_button_and_notifies_all_group_members_and_cdc(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $koor = User::factory()->create(['role' => 'koordinator']);
        $tu = User::factory()->create(['role' => 'tu']);
        $cdc = User::factory()->create(['role' => 'cdc']);
        $leader = $this->createStudent('Ketua Surat TU', '2022573010191');
        $member = $this->createStudent('Anggota Surat TU', '2022573010192');
        $company = $this->createCompany('PT Surat Pengantar');

        $group = Group::create([
            'name'        => 'Kelompok Surat TU',
            'leader_id'   => $leader->id,
            'max_members' => 3,
            'is_open'     => false,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $leader->id, 'status' => 'aktif']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'status' => 'aktif']);

        InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'status'     => 'menunggu',
            'applied_at' => now()->subDay(),
        ]);

        $doc = \App\Models\InitialStudentDocument::create([
            'user_id'        => $leader->id,
            'krs_file'       => 'documents/test_tu_krs.pdf',
            'cv_file'        => 'documents/test_tu_cv.pdf',
            'ukt_proof_file' => 'documents/test_tu_ukt.pdf',
            'proposal_file'  => 'documents/test_tu.pdf',
            'status'         => \App\Models\InitialStudentDocument::STATUS_SUBMITTED,
        ]);

        // Koordinator memverifikasi -> anggota non-ketua juga ternotifikasi dan melihat banner progres
        $this->actingAs($koor)
            ->post(route('admin.documents.verify', $doc))
            ->assertRedirect();

        $this->actingAs($member)
            ->get(route('documents.upload'))
            ->assertStatus(200)
            ->assertSee('Menunggu Surat Pengantar TU ke CDC');

        $this->actingAs($tu)
            ->get(route('tu.dashboard'))
            ->assertStatus(200)
            ->assertSee('Terbitkan Surat &amp; Kirim ke CDC', false)
            ->assertSee('Ketua Surat TU');

        $this->actingAs($tu)
            ->post(route('tu.documents.issue-cdc-letter', $doc))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNotNull($doc->fresh()->tu_letter_issued_at);

        foreach ([$leader, $member] as $studentUser) {
            $notif = \App\Models\AppNotification::where('user_id', $studentUser->id)->latest('id')->first();
            $this->assertNotNull($notif);
            $this->assertStringContainsString('dikirim ke CDC', $notif->message);
            $this->assertStringContainsString('menunggu', strtolower($notif->message));
        }

        // Anggota non-ketua melihat status dikirim ke CDC + tautan unduh surat pengantar TU
        $this->actingAs($member)
            ->get(route('documents.upload'))
            ->assertStatus(200)
            ->assertSee('Sedang Menunggu CDC')
            ->assertSee(route('tu.documents.download-cdc-letter', $doc), false);

        $cdcNotif = \App\Models\AppNotification::where('user_id', $cdc->id)->latest('id')->first();
        $this->assertNotNull($cdcNotif);

        // CDC menerbitkan Surat Permohonan Magang -> semua anggota ternotifikasi
        $this->actingAs($cdc)
            ->post(route('cdc.issue-letter', $doc))
            ->assertRedirect();

        $memberCdcNotif = \App\Models\AppNotification::where('user_id', $member->id)->latest('id')->first();
        $this->assertSame('Surat Permohonan Magang CDC Terbit', $memberCdcNotif?->title);
    }
}
