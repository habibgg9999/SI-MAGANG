<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\GroupMember;
use App\Models\InitialStudentDocument;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentMultiFormatViewerTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_upload_and_view_pdf_jpg_and_word_documents(): void
    {
        Storage::fake('local');

        $jpgBytes = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=');
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

        $leader = User::factory()->create([
            'role'     => 'mahasiswa',
            'nim'      => '202255001',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2022',
        ]);
        $member = User::factory()->create([
            'role'     => 'mahasiswa',
            'nim'      => '202255002',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2022',
        ]);

        $group = Group::create([
            'name'        => 'Kelompok MultiFormat',
            'leader_id'   => $leader->id,
            'max_members' => 3,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $leader->id, 'status' => 'aktif']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'status' => 'aktif']);

        $this->actingAs($leader)->post(route('documents.upload'), [
            'krs_file'       => UploadedFile::fake()->createWithContent('krs.jpg', $jpgBytes),
            'cv_file'        => UploadedFile::fake()->create('cv.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
            'proposal_file'  => UploadedFile::fake()->create('proposal.pdf', 80, 'application/pdf'),
            'ukt_proof_file' => UploadedFile::fake()->createWithContent('ukt.png', $pngBytes),
        ])->assertRedirect(route('documents.upload'))->assertSessionHasNoErrors();

        $doc = InitialStudentDocument::where('user_id', $leader->id)->firstOrFail();

        // 1. PDF -> HTTP 200 inline
        $pdfResp = $this->actingAs($leader)->get(route('documents.file.download', [$doc, 'proposal_file']));
        $pdfResp->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('Content-Type'));
        $this->assertStringContainsString('inline; filename="Proposal_202255001.pdf"', (string) $pdfResp->headers->get('Content-Disposition'));

        // 2. JPG -> HTTP 200 inline
        $jpgResp = $this->actingAs($leader)->get(route('documents.file.download', [$doc, 'krs_file']));
        $jpgResp->assertStatus(200);
        $this->assertStringContainsString('image/jpeg', (string) $jpgResp->headers->get('Content-Type'));
        $this->assertStringContainsString('inline; filename="KRS_202255001.jpg"', (string) $jpgResp->headers->get('Content-Disposition'));

        // 3. PNG -> HTTP 200 inline
        $pngResp = $this->actingAs($leader)->get(route('documents.file.download', [$doc, 'ukt_proof_file']));
        $pngResp->assertStatus(200);
        $this->assertStringContainsString('image/png', (string) $pngResp->headers->get('Content-Type'));
        $this->assertStringContainsString('inline; filename="Bukti_UKT_202255001.png"', (string) $pngResp->headers->get('Content-Disposition'));

        // 4. DOCX (Word) -> HTTP 200 attachment
        $docxResp = $this->actingAs($leader)->get(route('documents.file.download', [$doc, 'cv_file']));
        $docxResp->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            (string) $docxResp->headers->get('Content-Type')
        );
        $this->assertStringContainsString('attachment; filename="CV_202255001.docx"', (string) $docxResp->headers->get('Content-Disposition'));

        // 5. Anggota aktif satu kelompok juga dapat mengakses file
        $this->actingAs($member)->get(route('documents.file.download', [$doc, 'cv_file']))
            ->assertStatus(200);

        // 6. DOC (legacy Word) -> HTTP 200 attachment
        $this->actingAs($leader)->post(route('documents.upload'), [
            'proposal_file' => UploadedFile::fake()->create('proposal_lama.doc', 40, 'application/msword'),
        ])->assertRedirect(route('documents.upload'));
        $doc->refresh();
        $docResp = $this->actingAs($leader)->get(route('documents.file.download', [$doc, 'proposal_file']));
        $docResp->assertStatus(200);
        $this->assertStringContainsString('application/msword', (string) $docResp->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment; filename="Proposal_202255001.doc"', (string) $docResp->headers->get('Content-Disposition'));
    }

    public function test_multiple_students_uploading_identical_filenames_do_not_collide(): void
    {
        Storage::fake('local');

        $storedCvPaths = [];
        $storedKrsPaths = [];
        $students = [];
        $docs = [];

        for ($i = 1; $i <= 5; $i++) {
            $student = User::factory()->create([
                'role'     => 'mahasiswa',
                'nim'      => '20228800' . $i,
                'prodi'    => 'D4 Teknik Informatika',
                'angkatan' => '2022',
            ]);
            $students[$i] = $student;

            $cvFile = UploadedFile::fake()->createWithContent('CV.pdf', "%PDF-1.4\n%CV_MAHASISWA_{$i}\n%%EOF");
            $krsFile = UploadedFile::fake()->create('KRS.docx', 30 + $i, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

            $this->actingAs($student)->post(route('documents.upload'), [
                'cv_file'  => $cvFile,
                'krs_file' => $krsFile,
            ])->assertRedirect(route('documents.upload'))->assertSessionHasNoErrors();

            $doc = InitialStudentDocument::where('user_id', $student->id)->firstOrFail();
            $docs[$i] = $doc;

            $this->assertStringStartsWith("documents/{$student->id}/", $doc->cv_file);
            $this->assertStringStartsWith("documents/{$student->id}/", $doc->krs_file);
            Storage::disk('local')->assertExists($doc->cv_file);
            Storage::disk('local')->assertExists($doc->krs_file);

            $storedCvPaths[] = $doc->cv_file;
            $storedKrsPaths[] = $doc->krs_file;
        }

        $this->assertCount(5, array_unique($storedCvPaths));
        $this->assertCount(5, array_unique($storedKrsPaths));

        foreach ($students as $i => $student) {
            $doc = $docs[$i];

            $cvResp = $this->actingAs($student)->get(route('documents.file.download', [$doc, 'cv_file']));
            $cvResp->assertStatus(200);
            $cvResp->assertStreamed();
            $this->assertStringContainsString('inline; filename="CV_20228800' . $i . '.pdf"', (string) $cvResp->headers->get('Content-Disposition'));
            $this->assertStringContainsString("CV_MAHASISWA_{$i}", $cvResp->streamedContent());

            $krsResp = $this->actingAs($student)->get(route('documents.file.download', [$doc, 'krs_file']));
            $krsResp->assertStatus(200);
            $krsResp->assertStreamed();
            $this->assertStringContainsString('attachment; filename="KRS_20228800' . $i . '.docx"', (string) $krsResp->headers->get('Content-Disposition'));
        }
    }

    public function test_outsider_student_cannot_access_other_student_documents(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create(['role' => 'mahasiswa', 'nim' => '202266001']);
        $outsider = User::factory()->create(['role' => 'mahasiswa', 'nim' => '202266002']);
        $otherGroupLeader = User::factory()->create(['role' => 'mahasiswa', 'nim' => '202266003']);

        $groupA = Group::create(['name' => 'Tim A', 'leader_id' => $owner->id, 'max_members' => 3, 'is_active' => true]);
        GroupMember::create(['group_id' => $groupA->id, 'user_id' => $owner->id, 'status' => 'aktif']);

        $groupB = Group::create(['name' => 'Tim B', 'leader_id' => $otherGroupLeader->id, 'max_members' => 3, 'is_active' => true]);
        GroupMember::create(['group_id' => $groupB->id, 'user_id' => $otherGroupLeader->id, 'status' => 'aktif']);

        Storage::disk('local')->put("documents/{$owner->id}/krs.pdf", '%PDF-1.4 dummy');
        Storage::disk('local')->put("documents/{$owner->id}/cv.pdf", '%PDF-1.4 dummy');
        Storage::disk('local')->put("documents/{$owner->id}/proposal.pdf", '%PDF-1.4 dummy');
        Storage::disk('local')->put("documents/{$owner->id}/ukt.pdf", '%PDF-1.4 dummy');

        $doc = InitialStudentDocument::create([
            'user_id'        => $owner->id,
            'krs_file'       => "documents/{$owner->id}/krs.pdf",
            'cv_file'        => "documents/{$owner->id}/cv.pdf",
            'proposal_file'  => "documents/{$owner->id}/proposal.pdf",
            'ukt_proof_file' => "documents/{$owner->id}/ukt.pdf",
            'status'         => InitialStudentDocument::STATUS_SUBMITTED,
        ]);

        foreach (['krs_file', 'cv_file', 'proposal_file', 'ukt_proof_file'] as $field) {
            $this->actingAs($outsider)->get(route('documents.file.download', [$doc, $field]))->assertStatus(403);
            $this->actingAs($otherGroupLeader)->get(route('documents.file.download', [$doc, $field]))->assertStatus(403);
        }

        // Staf kampus berwenang tetap dapat membuka berkas
        $koordinator = User::factory()->create(['role' => 'koordinator']);
        $this->actingAs($koordinator)->get(route('documents.file.download', [$doc, 'krs_file']))->assertStatus(200);
    }

    public function test_database_seeder_creates_real_physical_demo_files_and_download_returns_200(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $this->seed(DatabaseSeeder::class);

        Storage::disk('local')->assertExists('documents/demo/cv_habib.pdf');
        Storage::disk('local')->assertExists('documents/demo/proposal_mascitra.pdf');
        Storage::disk('local')->assertExists('documents/demo/krs_pnl.pdf');
        Storage::disk('local')->assertExists('documents/demo/ukt_demo.pdf');

        $alphaLeader = User::where('username', 'mhs_alpha1')->firstOrFail();
        $this->assertEquals('Muhammad Habib Hanafi', $alphaLeader->name);
        $this->assertEquals('2024573010093', $alphaLeader->nim);
        $doc = InitialStudentDocument::where('user_id', $alphaLeader->id)->firstOrFail();

        $this->assertEquals('documents/demo/cv_habib.pdf', $doc->cv_file);
        $this->assertEquals('documents/demo/proposal_mascitra.pdf', $doc->proposal_file);
        $this->assertEquals('documents/demo/krs_pnl.pdf', $doc->krs_file);
        $this->assertEquals('documents/demo/ukt_demo.pdf', $doc->ukt_proof_file);
        $this->assertEquals(InitialStudentDocument::STATUS_APPROVED_CDC, $doc->status);
        $this->assertNotNull($doc->introduction_letter_path);
        Storage::disk('local')->assertExists($doc->introduction_letter_path);

        foreach (['cv_file', 'proposal_file', 'krs_file', 'ukt_proof_file'] as $field) {
            $resp = $this->actingAs($alphaLeader)->get(route('documents.file.download', [$doc, $field]));
            $resp->assertStatus(200);
            $resp->assertStreamed();
            $this->assertStringContainsString('application/pdf', (string) $resp->headers->get('Content-Type'));
            $this->assertStringContainsString('inline;', (string) $resp->headers->get('Content-Disposition'));
            $this->assertSame('nosniff', $resp->headers->get('X-Content-Type-Options'));
            $this->assertStringContainsString('private', (string) $resp->headers->get('Cache-Control'));
            $this->assertStringStartsWith('%PDF-', $resp->streamedContent());
        }

        // Surat Pengantar CDC hasil seeder juga dapat langsung diunduh secara streaming
        $letterResp = $this->actingAs($alphaLeader)->get(route('documents.letter.download', $doc));
        $letterResp->assertStatus(200);
        $letterResp->assertStreamed();
        $this->assertStringContainsString('application/pdf', (string) $letterResp->headers->get('Content-Type'));
        $this->assertStringContainsString('inline;', (string) $letterResp->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $letterResp->streamedContent());
    }

    public function test_file_response_service_blocks_path_traversal_and_streams_loa_and_report_docx(): void
    {
        Storage::fake('local');

        // 1. Path traversal wajib ditolak (return null)
        $this->assertNull(\App\Services\FileResponseService::streamFile('../.env', 'secret'));
        $this->assertNull(\App\Services\FileResponseService::streamFile("documents/1/../../config/app.php", 'config'));
        $this->assertNull(\App\Services\FileResponseService::streamFile('tidak/ada/file.pdf', 'missing'));

        // 2. Uji upload & stream DOCX pada LOA & Laporan Akhir
        $leader = User::factory()->create(['role' => 'mahasiswa', 'nim' => '202277001']);
        $company = \App\Models\Company::factory()->create(['is_active' => true, 'is_approved' => true]);
        $group = Group::create([
            'name'        => 'Tim Streaming DOCX',
            'leader_id'   => $leader->id,
            'max_members' => 3,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $leader->id, 'status' => 'aktif']);
        $app = \App\Models\InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'status'     => 'diterima',
        ]);

        // Upload LOA format DOCX -> stream sebagai attachment .docx
        $loaDocx = UploadedFile::fake()->create('loa_resmi.docx', 40, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $this->actingAs($leader)->post(route('applications.loa.upload', $app), [
            'decision' => 'diterima',
            'loa_file' => $loaDocx,
        ])->assertRedirect(route('dashboard'));

        $loaResp = $this->actingAs($leader)->get(route('applications.loa.download', $app));
        $loaResp->assertStatus(200);
        $loaResp->assertStreamed();
        $this->assertStringContainsString('attachment; filename="LOA_Kelompok_' . $app->id . '.docx"', (string) $loaResp->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $loaResp->headers->get('X-Content-Type-Options'));

        // Upload Laporan Akhir format DOCX -> stream sebagai attachment .docx
        $reportDocx = UploadedFile::fake()->create('laporan_akhir.docx', 60, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $this->actingAs($leader)->post(route('reports.store'), [
            'title'       => 'Laporan Implementasi Streaming Multi-Format',
            'report_file' => $reportDocx,
        ])->assertRedirect();

        $report = \App\Models\InternshipReport::where('application_id', $app->id)->firstOrFail();
        $reportResp = $this->actingAs($leader)->get(route('reports.download', $report));
        $reportResp->assertStatus(200);
        $reportResp->assertStreamed();
        $this->assertStringContainsString('attachment; filename="Laporan_Akhir_' . $report->id . '.docx"', (string) $reportResp->headers->get('Content-Disposition'));
    }
}
