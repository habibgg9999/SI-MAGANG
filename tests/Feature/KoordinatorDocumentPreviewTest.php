<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\InitialStudentDocument;
use App\Models\InternshipApplication;
use App\Models\InternshipReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KoordinatorDocumentPreviewTest extends TestCase
{
    use RefreshDatabase;

    private function makeStaff(string $role): User
    {
        $user = User::factory()->create([
            'username'  => $role . '_' . uniqid(),
            'prodi'     => 'Teknik Informatika',
            'is_active' => true,
        ]);
        $user->setRawRole($role);
        $user->save();

        return $user;
    }

    private function makeMahasiswa(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role'      => 'mahasiswa',
            'prodi'     => 'Teknik Informatika',
            'angkatan'  => '2023',
            'semester'  => 6,
            'is_active' => true,
        ], $overrides));
    }

    public function test_koordinator_sees_clickable_links_on_group_show_and_streams_all_dummy_pdfs(): void
    {
        Storage::fake('local');

        $koordinator = $this->makeStaff('koordinator');
        $leader = $this->makeMahasiswa(['name' => 'Ahmad Fauzi', 'nim' => '21081010002']);
        $member = $this->makeMahasiswa(['name' => 'Putri Oktaviani Dewi', 'nim' => '2022803001']);
        $company = Company::factory()->create(['is_active' => true, 'is_approved' => true]);

        $group = Group::create([
            'name'        => 'Tim Cakra Mobile',
            'leader_id'   => $leader->id,
            'max_members' => 5,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $leader->id, 'status' => 'aktif']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'status' => 'aktif']);

        // Simulasikan kondisi tidak sinkron seperti /groups/7 sebelum perbaikan:
        // Status aplikasi sudah 'diterima', tetapi surat TU/CDC & LoA masih NULL.
        $leaderDoc = InitialStudentDocument::create([
            'user_id' => $leader->id,
            'status'  => InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR,
        ]);

        $app = InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'status'     => 'diterima',
            'applied_at' => now()->subDays(10),
        ]);

        $report = InternshipReport::create([
            'application_id' => $app->id,
            'user_id'        => $leader->id,
            'title'          => 'Implementasi Aplikasi Mobile SI-MAGANG',
            'report_file'    => 'reports/missing_broken.pdf',
            'defense_status' => 'belum_daftar',
        ]);

        $this->artisan('simagang:fill-dummy-documents')->assertExitCode(0);

        $leaderDoc->refresh();
        $app->refresh();
        $report->refresh();
        $memberDoc = InitialStudentDocument::where('user_id', $member->id)->firstOrFail();

        // Pastikan status dokumen dan berkas tersinkron otomatis
        $this->assertSame(InitialStudentDocument::STATUS_APPROVED_CDC, $leaderDoc->status);
        $this->assertNotNull($leaderDoc->tu_letter_path);
        $this->assertNotNull($leaderDoc->introduction_letter_path);
        $this->assertNotNull($app->loa_file);
        $this->assertNotNull($report->report_file);

        // Koordinator melihat seluruh tautan klikabel di /groups/{group}
        $expectedUrls = [
            route('documents.file.download', [$leaderDoc, 'proposal_file']),
            route('documents.file.download', [$leaderDoc, 'cv_file']),
            route('documents.file.download', [$leaderDoc, 'krs_file']),
            route('documents.file.download', [$leaderDoc, 'ukt_proof_file']),
            route('tu.documents.download-cdc-letter', $leaderDoc),
            route('documents.letter.download', $leaderDoc),
            route('applications.loa.download', $app),
            route('reports.download', $report),
            route('documents.file.download', [$memberDoc, 'cv_file']),
            route('documents.file.download', [$memberDoc, 'krs_file']),
            route('documents.file.download', [$memberDoc, 'ukt_proof_file']),
        ];

        $page = $this->actingAs($koordinator)->get(route('groups.show', $group));
        $page->assertOk();

        foreach ($expectedUrls as $url) {
            $page->assertSee($url, false);
        }

        // Setiap tautan mengembalikan HTTP 200 dengan Content-Type PDF inline dan isi PDF valid
        foreach ($expectedUrls as $url) {
            $resp = $this->actingAs($koordinator)->get($url);
            $resp->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $resp->headers->get('Content-Type'));
            $this->assertStringContainsString('inline;', (string) $resp->headers->get('Content-Disposition'));

            $content = $resp->streamedContent();
            $this->assertNotEmpty($content);
            $this->assertStringStartsWith('%PDF', $content);
        }
    }

    public function test_koordinator_sees_clickable_links_on_tu_student_detail_and_streams_files(): void
    {
        Storage::fake('local');

        $koordinator = $this->makeStaff('koordinator');
        $student = $this->makeMahasiswa(['nim' => '202355001']);
        $company = Company::factory()->create(['is_active' => true, 'is_approved' => true]);

        $group = Group::create([
            'name'        => 'Tim TU Detail',
            'leader_id'   => $student->id,
            'max_members' => 2,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);

        $doc = InitialStudentDocument::create([
            'user_id' => $student->id,
            'status'  => InitialStudentDocument::STATUS_DRAFT,
        ]);

        $app = InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'status'     => 'diterima',
        ]);

        $this->artisan('simagang:fill-dummy-documents')->assertExitCode(0);
        $doc->refresh();
        $app->refresh();

        $urls = [
            route('documents.file.download', [$doc, 'krs_file']),
            route('documents.file.download', [$doc, 'cv_file']),
            route('documents.file.download', [$doc, 'proposal_file']),
            route('documents.file.download', [$doc, 'ukt_proof_file']),
            route('tu.documents.download-cdc-letter', $doc),
            route('documents.letter.download', $doc),
            route('applications.loa.download', $app),
        ];

        $page = $this->actingAs($koordinator)->get(route('tu.students.show', $student));
        $page->assertOk();

        foreach ($urls as $url) {
            $page->assertSee($url, false);
            $resp = $this->actingAs($koordinator)->get($url);
            $resp->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $resp->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF', $resp->streamedContent());
        }
    }

    public function test_fill_dummy_documents_preserves_valid_user_files_and_cleans_zero_byte_orphans(): void
    {
        Storage::fake('local');

        $student = $this->makeMahasiswa();
        $customPath = 'documents/custom/real_user_proposal.pdf';
        Storage::disk('local')->put($customPath, "%PDF-1.4\n%Valid User File\n%%EOF");
        Storage::disk('local')->put('reports/1/orphan_zero.pdf', '');

        $doc = InitialStudentDocument::create([
            'user_id'       => $student->id,
            'proposal_file' => $customPath,
            'status'        => InitialStudentDocument::STATUS_DRAFT,
        ]);

        $this->artisan('simagang:fill-dummy-documents')->assertExitCode(0);

        $doc->refresh();
        // File asli yang valid TIDAK ditimpa
        $this->assertSame($customPath, $doc->proposal_file);
        // Kolom yang kosong diisi file dummy valid
        $this->assertSame('documents/dummy/krs_dummy.pdf', $doc->krs_file);
        $this->assertSame('documents/dummy/cv_dummy.pdf', $doc->cv_file);
        $this->assertSame('documents/dummy/ukt_dummy.pdf', $doc->ukt_proof_file);
        // File yatim 0-byte terhapus
        $this->assertFalse(Storage::disk('local')->exists('reports/1/orphan_zero.pdf'));
    }

    public function test_guest_and_outsider_student_cannot_see_or_access_private_group_documents(): void
    {
        Storage::fake('local');

        $leader = $this->makeMahasiswa(['nim' => '202377001']);
        $outsider = $this->makeMahasiswa(['nim' => '202377002']);
        $company = Company::factory()->create(['is_active' => true, 'is_approved' => true]);

        $group = Group::create([
            'name'        => 'Tim Privasi Dokumen',
            'leader_id'   => $leader->id,
            'max_members' => 3,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $leader->id, 'status' => 'aktif']);

        $doc = InitialStudentDocument::create([
            'user_id' => $leader->id,
            'status'  => InitialStudentDocument::STATUS_APPROVED_CDC,
        ]);

        $app = InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'status'     => 'diterima',
        ]);

        $this->artisan('simagang:fill-dummy-documents')->assertExitCode(0);

        $proposalUrl = route('documents.file.download', [$doc, 'proposal_file']);
        $loaUrl = route('applications.loa.download', $app);

        // Tamu tidak melihat tautan dokumen dan diarahkan ke login
        $this->get(route('groups.show', $group))
            ->assertOk()
            ->assertDontSee($proposalUrl, false)
            ->assertDontSee($loaUrl, false);
        $this->get($proposalUrl)->assertRedirect(route('login'));

        // Mahasiswa non-anggota tidak melihat tautan dokumen dan mendapat 403 saat akses langsung
        $this->actingAs($outsider)
            ->get(route('groups.show', $group))
            ->assertOk()
            ->assertDontSee($proposalUrl, false)
            ->assertDontSee($loaUrl, false);
        $this->actingAs($outsider)->get($proposalUrl)->assertForbidden();
        $this->actingAs($outsider)->get($loaUrl)->assertForbidden();
    }
}
