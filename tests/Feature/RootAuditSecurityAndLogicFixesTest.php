<?php

namespace Tests\Feature;

use App\Helpers\ExportSanitizer;
use App\Models\AdminAuditLog;
use App\Models\AppNotification;
use App\Models\Company;
use App\Models\DailyLogbook;
use App\Models\DocumentVerification;
use App\Models\DplConsultation;
use App\Models\EmergencyComplaint;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\InitialStudentDocument;
use App\Models\InternshipApplication;
use App\Models\InternshipEvaluation;
use App\Models\InternshipReport;
use App\Models\User;
use App\Services\FileResponseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RootAuditSecurityAndLogicFixesTest extends TestCase
{
    use RefreshDatabase;

    private function makeStudent(string $name, string $nim, string $prodi = 'D4 Teknik Informatika', string $angkatan = '2022', int $semester = 6): User
    {
        return User::factory()->create([
            'name'     => $name,
            'role'     => 'mahasiswa',
            'nim'      => $nim,
            'prodi'    => $prodi,
            'angkatan' => $angkatan,
            'semester' => $semester,
        ]);
    }

    private function makeCompany(string $name = 'PT Audit Keamanan'): Company
    {
        return Company::create([
            'name'           => $name,
            'address'        => 'Jl. Merdeka No. 10',
            'type'           => 'swasta',
            'field'          => 'Teknologi Informasi',
            'city'           => 'Lhokseumawe',
            'work_system'    => 'hybrid',
            'quota'          => 10,
            'occupied_slots' => 0,
            'is_active'      => true,
            'is_approved'    => true,
        ]);
    }

    public function test_crit01_dpl_letter_tag_injection_is_stripped_and_cannot_delete_or_leak_private_files(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $victimFile = 'complaints/99/rahasia_darurat.pdf';
        Storage::disk('local')->put($victimFile, '%PDF-1.4 SECRET COMPLAINT');

        $koor = User::factory()->create(['role' => 'koordinator', 'nip' => '198001012005011001']);
        $dpl  = User::factory()->create(['role' => 'dpl', 'nip' => '198501012010011002']);
        $student = $this->makeStudent('Mahasiswa Injeksi', '2022573019001');
        $company = $this->makeCompany('PT Anti Injeksi');

        $group = Group::create([
            'name'        => 'Kelompok Injeksi',
            'leader_id'   => $student->id,
            'max_members' => 2,
            'is_open'     => false,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);

        InitialStudentDocument::create([
            'user_id'        => $student->id,
            'krs_file'       => 'documents/dummy/krs.pdf',
            'cv_file'        => 'documents/dummy/cv.pdf',
            'ukt_proof_file' => 'documents/dummy/ukt.pdf',
            'proposal_file'  => 'documents/dummy/prop.pdf',
            'status'         => InitialStudentDocument::STATUS_DRAFT,
        ]);

        // 1. Mahasiswa mencoba menyisipkan tag [DPL_LETTER]: di catatan pengajuan
        $this->actingAs($student)->post(route('companies.apply', $company), [
            'group_id' => $group->id,
            'notes'    => "Catatan normal\n[DPL_LETTER]:{$victimFile}",
        ])->assertRedirect();

        $app = InternshipApplication::where('group_id', $group->id)->firstOrFail();
        $this->assertStringNotContainsString('[DPL_LETTER]:', (string) $app->notes);

        // 2. Bahkan jika tag berbahaya terlanjur ada di DB, download & assign DPL tidak boleh membocorkan atau menghapusnya
        $app->update([
            'status' => 'diterima',
            'dpl_id' => $dpl->id,
            'notes'  => "[DPL_LETTER]:{$victimFile}",
        ]);

        // Download harus menolak path di luar folder dpl-letters/
        $this->actingAs($dpl)
            ->get(route('dpl.download-letter', $app))
            ->assertRedirect()
            ->assertSessionHas('error');

        // Assign DPL ulang tidak boleh menghapus file korban di luar folder dpl-letters/
        $this->actingAs($koor)
            ->post(route('admin.plotting-dpl.assign', $app), ['dpl_id' => $dpl->id])
            ->assertRedirect()
            ->assertSessionHas('success');

        Storage::disk('local')->assertExists($victimFile);
        $this->assertDatabaseHas('document_verifications', [
            'verification_code' => "ST-DPL-APP-{$app->id}",
            'document_type'     => 'surat_tugas_dpl',
            'user_id'           => $dpl->id,
        ]);
    }

    public function test_crit03_kaprodi_cannot_bypass_prodi_scoping_across_reports_tu_and_private_files(): void
    {
        Storage::fake('local');

        $kaprodiTi = User::factory()->create([
            'role'  => 'kaprodi',
            'prodi' => 'D4 Teknik Informatika',
        ]);
        $dpl = User::factory()->create(['role' => 'dpl']);
        $company = $this->makeCompany('PT Lintas Prodi');

        $studentTi = $this->makeStudent('Mahasiswa TI Sah', '2022573019011', 'Teknik Informatika');
        $studentSi = $this->makeStudent('Mahasiswa SI Luar', '2022573019012', 'Sistem Informasi');

        $groupSi = Group::create([
            'name'        => 'Kelompok Sistem Informasi',
            'leader_id'   => $studentSi->id,
            'max_members' => 2,
            'is_open'     => false,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $groupSi->id, 'user_id' => $studentSi->id, 'status' => 'aktif']);

        Storage::disk('local')->put('documents/si_krs.pdf', '%PDF-1.4 SI KRS');
        Storage::disk('local')->put('loa/si_loa.pdf', '%PDF-1.4 SI LOA');

        $docSi = InitialStudentDocument::create([
            'user_id'        => $studentSi->id,
            'krs_file'       => 'documents/si_krs.pdf',
            'cv_file'        => 'documents/si_krs.pdf',
            'ukt_proof_file' => 'documents/si_krs.pdf',
            'proposal_file'  => 'documents/si_krs.pdf',
            'status'         => InitialStudentDocument::STATUS_APPROVED_CDC,
        ]);

        $appSi = InternshipApplication::create([
            'group_id'     => $groupSi->id,
            'company_id'   => $company->id,
            'status'       => 'diterima',
            'dpl_id'       => $dpl->id,
            'loa_file'     => 'loa/si_loa.pdf',
            'applied_at'   => now()->subDays(5),
            'responded_at' => now()->subDays(2),
        ]);

        $evalSi = InternshipEvaluation::create([
            'application_id'          => $appSi->id,
            'student_id'              => $studentSi->id,
            'mentor_softskills_score' => 85,
            'mentor_hardskills_score' => 85,
            'mentor_final_score'      => 85,
            'mentor_evaluated_at'     => now(),
            'dpl_logbook_score'       => 85,
            'dpl_report_score'        => 85,
            'dpl_defense_score'       => 85,
            'dpl_final_score'         => 85,
            'dpl_evaluated_at'        => now(),
            'final_combined_score'    => 85,
            'grade_letter'            => 'A',
            'mbkm_credits_converted'  => 20,
        ]);

        // 1. Query ?prodi= kosong atau ?prodi=Sistem Informasi tidak membocorkan mahasiswa SI
        $this->actingAs($kaprodiTi)
            ->get(route('kaprodi.academic_report', ['prodi' => '']))
            ->assertStatus(200)
            ->assertDontSee('Mahasiswa SI Luar');

        $this->actingAs($kaprodiTi)
            ->get(route('kaprodi.academic_report', ['prodi' => 'Sistem Informasi']))
            ->assertStatus(200)
            ->assertDontSee('Mahasiswa SI Luar');

        // 2. Portal TU untuk Kaprodi dibatasi ketat ke prodi sendiri
        $this->actingAs($kaprodiTi)
            ->get(route('tu.students'))
            ->assertStatus(200)
            ->assertSee('Mahasiswa TI Sah')
            ->assertDontSee('Mahasiswa SI Luar');

        $this->actingAs($kaprodiTi)
            ->get(route('tu.students.show', $studentTi))
            ->assertStatus(200);

        $this->actingAs($kaprodiTi)
            ->get(route('tu.students.show', $studentSi))
            ->assertStatus(403);

        // 3. Unduh berkas privat, LOA, transkrip, dan kartu kendali lintas prodi diblokir 403
        $this->actingAs($kaprodiTi)->get(route('documents.file.download', [$docSi, 'krs_file']))->assertStatus(403);
        $this->actingAs($kaprodiTi)->get(route('applications.loa.download', $appSi))->assertStatus(403);
        $this->actingAs($kaprodiTi)->get(route('student.evaluations.transcript', $evalSi))->assertStatus(403);
        $this->actingAs($kaprodiTi)->get(route('consultations.export-pdf', [$appSi, $studentSi]))->assertStatus(403);
        $this->actingAs($kaprodiTi)->get(route('logbook.export-pdf', [$appSi, 'student_id' => $studentSi->id]))->assertStatus(403);
    }

    public function test_crit04_student_and_dpl_cannot_forge_signatory_and_dpl_qr_is_distinct_per_application(): void
    {
        $koor = User::factory()->create([
            'name'    => 'Dr. Koordinator Resmi',
            'role'    => 'koordinator',
            'nip'     => '197901012005011009',
            'jabatan' => 'Koordinator Program Magang',
        ]);
        $cdc = User::factory()->create([
            'name'    => 'Kepala CDC Resmi',
            'role'    => 'cdc',
            'nip'     => '198201012008011005',
            'jabatan' => 'Kepala Unit CDC',
        ]);
        $dpl = User::factory()->create(['name' => 'Dosen DPL Uji', 'role' => 'dpl']);
        $studentA = $this->makeStudent('Mahasiswa A', '2022573019021');
        $studentB = $this->makeStudent('Mahasiswa B', '2022573019022');
        $company  = $this->makeCompany('PT Sama Mitra');

        $groupA = Group::create(['name' => 'Tim A', 'leader_id' => $studentA->id, 'max_members' => 2, 'is_open' => false, 'is_active' => true]);
        GroupMember::create(['group_id' => $groupA->id, 'user_id' => $studentA->id, 'status' => 'aktif']);
        $groupB = Group::create(['name' => 'Tim B', 'leader_id' => $studentB->id, 'max_members' => 2, 'is_open' => false, 'is_active' => true]);
        GroupMember::create(['group_id' => $groupB->id, 'user_id' => $studentB->id, 'status' => 'aktif']);

        $appA = InternshipApplication::create(['group_id' => $groupA->id, 'company_id' => $company->id, 'status' => 'diterima', 'dpl_id' => $dpl->id, 'applied_at' => now()]);
        $appB = InternshipApplication::create(['group_id' => $groupB->id, 'company_id' => $company->id, 'status' => 'diterima', 'dpl_id' => $dpl->id, 'applied_at' => now()]);

        $docA = InitialStudentDocument::create([
            'user_id'        => $studentA->id,
            'application_id' => $appA->id,
            'status'         => InitialStudentDocument::STATUS_APPROVED_CDC,
        ]);

        // 1. Mahasiswa mencetak surat pengantar -> penandatangan harus pejabat CDC, BUKAN nama mahasiswa sendiri
        $this->actingAs($studentA)->get(route('admin.documents.print.surat-pengantar', $docA))->assertStatus(200);
        $verifSpm = DocumentVerification::where('verification_code', "SPM-DOC-{$docA->id}")->firstOrFail();
        $this->assertSame($cdc->name, $verifSpm->signatory_name);
        $this->assertNotSame($studentA->name, $verifSpm->signatory_name);

        // 2. DPL mencetak surat tugas untuk 2 kelompok di perusahaan yang sama -> QR terpisah & penandatangan adalah Koordinator
        $this->actingAs($dpl)->get(route('admin.applications.print.surat-tugas-dpl', $appA))->assertStatus(200);
        $this->actingAs($dpl)->get(route('admin.applications.print.surat-tugas-dpl', $appB))->assertStatus(200);

        $verifA = DocumentVerification::where('verification_code', "ST-DPL-APP-{$appA->id}")->firstOrFail();
        $verifB = DocumentVerification::where('verification_code', "ST-DPL-APP-{$appB->id}")->firstOrFail();
        $this->assertNotSame($verifA->id, $verifB->id);
        $this->assertSame($koor->name, $verifA->signatory_name);
        $this->assertSame($koor->name, $verifB->signatory_name);
        $this->assertNotSame($dpl->name, $verifA->signatory_name);
    }

    public function test_high01_shared_dummy_assets_are_never_deleted_when_one_user_reuploads_or_deletes(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $dummyAvatar  = 'avatars/dummy/avatar_mahasiswa.png';
        $dummyPhoto   = 'logbooks/dummy/coding_session.jpg';
        $dummyKrs     = 'documents/dummy/krs_dummy.pdf';
        Storage::disk('public')->put($dummyAvatar, 'PNGDATA');
        Storage::disk('public')->put($dummyPhoto, 'JPGDATA');
        Storage::disk('local')->put($dummyKrs, '%PDF-1.4 DUMMY');

        $student = $this->makeStudent('Mahasiswa Dummy', '2022573019031');
        $student->update(['avatar' => $dummyAvatar]);

        // Ganti avatar -> avatar dummy bersama tetap utuh (pakai PNG 1x1 valid agar bebas ketergantungan ext-gd)
        $validPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $this->actingAs($student)->put(route('profile.update'), [
            'name'     => $student->name,
            'prodi'    => $student->prodi,
            'angkatan' => $student->angkatan,
            'avatar'   => UploadedFile::fake()->createWithContent('baru.png', $validPng),
        ])->assertRedirect();
        Storage::disk('public')->assertExists($dummyAvatar);

        // Hapus logbook -> foto dummy bersama tetap utuh
        $company = $this->makeCompany('PT Dummy Safe');
        $group = Group::create(['name' => 'Tim Dummy', 'leader_id' => $student->id, 'max_members' => 2, 'is_open' => false, 'is_active' => true]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);
        $app = InternshipApplication::create(['group_id' => $group->id, 'company_id' => $company->id, 'status' => 'diterima', 'applied_at' => now()]);

        $log = DailyLogbook::create([
            'application_id'       => $app->id,
            'user_id'              => $student->id,
            'date'                 => now()->toDateString(),
            'attendance_status'    => 'hadir',
            'activity_description' => 'Mengerjakan integrasi backend layanan magang.',
            'photo_proof'          => $dummyPhoto,
            'is_acknowledged'      => false,
        ]);
        $this->actingAs($student)->delete(route('logbook.destroy', $log))->assertRedirect();
        Storage::disk('public')->assertExists($dummyPhoto);

        // Safe delete helper langsung juga melindungi dummy/demo/samples
        FileResponseService::safeDelete($dummyKrs);
        Storage::disk('local')->assertExists($dummyKrs);
    }

    public function test_high02_non_http_uri_schemes_are_rejected_and_high07_newline_formula_is_sanitized(): void
    {
        $student = $this->makeStudent('Mahasiswa URI', '2022573019041');
        $company = $this->makeCompany('PT URI Guard');
        $group = Group::create(['name' => 'Tim URI', 'leader_id' => $student->id, 'max_members' => 2, 'is_open' => false, 'is_active' => true]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);
        $app = InternshipApplication::create(['group_id' => $group->id, 'company_id' => $company->id, 'status' => 'diterima', 'applied_at' => now()]);

        // smb:// & data:// ditolak di company-requests
        $this->actingAs($student)->post(route('company-requests.store'), [
            'name'        => 'PT Berbahaya',
            'field'       => 'IT',
            'address'     => 'Jl. Test 1',
            'city'        => 'Aceh',
            'website_url' => 'smb://attacker.local/share',
        ])->assertSessionHasErrors('website_url');

        // data:// ditolak di reports.store
        Storage::fake('local');
        $this->actingAs($student)->post(route('reports.store'), [
            'title'       => 'Laporan Akhir Sistem Magang',
            'report_file' => UploadedFile::fake()->create('laporan.pdf', 100, 'application/pdf'),
            'repo_url'    => 'data:text/html,<script>alert(1)</script>',
        ])->assertSessionHasErrors('repo_url');

        // ExportSanitizer menetralkan payload awalan newline/tab/carriage-return
        $this->assertSame("'\n=HYPERLINK(\"http://evil\")", ExportSanitizer::cell("\n=HYPERLINK(\"http://evil\")"));
        $this->assertSame("'\t+1+1", ExportSanitizer::cell("\t+1+1"));
        $this->assertSame("'+6281234567890", ExportSanitizer::cell('+6281234567890'));
        $this->assertSame('2022573010094', ExportSanitizer::cell('2022573010094'));
        $this->assertSame('-', ExportSanitizer::cell('-'));
    }

    public function test_high03_high04_loa_empty_decision_and_approve_loa_guards(): void
    {
        Storage::fake('local');
        Mail::fake();

        $koor = User::factory()->create(['role' => 'koordinator']);
        $leader = $this->makeStudent('Ketua LOA', '2022573019051');
        $member = $this->makeStudent('Anggota LOA', '2022573019052');
        $company = $this->makeCompany('PT LOA Aman');

        $group = Group::create(['name' => 'Tim LOA Aman', 'leader_id' => $leader->id, 'max_members' => 3, 'is_open' => false, 'is_active' => true]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $leader->id, 'status' => 'aktif']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'status' => 'aktif']);

        $app = InternshipApplication::create([
            'group_id'            => $group->id,
            'company_id'          => $company->id,
            'status'              => 'menunggu',
            'applied_at'          => now(),
            'cancel_requested_at' => now(),
            'cancel_reason'       => 'Sempat ragu',
        ]);

        InitialStudentDocument::create([
            'user_id'        => $leader->id,
            'application_id' => $app->id,
            'status'         => InitialStudentDocument::STATUS_APPROVED_CDC,
        ]);

        // 1. decision='' (kosong) TIDAK boleh membypass validasi mentor_email
        $this->actingAs($leader)->post(route('applications.loa.upload', $app), [
            'decision'     => '',
            'loa_file'     => UploadedFile::fake()->create('loa.pdf', 100, 'application/pdf'),
            'mentor_name'  => 'Budi Mentor',
            'mentor_email' => 'bukan-email-valid',
        ])->assertSessionHasErrors('mentor_email');

        // 2. Unggah LOA sah tanpa data mentor -> approveLoa sekali sukses, kali ke-2 ditolak
        $this->actingAs($leader)->post(route('applications.loa.upload', $app), [
            'decision' => 'diterima',
            'loa_file' => UploadedFile::fake()->create('loa_sah.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('dashboard'));

        $this->actingAs($koor)->post(route('admin.applications.approve-loa', $app))
            ->assertRedirect()
            ->assertSessionHas('success');

        $app->refresh();
        $this->assertSame('diterima', $app->status);
        $this->assertNull($app->cancel_requested_at);
        $this->assertTrue(AdminAuditLog::where('action', 'application.loa_approved')->exists());
        $this->assertTrue(AppNotification::where('user_id', $member->id)->where('title', 'LOA Disetujui Koordinator')->exists());

        // Approve kedua tanpa mentor baru harus ditolak
        $this->actingAs($koor)->post(route('admin.applications.approve-loa', $app))
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_med01_med02_med04_med08_med12_behavioral_guards(): void
    {
        $koor = User::factory()->create(['role' => 'koordinator', 'password' => bcrypt('password123')]);
        $student = $this->makeStudent('Mahasiswa Guard', '2022573019061', 'D4 Teknik Informatika', '2022', 4);
        $company = $this->makeCompany('PT Guard Behavior');

        // MED-02: Staff login dengan url.intended=/logbook diarahkan ke portal sendiri, bukan /logbook (403)
        $this->withSession(['url.intended' => url('/logbook')])
            ->post('/login', ['login' => $koor->email, 'password' => 'password123'])
            ->assertRedirect(route('admin.dashboard'));

        // MED-01: Mahasiswa dengan semester=4 dalam kelompok aktif tidak bisa self-edit prodi/angkatan/semester
        $group = Group::create(['name' => 'Tim Guard', 'leader_id' => $student->id, 'max_members' => 3, 'is_open' => true, 'is_active' => true]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);

        $this->actingAs($student)->put(route('profile.update'), [
            'name'     => $student->name,
            'prodi'    => 'Sistem Informasi',
            'angkatan' => '2020',
            'semester' => 8,
        ])->assertRedirect();

        $student->refresh();
        $this->assertSame('D4 Teknik Informatika', $student->prodi);
        $this->assertSame('2022', $student->angkatan);
        $this->assertSame(4, $student->semester);

        // MED-04: Kelompok dibubarkan (is_active=false) -> 404 untuk mahasiswa & tolak toggleOpen
        $dissolvedGroup = Group::create(['name' => 'Tim Bubar', 'leader_id' => $student->id, 'max_members' => 3, 'is_open' => false, 'is_active' => false]);
        $this->actingAs($student)->get(route('groups.show', $dissolvedGroup))->assertStatus(404);
        $this->actingAs($student)->post(route('groups.toggle-open', $dissolvedGroup))
            ->assertRedirect(route('groups.index'))
            ->assertSessionHas('error');

        // MED-08: Logbook Izin otomatis null time_in/time_out & terkunci saat aplikasi 'selesai'
        $app = InternshipApplication::create(['group_id' => $group->id, 'company_id' => $company->id, 'status' => 'diterima', 'applied_at' => now()]);
        $this->actingAs($student)->post(route('logbook.store'), [
            'application_id'       => $app->id,
            'date'                 => now()->toDateString(),
            'attendance_status'    => 'izin',
            'time_in'              => '08:00',
            'time_out'             => '16:00',
            'activity_description' => 'Izin keperluan bimbingan akademik resmi di kampus.',
        ])->assertRedirect(route('logbook.index'));

        $log = DailyLogbook::where('user_id', $student->id)->firstOrFail();
        $this->assertNull($log->time_in);
        $this->assertNull($log->time_out);

        // Selesaikan aplikasi -> mutasi logbook & bimbingan diblokir
        $app->update(['status' => 'selesai']);
        $this->actingAs($student)->delete(route('logbook.destroy', $log))->assertSessionHas('error');
        $this->assertDatabaseHas('daily_logbooks', ['id' => $log->id]);

        $this->actingAs($student)->post(route('consultations.store'), [
            'consultation_date' => now()->toDateString(),
            'method'            => 'tatap_muka',
            'category'          => 'progres_magang',
            'topic'             => 'Bimbingan pasca selesai',
            'student_notes'     => 'Mencoba menambah bimbingan setelah magang selesai.',
        ])->assertStatus(403);

        // MED-12: Pengaduan darurat yang sudah resolved tidak dapat ditimpa
        $complaint = EmergencyComplaint::create([
            'user_id'     => $student->id,
            'company_id'  => $company->id,
            'title'       => 'Kasus Selesai',
            'description' => 'Deskripsi kasus yang sudah ditangani secara final.',
            'status'      => EmergencyComplaint::STATUS_RESOLVED,
            'resolved_at' => now(),
        ]);
        $this->actingAs($koor)->post(route('admin.emergencies.respond', $complaint), [
            'coordinator_response' => 'Mencoba menimpa status selesai',
            'status'               => 'in_review',
        ])->assertSessionHas('error');
        $this->assertSame(EmergencyComplaint::STATUS_RESOLVED, $complaint->fresh()->status);
    }
}
