<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Company;
use App\Models\CompanyRequest;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\InitialStudentDocument;
use App\Models\InternshipApplication;
use App\Models\InternshipPeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditLogicFixesVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function createBasicDocs(User $user, bool $withProposal = true, string $status = InitialStudentDocument::STATUS_DRAFT): InitialStudentDocument
    {
        return InitialStudentDocument::create([
            'user_id'        => $user->id,
            'krs_file'       => "documents/{$user->id}/krs.pdf",
            'cv_file'        => "documents/{$user->id}/cv.pdf",
            'ukt_proof_file' => "documents/{$user->id}/ukt.pdf",
            'proposal_file'  => $withProposal ? "documents/{$user->id}/proposal.pdf" : null,
            'status'         => $status,
        ]);
    }

    public function test_student_cannot_directly_update_application_status_to_diterima_or_dibatalkan(): void
    {
        $koor = User::factory()->create(['role' => 'koordinator']);
        $leader = User::factory()->create(['role' => 'mahasiswa', 'semester' => 6]);
        $company = Company::factory()->create(['quota' => 5, 'is_active' => true, 'is_approved' => true]);

        $group = Group::create([
            'name'        => 'Tim Guard Status',
            'leader_id'   => $leader->id,
            'max_members' => 3,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $leader->id, 'status' => 'aktif']);

        $app = InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'status'     => 'menunggu',
            'applied_at' => now(),
        ]);

        // Mahasiswa dilarang mengubah status langsung (baik diterima maupun dibatalkan)
        $this->actingAs($leader)->patch(route('applications.update-status', $app), [
            'status' => 'diterima',
            'reason' => 'Bypass status oleh mahasiswa',
        ])->assertStatus(403);

        $this->actingAs($leader)->patch(route('applications.update-status', $app), [
            'status' => 'dibatalkan',
            'reason' => 'Bypass batal sepihak oleh mahasiswa',
        ])->assertStatus(403);

        $this->assertEquals('menunggu', $app->fresh()->status);

        // Koordinator berwenang memperbarui status
        $this->actingAs($koor)->patch(route('applications.update-status', $app), [
            'status' => 'diterima',
            'reason' => 'Disetujui resmi oleh Koordinator.',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertEquals('diterima', $app->fresh()->status);
    }

    public function test_minimal_semester_5_enforced_without_any_sks_check(): void
    {
        InternshipPeriod::create([
            'name'               => 'Periode Semester 5 Only',
            'registration_start' => now()->subDay()->toDateString(),
            'registration_end'   => now()->addDays(14)->toDateString(),
            'min_sks'            => 120, // sengaja tinggi untuk membuktikan SKS diabaikan
            'min_semester'       => 5,
            'is_active'          => true,
        ]);

        $company = Company::factory()->create(['quota' => 10, 'is_active' => true, 'is_approved' => true]);

        $nullSemStudent = User::factory()->create(['role' => 'mahasiswa', 'semester' => null, 'sks_lulus' => 140]);
        $sem4Student    = User::factory()->create(['role' => 'mahasiswa', 'semester' => 4, 'sks_lulus' => 140]);
        $sem5LowSks     = User::factory()->create(['role' => 'mahasiswa', 'semester' => 5, 'sks_lulus' => 0]);

        $this->assertFalse($nullSemStudent->isEligibleForInternship());
        $this->assertFalse($sem4Student->isEligibleForInternship());
        $this->assertTrue($sem5LowSks->isEligibleForInternship());

        foreach ([$nullSemStudent, $sem4Student] as $ineligible) {
            $g = Group::create(['name' => "Tim-{$ineligible->id}", 'leader_id' => $ineligible->id, 'max_members' => 2, 'is_active' => true]);
            GroupMember::create(['group_id' => $g->id, 'user_id' => $ineligible->id, 'status' => 'aktif']);
            $this->createBasicDocs($ineligible);

            $this->actingAs($ineligible)->post(route('applications.store'), [
                'group_id'   => $g->id,
                'company_id' => $company->id,
            ])->assertSessionHasErrors('group_id');
        }

        // Semester 5 dengan SKS = 0 tetap diizinkan mendaftar!
        $okGroup = Group::create(['name' => 'Tim Sem 5 Tanpa SKS', 'leader_id' => $sem5LowSks->id, 'max_members' => 2, 'is_active' => true]);
        GroupMember::create(['group_id' => $okGroup->id, 'user_id' => $sem5LowSks->id, 'status' => 'aktif']);
        $this->createBasicDocs($sem5LowSks);

        $this->actingAs($sem5LowSks)->post(route('applications.store'), [
            'group_id'   => $okGroup->id,
            'company_id' => $company->id,
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('internship_applications', [
            'group_id'   => $okGroup->id,
            'company_id' => $company->id,
            'status'     => 'menunggu',
        ]);
    }

    public function test_apply_requires_basic_documents_and_upfront_quota_without_corrupting_doc(): void
    {
        Storage::fake('local');

        $leader = User::factory()->create(['role' => 'mahasiswa', 'semester' => 6, 'prodi' => 'D4 TI', 'angkatan' => '2022']);
        $member = User::factory()->create(['role' => 'mahasiswa', 'semester' => 6, 'prodi' => 'D4 TI', 'angkatan' => '2022']);
        $companyTight = Company::factory()->create(['quota' => 1, 'is_active' => true, 'is_approved' => true]);

        $group = Group::create(['name' => 'Tim 2 Orang', 'leader_id' => $leader->id, 'max_members' => 3, 'is_active' => true]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $leader->id, 'status' => 'aktif']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'status' => 'aktif']);

        // 1. Belum ada berkas dasar -> diarahkan ke /documents/upload & tidak membuat pengajuan
        $this->actingAs($leader)->post(route('companies.apply', $companyTight), [
            'group_id'         => $group->id,
            'require_proposal' => 1,
            'proposal_file'    => UploadedFile::fake()->create('prop.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('documents.upload'))->assertSessionHas('error');

        $this->assertDatabaseCount('internship_applications', 0);

        // 2. Sudah ada berkas dasar (draft), namun kuota instansi hanya 1 untuk tim berisi 2 orang -> ditolak & status dokumen tetap draft!
        $doc = $this->createBasicDocs($leader, false, InitialStudentDocument::STATUS_DRAFT);

        $this->actingAs($leader)->post(route('companies.apply', $companyTight), [
            'group_id'         => $group->id,
            'require_proposal' => 1,
            'proposal_file'    => UploadedFile::fake()->create('prop2.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('company_id');

        $this->assertDatabaseCount('internship_applications', 0);
        $this->assertEquals(InitialStudentDocument::STATUS_DRAFT, $doc->fresh()->status);
    }

    public function test_group_membership_is_locked_while_application_is_pending(): void
    {
        $leader = User::factory()->create(['role' => 'mahasiswa', 'semester' => 6, 'prodi' => 'D4 TI', 'angkatan' => '2022']);
        $member = User::factory()->create(['role' => 'mahasiswa', 'semester' => 6, 'prodi' => 'D4 TI', 'angkatan' => '2022']);
        $candidate = User::factory()->create(['role' => 'mahasiswa', 'semester' => 6, 'prodi' => 'D4 TI', 'angkatan' => '2022']);
        $company = Company::factory()->create(['quota' => 5, 'is_active' => true, 'is_approved' => true]);

        $group = Group::create(['name' => 'Tim Terkunci', 'leader_id' => $leader->id, 'max_members' => 4, 'is_active' => true]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $leader->id, 'status' => 'aktif']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'status' => 'aktif']);

        // Kirim undangan sebelum apply
        $this->actingAs($leader)->post(route('groups.members.add', $group), [
            'user_id' => $candidate->id,
        ])->assertRedirect();

        $invite = AppNotification::where('user_id', $candidate->id)->where('type', 'group_invite')->firstOrFail();

        // Buat pengajuan menunggu -> kunci roster
        InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'status'     => 'menunggu',
            'applied_at' => now(),
        ]);

        // Tidak boleh mengundang anggota baru
        $this->actingAs($leader)->post(route('groups.members.add', $group), [
            'user_id' => $candidate->id,
        ])->assertSessionHas('error');

        // Undangan lama tidak boleh diterima saat sudah menunggu
        $this->actingAs($candidate)->post(route('notifications.accept-invite', $invite))
            ->assertSessionHas('error');
        $this->assertFalse($group->activeMembers()->where('user_id', $candidate->id)->exists());

        // Anggota lama tidak boleh dikeluarkan saat masih menunggu
        $this->actingAs($leader)->delete(route('groups.members.remove', [$group, $member]))
            ->assertSessionHas('error');
        $this->assertTrue($group->activeMembers()->where('user_id', $member->id)->exists());
    }

    public function test_document_pipeline_guards_koordinator_tu_cdc_and_rejections(): void
    {
        Storage::fake('local');

        $koor = User::factory()->create(['role' => 'koordinator']);
        $tu   = User::factory()->create(['role' => 'tu']);
        $cdc  = User::factory()->create(['role' => 'cdc']);
        $leader = User::factory()->create(['role' => 'mahasiswa', 'semester' => 6, 'prodi' => 'D4 TI', 'angkatan' => '2022']);
        $member = User::factory()->create(['role' => 'mahasiswa', 'semester' => 6, 'prodi' => 'D4 TI', 'angkatan' => '2022']);
        $company = Company::factory()->create(['quota' => 5, 'is_active' => true, 'is_approved' => true]);

        $group = Group::create(['name' => 'Tim Pipeline', 'leader_id' => $leader->id, 'max_members' => 3, 'is_active' => true]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $leader->id, 'status' => 'aktif']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'status' => 'aktif']);

        // 1. Koordinator tidak bisa verifikasi dokumen berstatus draft
        $doc = $this->createBasicDocs($leader, true, InitialStudentDocument::STATUS_DRAFT);
        $this->actingAs($koor)->post(route('admin.documents.verify', $doc))
            ->assertSessionHas('error');
        $this->assertEquals(InitialStudentDocument::STATUS_DRAFT, $doc->fresh()->status);

        // 2. Dokumen non-ketua tidak ikut masuk scope antrean primary applicants
        $strayMemberDoc = $this->createBasicDocs($member, true, InitialStudentDocument::STATUS_SUBMITTED);
        $this->assertFalse(InitialStudentDocument::forPrimaryApplicants()->whereKey($strayMemberDoc->id)->exists());

        // 3. Buat pengajuan aktif & submit dokumen ketua
        $app = InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'status'     => 'menunggu',
            'applied_at' => now(),
        ]);
        $doc->update(['status' => InitialStudentDocument::STATUS_SUBMITTED, 'application_id' => $app->id]);

        // Koordinator verifikasi berhasil
        $this->actingAs($koor)->post(route('admin.documents.verify', $doc))->assertSessionHas('success');
        $this->assertEquals(InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR, $doc->fresh()->status);

        // 4. CDC dilarang menolak sebelum surat TU terbit
        $this->actingAs($cdc)->post(route('cdc.reject-document', $doc), [
            'rejection_note' => 'Belum masuk antrean CDC.',
        ])->assertSessionHas('error');
        $this->assertEquals(InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR, $doc->fresh()->status);

        // 5. TU dapat menolak dokumen & mengirim notifikasi ke anggota + Koordinator
        $this->actingAs($tu)->post(route('tu.documents.reject', $doc), [
            'rejection_note' => 'KRS belum bertanda tangan dosen wali.',
        ])->assertSessionHas('success');
        $this->assertEquals(InitialStudentDocument::STATUS_REJECTED, $doc->fresh()->status);
        $this->assertTrue(AppNotification::where('user_id', $member->id)->where('title', 'Revisi Administrasi dari Admin TU')->exists());
        $this->assertTrue(AppNotification::where('user_id', $koor->id)->where('title', 'Berkas Dikembalikan Admin TU')->exists());

        // 6. Mahasiswa ajukan ulang -> Koordinator verifikasi -> TU terbitkan surat -> CDC tolak (harus hapus surat TU & beri notifikasi ke semua anggota)
        $this->actingAs($leader)->post(route('documents.submit'))->assertSessionHas('success');
        $this->actingAs($koor)->post(route('admin.documents.verify', $doc))->assertSessionHas('success');
        $this->actingAs($tu)->post(route('tu.documents.issue-cdc-letter', $doc))->assertSessionHas('success');
        $this->assertNotNull($doc->fresh()->tu_letter_path);

        $this->actingAs($cdc)->post(route('cdc.reject-document', $doc), [
            'rejection_note' => 'Tujuan instansi pada proposal perlu diperbaiki.',
        ])->assertSessionHas('success');

        $doc->refresh();
        $this->assertEquals(InitialStudentDocument::STATUS_REJECTED, $doc->status);
        $this->assertNull($doc->tu_letter_path);
        $this->assertNull($doc->tu_letter_issued_at);
        $this->assertTrue(AppNotification::where('user_id', $member->id)->where('title', 'Revisi Proposal dari CDC')->exists());
    }

    public function test_loa_and_cancellation_guards_and_koordinator_reject_controls(): void
    {
        Storage::fake('local');
        Mail::fake();

        $koor = User::factory()->create(['role' => 'koordinator']);
        $leader = User::factory()->create(['role' => 'mahasiswa', 'semester' => 6, 'prodi' => 'D4 TI', 'angkatan' => '2022']);
        $member = User::factory()->create(['role' => 'mahasiswa', 'semester' => 6, 'prodi' => 'D4 TI', 'angkatan' => '2022']);
        $company = Company::factory()->create(['quota' => 5, 'occupied_slots' => 0, 'is_active' => true, 'is_approved' => true]);

        $group = Group::create(['name' => 'Tim LOA Cancel', 'leader_id' => $leader->id, 'max_members' => 3, 'is_active' => true]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $leader->id, 'status' => 'aktif']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'status' => 'aktif']);

        $app = InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'status'     => 'menunggu',
            'applied_at' => now(),
        ]);
        $doc = $this->createBasicDocs($leader, true, InitialStudentDocument::STATUS_SUBMITTED);
        $doc->update(['application_id' => $app->id]);

        // 1. Sebelum approved_cdc, form/upload/approve LoA ditolak
        $this->actingAs($leader)->get(route('applications.loa.form', $app))
            ->assertRedirect(route('documents.upload'))->assertSessionHas('error');

        $this->actingAs($leader)->post(route('applications.loa.upload', $app), [
            'decision' => 'diterima',
            'loa_file' => UploadedFile::fake()->create('loa_early.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('documents.upload'))->assertSessionHas('error');

        // 2. Set approved_cdc -> unggah LoA dengan data mentor parsial ditolak validasi
        $doc->update([
            'status'                   => InitialStudentDocument::STATUS_APPROVED_CDC,
            'introduction_letter_path' => 'documents/cdc_letter.pdf',
        ]);

        $this->actingAs($leader)->post(route('applications.loa.upload', $app), [
            'decision'    => 'diterima',
            'loa_file'    => UploadedFile::fake()->create('loa1.pdf', 120, 'application/pdf'),
            'mentor_name' => 'Mentor Tanpa Email',
        ])->assertSessionHasErrors('mentor_email');

        // Unggah LoA valid (tanpa mentor dulu)
        $this->actingAs($leader)->post(route('applications.loa.upload', $app), [
            'decision' => 'diterima',
            'loa_file' => UploadedFile::fake()->create('loa1.pdf', 120, 'application/pdf'),
        ])->assertRedirect(route('dashboard'))->assertSessionHas('success');

        $this->assertNotNull($app->fresh()->loa_file);

        // 3. Koordinator menolak LoA -> file LoA dihapus & mahasiswa dinotifikasi
        $this->actingAs($koor)->post(route('admin.applications.reject-loa', $app), [
            'rejection_note' => 'Lampiran LoA terpotong dan belum berstempel instansi.',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertNull($app->fresh()->loa_file);
        $this->assertTrue(AppNotification::where('user_id', $leader->id)->where('title', 'Berkas LOA Perlu Diunggah Ulang')->exists());

        // 4. Unggah ulang LoA lalu perbarui data mentor TANPA wajib unggah ulang file LoA
        $this->actingAs($leader)->post(route('applications.loa.upload', $app), [
            'decision' => 'diterima',
            'loa_file' => UploadedFile::fake()->create('loa2.pdf', 120, 'application/pdf'),
        ])->assertRedirect(route('dashboard'));

        $this->actingAs($leader)->post(route('applications.loa.upload', $app), [
            'decision'       => 'diterima',
            'mentor_name'    => 'Budi Mentor',
            'mentor_email'   => 'budi.mentor@company.test',
            'mentor_phone'   => '08123456789',
            'mentor_jabatan' => 'Lead Dev',
        ])->assertRedirect(route('dashboard'))->assertSessionHas('success');

        // Koordinator setujui LoA -> diterima & occupied_slots = 2
        $this->actingAs($koor)->post(route('admin.applications.approve-loa', $app))
            ->assertRedirect()->assertSessionHas('success');
        $this->assertEquals('diterima', $app->fresh()->status);
        $this->assertEquals(2, $company->fresh()->occupied_slots);

        // 5. Setelah diterima, decision=ditolak melalui uploadLoa harus diblokir
        $this->actingAs($leader)->post(route('applications.loa.upload', $app), [
            'decision' => 'ditolak',
            'loa_file' => UploadedFile::fake()->create('fake_reject.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('error');
        $this->assertEquals('diterima', $app->fresh()->status);

        // 6. Ajukan pembatalan -> Koordinator tolak pembatalan -> status tetap diterima & cancel_requested_at null
        $this->actingAs($leader)->post(route('applications.request-cancel', $app), [
            'cancel_reason' => 'Ingin pindah lokasi magang.',
        ])->assertSessionHas('success');
        $this->assertNotNull($app->fresh()->cancel_requested_at);

        $this->actingAs($koor)->post(route('admin.applications.reject-cancel', $app), [
            'rejection_note' => 'Alasan pembatalan belum cukup kuat.',
        ])->assertSessionHas('success');
        $this->assertEquals('diterima', $app->fresh()->status);
        $this->assertNull($app->fresh()->cancel_requested_at);

        // 7. Ajukan pembatalan ulang -> Koordinator setujui -> dibatalkan, occupied_slots kembali 0, surat lama dibersihkan, anggota dinotifikasi
        $this->actingAs($leader)->post(route('applications.request-cancel', $app), [
            'cancel_reason' => 'Program magang divisi dibatalkan oleh perusahaan.',
        ])->assertSessionHas('success');

        $this->actingAs($koor)->post(route('admin.applications.approve-cancel', $app))
            ->assertSessionHas('success');

        $app->refresh();
        $this->assertEquals('dibatalkan', $app->status);
        $this->assertNull($app->cancel_requested_at);
        $this->assertEquals(0, $company->fresh()->occupied_slots);
        $this->assertNull($doc->fresh()->introduction_letter_path);
        $this->assertTrue(AppNotification::where('user_id', $member->id)->where('title', 'Pembatalan Magang Disetujui')->exists());
    }

    public function test_company_request_review_notifies_proposer_and_prevents_double_review(): void
    {
        $koor = User::factory()->create(['role' => 'koordinator']);
        $student = User::factory()->create(['role' => 'mahasiswa', 'semester' => 6]);

        $reqApprove = CompanyRequest::create([
            'requested_by'   => $student->id,
            'name'           => 'PT Mitra Disetujui',
            'field'          => 'Software Engineering',
            'type'           => 'swasta',
            'address'        => 'Jl. Merdeka No. 1',
            'city'           => 'Surabaya',
            'quota_estimate' => 4,
            'status'         => 'pending',
        ]);

        $this->actingAs($koor)->post(route('admin.requests.approve', $reqApprove))
            ->assertSessionHas('success');

        $this->assertTrue(AppNotification::where('user_id', $student->id)->where('title', 'Usulan Instansi Mitra Disetujui')->exists());

        // Tidak bisa ditolak lagi setelah disetujui
        $this->actingAs($koor)->post(route('admin.requests.reject', $reqApprove), [
            'reject_reason' => 'Double review attempt',
        ])->assertSessionHas('error');
        $this->assertEquals('approved', $reqApprove->fresh()->status);

        $reqReject = CompanyRequest::create([
            'requested_by'   => $student->id,
            'name'           => 'PT Mitra Ditolak',
            'field'          => 'Umum',
            'type'           => 'swasta',
            'address'        => 'Jl. Contoh No. 2',
            'city'           => 'Surabaya',
            'quota_estimate' => 2,
            'status'         => 'pending',
        ]);

        $this->actingAs($koor)->post(route('admin.requests.reject', $reqReject), [
            'reject_reason' => 'Bidang kerja tidak relevan dengan prodi.',
        ])->assertSessionHas('success');

        $this->assertTrue(AppNotification::where('user_id', $student->id)->where('title', 'Usulan Instansi Mitra Ditolak')->exists());
    }

    public function test_auth_pages_render_clean_layout_without_dark_sidebar_and_admin_dashboard_named_route(): void
    {
        $loginResp = $this->get(route('login'));
        $loginResp->assertStatus(200);
        $loginResp->assertDontSee('bg-[#0B1120]');
        $loginResp->assertSee('SI-MAGANG');

        $regResp = $this->get(route('register'));
        $regResp->assertStatus(200);
        $regResp->assertDontSee('bg-[#0B1120]');
        $regResp->assertSee('Semester 5');
        $regResp->assertSee('tanpa syarat SKS');

        $koor = User::factory()->create(['role' => 'koordinator']);
        $this->actingAs($koor)->get(route('admin.dashboard.home'))
            ->assertStatus(200)
            ->assertSee('Dashboard Koordinator');
    }
}
