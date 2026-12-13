<?php

namespace Tests\Feature;

use App\Mail\MentorAccountCreatedMail;
use App\Models\AppNotification;
use App\Models\Company;
use App\Models\Group;
use App\Models\InitialStudentDocument;
use App\Models\InternshipApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EndToEndWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_end_to_end_internship_workflow_from_registration_to_loa_and_cancellation(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Mail::fake();

        // Setup role staff & instansi
        $koordinator = User::factory()->create(['role' => 'koordinator']);
        $tu = User::factory()->create(['role' => 'tu']);
        $cdc = User::factory()->create(['role' => 'cdc']);

        $companyA = Company::factory()->create(['name' => 'PT Startup Alpha', 'quota' => 5, 'is_active' => true, 'is_approved' => true]);
        $companyB = Company::factory()->create(['name' => 'PT Startup Beta', 'quota' => 5, 'is_active' => true, 'is_approved' => true]);
        $companyC = Company::factory()->create(['name' => 'PT Startup Gamma', 'quota' => 5, 'is_active' => true, 'is_approved' => true]);
        $companyD = Company::factory()->create(['name' => 'PT Startup Delta', 'quota' => 5, 'is_active' => true, 'is_approved' => true]);

        // 1. Mahasiswa mendaftar di akun SI-MAGANG (Ketua + Calon Anggota)
        $this->post(route('register'), [
            'name' => 'Agus Ketua',
            'role' => 'mahasiswa',
            'username' => 'agusketua',
            'email' => 'agus@student.test',
            'nim' => '2024573010001',
            'prodi' => 'Sarjana Terapan Teknik Informatika',
            'semester' => 6,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $leader = User::where('email', 'agus@student.test')->firstOrFail();
        $member = User::factory()->create([
            'role' => 'mahasiswa',
            'name' => 'Lutfi Anggota',
            'nim' => '2024573010002',
            'email' => 'lutfi@student.test',
        ]);

        // 2. Buat kelompok & undang anggota lewat notifikasi (belum langsung masuk)
        $this->actingAs($leader)->post(route('groups.store'), [
            'name' => 'Tim Alur Lengkap',
            'max_members' => 5,
            'preferred_field' => 'Web Development',
            'description' => 'Kelompok pengujian alur penuh',
        ])->assertRedirect();

        $group = Group::where('leader_id', $leader->id)->firstOrFail();

        $this->actingAs($leader)->post(route('groups.members.add', $group), [
            'user_id' => $member->id,
        ])->assertRedirect();

        // Pastikan anggota belum langsung aktif sebelum menyetujui undangan
        $this->assertFalse($group->activeMembers()->where('user_id', $member->id)->exists());

        $inviteNotif = AppNotification::where('user_id', $member->id)
            ->where('type', 'group_invite')
            ->firstOrFail();

        // Anggota menyetujui undangan -> resmi masuk kelompok
        $this->actingAs($member)->post(route('notifications.accept-invite', $inviteNotif))
            ->assertRedirect(route('groups.show', $group));
        $this->assertTrue($group->activeMembers()->where('user_id', $member->id)->exists());

        // 3. Unggah berkas dasar (KRS, CV, UKT) lalu ajukan magang + upload proposal ke PT Startup Alpha
        $this->actingAs($leader)->post(route('documents.upload'), [
            'krs_file'       => UploadedFile::fake()->create('krs.pdf', 120, 'application/pdf'),
            'cv_file'        => UploadedFile::fake()->create('cv.pdf', 120, 'application/pdf'),
            'ukt_proof_file' => UploadedFile::fake()->create('ukt.pdf', 120, 'application/pdf'),
        ])->assertRedirect(route('documents.upload'));

        $this->actingAs($leader)->post(route('companies.apply', $companyA), [
            'group_id' => $group->id,
            'require_proposal' => 1,
            'proposal_file' => UploadedFile::fake()->create('proposal_v1.pdf', 200, 'application/pdf'),
        ])->assertRedirect(route('companies.show', $companyA));

        $doc = InitialStudentDocument::where('user_id', $leader->id)->firstOrFail();
        $this->assertEquals(InitialStudentDocument::STATUS_SUBMITTED, $doc->status);

        // 4a. Koordinator menolak berkas -> mahasiswa revisi & ganti instansi ke PT Startup Beta
        $this->actingAs($koordinator)->post(route('admin.documents.reject', $doc), [
            'rejection_note' => 'Proposal kurang sesuai dengan bidang PT Startup Alpha.',
        ])->assertRedirect();
        $this->assertEquals(InitialStudentDocument::STATUS_REJECTED, $doc->fresh()->status);

        $this->actingAs($leader)->post(route('documents.switch-company'))
            ->assertRedirect(route('companies.index'));
        $this->assertEquals('dibatalkan', InternshipApplication::where('company_id', $companyA->id)->first()->status);

        $this->actingAs($leader)->post(route('companies.apply', $companyB), [
            'group_id' => $group->id,
            'require_proposal' => 1,
            'proposal_file' => UploadedFile::fake()->create('proposal_v2.pdf', 220, 'application/pdf'),
        ])->assertRedirect(route('companies.show', $companyB));
        $this->assertEquals(InitialStudentDocument::STATUS_SUBMITTED, $doc->fresh()->status);

        // 4b. Koordinator menyetujui berkas -> status verified_koordinator
        $this->actingAs($koordinator)->post(route('admin.documents.verify', $doc))->assertRedirect();
        $this->assertEquals(InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR, $doc->fresh()->status);

        // 5. Admin TU membuat Surat Pengantar ke CDC
        $this->actingAs($tu)->post(route('tu.documents.issue-cdc-letter', $doc))->assertRedirect();
        $doc->refresh();
        $this->assertNotNull($doc->tu_letter_issued_at);
        Storage::disk('local')->assertExists($doc->tu_letter_path);

        // 6a. CDC menolak proposal pada pemeriksaan ulang -> mahasiswa revisi proposal
        $this->actingAs($cdc)->post(route('cdc.reject-document', $doc), [
            'rejection_note' => 'Format BAB 2 proposal belum lengkap.',
        ])->assertRedirect();
        $doc->refresh();
        $this->assertEquals(InitialStudentDocument::STATUS_REJECTED, $doc->status);
        $this->assertNull($doc->tu_letter_issued_at);

        // Revisi proposal lalu ajukan ulang -> Koordinator setujui -> TU buat pengantar -> CDC lulus & terbitkan Surat Permohonan Magang
        $this->actingAs($leader)->post(route('documents.upload'), [
            'proposal_file' => UploadedFile::fake()->create('proposal_v3_revisi.pdf', 250, 'application/pdf'),
        ])->assertRedirect(route('documents.upload'));
        $this->actingAs($leader)->post(route('documents.submit'))->assertRedirect(route('documents.upload'));
        $this->actingAs($koordinator)->post(route('admin.documents.verify', $doc))->assertRedirect();
        $this->actingAs($tu)->post(route('tu.documents.issue-cdc-letter', $doc))->assertRedirect();

        $this->actingAs($cdc)->post(route('cdc.issue-letter', $doc))->assertRedirect();
        $doc->refresh();
        $this->assertEquals(InitialStudentDocument::STATUS_APPROVED_CDC, $doc->status);
        Storage::disk('local')->assertExists($doc->introduction_letter_path);

        // Pastikan mahasiswa dapat mengakses /documents/upload & mengunduh surat CDC
        $this->actingAs($leader)->get(route('documents.upload'))->assertStatus(200);
        $this->actingAs($leader)->get(route('documents.letter.download', $doc))->assertStatus(200);

        // 7a. Perusahaan B MENOLAK -> Mahasiswa tetap upload bukti penolakan & cari perusahaan lain
        $appB = InternshipApplication::where('group_id', $group->id)->where('company_id', $companyB->id)->firstOrFail();
        $this->actingAs($leader)->get(route('applications.loa.form', $appB))->assertStatus(200);

        $this->actingAs($leader)->post(route('applications.loa.upload', $appB), [
            'decision' => 'ditolak',
            'loa_file' => UploadedFile::fake()->create('surat_penolakan_beta.pdf', 150, 'application/pdf'),
            'rejection_reason' => 'Kuota departemen IT PT Startup Beta sudah penuh.',
        ])->assertRedirect(route('companies.index'));

        $this->assertEquals('ditolak', $appB->fresh()->status);

        // 7b. Ajukan ke Perusahaan C, namun tidak dijawab lama -> Pembatalan sepihak seizin Koordinator
        $this->actingAs($leader)->post(route('companies.apply', $companyC), [
            'group_id' => $group->id,
            'require_proposal' => 1,
            'proposal_file' => UploadedFile::fake()->create('proposal_gamma.pdf', 210, 'application/pdf'),
        ])->assertRedirect(route('companies.show', $companyC));

        $appC = InternshipApplication::where('group_id', $group->id)->where('company_id', $companyC->id)->firstOrFail();
        $this->actingAs($leader)->post(route('applications.request-cancel', $appC), [
            'cancel_reason' => 'Instansi tidak memberikan jawaban lebih dari 3 minggu.',
        ])->assertRedirect();

        $this->actingAs($koordinator)->post(route('admin.applications.approve-cancel', $appC))->assertRedirect();
        $this->assertEquals('dibatalkan', $appC->fresh()->status);

        // 7c. Ajukan ke Perusahaan D & DITERIMA -> Upload LOA + Mentor -> Koordinator setujui -> Akun Mentor terbuat
        $this->actingAs($leader)->post(route('companies.apply', $companyD), [
            'group_id' => $group->id,
            'require_proposal' => 1,
            'proposal_file' => UploadedFile::fake()->create('proposal_delta.pdf', 215, 'application/pdf'),
        ])->assertRedirect(route('companies.show', $companyD));

        $appD = InternshipApplication::where('group_id', $group->id)->where('company_id', $companyD->id)->firstOrFail();

        // Selesaikan alur berkas resmi Koordinator -> TU -> CDC untuk instansi D sebelum unggah LoA
        $doc->refresh();
        $this->actingAs($koordinator)->post(route('admin.documents.verify', $doc))->assertRedirect();
        $this->actingAs($tu)->post(route('tu.documents.issue-cdc-letter', $doc))->assertRedirect();
        $this->actingAs($cdc)->post(route('cdc.issue-letter', $doc))->assertRedirect();
        $this->assertEquals(InitialStudentDocument::STATUS_APPROVED_CDC, $doc->fresh()->status);

        $this->actingAs($leader)->post(route('applications.loa.upload', $appD), [
            'decision' => 'diterima',
            'loa_file' => UploadedFile::fake()->create('loa_delta.pdf', 180, 'application/pdf'),
            'mentor_name' => 'Hendra Lead Engineer',
            'mentor_email' => 'hendra@delta-startup.co.id',
            'mentor_phone' => '081234567890',
            'mentor_jabatan' => 'Engineering Manager',
        ])->assertRedirect(route('dashboard'));

        $this->actingAs($koordinator)->post(route('admin.applications.approve-loa', $appD))->assertRedirect();
        $appD->refresh();
        $this->assertEquals('diterima', $appD->status);
        $this->assertNotNull($appD->mentor_id);

        Mail::assertSent(MentorAccountCreatedMail::class, fn ($m) => $m->hasTo('hendra@delta-startup.co.id'));
    }
}
