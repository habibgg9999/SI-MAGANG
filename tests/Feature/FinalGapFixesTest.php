<?php

namespace Tests\Feature;

use App\Domain\GroupAggregate;
use App\Models\AppNotification;
use App\Models\Company;
use App\Models\CompanyRequest;
use App\Models\ForumPost;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\InternshipApplication;
use App\Models\User;
use App\Services\ApplicationSubmissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FinalGapFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_submit_full_v3_company_request_with_offer_letter_and_koordinator_approves(): void
    {
        Storage::fake('local');

        $koor = User::factory()->create(['role' => 'koordinator']);
        $student = User::factory()->create([
            'role'     => 'mahasiswa',
            'nim'      => '202255001',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2022',
        ]);
        $otherStudent = User::factory()->create(['role' => 'mahasiswa', 'nim' => '202255002']);

        $offerFile = UploadedFile::fake()->create('penawaran_resmi.pdf', 512, 'application/pdf');

        $response = $this->actingAs($student)->post(route('company-requests.store'), [
            'name'              => 'PT Arsitektur Digital Indonesia',
            'field'             => 'Enterprise Software & AI',
            'type'              => 'swasta',
            'legal_type'        => 'PT',
            'website_url'       => 'https://arsitekturdigital.co.id',
            'offer_letter_file' => $offerFile,
            'job_description'   => 'Posisi Backend Laravel Developer & System Architecture untuk proyek B2B.',
            'pic_name'          => 'Rama Wijaya',
            'pic_email'         => 'rama.wijaya@arsitekturdigital.co.id',
            'pic_phone'         => '081234560099',
            'work_system'       => 'remote',
            'address'           => 'Jl. Tunjungan No. 45, Surabaya',
            'city'              => 'Surabaya',
            'quota_estimate'    => 5,
        ]);

        $response->assertRedirect(route('company-requests.index'));

        $companyRequest = CompanyRequest::where('name', 'PT Arsitektur Digital Indonesia')->firstOrFail();
        $this->assertEquals('PT', $companyRequest->legal_type);
        $this->assertEquals('https://arsitekturdigital.co.id', $companyRequest->website_url);
        $this->assertEquals('remote', $companyRequest->work_system);
        $this->assertEquals('Rama Wijaya', $companyRequest->pic_name);
        $this->assertEquals('rama.wijaya@arsitekturdigital.co.id', $companyRequest->pic_email);
        $this->assertEquals('081234560099', $companyRequest->pic_phone);
        $this->assertNotNull($companyRequest->offer_letter_file);
        Storage::disk('local')->assertExists($companyRequest->offer_letter_file);

        // Download aman hanya untuk pengusul & koordinator
        $this->actingAs($student)->get(route('company-requests.offer-letter', $companyRequest))->assertStatus(200);
        $this->actingAs($koor)->get(route('company-requests.offer-letter', $companyRequest))->assertStatus(200);
        $this->actingAs($otherStudent)->get(route('company-requests.offer-letter', $companyRequest))->assertStatus(403);

        // Halaman review koordinator menampilkan seluruh detail v3
        $reviewPage = $this->actingAs($koor)->get(route('admin.requests.index'));
        $reviewPage->assertStatus(200);
        $reviewPage->assertSee('PT Arsitektur Digital Indonesia');
        $reviewPage->assertSee('Remote');
        $reviewPage->assertSee('Rama Wijaya');
        $reviewPage->assertSee('rama.wijaya@arsitekturdigital.co.id');
        $reviewPage->assertSee('081234560099');
        $reviewPage->assertSee('https://arsitekturdigital.co.id');

        // Approve menyalin pic_name -> contact_person dan pic_phone -> contact_phone pada tabel companies
        $this->actingAs($koor)->post(route('admin.requests.approve', $companyRequest))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('companies', [
            'name'           => 'PT Arsitektur Digital Indonesia',
            'contact_person' => 'Rama Wijaya',
            'contact_phone'  => '081234560099',
            'quota'          => 5,
            'is_active'      => true,
            'is_approved'    => true,
        ]);
    }

    public function test_group_rejects_member_with_different_prodi_or_angkatan(): void
    {
        $leader = User::factory()->create([
            'role'     => 'mahasiswa',
            'nim'      => '202210001',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2022',
        ]);

        $differentProdi = User::factory()->create([
            'role'     => 'mahasiswa',
            'nim'      => '202210002',
            'prodi'    => 'Teknologi Rekayasa Multimedia',
            'angkatan' => '2022',
        ]);

        $differentAngkatan = User::factory()->create([
            'role'     => 'mahasiswa',
            'nim'      => '202310003',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2023',
        ]);

        // 1. Tolak via GroupController@store saat mengundang beda prodi
        $this->actingAs($leader)->post(route('groups.store'), [
            'name'               => 'Kelompok Gagal Prodi',
            'max_members'        => 4,
            'member_identifiers' => [$differentProdi->nim],
        ])->assertSessionHasErrors('member_identifiers');
        $this->assertDatabaseMissing('groups', ['name' => 'Kelompok Gagal Prodi']);

        // Buat kelompok sah dengan leader dulu
        $this->actingAs($leader)->post(route('groups.store'), [
            'name'        => 'Kelompok Ketat Cohort',
            'max_members' => 4,
        ])->assertRedirect();
        $group = Group::where('name', 'Kelompok Ketat Cohort')->firstOrFail();

        // 2. Tolak via GroupAggregate::addMember secara langsung
        try {
            GroupAggregate::for($group)->addMember($differentProdi);
            $this->fail('GroupAggregate seharusnya menolak anggota dengan prodi berbeda.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('user_id', $e->errors());
        }

        try {
            GroupAggregate::for($group)->addMember($differentAngkatan);
            $this->fail('GroupAggregate seharusnya menolak anggota dengan angkatan berbeda.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('user_id', $e->errors());
        }

        // 3. Tolak via GroupController@addMember
        $this->actingAs($leader)->post(route('groups.members.add', $group), [
            'user_id' => $differentProdi->id,
        ])->assertRedirect(route('groups.show', $group))
          ->assertSessionHasErrors('user_id');

        $this->actingAs($leader)->post(route('groups.members.add', $group), [
            'user_id' => $differentAngkatan->id,
        ])->assertRedirect(route('groups.show', $group))
          ->assertSessionHasErrors('user_id');

        $this->assertDatabaseMissing('app_notifications', [
            'user_id' => $differentProdi->id,
            'type'    => 'group_invite',
        ]);

        // 4. Tolak via GroupController@join
        $this->actingAs($differentProdi)->post(route('groups.join', $group))
            ->assertRedirect(route('groups.show', $group))
            ->assertSessionHasErrors('user_id');

        $this->actingAs($differentAngkatan)->post(route('groups.join', $group))
            ->assertRedirect(route('groups.show', $group))
            ->assertSessionHasErrors('user_id');

        $this->assertFalse($group->activeMembers()->where('user_id', $differentProdi->id)->exists());
        $this->assertFalse($group->activeMembers()->where('user_id', $differentAngkatan->id)->exists());
    }

    public function test_group_accepts_member_with_same_prodi_and_angkatan(): void
    {
        $leader = User::factory()->create([
            'role'     => 'mahasiswa',
            'name'     => 'Ketua Seprodi',
            'nim'      => '202220001',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2022',
        ]);

        $peerByInvite = User::factory()->create([
            'role'     => 'mahasiswa',
            'name'     => 'Teman Undangan Cocok',
            'nim'      => '202220002',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2022',
        ]);

        $peerByJoin = User::factory()->create([
            'role'     => 'mahasiswa',
            'name'     => 'Teman Join Cocok',
            'nim'      => '202220003',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2022',
        ]);

        // Buat kelompok oleh leader
        $this->actingAs($leader)->post(route('groups.store'), [
            'name'        => 'Kelompok Seangkatan Valid',
            'max_members' => 4,
        ])->assertRedirect();

        $group = Group::where('name', 'Kelompok Seangkatan Valid')->firstOrFail();

        // Undang teman dengan prodi & angkatan yang sama -> undangan berhasil dikirim
        $this->actingAs($leader)->post(route('groups.members.add', $group), [
            'user_id' => $peerByInvite->id,
        ])->assertRedirect(route('groups.show', $group))
          ->assertSessionHas('success');

        $invite = AppNotification::where('user_id', $peerByInvite->id)
            ->where('type', 'group_invite')
            ->firstOrFail();

        $this->actingAs($peerByInvite)->post(route('notifications.accept-invite', $invite))
            ->assertRedirect(route('groups.show', $group));
        $this->assertTrue($group->activeMembers()->where('user_id', $peerByInvite->id)->exists());

        // Teman kedua bergabung mandiri -> berhasil
        $this->actingAs($peerByJoin)->post(route('groups.join', $group))
            ->assertRedirect(route('groups.show', $group))
            ->assertSessionHas('success');
        $this->assertTrue($group->activeMembers()->where('user_id', $peerByJoin->id)->exists());
    }

    public function test_solo_student_can_apply_as_individual_without_creating_team_of_two(): void
    {
        Storage::fake('local');

        $company = Company::factory()->create([
            'name'        => 'PT Solo Karier Sejahtera',
            'quota'       => 5,
            'is_active'   => true,
            'is_approved' => true,
        ]);

        // 1. Mahasiswa membuat kelompok manual dengan max_members = 1 (tidak dipaksa min:2)
        $manualUser = User::factory()->create([
            'role'     => 'mahasiswa',
            'nim'      => '202230001',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2022',
        ]);
        $this->actingAs($manualUser)->post(route('groups.store'), [
            'name'        => 'Tim Solo Eksplisit',
            'max_members' => 1,
        ])->assertRedirect();

        $manualGroup = Group::where('name', 'Tim Solo Eksplisit')->firstOrFail();
        $this->assertEquals(1, $manualGroup->max_members);
        $this->assertFalse($manualGroup->is_open);

        // 2. Mahasiswa tanpa kelompok mengajukan langsung jalur Individu (Solo) di detail instansi
        $soloStudent = User::factory()->create([
            'role'     => 'mahasiswa',
            'name'     => 'Nadia Solo Applicant',
            'nim'      => '202230002',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2022',
        ]);

        \App\Models\InitialStudentDocument::create([
            'user_id'        => $soloStudent->id,
            'krs_file'       => 'documents/solo_krs.pdf',
            'cv_file'        => 'documents/solo_cv.pdf',
            'ukt_proof_file' => 'documents/solo_ukt.pdf',
            'status'         => \App\Models\InitialStudentDocument::STATUS_DRAFT,
        ]);

        $this->actingAs($soloStudent)->get(route('companies.show', $company))
            ->assertStatus(200)
            ->assertSee('Ajukan Sebagai Individu (Solo)');

        $proposal = UploadedFile::fake()->create('proposal_individu.pdf', 180, 'application/pdf');

        $applyResponse = $this->actingAs($soloStudent)->post(route('companies.apply', $company), [
            'apply_type'       => 'individu',
            'require_proposal' => 1,
            'proposal_file'    => $proposal,
            'notes'            => 'Mengajukan magang jalur individu mandiri.',
        ]);

        $applyResponse->assertRedirect(route('companies.show', $company));
        $applyResponse->assertSessionHas('success');

        $autoSoloGroup = Group::where('leader_id', $soloStudent->id)->firstOrFail();
        $this->assertEquals(1, $autoSoloGroup->max_members);
        $this->assertFalse($autoSoloGroup->is_open);
        $this->assertEquals(1, $autoSoloGroup->activeMembers()->count());

        $this->assertDatabaseHas('internship_applications', [
            'group_id'   => $autoSoloGroup->id,
            'company_id' => $company->id,
            'apply_type' => 'individu',
            'status'     => 'menunggu',
        ]);
    }

    public function test_groups_index_and_create_do_not_bypass_auth_in_local_environment(): void
    {
        $aditya = User::factory()->create([
            'role' => 'mahasiswa',
            'name' => 'Aditya Demo Bypass Check',
        ]);
        $adityaGroup = Group::create([
            'name'        => 'Kelompok Milik Aditya',
            'leader_id'   => $aditya->id,
            'max_members' => 4,
            'is_open'     => true,
            'is_active'   => true,
        ]);
        GroupMember::create([
            'group_id'  => $adityaGroup->id,
            'user_id'   => $aditya->id,
            'status'    => 'aktif',
            'joined_at' => now(),
        ]);

        $origEnv = $this->app['env'];
        try {
            $this->app['env'] = 'local';

            // 1. Tamu akses groups.index tetap dianggap tamu (tidak melihat banner "Kelompok Saya" milik Aditya)
            $indexResp = $this->get(route('groups.index'));
            $indexResp->assertStatus(200);
            $indexResp->assertDontSee('Kelompok Saya');

            // 2. Tamu akses groups.create diarahkan ke halaman login (tidak memakai fallback demo)
            $this->get(route('groups.create'))->assertRedirect(route('login'));

            // 3. Mahasiswa yang sudah memiliki kelompok aktif tetap diarahkan ke kelompoknya walau env local
            $createResp = $this->actingAs($aditya)->get(route('groups.create'));
            $createResp->assertRedirect(route('groups.show', $adityaGroup));
            $createResp->assertSessionHas('error');
        } finally {
            $this->app['env'] = $origEnv;
        }
    }

    public function test_production_environment_hides_demo_login_and_demo_reset_link(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'role'  => 'mahasiswa',
            'email' => 'prod.user@kampus.ac.id',
        ]);

        $origEnv = $this->app['env'];
        $origCode = config('app.coordinator_registration_code');

        try {
            $this->app['env'] = 'production';
            config(['app.coordinator_registration_code' => null]);

            // 1. Login page di production TIDAK boleh menampilkan tombol akun demo
            $loginResponse = $this->get(route('login'));
            $loginResponse->assertStatus(200);
            $loginResponse->assertDontSee('Pilih Akun Demo (1-Click Auto Fill)');
            $loginResponse->assertDontSee('mhs_alpha1');
            $loginResponse->assertDontSee('fillLogin(');

            // 2. Reset password di production TIDAK boleh mem-flash demo_reset_url ke session
            $resetResponse = $this->withSession(['_token' => 'prod-csrf-token'])
                ->post(route('password.email'), [
                    '_token' => 'prod-csrf-token',
                    'email'  => $user->email,
                ]);
            $resetResponse->assertSessionHas('status');
            $resetResponse->assertSessionMissing('demo_reset_url');

            // 3. Registrasi koordinator di production ditolak jika COORDINATOR_REGISTRATION_CODE kosong
            $coordRegisterResponse = $this->withSession(['_token' => 'prod-csrf-token'])
                ->post(route('register'), [
                    '_token'                => 'prod-csrf-token',
                    'name'                  => 'Penyerang Koordinator',
                    'email'                 => 'attacker@evil.test',
                    'role'                  => 'koordinator',
                    'coordinator_code'      => 'KOORDINATOR2026',
                    'password'              => 'secret123',
                    'password_confirmation' => 'secret123',
                ]);
            $coordRegisterResponse->assertSessionHasErrors('role');
            $this->assertDatabaseMissing('users', [
                'email' => 'attacker@evil.test',
                'role'  => 'koordinator',
            ]);
        } finally {
            $this->app['env'] = $origEnv;
            config(['app.coordinator_registration_code' => $origCode]);
        }
    }

    public function test_user_can_upload_and_replace_avatar_and_see_it_in_profile_and_navbar(): void
    {
        Storage::fake('public');

        // Minimal valid 1x1 PNG bytes (tidak memerlukan ekstensi GD saat fake upload)
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        // Minimal valid 1x1 GIF89a bytes (mime GIF/image valid untuk uji pergantian ekstensi)
        $gifBytes = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');

        $student = User::factory()->create([
            'role'     => 'mahasiswa',
            'name'     => 'Raka Avatar Test',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2022',
        ]);

        // 1. Unggah avatar pertama (PNG)
        $avatar1 = UploadedFile::fake()->createWithContent('avatar1.png', $pngBytes);
        $this->actingAs($student)->put(route('profile.update'), [
            'name'     => $student->name,
            'phone'    => '081234567890',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2022',
            'avatar'   => $avatar1,
        ])->assertRedirect();

        $student->refresh();
        $firstPath = $student->avatar;
        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);

        // Profil & navbar menampilkan tag <img> dengan URL asset('storage/' . $avatar)
        $profileResp = $this->actingAs($student)->get(route('profile.show'));
        $profileResp->assertStatus(200);
        $profileResp->assertSee('enctype="multipart/form-data"', false);
        $profileResp->assertSee(asset('storage/' . $firstPath), false);

        // 2. Ganti avatar baru (JPG dari bytes valid PNG/JPEG header) -> avatar lama terhapus di disk public
        $jpgBytes = $pngBytes; // Laravel 'image' rule memvalidasi isi bytes gambar nyata (PNG terdeteksi valid oleh getimagesize)
        $avatar2 = UploadedFile::fake()->createWithContent('avatar2.png', $jpgBytes);
        $this->actingAs($student)->put(route('profile.update'), [
            'name'     => $student->name,
            'phone'    => '081234567890',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2022',
            'avatar'   => $avatar2,
        ])->assertRedirect();

        $student->refresh();
        $secondPath = $student->avatar;
        $this->assertNotEquals($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        // 3. Tolak file non-gambar
        $badFile = UploadedFile::fake()->create('malware.php', 50, 'application/x-php');
        $this->actingAs($student)->put(route('profile.update'), [
            'name'     => $student->name,
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2022',
            'avatar'   => $badFile,
        ])->assertSessionHasErrors('avatar');
    }

    public function test_logbook_edit_photo_proof_displays_in_dpl_evaluate_and_pdf_with_base64(): void
    {
        Storage::fake('public');

        $jpgBytes = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=');
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

        $dpl = User::factory()->create(['role' => 'dpl', 'name' => 'Dr. DPL Verifikator']);
        $student = User::factory()->create(['role' => 'mahasiswa', 'nim' => '202244001']);
        $company = Company::factory()->create(['is_active' => true, 'is_approved' => true]);
        $group = Group::create(['name' => 'G-Photo', 'leader_id' => $student->id, 'max_members' => 3, 'is_active' => true]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);
        $app = \App\Models\InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'status'     => 'diterima',
            'dpl_id'     => $dpl->id,
        ]);

        // Logbook 1 (tanpa foto awal, lalu edit tambah foto JPEG)
        $log1 = \App\Models\DailyLogbook::create([
            'application_id'       => $app->id,
            'user_id'              => $student->id,
            'date'                 => now()->subDays(2)->toDateString(),
            'time_in'              => '08:00',
            'time_out'             => '16:30',
            'attendance_status'    => 'hadir',
            'activity_description' => 'Integrasi sistem autentikasi dan API gateway.',
            'is_acknowledged'      => false,
        ]);

        // Logbook 2 (foto PNG — menguji fallback aman Dompdf ketika ext-gd tidak aktif)
        $pngPath = "logbook/{$student->id}/bukti_png_test.png";
        Storage::disk('public')->put($pngPath, $pngBytes);
        $log2 = \App\Models\DailyLogbook::create([
            'application_id'       => $app->id,
            'user_id'              => $student->id,
            'date'                 => now()->subDay()->toDateString(),
            'time_in'              => '08:15',
            'time_out'             => '16:45',
            'attendance_status'    => 'hadir',
            'activity_description' => 'Pengujian tampilan antarmuka dengan tangkapan layar PNG.',
            'photo_proof'          => $pngPath,
            'is_acknowledged'      => false,
        ]);

        // Logbook 3 (tanpa foto sama sekali -> di PDF harus tampil '-')
        $log3 = \App\Models\DailyLogbook::create([
            'application_id'       => $app->id,
            'user_id'              => $student->id,
            'date'                 => now()->toDateString(),
            'attendance_status'    => 'hadir',
            'activity_description' => 'Rapat evaluasi sprint mingguan bersama tim.',
            'is_acknowledged'      => false,
        ]);

        // Cek halaman logbook mahasiswa memiliki form edit enctype multipart & input file photo_proof
        $logPage = $this->actingAs($student)->get(route('logbook.index'));
        $logPage->assertStatus(200);
        $logPage->assertSee('id="edit-log-' . $log1->id . '"', false);
        $logPage->assertSee('enctype="multipart/form-data"', false);
        $logPage->assertSee('name="photo_proof"', false);

        // Update logbook 1 dengan foto bukti JPEG
        $photo = UploadedFile::fake()->createWithContent('kegiatan.jpg', $jpgBytes);
        $this->actingAs($student)->put(route('logbook.update', $log1), [
            'attendance_status'    => 'hadir',
            'time_in'              => '08:00',
            'time_out'             => '17:00',
            'activity_description' => 'Integrasi API selesai dan foto dokumentasi ditambahkan.',
            'photo_proof'          => $photo,
        ])->assertRedirect(route('logbook.index'));

        $log1->refresh();
        $this->assertNotNull($log1->photo_proof);
        Storage::disk('public')->assertExists($log1->photo_proof);

        // Portal DPL menampilkan riwayat logbook dan thumbnail foto bukti yang bisa diperbesar
        $dplEvalResp = $this->actingAs($dpl)->get(route('dpl.evaluate', [$app, $student]));
        $dplEvalResp->assertStatus(200);
        $dplEvalResp->assertSee('Integrasi API selesai dan foto dokumentasi ditambahkan.');
        $dplEvalResp->assertSee(asset('storage/' . $log1->photo_proof), false);
        $dplEvalResp->assertSee(asset('storage/' . $pngPath), false);

        // Export PDF rekap logbook berhasil 200 dengan application/pdf (Dompdf aman baik JPEG maupun PNG tanpa ext-gd)
        $pdfResp = $this->actingAs($dpl)->get(route('logbook.export-pdf', [$app, 'student_id' => $student->id]));
        $pdfResp->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $pdfResp->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $pdfResp->getContent());

        // Verifikasi template print_pdf merender JPEG Base64, fallback 'Terlampir di Web' tanpa ext-gd, dan '-' jika tanpa foto
        $log1->photo_data_uri = 'data:image/jpeg;base64,' . base64_encode($jpgBytes);
        $log2->photo_data_uri = extension_loaded('gd') ? ('data:image/png;base64,' . base64_encode($pngBytes)) : null;
        $log3->photo_data_uri = null;
        $pdfHtml = view('logbook.print_pdf', [
            'application' => $app,
            'student'     => $student,
            'logbooks'    => collect([$log1, $log2, $log3]),
            'hadir'       => 3,
            'izin'        => 0,
            'sakit'       => 0,
            'verifyCode'  => 'VERIFY123456',
            'qrCode'      => '',
        ])->render();
        $this->assertStringContainsString('data:image/jpeg;base64,', $pdfHtml);
        if (!extension_loaded('gd')) {
            $this->assertStringContainsString('Terlampir di Web', $pdfHtml);
        }
        $this->assertMatchesRegularExpression('/<td class="text-center">\s*-\s*<\/td>/', $pdfHtml);
    }

    public function test_group_recruitment_and_forum_auto_close_when_applied_and_accepted_and_can_reopen_if_rejected(): void
    {
        $company = Company::factory()->create(['quota' => 10, 'is_active' => true, 'is_approved' => true]);
        $koor = User::factory()->create(['role' => 'koordinator']);

        // 1. Kelompok terbuka (1/3 anggota, belum mengajukan) + postingan forum aktif
        $leader = User::factory()->create([
            'role'      => 'mahasiswa',
            'prodi'     => 'D4 Teknik Informatika',
            'angkatan'  => '2022',
            'semester'  => 6,
            'sks_lulus' => 100,
        ]);
        $openGroup = Group::create([
            'name'        => 'Tim Open Recruitment',
            'leader_id'   => $leader->id,
            'max_members' => 3,
            'is_open'     => true,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $openGroup->id, 'user_id' => $leader->id, 'status' => 'aktif']);

        $forumPost = ForumPost::create([
            'user_id'      => $leader->id,
            'group_id'     => $openGroup->id,
            'type'         => 'cari_anggota',
            'title'        => 'Dicari Anggota Tim AutoClose',
            'body'         => 'Mencari anggota serumpun sebelum mengajukan mitra.',
            'is_fulfilled' => false,
        ]);

        // 2. Kelompok lain yang penuh (2/2) meski is_open=true -> tidak boleh lolos filter status=open
        $fullLeader = User::factory()->create(['role' => 'mahasiswa', 'prodi' => 'D4 Teknik Informatika', 'angkatan' => '2022']);
        $fullPeer = User::factory()->create(['role' => 'mahasiswa', 'prodi' => 'D4 Teknik Informatika', 'angkatan' => '2022']);
        $fullGroup = Group::create([
            'name'        => 'Tim Penuh Tetap Open',
            'leader_id'   => $fullLeader->id,
            'max_members' => 2,
            'is_open'     => true,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $fullGroup->id, 'user_id' => $fullLeader->id, 'status' => 'aktif']);
        GroupMember::create(['group_id' => $fullGroup->id, 'user_id' => $fullPeer->id, 'status' => 'aktif']);

        // 3. Kelompok lain yang masih is_open=true secara data lama tapi sudah punya pengajuan menunggu/selesai
        $selesaiLeader = User::factory()->create(['role' => 'mahasiswa', 'prodi' => 'D4 Teknik Informatika', 'angkatan' => '2022']);
        $selesaiGroup = Group::create([
            'name'        => 'Tim Sudah Selesai',
            'leader_id'   => $selesaiLeader->id,
            'max_members' => 4,
            'is_open'     => true,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $selesaiGroup->id, 'user_id' => $selesaiLeader->id, 'status' => 'aktif']);
        InternshipApplication::create([
            'group_id'   => $selesaiGroup->id,
            'company_id' => $company->id,
            'status'     => 'selesai',
        ]);

        // Sebelum mengajukan: hanya Tim Open Recruitment yang tampil di tab "Mencari anggota"
        $openIndexResp = $this->actingAs($fullLeader)->get(route('groups.index', ['status' => 'open']));
        $openIndexResp->assertStatus(200);
        $openIndexResp->assertSee('Tim Open Recruitment');
        $openIndexResp->assertDontSee('Tim Sudah Selesai');
        $this->assertEquals(['Tim Open Recruitment'], $openIndexResp->viewData('groups')->pluck('name')->all());
        $this->assertSame(1, $openIndexResp->viewData('openGroupsCount'));

        $this->actingAs($leader)->get(route('forum.index', ['type' => 'cari_anggota']))
            ->assertStatus(200)
            ->assertSee('Dicari Anggota Tim AutoClose');

        \App\Models\InitialStudentDocument::create([
            'user_id'        => $leader->id,
            'krs_file'       => 'documents/autoclose_krs.pdf',
            'cv_file'        => 'documents/autoclose_cv.pdf',
            'ukt_proof_file' => 'documents/autoclose_ukt.pdf',
            'proposal_file'  => 'documents/autoclose_prop.pdf',
            'status'         => \App\Models\InitialStudentDocument::STATUS_DRAFT,
        ]);

        // Aksi 1: Submit pengajuan magang (status 'menunggu') -> is_open=false & ForumPost is_fulfilled=true
        $this->actingAs($leader)->post(route('companies.apply', $company), [
            'group_id' => $openGroup->id,
            'notes'    => 'Pengajuan tim pertama kali.',
        ])->assertRedirect(route('companies.show', $company));

        $openGroup->refresh();
        $forumPost->refresh();
        $this->assertFalse($openGroup->is_open);
        $this->assertTrue($forumPost->is_fulfilled);

        session()->forget(['success', 'error']);
        $afterApplyResp = $this->actingAs($fullLeader)->get(route('groups.index', ['status' => 'open']));
        $afterApplyResp->assertDontSee('Tim Open Recruitment');
        $afterApplyResp->assertSee('Tidak ada kelompok yang ditemukan.');
        $this->assertCount(0, $afterApplyResp->viewData('groups'));
        $this->assertSame(0, $afterApplyResp->viewData('openGroupsCount'));

        $this->actingAs($leader)->get(route('forum.index', ['type' => 'cari_anggota']))
            ->assertDontSee('Dicari Anggota Tim AutoClose');

        // Ketua tidak bisa membuka kembali rekrutmen selama pengajuan masih menunggu
        $this->actingAs($leader)->post(route('groups.toggle-open', $openGroup))
            ->assertRedirect(route('groups.show', $openGroup))
            ->assertSessionHas('error');
        $this->assertFalse($openGroup->fresh()->is_open);

        // Aksi 2: Pengajuan ditolak -> anggota (1 < 3) boleh membuka kembali rekrutmen via toggleOpen
        $app1 = InternshipApplication::where('group_id', $openGroup->id)->latest('id')->firstOrFail();
        app(ApplicationSubmissionService::class)->updateApplicationStatus(
            $app1,
            'ditolak',
            'Kuota instansi penuh pada gelombang ini.',
            $koor
        );

        $this->actingAs($leader)->post(route('groups.toggle-open', $openGroup))
            ->assertRedirect(route('groups.show', $openGroup))
            ->assertSessionHas('success');
        $this->assertTrue($openGroup->fresh()->is_open);
        session()->forget(['success', 'error']);
        $reopenedResp = $this->actingAs($fullLeader)->get(route('groups.index', ['status' => 'open']));
        $reopenedResp->assertSee('Tim Open Recruitment');
        $this->assertSame(1, $reopenedResp->viewData('openGroupsCount'));

        // Aksi 3: Saat updateApplicationStatus mengubah pengajuan ke 'diterima', is_open & forum otomatis tertutup
        $app2 = InternshipApplication::create([
            'group_id'   => $openGroup->id,
            'company_id' => $company->id,
            'status'     => 'menunggu',
        ]);
        $forumPost2 = ForumPost::create([
            'user_id'      => $leader->id,
            'group_id'     => $openGroup->id,
            'type'         => 'cari_anggota',
            'title'        => 'Dicari Anggota Gelombang Dua',
            'body'         => 'Rekrutmen sementara sebelum diterima mitra.',
            'is_fulfilled' => false,
        ]);

        app(ApplicationSubmissionService::class)->updateApplicationStatus(
            $app2,
            'diterima',
            'LOA resmi dari mitra telah disetujui.',
            $koor
        );

        $this->assertFalse($openGroup->fresh()->is_open);
        $this->assertTrue($forumPost2->fresh()->is_fulfilled);
        session()->forget(['success', 'error']);
        $afterAcceptResp = $this->actingAs($fullLeader)->get(route('groups.index', ['status' => 'open']));
        $afterAcceptResp->assertDontSee('Tim Open Recruitment');
        $afterAcceptResp->assertSee('Tidak ada kelompok yang ditemukan.');
        $this->assertCount(0, $afterAcceptResp->viewData('groups'));
        $this->assertSame(0, $afterAcceptResp->viewData('openGroupsCount'));
        $this->actingAs($leader)->get(route('forum.index', ['type' => 'cari_anggota']))
            ->assertDontSee('Dicari Anggota Gelombang Dua');

        // Saat sudah diterima, ketua tidak bisa membuka kembali is_open
        $this->actingAs($leader)->post(route('groups.toggle-open', $openGroup))
            ->assertSessionHas('error');
        $this->assertFalse($openGroup->fresh()->is_open);
    }

    public function test_audit_fix_forum_guards_non_leader_document_guidance_completed_stats_and_tu_search_filter(): void
    {
        Storage::fake('local');

        $koor = User::factory()->create(['role' => 'koordinator']);
        $tu = User::factory()->create(['role' => 'tu']);
        $kaprodi = User::factory()->create(['role' => 'kaprodi', 'prodi' => 'D4 Teknik Informatika']);
        $dpl = User::factory()->create(['role' => 'dpl']);

        $leader = User::factory()->create(['role' => 'mahasiswa', 'prodi' => 'D4 Teknik Informatika', 'angkatan' => '2022', 'ipk' => 3.70]);
        $member = User::factory()->create(['role' => 'mahasiswa', 'prodi' => 'D4 Teknik Informatika', 'angkatan' => '2022', 'ipk' => 3.50]);

        $company = Company::factory()->create(['name' => 'PT Pencarian Alpha', 'quota' => 5, 'is_active' => true, 'is_approved' => true]);
        $companyWaiting = Company::factory()->create(['name' => 'PT Pencarian Alpha Beta', 'quota' => 5, 'is_active' => true, 'is_approved' => true]);

        $group = Group::create([
            'name'        => 'Tim Selesai & Forum',
            'leader_id'   => $leader->id,
            'max_members' => 3,
            'is_open'     => false,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $leader->id, 'status' => 'aktif']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'status' => 'aktif']);

        // 1. Non-leader member: lihat panduan "Simpan Berkas", tombol "Ajukan" tersembunyi & submit ditolak
        $this->actingAs($member)->post(route('documents.upload'), [
            'proposal_file' => UploadedFile::fake()->create('proposal_individu.pdf', 50, 'application/pdf'),
        ])->assertRedirect(route('documents.upload'));

        $memberDoc = \App\Models\InitialStudentDocument::where('user_id', $member->id)->firstOrFail();
        $uploadView = $this->actingAs($member)->get(route('documents.upload'));
        $uploadView->assertStatus(200);
        $uploadView->assertSee('Simpan Berkas');
        $uploadView->assertDontSee('Ajukan ke Koordinator untuk Diperiksa');

        $this->actingAs($member)->post(route('documents.submit'))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertEquals('draft', $memberDoc->fresh()->status);

        // 2. ForumController: create tidak bypass di local; store blokir cari_kelompok untuk anggota kelompok & cari_anggota jika ada pengajuan
        User::factory()->create(['role' => 'mahasiswa', 'name' => 'Aditya Demo Fallback']);
        $origEnv = app()->environment();
        app()->detectEnvironment(fn () => 'local');
        try {
            $this->actingAs($member);
            auth()->logout();
            $this->get(route('forum.create'))->assertRedirect(route('login'));
        } finally {
            app()->detectEnvironment(fn () => $origEnv);
        }

        // Student sudah punya kelompok -> dilarang post cari_kelompok
        $this->actingAs($leader)->post(route('forum.store'), [
            'type'  => 'cari_kelompok',
            'title' => 'Ilegal Cari Kelompok',
            'body'  => 'Sudah masuk kelompok tetapi mencoba buat post cari kelompok.',
        ])->assertSessionHas('error');
        $this->assertDatabaseMissing('forum_posts', ['title' => 'Ilegal Cari Kelompok']);

        // Tambah aplikasi status 'selesai' dengan DPL pada kelompok -> dilarang post cari_anggota & ikut terhitung di Koordinator/Kaprodi/Company
        $appSelesai = InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'dpl_id'     => $dpl->id,
            'status'     => 'selesai',
            'applied_at' => now()->subDays(10),
        ]);

        $this->actingAs($leader)->post(route('forum.store'), [
            'type'  => 'cari_anggota',
            'title' => 'Ilegal Cari Anggota Saat Selesai',
            'body'  => 'Mencoba buat post cari anggota padahal sudah punya pengajuan selesai.',
        ])->assertSessionHas('error');
        $this->assertDatabaseMissing('forum_posts', ['title' => 'Ilegal Cari Anggota Saat Selesai']);

        // 3. Koordinator & Kaprodi menghitung status 'selesai' ke penempatan & DPL, serta Company::withQuotaCounts()
        $koorDash = $this->actingAs($koor)->get(route('admin.dashboard'));
        $koorDash->assertStatus(200);
        $this->assertSame(2, $koorDash->viewData('placedStudents'));
        $this->assertSame(1, $koorDash->viewData('placedGroups'));

        $kaprodiDash = $this->actingAs($kaprodi)->get(route('kaprodi.dashboard'));
        $kaprodiDash->assertStatus(200);
        $this->assertSame(100.0, (float) $kaprodiDash->viewData('placementRate'));
        $this->assertSame(1, $kaprodiDash->viewData('totalDplAktif'));

        $companyWithQuota = Company::withQuotaCounts()->findOrFail($company->id);
        $this->assertSame(2, $companyWithQuota->accepted_members_count);

        // 4. Filter TU applications: gabung status='menunggu' + search='Alpha' tidak boleh membocorkan status 'selesai'/'diterima'
        $waitingGroup = Group::create([
            'name'        => 'Tim Menunggu TU Filter',
            'leader_id'   => $member->id,
            'max_members' => 3,
            'is_open'     => false,
            'is_active'   => true,
        ]);
        $appMenunggu = InternshipApplication::create([
            'group_id'   => $waitingGroup->id,
            'company_id' => $companyWaiting->id,
            'status'     => 'menunggu',
            'applied_at' => now(),
        ]);

        $tuAppsResp = $this->actingAs($tu)->get(route('tu.applications', [
            'status' => 'menunggu',
            'search' => 'Alpha',
        ]));
        $tuAppsResp->assertStatus(200);
        $filteredIds = $tuAppsResp->viewData('applications')->pluck('id')->all();
        $this->assertEquals([$appMenunggu->id], $filteredIds);
        $this->assertNotContains($appSelesai->id, $filteredIds);
    }
}
