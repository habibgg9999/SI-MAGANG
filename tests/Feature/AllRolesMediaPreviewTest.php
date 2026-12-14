<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyRequest;
use App\Models\DailyLogbook;
use App\Models\DocumentVerification;
use App\Models\DplConsultation;
use App\Models\EmergencyComplaint;
use App\Models\ForumPost;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\InitialStudentDocument;
use App\Models\InternshipApplication;
use App\Models\InternshipEvaluation;
use App\Models\InternshipReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AllRolesMediaPreviewTest extends TestCase
{
    use RefreshDatabase;

    private function makeStaff(string $role, array $overrides = []): User
    {
        $user = User::factory()->create(array_merge([
            'username'  => $role . '_' . uniqid(),
            'prodi'     => 'Teknik Informatika',
            'is_active' => true,
        ], $overrides));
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

    public function test_fill_dummy_media_generates_valid_images_is_idempotent_and_preserves_existing_avatars(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $koordinator = $this->makeStaff('koordinator');
        $tu          = $this->makeStaff('tu');
        $cdc         = $this->makeStaff('cdc');
        $dpl         = $this->makeStaff('dpl', ['username' => 'dpl1']);
        $kaprodi     = $this->makeStaff('kaprodi');
        $company     = Company::factory()->create(['is_active' => true, 'is_approved' => true]);
        $mentor      = $this->makeStaff('mentor_mitra', ['company_id' => $company->id]);

        // Simpan avatar kustom milik mahasiswa yang valid (> 0 bytes) untuk memastikan tidak ditimpa
        Storage::disk('public')->put('avatars/custom_user.png', "\x89PNG\r\n\x1a\nCUSTOM_AVATAR_BYTES");
        $leader = $this->makeMahasiswa([
            'username' => 'mhs_alpha1',
            'name'     => 'Muhammad Habib Hanafi',
            'avatar'   => 'avatars/custom_user.png',
        ]);
        $member = $this->makeMahasiswa([
            'name'   => 'Annisa Fitri Rahayu',
            'avatar' => null,
        ]);

        $group = Group::create([
            'name'        => 'Tim Nusantara Tech',
            'leader_id'   => $leader->id,
            'max_members' => 5,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $leader->id, 'status' => 'aktif']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'status' => 'aktif']);

        InitialStudentDocument::create([
            'user_id' => $leader->id,
            'status'  => InitialStudentDocument::STATUS_APPROVED_CDC,
        ]);

        $app = InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'mentor_id'  => $mentor->id,
            'dpl_id'     => null,
            'status'     => 'diterima',
            'applied_at' => now()->subDays(12),
        ]);

        $companyReq = CompanyRequest::create([
            'requested_by'      => $leader->id,
            'name'              => 'PT Contoh Mitra Baru',
            'type'              => 'swasta',
            'field'             => 'Software Engineering',
            'city'              => 'Lhokseumawe',
            'status'            => 'pending',
            'offer_letter_file' => null,
        ]);

        // Run #1
        $this->artisan('simagang:fill-dummy-media')->assertExitCode(0);

        $leader->refresh();
        $member->refresh();
        $koordinator->refresh();
        $tu->refresh();
        $cdc->refresh();
        $dpl->refresh();
        $mentor->refresh();
        $kaprodi->refresh();
        $app->refresh();
        $companyReq->refresh();

        // Avatar asli pengguna tidak boleh tertimpa
        $this->assertSame('avatars/custom_user.png', $leader->avatar);

        // Semua 7 role mendapat avatar valid (PNG non-kosong)
        foreach ([$member, $koordinator, $tu, $cdc, $dpl, $mentor, $kaprodi] as $u) {
            $this->assertNotNull($u->avatar);
            Storage::disk('public')->assertExists($u->avatar);
            $bytes = Storage::disk('public')->get($u->avatar);
            $this->assertGreaterThan(0, strlen($bytes));
            $this->assertStringStartsWith("\x89PNG", $bytes);
        }

        // Foto logbook JPG valid (> 0 bytes & magic header JPEG)
        foreach (['logbooks/dummy/coding_session.jpg', 'logbooks/dummy/standup_meeting.jpg', 'logbooks/dummy/ui_testing.jpg'] as $photoPath) {
            Storage::disk('public')->assertExists($photoPath);
            $bytes = Storage::disk('public')->get($photoPath);
            $this->assertGreaterThan(0, strlen($bytes));
            $this->assertStringStartsWith("\xFF\xD8\xFF", $bytes);
        }

        // Lampiran darurat privat valid JPEG
        Storage::disk('local')->assertExists('emergencies/dummy/bukti_pengaduan_dummy.jpg');
        $emBytes = Storage::disk('local')->get('emergencies/dummy/bukti_pengaduan_dummy.jpg');
        $this->assertStringStartsWith("\xFF\xD8\xFF", $emBytes);

        // PDF tambahan valid
        foreach (['dpl-letters/dummy/surat_tugas_dpl_dummy.pdf', 'company-requests/dummy/surat_penawaran_dummy.pdf', 'reports/dummy/laporan_akhir_dummy.pdf'] as $pdfPath) {
            Storage::disk('local')->assertExists($pdfPath);
            $this->assertStringStartsWith('%PDF', Storage::disk('local')->get($pdfPath));
        }

        // Sinkronisasi DPL, Surat Tugas, Logbook, Report, Evaluation, Emergency, CompanyRequest
        $this->assertSame($dpl->id, $app->dpl_id);
        $this->assertStringContainsString('[DPL_LETTER]:', (string) $app->notes);
        $this->assertTrue(DocumentVerification::where('document_type', 'surat_tugas_dpl')->where('user_id', $dpl->id)->exists());
        $this->assertGreaterThan(0, DailyLogbook::count());
        $this->assertSame(8, DplConsultation::count());
        $this->assertSame(2, InternshipReport::count());
        $this->assertTrue(InternshipReport::where('application_id', $app->id)->where('user_id', $leader->id)->exists());
        $this->assertTrue(InternshipReport::where('application_id', $app->id)->where('user_id', $member->id)->exists());
        $this->assertSame(1, InternshipEvaluation::count());
        $this->assertSame(1, EmergencyComplaint::count());
        $this->assertNotNull($companyReq->offer_letter_file);

        $logbookCountAfterFirst = DailyLogbook::count();
        $verifCountAfterFirst = DocumentVerification::count();

        // Run #2 — harus idempoten (tidak menambah duplikasi)
        $this->artisan('simagang:fill-dummy-media')->assertExitCode(0);

        $this->assertSame($logbookCountAfterFirst, DailyLogbook::count());
        $this->assertSame(8, DplConsultation::count());
        $this->assertSame(2, InternshipReport::count());
        $this->assertSame(1, InternshipEvaluation::count());
        $this->assertSame(1, EmergencyComplaint::count());
        $this->assertSame($verifCountAfterFirst, DocumentVerification::count());
    }

    public function test_all_seven_roles_display_clickable_media_lightbox_and_enforce_privacy(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $koordinator = $this->makeStaff('koordinator');
        $tu          = $this->makeStaff('tu');
        $cdc         = $this->makeStaff('cdc');
        $dpl         = $this->makeStaff('dpl', ['username' => 'dpl1']);
        $kaprodi     = $this->makeStaff('kaprodi');
        $company     = Company::factory()->create(['is_active' => true, 'is_approved' => true]);
        $mentor      = $this->makeStaff('mentor_mitra', ['company_id' => $company->id]);

        $leader   = $this->makeMahasiswa(['username' => 'mhs_alpha1', 'name' => 'Muhammad Habib Hanafi']);
        $member   = $this->makeMahasiswa(['name' => 'Annisa Fitri Rahayu']);
        $outsider = $this->makeMahasiswa(['name' => 'Mahasiswa Non Anggota']);

        $group = Group::create([
            'name'        => 'Tim Nusantara Tech',
            'leader_id'   => $leader->id,
            'max_members' => 5,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $leader->id, 'status' => 'aktif']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'status' => 'aktif']);

        InitialStudentDocument::create([
            'user_id' => $leader->id,
            'status'  => InitialStudentDocument::STATUS_APPROVED_CDC,
        ]);

        $app = InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'mentor_id'  => $mentor->id,
            'dpl_id'     => $dpl->id,
            'status'     => 'diterima',
            'applied_at' => now()->subDays(12),
        ]);

        ForumPost::create([
            'user_id'  => $leader->id,
            'group_id' => $group->id,
            'type'     => 'cari_anggota',
            'title'    => 'Cari 1 Anggota Frontend',
            'body'     => 'Butuh rekan tim untuk proyek magang industri semester ini.',
            'skills'   => 'Tailwind, Laravel',
        ]);

        $companyReq = CompanyRequest::create([
            'requested_by'      => $leader->id,
            'name'              => 'PT Contoh Mitra Baru',
            'type'              => 'swasta',
            'field'             => 'Software Engineering',
            'city'              => 'Lhokseumawe',
            'status'            => 'pending',
            'offer_letter_file' => null,
        ]);

        $this->artisan('simagang:fill-dummy-media')->assertExitCode(0);

        foreach ([$koordinator, $tu, $cdc, $dpl, $kaprodi, $mentor, $leader, $member, $outsider] as $u) {
            $u->refresh();
        }

        $complaint    = EmergencyComplaint::firstOrFail();
        $report       = InternshipReport::where('user_id', $leader->id)->firstOrFail();
        $memberReport = InternshipReport::where('user_id', $member->id)->firstOrFail();
        $eval         = InternshipEvaluation::where('student_id', $leader->id)->firstOrFail();

        // 1. ROLE MAHASISWA: Profil, Logbook, Forum, Kelompok, Usulan Instansi, Laporan, Nilai
        $this->actingAs($leader)->get(route('profile.show'))
            ->assertOk()
            ->assertSee('id="global-image-lightbox"', false)
            ->assertSee('data-lightbox-src=', false);

        $this->actingAs($leader)->get(route('logbook.index'))
            ->assertOk()
            ->assertSee('data-lightbox-src=', false)
            ->assertSee('storage/logbooks/dummy/', false);

        $this->actingAs($leader)->get(route('forum.index'))
            ->assertOk()
            ->assertSee('data-lightbox-src=', false);

        $this->actingAs($leader)->get(route('groups.show', $group))
            ->assertOk()
            ->assertSee('data-lightbox-src=', false);

        $this->actingAs($leader)->get(route('company-requests.index'))
            ->assertOk()
            ->assertSee('target="_blank"', false)
            ->assertSee(route('company-requests.offer-letter', $companyReq), false);

        $offerResp = $this->actingAs($leader)->get(route('company-requests.offer-letter', $companyReq));
        $offerResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $offerResp->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $offerResp->streamedContent());

        $this->actingAs($leader)->get(route('reports.index'))
            ->assertOk()
            ->assertSee($report->title)
            ->assertSee(route('reports.download', $report), false);

        // Anggota ke-2 melihat formulir laporan akhir individu miliknya sendiri (bukan milik ketua)
        $this->actingAs($member)->get(route('reports.index'))
            ->assertOk()
            ->assertSee($memberReport->title)
            ->assertSee(route('reports.download', $memberReport), false);

        $this->actingAs($leader)->get(route('student.evaluations.index'))
            ->assertOk()
            ->assertSee(route('student.evaluations.transcript', $eval), false)
            ->assertSee('target="_blank"', false);

        // 2. ROLE KOORDINATOR: Dashboard, Pengaduan Darurat + Thumbnail Lightbox + Stream JPEG
        $this->actingAs($koordinator)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($koordinator)->get(route('admin.emergencies.index'))
            ->assertOk()
            ->assertSee('data-lightbox-src="' . route('admin.emergencies.attachment', $complaint) . '"', false)
            ->assertSee('<img src="' . route('admin.emergencies.attachment', $complaint) . '"', false);

        $attResp = $this->actingAs($koordinator)->get(route('admin.emergencies.attachment', $complaint));
        $attResp->assertOk();
        $this->assertStringContainsString('image/jpeg', (string) $attResp->headers->get('Content-Type'));
        $attBytes = $attResp->streamedContent();
        $this->assertGreaterThan(0, strlen($attBytes));
        $this->assertStringStartsWith("\xFF\xD8\xFF", $attBytes);

        // 3. ROLE ADMIN TU: Dashboard, Arsip Dokumen, Detail Mahasiswa + Avatar Lightbox
        $this->actingAs($tu)->get(route('tu.dashboard'))->assertOk();
        $this->actingAs($tu)->get(route('tu.documents'))->assertOk();
        $this->actingAs($tu)->get(route('tu.student.detail', $leader))
            ->assertOk()
            ->assertSee('data-lightbox-src=', false);

        // 4. ROLE CDC: Dashboard + Global Lightbox + Topbar Avatar
        $this->actingAs($cdc)->get(route('cdc.dashboard'))
            ->assertOk()
            ->assertSee('id="global-image-lightbox"', false)
            ->assertSee('storage/avatars/dummy/avatar_cdc.png', false);

        // 5. ROLE DPL: Dashboard (Kehadiran Harian + Rekap Logbook PDF + Avatar, tanpa tombol Unduh Surat Tugas), Halaman Attendance & Evaluate
        $this->actingAs($dpl)->get(route('dpl.dashboard'))
            ->assertOk()
            ->assertSee('Kehadiran Harian')
            ->assertSee('Rekap Logbook PDF')
            ->assertDontSee('Unduh Surat Tugas')
            ->assertSee($report->title)
            ->assertSee($memberReport->title)
            ->assertSee('data-lightbox-src=', false);

        $this->actingAs($dpl)->get(route('dpl.attendance', [$app, $leader]))
            ->assertOk()
            ->assertSee('Kalender Kehadiran')
            ->assertSee('Rincian Kehadiran Hari ke Hari')
            ->assertSee('data-lightbox-src=', false)
            ->assertSee('storage/logbooks/dummy/', false);

        $this->actingAs($dpl)->get(route('dpl.attendance', [$app, $leader, 'month' => now()->subMonth()->format('Y-m')]))
            ->assertOk()
            ->assertSee('Kalender Kehadiran');

        // DPL tidak boleh melihat kehadiran mahasiswa di luar kelompok bimbingannya
        $this->actingAs($dpl)->get(route('dpl.attendance', [$app, $outsider]))->assertForbidden();

        $this->actingAs($dpl)->get(route('dpl.evaluate', [$app, $member]))
            ->assertOk()
            ->assertSee('data-lightbox-src=', false)
            ->assertSee('storage/logbooks/dummy/', false);

        $dplLetterResp = $this->actingAs($dpl)->get(route('dpl.download-letter', $app));
        $dplLetterResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $dplLetterResp->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $dplLetterResp->streamedContent());

        $logPdfResp = $this->actingAs($dpl)->get(route('logbook.export-pdf', [$app, 'student_id' => $member->id]));
        $logPdfResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $logPdfResp->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $logPdfResp->getContent());

        // 6. ROLE MENTOR INDUSTRI: Dashboard (Kehadiran Harian + Konfirmasi Seluruh Logbook), Attendance, Logbooks, Bulk Confirm, Report PDF
        $this->actingAs($mentor)->get(route('mentor.dashboard'))
            ->assertOk()
            ->assertSee('Kehadiran Harian')
            ->assertSee('Konfirmasi Seluruh Logbook')
            ->assertSee($report->title)
            ->assertSee($memberReport->title)
            ->assertSee('data-lightbox-src=', false)
            ->assertSee('storage/logbooks/dummy/', false);

        $this->actingAs($mentor)->get(route('mentor.attendance', [$app, $leader]))
            ->assertOk()
            ->assertSee('Kalender Kehadiran')
            ->assertSee('Rincian Kehadiran &amp; Validasi Harian', false)
            ->assertSee('Konfirmasi Seluruh Logbook')
            ->assertSee('data-lightbox-src=', false);

        $this->actingAs($mentor)->get(route('mentor.attendance', [$app, $outsider]))->assertForbidden();

        $this->actingAs($mentor)->get(route('mentor.logbooks'))
            ->assertOk()
            ->assertSee('Konfirmasi Seluruhnya')
            ->assertSee('data-lightbox-src=', false);

        // Uji konfirmasi logbook seluruhnya oleh Mentor sekaligus
        $this->assertGreaterThan(0, DailyLogbook::where('application_id', $app->id)->where('is_acknowledged', false)->count());
        $this->actingAs($mentor)->post(route('mentor.logbooks.acknowledge-bulk'))->assertRedirect();
        $this->assertSame(0, DailyLogbook::where('application_id', $app->id)->where('is_acknowledged', false)->count());

        $reportResp = $this->actingAs($mentor)->get(route('reports.download', $report));
        $reportResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $reportResp->headers->get('Content-Type'));
        $reportBytes = $reportResp->streamedContent();
        $this->assertStringStartsWith('%PDF', $reportBytes);
        $this->assertGreaterThan(10000, strlen($reportBytes));

        // Pratinjau interaktif Repositori + fitur tambah/ubah tautan oleh DPL
        $this->actingAs($dpl)->get(route('reports.repository', $report))
            ->assertOk()
            ->assertSee('README.md')
            ->assertSee($report->title);

        $this->actingAs($dpl)->post(route('reports.links.update', $report), [
            'repo_url' => 'https://github.com/habibgg9999/SI-MAGANG',
        ])->assertRedirect();

        $report->refresh();
        $this->assertSame('https://github.com/habibgg9999/SI-MAGANG', $report->repo_url);
        $this->assertNull($report->demo_url);

        // 7. ROLE KAPRODI: Dashboard, Laporan Akademik, Monitoring DPL, Analisis Mitra
        $this->actingAs($kaprodi)->get(route('kaprodi.dashboard'))
            ->assertOk()
            ->assertSee('storage/avatars/dummy/avatar_kaprodi.png', false);

        $this->actingAs($kaprodi)->get(route('kaprodi.academic_report'))
            ->assertOk()
            ->assertSee($leader->name);

        // 8. PRIVASI: Non-koordinator tidak boleh akses lampiran pengaduan; non-anggota tidak boleh akses laporan/repo/demo/logbook orang lain
        $this->actingAs($leader)->get(route('admin.emergencies.attachment', $complaint))->assertForbidden();
        $this->actingAs($dpl)->get(route('admin.emergencies.attachment', $complaint))->assertForbidden();
        $this->actingAs($mentor)->get(route('admin.emergencies.attachment', $complaint))->assertForbidden();
        $this->actingAs($outsider)->get(route('reports.download', $report))->assertForbidden();
        $this->actingAs($outsider)->get(route('reports.repository', $report))->assertForbidden();
        $this->actingAs($outsider)->post(route('reports.links.update', $report), [
            'repo_url' => 'https://example.com/hack',
        ])->assertForbidden();
        // Anggota kelompok lain dalam tim yang sama juga tidak boleh mengubah tautan repositori laporan rekan setimnya
        $this->actingAs($member)->post(route('reports.links.update', $report), [
            'repo_url' => 'https://example.com/teammate-edit',
        ])->assertForbidden();
        $this->actingAs($outsider)->get(route('logbook.export-pdf', $app))->assertForbidden();
    }

    public function test_students_in_same_group_upload_review_and_defend_individual_reports_independently(): void
    {
        Storage::fake('local');

        $koordinator = $this->makeStaff('koordinator');
        $dpl         = $this->makeStaff('dpl');
        $company     = Company::factory()->create(['is_active' => true, 'is_approved' => true]);
        $mentor      = $this->makeStaff('mentor_mitra', ['company_id' => $company->id]);

        $studentA = $this->makeMahasiswa(['name' => 'Mahasiswa A', 'nim' => '2023101001']);
        $studentB = $this->makeMahasiswa(['name' => 'Mahasiswa B', 'nim' => '2023101002']);

        $group = Group::create([
            'name'        => 'Tim Individu Laporan',
            'leader_id'   => $studentA->id,
            'max_members' => 4,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $studentA->id, 'status' => 'aktif']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $studentB->id, 'status' => 'aktif']);

        $app = InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'mentor_id'  => $mentor->id,
            'dpl_id'     => $dpl->id,
            'status'     => 'diterima',
        ]);

        // Mahasiswa A dan Mahasiswa B masing-masing mengunggah laporan akhirnya sendiri
        $fileA = \Illuminate\Http\UploadedFile::fake()->create('laporan_a.pdf', 120, 'application/pdf');
        $fileB = \Illuminate\Http\UploadedFile::fake()->create('laporan_b.pdf', 140, 'application/pdf');

        $this->actingAs($studentA)->post(route('reports.store'), [
            'title'       => 'Laporan Individu Mahasiswa A: Arsitektur API',
            'report_file' => $fileA,
        ])->assertRedirect()->assertSessionHas('success');

        $this->actingAs($studentB)->post(route('reports.store'), [
            'title'       => 'Laporan Individu Mahasiswa B: Antarmuka Mobile',
            'report_file' => $fileB,
        ])->assertRedirect()->assertSessionHas('success');

        // Kedua laporan tersimpan terpisah tanpa saling menimpa
        $this->assertSame(2, InternshipReport::where('application_id', $app->id)->count());
        $reportA = InternshipReport::where('application_id', $app->id)->where('user_id', $studentA->id)->firstOrFail();
        $reportB = InternshipReport::where('application_id', $app->id)->where('user_id', $studentB->id)->firstOrFail();
        $this->assertNotSame($reportA->id, $reportB->id);
        $this->assertNotSame($reportA->report_file, $reportB->report_file);

        // Mentor & DPL menyetujui laporan Mahasiswa A terlebih dahulu
        $this->actingAs($mentor)->post(route('mentor.reports.review', $reportA), ['status' => 'approved'])->assertRedirect();
        $this->actingAs($dpl)->post(route('dpl.reports.review', $reportA), ['status' => 'approved'])->assertRedirect();

        // Mahasiswa B tidak boleh mendaftarkan sidang untuk laporan milik Mahasiswa A
        $this->actingAs($studentB)->post(route('reports.register-defense', $reportA))->assertForbidden();

        // Mahasiswa A mendaftarkan sidangnya sendiri dan diselesaikan Koordinator
        $this->actingAs($studentA)->post(route('reports.register-defense', $reportA))->assertRedirect()->assertSessionHas('success');
        $this->actingAs($koordinator)->post(route('admin.defenses.complete', $reportA))->assertRedirect()->assertSessionHas('success');

        // Karena Mahasiswa B belum selesai sidang, status aplikasi kelompok tetap 'diterima'
        $this->assertSame('selesai', $reportA->fresh()->defense_status);
        $this->assertSame('diterima', $app->fresh()->status);

        // Setelah Mahasiswa B disetujui, daftar sidang, dan diselesaikan -> barulah status aplikasi menjadi 'selesai'
        $this->actingAs($mentor)->post(route('mentor.reports.review', $reportB), ['status' => 'approved'])->assertRedirect();
        $this->actingAs($dpl)->post(route('dpl.reports.review', $reportB), ['status' => 'approved'])->assertRedirect();
        $this->actingAs($studentB)->post(route('reports.register-defense', $reportB))->assertRedirect()->assertSessionHas('success');
        $this->actingAs($koordinator)->post(route('admin.defenses.complete', $reportB))->assertRedirect()->assertSessionHas('success');

        $this->assertSame('selesai', $reportB->fresh()->defense_status);
        $this->assertSame('selesai', $app->fresh()->status);
    }

    public function test_student_and_dpl_consultation_workflow_and_kartu_kendali_pdf(): void
    {
        Storage::fake('local');

        $dpl      = $this->makeStaff('dpl', ['name' => 'Dr. Rina Handayani, M.T.', 'nip' => '198003152005012001']);
        $company  = Company::factory()->create(['is_active' => true, 'is_approved' => true]);
        $student  = $this->makeMahasiswa(['name' => 'Ahmad Fauzi', 'nim' => '21081010002']);
        $teammate = $this->makeMahasiswa(['name' => 'Putri Oktaviani Dewi', 'nim' => '2022803001']);
        $outsider = $this->makeMahasiswa(['name' => 'Mahasiswa Luar', 'nim' => '2023999001']);

        $group = Group::create([
            'name'        => 'Tim Bimbingan DPL',
            'leader_id'   => $student->id,
            'max_members' => 4,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $teammate->id, 'status' => 'aktif']);

        $app = InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'dpl_id'     => $dpl->id,
            'status'     => 'diterima',
        ]);

        // 1. Mahasiswa membuka halaman Bimbingan DPL & mengirim sesi bimbingan baru dengan lampiran PDF
        $this->actingAs($student)->get(route('consultations.index'))->assertOk()->assertSee('Bimbingan DPL');

        $draftPdf = \Illuminate\Http\UploadedFile::fake()->create('draf_bab_3.pdf', 90, 'application/pdf');
        $this->actingAs($student)->post(route('consultations.store'), [
            'consultation_date' => now()->toDateString(),
            'method'            => 'tatap_muka',
            'category'          => 'bab_3_4',
            'topic'             => 'Konsultasi Perancangan ERD dan Endpoint API BAB III',
            'student_notes'     => 'Mohon arahan terkait relasi tabel logbook, bimbingan DPL, dan laporan akhir per mahasiswa.',
            'attachment_file'   => $draftPdf,
        ])->assertRedirect()->assertSessionHas('success');

        $consultation = DplConsultation::where('application_id', $app->id)
            ->where('student_id', $student->id)
            ->firstOrFail();
        $this->assertSame('pending', $consultation->status);

        // 2. DPL membuka daftar bimbingan & halaman kartu kendali mahasiswa, mengunduh lampiran, lalu meminta tindak lanjut
        $this->actingAs($dpl)->get(route('dpl.consultations.index'))
            ->assertOk()
            ->assertSee($consultation->topic)
            ->assertSee($student->name);

        $this->actingAs($dpl)->get(route('dpl.student.consultations', [$app, $student]))
            ->assertOk()
            ->assertSee($consultation->topic);

        $attResp = $this->actingAs($dpl)->get(route('consultations.attachment', $consultation));
        $attResp->assertOk();

        // Mahasiswa lain (termasuk rekan satu kelompok & mahasiswa luar) tidak boleh mengakses lampiran bimbingan pribadi
        $this->actingAs($teammate)->get(route('consultations.attachment', $consultation))->assertForbidden();
        $this->actingAs($outsider)->get(route('consultations.attachment', $consultation))->assertForbidden();

        // DPL meminta tindak lanjut tanpa mengisi catatan -> harus gagal validasi
        $this->actingAs($dpl)->post(route('dpl.consultations.respond', $consultation), [
            'status'       => 'revision',
            'dpl_feedback' => '',
        ])->assertSessionHasErrors('dpl_feedback');

        // DPL meminta tindak lanjut dengan catatan arahan jelas
        $this->actingAs($dpl)->post(route('dpl.consultations.respond', $consultation), [
            'status'       => 'revision',
            'dpl_feedback' => 'Tambahkan kardinalitas pada ERD tabel dpl_consultations.',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('revision', $consultation->fresh()->status);

        // 3. Mahasiswa mengirim perbaikan tindak lanjut -> status kembali pending -> DPL memberi ACC Bimbingan
        $this->actingAs($student)->put(route('consultations.update', $consultation), [
            'consultation_date' => now()->toDateString(),
            'method'            => 'tatap_muka',
            'category'          => 'bab_3_4',
            'topic'             => 'Konsultasi Perancangan ERD dan Endpoint API BAB III (Revisi)',
            'student_notes'     => 'Kardinalitas 1:N antara internship_applications, users, dan dpl_consultations telah dilengkapi.',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('pending', $consultation->fresh()->status);

        $this->actingAs($dpl)->post(route('dpl.consultations.respond', $consultation), [
            'status'       => 'approved',
            'dpl_feedback' => 'ERD sudah lengkap dan akurat. ACC untuk lanjut ke BAB IV.',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('approved', $consultation->fresh()->status);

        // Setelah ACC DPL, catatan terkunci dari pengeditan/penghapusan oleh mahasiswa
        $this->actingAs($student)->delete(route('consultations.destroy', $consultation))
            ->assertRedirect()
            ->assertSessionHas('error');

        // 4. Mahasiswa & DPL dapat mencetak Kartu Kendali Bimbingan PDF resmi; mahasiswa lain diblokir (403)
        foreach ([$student, $dpl] as $actor) {
            $pdfResp = $this->actingAs($actor)->get(route('consultations.export-pdf', [$app, $student]));
            $pdfResp->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF', $pdfResp->getContent());
        }

        $this->actingAs($teammate)->get(route('consultations.export-pdf', [$app, $student]))->assertForbidden();
        $this->actingAs($outsider)->get(route('consultations.export-pdf', [$app, $student]))->assertForbidden();
    }
}
