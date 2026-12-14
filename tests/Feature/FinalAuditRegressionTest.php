<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\DailyLogbook;
use App\Models\ForumPost;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\InitialStudentDocument;
use App\Models\InternshipApplication;
use App\Models\InternshipEvaluation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinalAuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_avatar_and_logbook_photo_render_safe_fallbacks_without_broken_storage_img(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $student = User::factory()->create([
            'role'     => 'mahasiswa',
            'name'     => 'Mahasiswa Avatar Hilang',
            'nim'      => '2024573010101',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2024',
            'avatar'   => 'avatars/999/missing-avatar.jpg',
        ]);
        $mentor = User::factory()->create(['role' => 'mentor_mitra', 'name' => 'Mentor Audit']);
        $dpl    = User::factory()->create(['role' => 'dpl', 'name' => 'DPL Audit']);
        $company = Company::factory()->create(['name' => 'PT Uji Fallback', 'is_active' => true, 'is_approved' => true]);

        $group = Group::create([
            'name'        => 'Kelompok Fallback Gambar',
            'leader_id'   => $student->id,
            'max_members' => 3,
            'is_open'     => true,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);

        $application = InternshipApplication::create([
            'group_id'     => $group->id,
            'company_id'   => $company->id,
            'mentor_id'    => $mentor->id,
            'dpl_id'       => $dpl->id,
            'status'       => 'diterima',
            'applied_at'   => now()->subDays(5),
            'responded_at' => now()->subDays(2),
        ]);

        DailyLogbook::create([
            'application_id'       => $application->id,
            'user_id'              => $student->id,
            'date'                 => now()->toDateString(),
            'attendance_status'    => 'hadir',
            'activity_description' => 'Menguji fallback gambar bukti logbook yang hilang di disk.',
            'photo_proof'          => 'logbooks/999/missing-proof.jpg',
            'is_acknowledged'      => false,
        ]);

        ForumPost::create([
            'user_id' => $student->id,
            'type'    => 'cari_kelompok',
            'title'   => 'Mencari Tim Magang Backend',
            'body'    => 'Mencari kelompok magang di bidang backend engineering.',
            'field'   => 'Backend',
        ]);

        // Saat file tidak ada di disk public, tidak boleh memunculkan img src menuju path yang 404
        $this->actingAs($student)->get(route('profile.show'))
            ->assertStatus(200)
            ->assertDontSee('avatars/999/missing-avatar.jpg');

        $this->actingAs($student)->get(route('groups.index'))
            ->assertStatus(200)
            ->assertDontSee('avatars/999/missing-avatar.jpg');

        $this->actingAs($student)->get(route('groups.show', $group))
            ->assertStatus(200)
            ->assertDontSee('avatars/999/missing-avatar.jpg');

        $this->actingAs($student)->get(route('forum.index'))
            ->assertStatus(200)
            ->assertDontSee('avatars/999/missing-avatar.jpg');

        $this->actingAs($student)->get(route('logbook.index'))
            ->assertStatus(200)
            ->assertDontSee('logbooks/999/missing-proof.jpg')
            ->assertSee('Foto tidak tersedia');

        $this->actingAs($mentor)->get(route('mentor.logbooks'))
            ->assertStatus(200)
            ->assertDontSee('logbooks/999/missing-proof.jpg')
            ->assertSee('Foto bukti tidak tersedia di penyimpanan');

        $this->actingAs($dpl)->get(route('dpl.evaluate', [$application, $student]))
            ->assertStatus(200)
            ->assertDontSee('logbooks/999/missing-proof.jpg')
            ->assertSee('Foto tidak tersedia');

        // Saat file benar-benar ada di disk public, img harus dirender
        Storage::disk('public')->put('avatars/999/missing-avatar.jpg', 'img-bytes');
        Storage::disk('public')->put('logbooks/999/missing-proof.jpg', 'img-bytes');

        $this->actingAs($student)->get(route('profile.show'))
            ->assertStatus(200)
            ->assertSee('avatars/999/missing-avatar.jpg');

        $this->actingAs($student)->get(route('logbook.index'))
            ->assertStatus(200)
            ->assertSee('logbooks/999/missing-proof.jpg');
    }

    public function test_dpl_plotting_renders_student_names_and_streams_private_dpl_letter_safely(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $koordinator = User::factory()->create(['role' => 'koordinator', 'name' => 'Koordinator Prodi']);
        $dpl         = User::factory()->create(['role' => 'dpl', 'name' => 'Dosen Pembimbing Utama', 'nip' => '198001012010121001']);
        $dplOther    = User::factory()->create(['role' => 'dpl', 'name' => 'Dosen Pembimbing Lain']);
        $leader      = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Ketua Kelompok DPL', 'nim' => '202400101', 'prodi' => 'D4 Teknik Informatika']);
        $member      = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Anggota Tim DPL', 'nim' => '202400102', 'prodi' => 'D4 Teknik Informatika']);
        $outsider    = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Lain']);
        $company     = Company::factory()->create(['name' => 'PT Mitra Plotting DPL', 'is_active' => true, 'is_approved' => true]);

        $group = Group::create([
            'name'        => 'Kelompok Plotting DPL',
            'leader_id'   => $leader->id,
            'max_members' => 3,
            'is_open'     => false,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $leader->id, 'status' => 'aktif']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'status' => 'aktif']);

        $application = InternshipApplication::create([
            'group_id'     => $group->id,
            'company_id'   => $company->id,
            'status'       => 'diterima',
            'applied_at'   => now()->subDays(3),
            'responded_at' => now()->subDay(),
        ]);

        // Unassigned list menampilkan nama asli mahasiswa dari activeUsers (bukan GroupMember kosong)
        $this->actingAs($koordinator)->get(route('admin.plotting-dpl.index'))
            ->assertStatus(200)
            ->assertSee('Ketua Kelompok DPL')
            ->assertSee('Anggota Tim DPL');

        // Assign DPL menyimpan surat tugas pada disk privat ('local'), bukan 'public'
        $this->actingAs($koordinator)->post(route('admin.plotting-dpl.assign', $application), [
            'dpl_id' => $dpl->id,
        ])->assertRedirect();

        $application->refresh();
        $this->assertSame($dpl->id, $application->dpl_id);
        $this->assertTrue(preg_match('/\[DPL_LETTER\]:(.+)/', (string) $application->notes, $matches) === 1);
        $letterPath = trim($matches[1]);

        Storage::disk('local')->assertExists($letterPath);
        Storage::disk('public')->assertMissing($letterPath);

        // Assigned list juga menampilkan nama asli mahasiswa
        $this->actingAs($koordinator)->get(route('admin.plotting-dpl.index'))
            ->assertStatus(200)
            ->assertSee('Ketua Kelompok DPL')
            ->assertSee('Anggota Tim DPL');

        // Template PDF Surat Tugas DPL memuat data mahasiswa lengkap
        $html = view('pdf.surat_tugas_dpl', [
            'application'    => $application->load(['group.activeUsers', 'company']),
            'dpl'            => $dpl,
            'company'        => $company,
            'group'          => $group->load(['activeUsers', 'activeMembers.user']),
            'verifyCode'     => 'DPLTEST0001',
            'verifyUrl'      => url('/verify-letter/DPLTEST0001'),
            'qrCode'         => '',
            'issuedAt'       => now()->translatedFormat('d F Y'),
            'issuedBy'       => $koordinator->name,
            'kota'           => 'Lhokseumawe',
            'nipCoordinator' => '197801012005011001',
        ])->render();
        $this->assertStringContainsString('Ketua Kelompok DPL', $html);
        $this->assertStringContainsString('202400101', $html);
        $this->assertStringContainsString('Anggota Tim DPL', $html);
        $this->assertStringContainsString('202400102', $html);

        // Streaming PDF terotorisasi via FileResponseService
        $dplDownload = $this->actingAs($dpl)->get(route('dpl.download-letter', $application));
        $dplDownload->assertStatus(200);
        $dplDownload->assertStreamed();
        $this->assertStringStartsWith('%PDF-', $dplDownload->streamedContent());

        $koorDownload = $this->actingAs($koordinator)->get(route('admin.plotting-dpl.download-letter', $application));
        $koorDownload->assertStatus(200);
        $koorDownload->assertStreamed();
        $this->assertStringStartsWith('%PDF-', $koorDownload->streamedContent());

        // DPL lain dan mahasiswa luar ditolak 403
        $this->actingAs($dplOther)->get(route('dpl.download-letter', $application))->assertStatus(403);
        $this->actingAs($outsider)->get(route('dpl.download-letter', $application))->assertStatus(403);

        // Print langsung oleh Koordinator juga menyimpan arsip ke disk local
        $printResp = $this->actingAs($koordinator)->get(route('admin.applications.print.surat-tugas-dpl', $application));
        $printResp->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $printResp->getContent());
    }

    public function test_cdc_and_tu_official_letters_stay_private_on_local_disk_and_stream_cleanly(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $koor    = User::factory()->create(['role' => 'koordinator']);
        $tu      = User::factory()->create(['role' => 'tu']);
        $cdc     = User::factory()->create(['role' => 'cdc']);
        $student = User::factory()->create(['role' => 'mahasiswa', 'nim' => '2024573010999', 'name' => 'Mahasiswa Surat Privat']);
        $company = Company::factory()->create(['name' => 'PT Surat Privat', 'is_active' => true, 'is_approved' => true]);

        $group = Group::create([
            'name'        => 'Kelompok Surat Privat',
            'leader_id'   => $student->id,
            'max_members' => 2,
            'is_open'     => false,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);

        InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'status'     => 'menunggu',
            'applied_at' => now()->subDay(),
        ]);

        $doc = InitialStudentDocument::create([
            'user_id'        => $student->id,
            'krs_file'       => 'documents/demo_krs.pdf',
            'cv_file'        => 'documents/demo_cv.pdf',
            'ukt_proof_file' => 'documents/demo_ukt.pdf',
            'proposal_file'  => 'documents/demo_proposal.pdf',
            'status'         => InitialStudentDocument::STATUS_SUBMITTED,
        ]);

        $this->actingAs($koor)->post(route('admin.documents.verify', $doc))->assertRedirect();
        $this->actingAs($tu)->post(route('tu.documents.issue-cdc-letter', $doc))->assertRedirect();

        $doc->refresh();
        $this->assertNotNull($doc->tu_letter_path);
        Storage::disk('local')->assertExists($doc->tu_letter_path);
        Storage::disk('public')->assertMissing($doc->tu_letter_path);

        $this->actingAs($cdc)->post(route('cdc.issue-letter', $doc))->assertRedirect();

        $doc->refresh();
        $this->assertNotNull($doc->introduction_letter_path);
        Storage::disk('local')->assertExists($doc->introduction_letter_path);
        Storage::disk('public')->assertMissing($doc->introduction_letter_path);

        $this->actingAs($student)->get(route('tu.documents.download-cdc-letter', $doc))->assertStatus(200)->assertStreamed();
        $this->actingAs($student)->get(route('documents.letter.download', $doc))->assertStatus(200)->assertStreamed();
    }

    public function test_kaprodi_academic_pdf_and_student_transcript_render_without_emoji_or_null_crash(): void
    {
        $kaprodi = User::factory()->create(['role' => 'kaprodi', 'name' => 'Kaprodi TI', 'prodi' => 'D4 Teknik Informatika']);
        $dpl     = User::factory()->create(['role' => 'dpl', 'name' => 'DPL Rekap']);
        $mentor  = User::factory()->create(['role' => 'mentor_mitra', 'name' => 'Mentor Rekap']);
        $student = User::factory()->create([
            'role'     => 'mahasiswa',
            'name'     => 'Mahasiswa Rekap Nilai',
            'nim'      => '2024573010777',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2024',
        ]);
        $company = Company::factory()->create(['name' => 'PT Rekap Akademik', 'is_active' => true, 'is_approved' => true]);

        $group = Group::create([
            'name'        => 'Kelompok Rekap',
            'leader_id'   => $student->id,
            'max_members' => 2,
            'is_open'     => false,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);

        $app = InternshipApplication::create([
            'group_id'     => $group->id,
            'company_id'   => $company->id,
            'dpl_id'       => $dpl->id,
            'mentor_id'    => $mentor->id,
            'status'       => 'selesai',
            'applied_at'   => now()->subMonths(2),
            'responded_at' => now()->subMonth(),
        ]);

        $evaluation = InternshipEvaluation::create([
            'application_id'          => $app->id,
            'student_id'              => $student->id,
            'mentor_softskills_score' => 90,
            'mentor_hardskills_score' => 88,
            'mentor_final_score'      => 89.0,
            'mentor_evaluated_at'     => now()->subDays(2),
            'dpl_logbook_score'       => 88,
            'dpl_report_score'        => 90,
            'dpl_defense_score'       => 92,
            'dpl_final_score'         => 90.0,
            'dpl_evaluated_at'        => now()->subDay(),
            'final_combined_score'    => 89.5,
            'grade_letter'            => 'A',
            'mbkm_credits_converted'  => 20,
        ]);

        // Render PDF Kaprodi bebas emoji Dompdf
        $kaprodiHtml = view('pdf.kaprodi_academic_report', [
            'students' => collect([$student->load(['groupMembers.group.applications' => fn ($q) => $q->with('company', 'dpl', 'mentor', 'evaluations')])]),
            'angkatan' => '2024',
            'qrCode'   => '',
            'verifyCode' => 'KAPRODI01',
        ])->render();
        $this->assertStringNotContainsString('🏛️', $kaprodiHtml);
        $this->assertStringContainsString('Mahasiswa Rekap Nilai', $kaprodiHtml);

        $pdfResponse = $this->actingAs($kaprodi)->get(route('kaprodi.export_pdf'));
        $pdfResponse->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        // Transkrip mahasiswa
        $transcriptResponse = $this->actingAs($student)->get(route('student.evaluations.transcript', $evaluation));
        $transcriptResponse->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $transcriptResponse->getContent());

        // Null-safe rendering untuk template PDF saat properti opsional tidak lengkap
        $nullSafeTranscript = view('pdf.student_transcript', [
            'evaluation' => new InternshipEvaluation(['student_id' => $student->id]),
            'verifyCode' => 'NULLSAFE01',
            'qrCode'     => '',
        ])->render();
        $this->assertStringContainsString('NULLSAFE01', $nullSafeTranscript);
    }

    public function test_database_seeder_generates_at_least_ten_physical_tu_and_cdc_pdfs_and_tu_portal_streams_all(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $this->seed(DatabaseSeeder::class);

        // Pastikan status akun demo utama terjaga
        $this->assertEquals(
            InitialStudentDocument::STATUS_APPROVED_CDC,
            User::where('username', 'mhs_alpha1')->firstOrFail()->initialDocument->status
        );
        $this->assertEquals(
            InitialStudentDocument::STATUS_SUBMITTED,
            User::where('username', 'mhs_delta1')->firstOrFail()->initialDocument->status
        );
        $this->assertEquals(
            InitialStudentDocument::STATUS_DRAFT,
            User::where('username', 'mhs_eps1')->firstOrFail()->initialDocument->status
        );

        // Minimal 10 mahasiswa berstatus approved_cdc dan memiliki PDF fisik TU & CDC di disk 'local'
        $approvedDocs = InitialStudentDocument::with('user')
            ->where('status', InitialStudentDocument::STATUS_APPROVED_CDC)
            ->get();

        $this->assertGreaterThanOrEqual(10, $approvedDocs->count());

        foreach ($approvedDocs as $doc) {
            $this->assertNotNull($doc->tu_letter_path);
            $this->assertNotNull($doc->tu_letter_issued_at);
            $this->assertNotNull($doc->introduction_letter_path);
            $this->assertNotNull($doc->cdc_verified_at);

            Storage::disk('local')->assertExists($doc->tu_letter_path);
            Storage::disk('local')->assertExists($doc->introduction_letter_path);
            Storage::disk('public')->assertMissing($doc->tu_letter_path);
            Storage::disk('public')->assertMissing($doc->introduction_letter_path);
        }

        // Dashboard TU & Arsip Dokumen TU menampilkan tombol klik PDF TU & CDC serta streaming 200 OK
        $tuUser = User::where('email', 'tu@simagang.test')->firstOrFail();

        $tuDashboard = $this->actingAs($tuUser)->get(route('tu.dashboard'));
        $tuDashboard->assertStatus(200)
            ->assertSee('Lihat PDF Surat TU')
            ->assertSee('PDF Surat CDC')
            ->assertSee('Aditya Nugraha');

        $this->actingAs($tuUser)->get(route('tu.documents'))
            ->assertStatus(200)
            ->assertSee('Lihat PDF Surat TU')
            ->assertSee('Lihat PDF Surat CDC');

        // Saat difilter approved_cdc, tidak boleh salah tampil "Menunggu Koordinator"
        $this->actingAs($tuUser)->get(route('tu.documents', ['status' => InitialStudentDocument::STATUS_APPROVED_CDC]))
            ->assertStatus(200)
            ->assertSee('Lihat PDF Surat TU')
            ->assertSee('Lihat PDF Surat CDC')
            ->assertDontSee('Menunggu Koordinator');

        // Draft filter menampilkan status akurat "Draft Belum Diajukan"
        $this->actingAs($tuUser)->get(route('tu.documents', ['status' => InitialStudentDocument::STATUS_DRAFT]))
            ->assertStatus(200)
            ->assertSee('Draft Belum Diajukan')
            ->assertDontSee('Menunggu Koordinator');

        // Seluruh dokumen terbit bisa dibuka/stream sebagai PDF valid
        foreach ($approvedDocs as $doc) {
            $tuResp = $this->actingAs($tuUser)->get(route('tu.documents.download-cdc-letter', $doc));
            $tuResp->assertStatus(200)->assertStreamed();
            $this->assertStringStartsWith('%PDF-', $tuResp->streamedContent());

            $cdcResp = $this->actingAs($tuUser)->get(route('documents.letter.download', $doc));
            $cdcResp->assertStatus(200)->assertStreamed();
            $this->assertStringStartsWith('%PDF-', $cdcResp->streamedContent());
        }

        // Idempotency: bila DB sudah terisi namun tu_letter_path null atau file hilang, seeder ulang memperbaiki keduanya
        $sampleDoc = $approvedDocs->first();
        Storage::disk('local')->delete($sampleDoc->tu_letter_path);
        $sampleDoc->update(['tu_letter_path' => null]);

        $this->seed(DatabaseSeeder::class);

        $sampleDoc->refresh();
        $this->assertNotNull($sampleDoc->tu_letter_path);
        Storage::disk('local')->assertExists($sampleDoc->tu_letter_path);
    }

    public function test_database_seeder_populates_complete_end_to_end_demo_workflows_without_duplication(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class); // Uji idempoten 2x

        // 1. CDC ready queue (verified_koordinator + Surat TU sudah terbit) & TU queue tetap terjaga
        $this->assertEquals(
            1,
            InitialStudentDocument::where('status', InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR)
                ->whereNull('tu_letter_issued_at')
                ->count()
        );
        $cdcReady = InitialStudentDocument::where('status', InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR)
            ->whereNotNull('tu_letter_issued_at')
            ->get();
        $this->assertGreaterThanOrEqual(1, $cdcReady->count());

        $cdcUser = User::where('email', 'cdc@simagang.test')->firstOrFail();
        $cdcDash = $this->actingAs($cdcUser)->get(route('cdc.dashboard'));
        $cdcDash->assertStatus(200)
            ->assertSee('Surat TU Terbit')
            ->assertSee('Lulus &amp; Terbitkan Surat', false);

        foreach ($cdcReady as $doc) {
            Storage::disk('local')->assertExists($doc->tu_letter_path);
            $tuResp = $this->actingAs($cdcUser)->get(route('tu.documents.download-cdc-letter', $doc));
            $tuResp->assertStatus(200)->assertStreamed();
            $this->assertStringStartsWith('%PDF-', $tuResp->streamedContent());
        }

        // 2. E-Logbook: tepat 6 entri (2 tervalidasi, 4 menunggu konfirmasi) untuk Tim Beta CloudOps
        $this->assertEquals(6, DailyLogbook::count());
        $this->assertEquals(2, DailyLogbook::where('is_acknowledged', true)->count());
        $this->assertEquals(4, DailyLogbook::where('is_acknowledged', false)->count());

        $mentor1 = User::where('email', 'mentor1@simagang.test')->firstOrFail();
        $this->actingAs($mentor1)->get(route('mentor.logbooks'))->assertStatus(200)->assertSee('Kevin Ramadhani');

        // 3. Laporan Akhir & Jadwal Sidang: 4 status lengkap dengan PDF privat
        $reports = \App\Models\InternshipReport::all();
        $this->assertEquals(4, $reports->count());
        $koor = User::where('email', 'koordinator@simagang.ac.id')->firstOrFail();

        foreach ($reports as $report) {
            Storage::disk('local')->assertExists($report->report_file);
            Storage::disk('public')->assertMissing($report->report_file);
            $dlResp = $this->actingAs($koor)->get(route('reports.download', $report));
            $dlResp->assertStatus(200)->assertStreamed();
            $this->assertStringStartsWith('%PDF-', $dlResp->streamedContent());
        }

        $this->actingAs($koor)->get(route('admin.defenses.index'))
            ->assertStatus(200)
            ->assertSee('DataGov Analytics')
            ->assertSee('FinTech Innovators')
            ->assertSee('Tim Gamma DataSpark');

        // 4. Verifikasi LoA: aplikasi menunggu dengan PDF privat & tombol aktivasi mentor
        $pendingLoas = \App\Models\InternshipApplication::where('status', 'menunggu')
            ->whereNull('mentor_id')
            ->whereNotNull('loa_file')
            ->get();
        $this->assertEquals(1, $pendingLoas->count());

        $loaApp = $pendingLoas->first();
        Storage::disk('local')->assertExists($loaApp->loa_file);
        Storage::disk('public')->assertMissing($loaApp->loa_file);
        $loaDlResp = $this->actingAs($koor)->get(route('applications.loa.download', $loaApp));
        $loaDlResp->assertStatus(200)->assertStreamed();
        $this->assertStringStartsWith('%PDF-', $loaDlResp->streamedContent());

        $this->actingAs($koor)->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertSee('Tim Alpha Innovate')
            ->assertSee('Setujui LoA &amp; Buat Akun Mentor', false);

        // 5. Pengaduan Darurat: minimal 1 open dengan lampiran PDF privat
        $complaints = \App\Models\EmergencyComplaint::all();
        $this->assertEquals(1, $complaints->count());
        $complaint = $complaints->first();
        Storage::disk('local')->assertExists($complaint->attachment_file);
        Storage::disk('public')->assertMissing($complaint->attachment_file);

        $this->actingAs($koor)->get(route('admin.emergencies.index'))
            ->assertStatus(200)
            ->assertSee('Rafi Alfarizi')
            ->assertSee('Lihat Lampiran');

        $attResp = $this->actingAs($koor)->get(route('admin.emergencies.attachment', $complaint));
        $attResp->assertStatus(200)->assertStreamed();
        $this->assertStringStartsWith('%PDF-', $attResp->streamedContent());

        // 6. Surat Tugas DPL fisik tersedia di Plotting DPL & Portal DPL + verifikasi QR
        $dpl1 = User::where('email', 'dpl1@simagang.test')->firstOrFail();
        $betaApp = \App\Models\InternshipApplication::whereHas('group', fn ($q) => $q->where('name', 'Tim Beta CloudOps'))
            ->firstOrFail();
        $this->assertTrue((bool) preg_match('/\[DPL_LETTER\]:(.+)/', (string) $betaApp->notes, $dplMatch));
        $dplPath = trim($dplMatch[1]);
        Storage::disk('local')->assertExists($dplPath);
        Storage::disk('public')->assertMissing($dplPath);

        $this->actingAs($koor)->get(route('admin.plotting-dpl.index'))
            ->assertStatus(200)
            ->assertSee('Unduh Surat Tugas');
        $koorDplPdf = $this->actingAs($koor)->get(route('admin.plotting-dpl.download-letter', $betaApp));
        $koorDplPdf->assertStatus(200)->assertStreamed();
        $this->assertStringStartsWith('%PDF-', $koorDplPdf->streamedContent());

        $this->actingAs($dpl1)->get(route('dpl.dashboard'))
            ->assertStatus(200)
            ->assertSee('Kehadiran Harian')
            ->assertDontSee('Unduh Surat Tugas');
        $dplPdf = $this->actingAs($dpl1)->get(route('dpl.download-letter', $betaApp));
        $dplPdf->assertStatus(200)->assertStreamed();
        $this->assertStringStartsWith('%PDF-', $dplPdf->streamedContent());

        $this->get(route('letters.verify', "ST-DPL-APP-{$betaApp->id}"))
            ->assertStatus(200);
    }
}
