<?php

namespace Tests\Feature;

use App\Http\Controllers\DocumentPrintController;
use App\Models\AppNotification;
use App\Models\Company;
use App\Models\DailyLogbook;
use App\Models\DocumentVerification;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\InitialStudentDocument;
use App\Models\InternshipApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PhotoAndWorkflowSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_upload_and_update_avatar_and_logbook_photo_proof(): void
    {
        Storage::fake('public');

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $jpgBytes = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=');

        $student = User::factory()->create([
            'role'     => 'mahasiswa',
            'name'     => 'Siti Mahasiswa Photo',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2022',
        ]);
        $dpl = User::factory()->create(['role' => 'dpl']);
        $company = Company::factory()->create(['is_active' => true, 'is_approved' => true]);
        $group = Group::create([
            'name'        => 'Kelompok Photo Sync',
            'leader_id'   => $student->id,
            'max_members' => 3,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);
        $app = InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'status'     => 'diterima',
            'dpl_id'     => $dpl->id,
        ]);

        // 1. Upload & update avatar profil
        $avatar1 = UploadedFile::fake()->createWithContent('avatar1.png', $pngBytes);
        $this->actingAs($student)->put(route('profile.update'), [
            'name'     => $student->name,
            'phone'    => '081234500001',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2022',
            'avatar'   => $avatar1,
        ])->assertRedirect();

        $student->refresh();
        $firstAvatar = $student->avatar;
        $this->assertNotNull($firstAvatar);
        Storage::disk('public')->assertExists($firstAvatar);

        $avatar2 = UploadedFile::fake()->createWithContent('avatar2.jpg', $jpgBytes);
        $this->actingAs($student)->put(route('profile.update'), [
            'name'     => $student->name,
            'phone'    => '081234500001',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2022',
            'avatar'   => $avatar2,
        ])->assertRedirect();

        $student->refresh();
        $this->assertNotEquals($firstAvatar, $student->avatar);
        Storage::disk('public')->assertMissing($firstAvatar);
        Storage::disk('public')->assertExists($student->avatar);

        $this->actingAs($student)->get(route('profile.show'))
            ->assertStatus(200)
            ->assertSee(asset('storage/' . $student->avatar), false);

        // 2. Upload & update photo_proof pada edit logbook
        $log = DailyLogbook::create([
            'application_id'       => $app->id,
            'user_id'              => $student->id,
            'date'                 => now()->toDateString(),
            'time_in'              => '08:00',
            'time_out'             => '16:00',
            'attendance_status'    => 'hadir',
            'activity_description' => 'Setup environment dan dokumentasi modul awal.',
            'is_acknowledged'      => false,
        ]);

        $photo1 = UploadedFile::fake()->createWithContent('proof1.png', $pngBytes);
        $this->actingAs($student)->put(route('logbook.update', $log), [
            'attendance_status'    => 'hadir',
            'time_in'              => '08:00',
            'time_out'             => '16:30',
            'activity_description' => 'Update foto bukti pertama pada logbook.',
            'photo_proof'          => $photo1,
        ])->assertRedirect(route('logbook.index'));

        $log->refresh();
        $firstProof = $log->photo_proof;
        $this->assertNotNull($firstProof);
        Storage::disk('public')->assertExists($firstProof);

        $photo2 = UploadedFile::fake()->createWithContent('proof2.jpg', $jpgBytes);
        $this->actingAs($student)->put(route('logbook.update', $log), [
            'attendance_status'    => 'hadir',
            'time_in'              => '08:00',
            'time_out'             => '17:00',
            'activity_description' => 'Update foto bukti kedua format JPEG pada logbook.',
            'photo_proof'          => $photo2,
        ])->assertRedirect(route('logbook.index'));

        $log->refresh();
        $this->assertNotEquals($firstProof, $log->photo_proof);
        Storage::disk('public')->assertMissing($firstProof);
        Storage::disk('public')->assertExists($log->photo_proof);

        $this->actingAs($dpl)->get(route('dpl.evaluate', [$app, $student]))
            ->assertStatus(200)
            ->assertSee(asset('storage/' . $log->photo_proof), false);
    }

    public function test_non_leader_group_member_can_download_cdc_letter_and_sees_button_while_outsider_gets_403(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $cdc = User::factory()->create(['role' => 'cdc', 'name' => 'Staff CDC Kampus']);
        $leader = User::factory()->create([
            'role'     => 'mahasiswa',
            'name'     => 'Ketua Tim Alpha',
            'nim'      => '20221001',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2022',
            'phone'    => '081299990001',
        ]);
        $member = User::factory()->create([
            'role'     => 'mahasiswa',
            'name'     => 'Anggota Tim Alpha',
            'nim'      => '20221002',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2022',
        ]);
        $outsider = User::factory()->create([
            'role'     => 'mahasiswa',
            'name'     => 'Mahasiswa Kelompok Lain',
            'nim'      => '20229999',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2022',
        ]);

        $company = Company::factory()->create(['name' => 'PT Mitra Terpadu', 'is_active' => true, 'is_approved' => true]);

        $groupA = Group::create([
            'name'        => 'Tim Alpha',
            'leader_id'   => $leader->id,
            'max_members' => 3,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $groupA->id, 'user_id' => $leader->id, 'status' => 'aktif']);
        GroupMember::create(['group_id' => $groupA->id, 'user_id' => $member->id, 'status' => 'aktif']);

        $groupB = Group::create([
            'name'        => 'Tim Beta',
            'leader_id'   => $outsider->id,
            'max_members' => 3,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $groupB->id, 'user_id' => $outsider->id, 'status' => 'aktif']);

        InternshipApplication::create([
            'group_id'   => $groupA->id,
            'company_id' => $company->id,
            'status'     => 'menunggu',
        ]);

        $doc = InitialStudentDocument::create([
            'user_id'             => $leader->id,
            'krs_file'            => 'test/krs.pdf',
            'cv_file'             => 'test/cv.pdf',
            'proposal_file'       => 'test/proposal.pdf',
            'ukt_proof_file'      => 'test/ukt.pdf',
            'status'              => InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR,
            'tu_letter_issued_at' => now(),
        ]);

        // CDC menerbitkan Surat Permohonan Magang
        $this->actingAs($cdc)->post(route('cdc.issue-letter', $doc))->assertRedirect();
        $doc->refresh();
        $this->assertEquals(InitialStudentDocument::STATUS_APPROVED_CDC, $doc->status);
        Storage::disk('local')->assertExists($doc->introduction_letter_path);

        // Template PDF surat pengantar mencantumkan nomor HP ketua ($student->phone) & seluruh anggota kelompok aktif
        $renderedHtml = view('pdf.surat_pengantar', [
            'student'     => $leader,
            'document'    => $doc,
            'companyName' => $company->name,
            'verifyCode'  => 'TESTVERIFY99',
            'qrCode'      => '',
            'issuedAt'    => now()->translatedFormat('d F Y'),
            'issuedBy'    => $cdc->name,
        ])->render();
        $this->assertStringContainsString('081299990001', $renderedHtml);
        $this->assertStringContainsString($leader->name, $renderedHtml);
        $this->assertStringContainsString($leader->nim, $renderedHtml);
        $this->assertStringContainsString($member->name, $renderedHtml);
        $this->assertStringContainsString($member->nim, $renderedHtml);

        // Anggota non-ketua melihat tombol unduh CDC di halaman berkas & dashboard
        $this->actingAs($member)->get(route('documents.upload'))
            ->assertStatus(200)
            ->assertSee('Unduh Surat Permohonan Magang CDC (PDF)')
            ->assertSee(route('documents.letter.download', $doc), false);

        $this->actingAs($member)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Unduh Surat Permohonan Magang CDC (PDF)')
            ->assertSee(route('documents.letter.download', $doc), false);

        // Anggota non-ketua dapat mengunduh PDF Surat Pengantar CDC
        $memberDownload = $this->actingAs($member)->get(route('documents.letter.download', $doc));
        $memberDownload->assertStatus(200);
        $memberDownload->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $memberDownload->streamedContent());

        // DocumentPrintController@suratPengantar juga mengizinkan anggota kelompok aktif dan menolak outsider
        $this->actingAs($member);
        $printResp = app(DocumentPrintController::class)->suratPengantar($doc);
        $this->assertSame(200, $printResp->getStatusCode());
        $this->assertStringStartsWith('%PDF', $printResp->getContent());

        // Mahasiswa dari kelompok lain mendapat 403 di CDCController maupun DocumentPrintController
        $this->actingAs($outsider)->get(route('documents.letter.download', $doc))->assertStatus(403);

        $this->actingAs($outsider);
        try {
            app(DocumentPrintController::class)->suratPengantar($doc);
            $this->fail('Outsider seharusnya menerima HttpException 403.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_cdc_cannot_issue_letter_before_tu_issues_letter_and_tu_pending_count_matches_queue(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $tu = User::factory()->create(['role' => 'tu']);
        $cdc = User::factory()->create(['role' => 'cdc']);
        $studentSubmitted = User::factory()->create(['role' => 'mahasiswa', 'nim' => '20222001']);
        $studentWaitingTu = User::factory()->create(['role' => 'mahasiswa', 'nim' => '20222002']);
        $studentWaitingCdc = User::factory()->create(['role' => 'mahasiswa', 'nim' => '20222003']);

        // 1. Masih di koordinator (bukan antrean TU)
        InitialStudentDocument::create([
            'user_id'        => $studentSubmitted->id,
            'proposal_file'  => 'test/p1.pdf',
            'status'         => InitialStudentDocument::STATUS_SUBMITTED,
        ]);

        // 2. Sudah diverifikasi koordinator, belum ada Surat TU (punya pengajuan menunggu aktif)
        $companyWaitingTu = Company::factory()->create(['is_active' => true, 'is_approved' => true]);
        $groupWaitingTu = Group::create([
            'name'        => 'Kelompok Waiting TU',
            'leader_id'   => $studentWaitingTu->id,
            'max_members' => 2,
            'is_open'     => false,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $groupWaitingTu->id, 'user_id' => $studentWaitingTu->id, 'status' => 'aktif']);
        InternshipApplication::create([
            'group_id'   => $groupWaitingTu->id,
            'company_id' => $companyWaitingTu->id,
            'status'     => 'menunggu',
            'applied_at' => now(),
        ]);

        $docWaitingTu = InitialStudentDocument::create([
            'user_id'             => $studentWaitingTu->id,
            'krs_file'            => 'test/krs2.pdf',
            'cv_file'             => 'test/cv2.pdf',
            'ukt_proof_file'      => 'test/ukt2.pdf',
            'proposal_file'       => 'test/p2.pdf',
            'status'              => InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR,
            'tu_letter_issued_at' => null,
        ]);

        // 3. Sudah terbit Surat TU -> menunggu CDC (bukan antrean TU lagi)
        InitialStudentDocument::create([
            'user_id'             => $studentWaitingCdc->id,
            'proposal_file'       => 'test/p3.pdf',
            'status'              => InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR,
            'tu_letter_issued_at' => now(),
        ]);

        // Statistik antrean TU hanya menghitung verified_koordinator dengan tu_letter_issued_at = null (yaitu 1)
        $tuDash = $this->actingAs($tu)->get(route('tu.dashboard'));
        $tuDash->assertStatus(200);
        $stats = $tuDash->viewData('stats');
        $this->assertSame(1, $stats['dokumenPending']);

        // Dashboard CDC menonaktifkan tombol terbit dengan label "Menunggu Surat TU"
        $this->actingAs($cdc)->get(route('cdc.dashboard'))
            ->assertStatus(200)
            ->assertSee('Menunggu Surat TU');

        // CDC mencoba menerbitkan sebelum TU terbitkan surat pengantar -> ditolak controller
        $blockedResp = $this->actingAs($cdc)->post(route('cdc.issue-letter', $docWaitingTu));
        $blockedResp->assertRedirect();
        $blockedResp->assertSessionHas('error');
        $this->assertEquals(InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR, $docWaitingTu->fresh()->status);
        $this->assertSame(0, DocumentVerification::where('user_id', $studentWaitingTu->id)->count());

        // Admin TU menerbitkan Surat Pengantar TU -> CDC
        $this->actingAs($tu)->post(route('tu.documents.issue-cdc-letter', $docWaitingTu))->assertRedirect();
        $this->assertNotNull($docWaitingTu->fresh()->tu_letter_issued_at);

        // Antrean pending TU sekarang berkurang menjadi 0
        $tuDashAfter = $this->actingAs($tu)->get(route('tu.dashboard'));
        $this->assertSame(0, $tuDashAfter->viewData('stats')['dokumenPending']);

        // Sekarang CDC dapat menerbitkan Surat Permohonan Magang
        $this->actingAs($cdc)->post(route('cdc.issue-letter', $docWaitingTu))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertEquals(InitialStudentDocument::STATUS_APPROVED_CDC, $docWaitingTu->fresh()->status);
    }

    public function test_cdc_rejection_notifies_student_tu_and_koordinator(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Budi Revisi']);
        $tu = User::factory()->create(['role' => 'tu']);
        $koordinator = User::factory()->create(['role' => 'koordinator']);
        $cdc = User::factory()->create(['role' => 'cdc']);

        $doc = InitialStudentDocument::create([
            'user_id'             => $student->id,
            'proposal_file'       => 'test/p_revisi.pdf',
            'status'              => InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR,
            'tu_letter_issued_at' => now(),
        ]);

        $note = 'Tanda tangan persetujuan proposal belum dilampirkan.';
        $this->actingAs($cdc)->post(route('cdc.reject-document', $doc), [
            'rejection_note' => $note,
        ])->assertRedirect();

        $doc->refresh();
        $this->assertEquals(InitialStudentDocument::STATUS_REJECTED, $doc->status);
        $this->assertNull($doc->tu_letter_issued_at);

        // Mahasiswa, TU, dan Koordinator masing-masing menerima AppNotification
        foreach ([$student, $tu, $koordinator] as $recipient) {
            $notif = AppNotification::where('user_id', $recipient->id)->latest()->first();
            $this->assertNotNull($notif, "Notifikasi seharusnya dikirim ke role {$recipient->role}");
            $this->assertStringContainsString($note, $notif->message);
        }
    }
}
