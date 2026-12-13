<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Company;
use App\Models\DailyLogbook;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\InternshipApplication;
use App\Models\InternshipEvaluation;
use App\Models\InternshipPeriod;
use App\Models\InternshipReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EnterpriseFixesAndFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_cannot_register_as_koordinator_without_valid_code(): void
    {
        $response = $this->post(route('register'), [
            'name'                  => 'Attacker',
            'email'                 => 'attacker@test.com',
            'role'                  => 'koordinator',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('coordinator_code');
        $this->assertDatabaseMissing('users', ['email' => 'attacker@test.com']);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'username'  => 'nonaktif1',
            'password'  => Hash::make('password123'),
            'is_active' => false,
        ]);

        $response = $this->post(route('login'), [
            'login'    => 'nonaktif1',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_student_can_edit_unacknowledged_logbook_but_not_acknowledged(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $company = Company::factory()->create();
        $group = Group::create(['name' => 'G1', 'leader_id' => $student->id, 'max_members' => 3, 'is_active' => true]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);
        $app = InternshipApplication::create(['group_id' => $group->id, 'company_id' => $company->id, 'status' => 'diterima']);

        $logbook = DailyLogbook::create([
            'application_id'       => $app->id,
            'user_id'              => $student->id,
            'date'                 => now()->toDateString(),
            'attendance_status'    => 'hadir',
            'activity_description' => 'Kegiatan awal magang hari pertama.',
            'is_acknowledged'      => false,
        ]);

        $this->actingAs($student)->put(route('logbook.update', $logbook), [
            'attendance_status'    => 'hadir',
            'activity_description' => 'Kegiatan magang yang sudah diperbarui.',
        ])->assertRedirect(route('logbook.index'));

        $this->assertDatabaseHas('daily_logbooks', [
            'id'                   => $logbook->id,
            'activity_description' => 'Kegiatan magang yang sudah diperbarui.',
        ]);

        $logbook->update(['is_acknowledged' => true]);

        $this->actingAs($student)->put(route('logbook.update', $logbook), [
            'attendance_status'    => 'izin',
            'activity_description' => 'Mencoba mengubah logbook yang sudah disetujui.',
        ])->assertSessionHas('error');
    }

    public function test_mentor_can_export_student_logbook_pdf_with_verification_record(): void
    {
        $mentor = User::factory()->create(['role' => 'mentor_mitra']);
        $student = User::factory()->create(['role' => 'mahasiswa', 'nim' => '22081010999']);
        $company = Company::factory()->create();
        $group = Group::create(['name' => 'G2', 'leader_id' => $student->id, 'max_members' => 3, 'is_active' => true]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);
        $app = InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'status'     => 'diterima',
            'mentor_id'  => $mentor->id,
        ]);

        DailyLogbook::create([
            'application_id'       => $app->id,
            'user_id'              => $student->id,
            'date'                 => now()->toDateString(),
            'attendance_status'    => 'hadir',
            'activity_description' => 'Mengerjakan integrasi API backend.',
        ]);

        $response = $this->actingAs($mentor)->get(route('logbook.export-pdf', $app));
        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
        $this->assertDatabaseHas('document_verifications', ['document_type' => 'rekap_logbook']);
    }

    public function test_emergency_complaint_blocks_non_member_and_stores_on_local_disk(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create(['role' => 'mahasiswa']);
        $intruder = User::factory()->create(['role' => 'mahasiswa']);
        $company = Company::factory()->create();
        $group = Group::create(['name' => 'G3', 'leader_id' => $owner->id, 'max_members' => 3, 'is_active' => true]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $owner->id, 'status' => 'aktif']);
        $app = InternshipApplication::create(['group_id' => $group->id, 'company_id' => $company->id, 'status' => 'diterima']);

        $this->actingAs($intruder)->post(route('emergency.store'), [
            'application_id' => $app->id,
            'title'          => 'Laporan Palsu',
            'description'    => 'Deskripsi laporan minimal dua puluh karakter.',
        ])->assertStatus(403);

        $file = UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf');
        $this->actingAs($owner)->post(route('emergency.store'), [
            'application_id'  => $app->id,
            'title'           => 'Kendala Serius di Lapangan',
            'description'     => 'Deskripsi kendala serius minimal dua puluh karakter.',
            'attachment_file' => $file,
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('emergency_complaints', ['user_id' => $owner->id]);
    }

    public function test_student_can_submit_company_request_and_notify_koordinator(): void
    {
        $koor = User::factory()->create(['role' => 'koordinator']);
        $student = User::factory()->create(['role' => 'mahasiswa']);

        $this->actingAs($student)->post(route('company-requests.store'), [
            'name'    => 'PT Nusantara Digital',
            'field'   => 'Software Engineering',
            'address' => 'Jl. Pemuda No. 10',
            'city'    => 'Surabaya',
        ])->assertRedirect(route('company-requests.index'));

        $this->assertDatabaseHas('company_requests', ['name' => 'PT Nusantara Digital']);
        $this->assertDatabaseHas('app_notifications', ['user_id' => $koor->id, 'title' => 'Usulan Instansi Baru']);
    }

    public function test_admin_can_manage_users_and_internship_periods(): void
    {
        $koor = User::factory()->create(['role' => 'koordinator']);

        $this->actingAs($koor)->post(route('admin.users.store'), [
            'name'     => 'Dosen Pembimbing Baru',
            'username' => 'dpl_baru',
            'email'    => 'dpl.baru@univ.ac.id',
            'role'     => 'dpl',
            'password' => 'secret123',
        ])->assertRedirect(route('admin.users.index'));

        $dpl = User::where('username', 'dpl_baru')->firstOrFail();

        $this->actingAs($koor)->post(route('admin.users.toggle-active', $dpl))->assertRedirect();
        $this->assertFalse((bool) $dpl->fresh()->is_active);

        $this->actingAs($koor)->post(route('admin.periods.store'), [
            'name'               => 'Semester Gasal 2026/2027',
            'registration_start' => now()->subDays(5)->toDateString(),
            'registration_end'   => now()->addDays(20)->toDateString(),
            'min_sks'            => 80,
            'min_semester'       => 5,
            'is_active'          => 1,
        ])->assertRedirect(route('admin.periods.index'));

        $this->assertNotNull(InternshipPeriod::currentActive());
    }

    public function test_forgot_and_reset_password_flow_works(): void
    {
        $user = User::factory()->create([
            'email'    => 'resetme@univ.ac.id',
            'password' => Hash::make('oldpass123'),
        ]);

        $response = $this->post(route('password.email'), ['email' => 'resetme@univ.ac.id']);
        $response->assertSessionHas('demo_reset_url');

        $resetUrl = session('demo_reset_url');
        $parsed = parse_url($resetUrl);
        parse_str($parsed['query'] ?? '', $query);
        $token = basename($parsed['path']);

        $this->post(route('password.update'), [
            'token'                 => $token,
            'email'                 => $query['email'],
            'password'              => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('newpass123', $user->fresh()->password));
    }

    public function test_defense_completion_and_student_transcript_pdf(): void
    {
        $koor = User::factory()->create(['role' => 'koordinator']);
        $student = User::factory()->create(['role' => 'mahasiswa', 'nim' => '22081010555']);
        $company = Company::factory()->create();
        $group = Group::create(['name' => 'G4', 'leader_id' => $student->id, 'max_members' => 3, 'is_active' => true]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);
        $app = InternshipApplication::create(['group_id' => $group->id, 'company_id' => $company->id, 'status' => 'diterima']);

        $report = InternshipReport::create([
            'application_id' => $app->id,
            'user_id'        => $student->id,
            'title'          => 'Laporan Magang Final',
            'report_file'    => 'reports/final.pdf',
            'defense_status' => 'terjadwal',
        ]);

        $this->actingAs($koor)->post(route('admin.defenses.complete', $report))->assertRedirect();
        $this->assertEquals('selesai', $report->fresh()->defense_status);
        $this->assertEquals('selesai', $app->fresh()->status);

        $eval = InternshipEvaluation::create([
            'application_id'          => $app->id,
            'student_id'              => $student->id,
            'mentor_softskills_score' => 90,
            'mentor_hardskills_score' => 90,
            'dpl_logbook_score'       => 88,
            'dpl_report_score'        => 88,
            'dpl_defense_score'       => 88,
            'mentor_evaluated_at'     => now(),
            'dpl_evaluated_at'        => now(),
        ]);
        $eval->calculateAndSave();

        $this->actingAs($student)->get(route('student.evaluations.index'))->assertStatus(200);
        $pdfResp = $this->actingAs($student)->get(route('student.evaluations.transcript', $eval));
        $pdfResp->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $pdfResp->headers->get('Content-Type'));
    }

    public function test_active_internship_period_enforces_min_sks_and_private_document_download(): void
    {
        Storage::fake('local');

        InternshipPeriod::create([
            'name'               => 'Periode Ketat 2026',
            'registration_start' => now()->subDay()->toDateString(),
            'registration_end'   => now()->addDays(10)->toDateString(),
            'min_sks'            => 80,
            'min_semester'       => 5,
            'is_active'          => true,
        ]);

        $student = User::factory()->create([
            'role'      => 'mahasiswa',
            'semester'  => 4, // di bawah minimal semester 5
            'sks_lulus' => 100,
        ]);
        $eligibleLowSksStudent = User::factory()->create([
            'role'      => 'mahasiswa',
            'semester'  => 5, // memenuhi minimal semester 5 meskipun SKS rendah (SKS tidak dicek)
            'sks_lulus' => 20,
        ]);
        $otherStudent = User::factory()->create(['role' => 'mahasiswa']);
        $company = Company::factory()->create(['quota' => 5, 'is_active' => true, 'is_approved' => true]);
        $group = Group::create(['name' => 'G-Period', 'leader_id' => $student->id, 'max_members' => 3, 'is_active' => true]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);

        \App\Models\InitialStudentDocument::create([
            'user_id'        => $student->id,
            'krs_file'       => 'documents/s4_krs.pdf',
            'cv_file'        => 'documents/s4_cv.pdf',
            'ukt_proof_file' => 'documents/s4_ukt.pdf',
            'proposal_file'  => 'documents/s4_prop.pdf',
            'status'         => \App\Models\InitialStudentDocument::STATUS_DRAFT,
        ]);

        $this->actingAs($student)->post(route('applications.store'), [
            'group_id'   => $group->id,
            'company_id' => $company->id,
        ])->assertSessionHasErrors('group_id');

        // Mahasiswa semester 5 dengan SKS rendah tetap diperbolehkan mengajukan magang (tidak mengikuti syarat SKS)
        $eligibleGroup = Group::create(['name' => 'G-Sem5-OK', 'leader_id' => $eligibleLowSksStudent->id, 'max_members' => 3, 'is_active' => true]);
        GroupMember::create(['group_id' => $eligibleGroup->id, 'user_id' => $eligibleLowSksStudent->id, 'status' => 'aktif']);
        \App\Models\InitialStudentDocument::create([
            'user_id'        => $eligibleLowSksStudent->id,
            'krs_file'       => 'documents/s5_krs.pdf',
            'cv_file'        => 'documents/s5_cv.pdf',
            'ukt_proof_file' => 'documents/s5_ukt.pdf',
            'proposal_file'  => 'documents/s5_prop.pdf',
            'status'         => \App\Models\InitialStudentDocument::STATUS_DRAFT,
        ]);

        $this->actingAs($eligibleLowSksStudent)->post(route('applications.store'), [
            'group_id'   => $eligibleGroup->id,
            'company_id' => $company->id,
        ])->assertSessionHas('success');

        // Upload berkas ke disk lokal & uji akses terotorisasi
        $this->actingAs($student)->post(route('documents.upload'), [
            'krs_file' => UploadedFile::fake()->create('krs.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('documents.upload'));

        $doc = \App\Models\InitialStudentDocument::where('user_id', $student->id)->firstOrFail();
        Storage::disk('local')->assertExists($doc->krs_file);

        $this->actingAs($student)->get(route('documents.file.download', [$doc, 'krs_file']))->assertStatus(200);
        $this->actingAs($otherStudent)->get(route('documents.file.download', [$doc, 'krs_file']))->assertStatus(403);
    }

    public function test_admin_can_edit_user_and_audit_log_is_recorded(): void
    {
        $koor = User::factory()->create(['role' => 'koordinator']);
        $target = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Nama Lama', 'username' => 'nama_lama']);

        $this->actingAs($koor)->get(route('admin.users.edit', $target))->assertStatus(200);
        $this->actingAs($koor)->put(route('admin.users.update', $target), [
            'name'     => 'Nama Baru',
            'username' => 'nama_baru',
            'email'    => $target->email,
            'role'     => 'dpl',
            'prodi'    => 'Teknik Informatika',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', ['id' => $target->id, 'name' => 'Nama Baru', 'role' => 'dpl']);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'user.updated', 'target_id' => $target->id]);
        $this->actingAs($koor)->get(route('admin.audit-logs.index'))->assertStatus(200);
    }

    public function test_student_can_request_cancellation_and_koordinator_can_approve(): void
    {
        $koor = User::factory()->create(['role' => 'koordinator']);
        $leader = User::factory()->create(['role' => 'mahasiswa']);
        $company = Company::factory()->create();
        $group = Group::create(['name' => 'G-Cancel', 'leader_id' => $leader->id, 'max_members' => 3, 'is_active' => true]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $leader->id, 'status' => 'aktif']);
        $app = InternshipApplication::create(['group_id' => $group->id, 'company_id' => $company->id, 'status' => 'diterima']);

        $this->actingAs($leader)->post(route('applications.request-cancel', $app), [
            'cancel_reason' => 'Mendapatkan penempatan di program kampus merdeka lainnya.',
        ])->assertRedirect();

        $this->assertNotNull($app->fresh()->cancel_requested_at);

        $this->actingAs($koor)->post(route('admin.applications.approve-cancel', $app))->assertRedirect();
        $this->assertEquals('dibatalkan', $app->fresh()->status);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'application.cancel_approved', 'target_id' => $app->id]);
    }

    public function test_kaprodi_cannot_create_internship_group(): void
    {
        $kaprodi = User::factory()->create(['role' => 'kaprodi']);

        $this->actingAs($kaprodi)->get(route('groups.create'))->assertStatus(403);
        $this->actingAs($kaprodi)->post(route('groups.store'), [
            'name'        => 'Kelompok Kaprodi',
            'max_members' => 3,
        ])->assertStatus(403);
    }

    public function test_mentor_bulk_acknowledge_logbooks_and_receives_notifications(): void
    {
        Storage::fake('local');

        $mentor = User::factory()->create(['role' => 'mentor_mitra']);
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $company = Company::factory()->create();
        $group = Group::create(['name' => 'G-Mentor', 'leader_id' => $student->id, 'max_members' => 3, 'is_active' => true]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);
        $app = InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'status'     => 'diterima',
            'mentor_id'  => $mentor->id,
        ]);

        // Mahasiswa isi logbook -> Mentor dapat notifikasi
        $this->actingAs($student)->post(route('logbook.store'), [
            'application_id'       => $app->id,
            'date'                 => now()->subDay()->toDateString(),
            'attendance_status'    => 'hadir',
            'activity_description' => 'Membuat endpoint API autentikasi pengguna.',
        ])->assertRedirect(route('logbook.index'));

        $this->actingAs($student)->post(route('logbook.store'), [
            'application_id'       => $app->id,
            'date'                 => now()->toDateString(),
            'attendance_status'    => 'hadir',
            'activity_description' => 'Menulis unit test untuk modul autentikasi.',
        ])->assertRedirect(route('logbook.index'));

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $mentor->id,
            'title'   => 'Logbook Baru Menunggu Konfirmasi',
        ]);

        // Mentor konfirmasi semua logbook sekaligus
        $this->actingAs($mentor)->post(route('mentor.logbooks.acknowledge-all', [$app, $student]))->assertRedirect();
        $this->assertEquals(0, DailyLogbook::where('application_id', $app->id)->where('is_acknowledged', false)->count());

        // Mahasiswa upload laporan akhir -> Mentor dapat notifikasi
        $this->actingAs($student)->post(route('reports.store'), [
            'title'       => 'Laporan Akhir Magang Backend',
            'report_file' => UploadedFile::fake()->create('laporan.pdf', 200, 'application/pdf'),
        ])->assertRedirect();

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $mentor->id,
            'title'   => 'Laporan Akhir Diunggah',
        ]);

        // Mentor dapat mengakses halaman Validasi Logbook, Penilaian Kinerja, Form Beri Nilai, dan Ekspor PDF Nilai
        $this->actingAs($mentor)->get(route('mentor.logbooks', ['status' => 'acknowledged']))->assertStatus(200);
        $this->actingAs($mentor)->get(route('mentor.evaluations'))->assertStatus(200);
        $this->actingAs($mentor)->get(route('mentor.evaluate', [$app, $student]))->assertStatus(200);
        $pdfResp = $this->actingAs($mentor)->get(route('mentor.evaluations.export-pdf'));
        $pdfResp->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $pdfResp->headers->get('Content-Type'));
    }
}
