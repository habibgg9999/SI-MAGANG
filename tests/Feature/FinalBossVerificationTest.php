<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\InternshipApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FinalBossVerificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Misi 5 - Skenario 1:
     * Memastikan tamu melihat tombol login/register di navbar, tidak melihat impersonation switcher,
     * dan diblokir dari rute privat seperti /dashboard.
     */
    public function test_guest_sees_login_register_and_no_impersonator(): void
    {
        // 1. Kunjungi radar publik sebagai tamu
        $response = $this->get(route('companies.index'));
        $response->assertStatus(200);

        // Tamu melihat tombol Masuk dan Daftar
        $response->assertSee('Masuk');
        $response->assertSee('Daftar');

        // Impersonator / switch user simulator lama TERHAPUS TOTAL
        $response->assertDontSee('dev-switch-user');
        $response->assertDontSee('Beralih Akun (Demo)');
        $response->assertDontSee('Mode Tamu (Guest)');

        // 2. Akses rute-rute privat harus dialihkan ke login
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('groups.create'))->assertRedirect(route('login'));
        $this->get(route('forum.create'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /**
     * Misi 5 - Skenario 2:
     * Memastikan alur registrasi multi-role (Mahasiswa dan Koordinator) menyimpan data bersih ber-hash Bcrypt
     * dan mengarahkan ke dashboard masing-masing secara sah.
     */
    public function test_user_registration_handles_mahasiswa_and_koordinator_correctly(): void
    {
        // A. Registrasi Mahasiswa
        $studentPayload = [
            'name'                  => 'Muhammad Fadhil Ramadhan',
            'email'                 => 'fadhil.ramadhan@mhs.ac.id',
            'role'                  => 'mahasiswa',
            'nim'                   => '23081010077',
            'prodi'                 => 'Teknik Informatika',
            'angkatan'              => '2023',
            'phone'                 => '081234567899',
            'password'              => 'katasandi123',
            'password_confirmation' => 'katasandi123',
        ];

        $studentResponse = $this->post(route('register'), $studentPayload);
        $studentResponse->assertRedirect(route('dashboard'));

        $createdStudent = User::where('email', 'fadhil.ramadhan@mhs.ac.id')->firstOrFail();
        $this->assertEquals('mahasiswa', $createdStudent->role);
        $this->assertEquals('23081010077', $createdStudent->nim);
        $this->assertEquals('Teknik Informatika', $createdStudent->prodi);
        $this->assertTrue(Hash::check('katasandi123', $createdStudent->password));
        $this->assertAuthenticatedAs($createdStudent);

        // Logout
        $this->post(route('logout'))->assertRedirect(route('companies.index'));
        $this->assertGuest();

        // B. Registrasi Koordinator
        $coordinatorPayload = [
            'name'                  => 'Dr. Ir. Hendra Gunawan, M.T.',
            'email'                 => 'hendra.gunawan@univ.ac.id',
            'role'                  => 'koordinator',
            'nip'                   => '198001012005011003',
            'jabatan'               => 'Ketua Tim Koordinasi Magang Kampus',
            'phone'                 => '081987654321',
            'coordinator_code'      => 'KOORDINATOR2026',
            'password'              => 'katasandi123',
            'password_confirmation' => 'katasandi123',
        ];

        $coordResponse = $this->post(route('register'), $coordinatorPayload);
        $coordResponse->assertRedirect(route('admin.dashboard'));

        $createdCoordinator = User::where('email', 'hendra.gunawan@univ.ac.id')->firstOrFail();
        $this->assertEquals('koordinator', $createdCoordinator->role);
        $this->assertEquals('198001012005011003', $createdCoordinator->nip);
        $this->assertTrue(Hash::check('katasandi123', $createdCoordinator->password));
        $this->assertAuthenticatedAs($createdCoordinator);
    }

    /**
     * Misi 5 - Skenario 3:
     * Memastikan mahasiswa ditolak seketika dengan respon HTTP 403 Forbidden saat mengakses prefix rute /admin/*.
     */
    public function test_student_blocked_from_admin_route_with_403(): void
    {
        $student = User::factory()->create([
            'role'  => 'mahasiswa',
            'nim'   => '23081010011',
            'prodi' => 'Sistem Informasi',
        ]);

        $this->actingAs($student)->get('/admin')->assertStatus(403);
        $this->actingAs($student)->get('/admin/dashboard')->assertStatus(403);
        $this->actingAs($student)->get('/admin/companies')->assertStatus(403);
        $this->actingAs($student)->get('/admin/requests')->assertStatus(403);
    }

    /**
     * Misi 5 - Skenario 4:
     * Memastikan mahasiswa baru yang belum memiliki kelompok atau permohonan dapat mengakses dashboard
     * secara mulus tanpa error "Attempt to read property of null" (HTTP 200).
     */
    public function test_fresh_student_dashboard_renders_cleanly_without_null_pointer_exception(): void
    {
        $freshStudent = User::factory()->create([
            'name'  => 'Ananda Kevin Saputra',
            'email' => 'kevin.saputra@mhs.ac.id',
            'role'  => 'mahasiswa',
            'nim'   => '23081010099',
            'prodi' => 'Informatika',
        ]);

        // Verifikasi tidak ada relasi kelompok aktif
        $this->assertNull($freshStudent->groups()->wherePivot('status', 'aktif')->first());

        // Buka dashboard mahasiswa
        $response = $this->actingAs($freshStudent)->get(route('dashboard'));

        // Respon wajib 200 OK (Zero-Crash)
        $response->assertStatus(200);

        // Bento Empty State ramah termuat sempurna
        $response->assertSee('Halo Ananda Kevin Saputra, Anda belum tergabung dalam kelompok magang.');
        $response->assertSee('+ Buat Kelompok Baru');
        $response->assertSee('Cari di Forum Tim');
        $response->assertSee('Tahapan Progres Magang');
        $response->assertSee('Tahap 1 dari 4');
        $response->assertSee('Belum Ada Pengajuan');
    }

    /**
     * Misi 5 - Skenario 5:
     * Memastikan aturan keanggotaan kelompok: Satu mahasiswa HANYA BOLEH memiliki 1 kelompok berstatus 'aktif'.
     * Dilarang membuat kelompok baru atau bergabung ke kelompok lain selama masih aktif.
     */
    public function test_student_cannot_join_two_active_groups(): void
    {
        // Kelompok Alpha yang dipimpin Leader A
        $leaderA = User::factory()->create(['name' => 'Ketua Alpha', 'role' => 'mahasiswa']);
        $groupA = Group::create([
            'name'        => 'CyberOps Alpha',
            'leader_id'   => $leaderA->id,
            'max_members' => 3,
            'is_open'     => true,
            'is_active'   => true,
        ]);
        GroupMember::create([
            'group_id'  => $groupA->id,
            'user_id'   => $leaderA->id,
            'status'    => 'aktif',
            'joined_at' => now(),
        ]);

        // Kelompok Beta yang dipimpin Leader B
        $leaderB = User::factory()->create(['name' => 'Ketua Beta', 'role' => 'mahasiswa']);
        $groupB = Group::create([
            'name'        => 'DataVanguard Beta',
            'leader_id'   => $leaderB->id,
            'max_members' => 3,
            'is_open'     => true,
            'is_active'   => true,
        ]);
        GroupMember::create([
            'group_id'  => $groupB->id,
            'user_id'   => $leaderB->id,
            'status'    => 'aktif',
            'joined_at' => now(),
        ]);

        // 1. Leader A mencoba membuat kelompok baru lagi -> DITOLAK
        $createResponse = $this->actingAs($leaderA)->post(route('groups.store'), [
            'name'        => 'Kelompok Ilegal Baru',
            'max_members' => 3,
        ]);
        $this->assertDatabaseMissing('groups', ['name' => 'Kelompok Ilegal Baru']);

        // 2. Leader A mencoba bergabung ke Kelompok Beta -> DITOLAK
        $joinResponse = $this->actingAs($leaderA)->post(route('groups.join', $groupB));
        $this->assertDatabaseMissing('group_members', [
            'group_id' => $groupB->id,
            'user_id'  => $leaderA->id,
            'status'   => 'aktif',
        ]);

        // 3. Anggota aktif di Kelompok A tidak bisa ditambahkan ke Kelompok Beta oleh Leader B
        $studentMember = User::factory()->create(['name' => 'Anggota Tetap Alpha', 'role' => 'mahasiswa']);
        GroupMember::create([
            'group_id'  => $groupA->id,
            'user_id'   => $studentMember->id,
            'status'    => 'aktif',
            'joined_at' => now(),
        ]);

        $this->actingAs($leaderB)->post(route('groups.members.add', $groupB), [
            'user_id' => $studentMember->id,
        ]);

        $this->assertDatabaseMissing('group_members', [
            'group_id' => $groupB->id,
            'user_id'  => $studentMember->id,
            'status'   => 'aktif',
        ]);
    }

    /**
     * Misi 5 - Skenario 6:
     * Memastikan aturan pengajuan magang: Satu kelompok HANYA BOLEH memiliki 1 pengajuan berstatus 'menunggu'.
     * Pendaftaran ke instansi lain otomatis terkunci sampai mendapat balasan resmi.
     */
    public function test_group_cannot_apply_twice_while_pending(): void
    {
        $leader = User::factory()->create(['role' => 'mahasiswa']);
        $group = Group::create([
            'name'        => 'InnoTech Squad',
            'leader_id'   => $leader->id,
            'max_members' => 3,
            'is_open'     => false,
            'is_active'   => true,
        ]);
        GroupMember::create([
            'group_id'  => $group->id,
            'user_id'   => $leader->id,
            'status'    => 'aktif',
            'joined_at' => now(),
        ]);

        $companyA = Company::factory()->create([
            'name'           => 'PT Telkom Indonesia',
            'quota'          => 10,
            'occupied_slots' => 0,
            'is_active'      => true,
            'is_approved'    => true,
        ]);

        $companyB = Company::factory()->create([
            'name'           => 'PT Bank Mandiri (Persero) Tbk',
            'quota'          => 10,
            'occupied_slots' => 0,
            'is_active'      => true,
            'is_approved'    => true,
        ]);

        \App\Models\InitialStudentDocument::create([
            'user_id'        => $leader->id,
            'krs_file'       => 'documents/fb_krs.pdf',
            'cv_file'        => 'documents/fb_cv.pdf',
            'ukt_proof_file' => 'documents/fb_ukt.pdf',
            'proposal_file'  => 'documents/fb_prop.pdf',
            'status'         => \App\Models\InitialStudentDocument::STATUS_DRAFT,
        ]);

        // 1. Pengajuan pertama ke Telkom -> BERHASIL
        $firstApply = $this->actingAs($leader)->post(route('applications.store'), [
            'group_id'   => $group->id,
            'company_id' => $companyA->id,
            'notes'      => 'Pengajuan proposal magang resmi gelombang 1',
        ]);

        $this->assertDatabaseHas('internship_applications', [
            'group_id'   => $group->id,
            'company_id' => $companyA->id,
            'status'     => 'menunggu',
        ]);

        // 2. Pengajuan kedua ke Bank Mandiri saat status pertama masih 'menunggu' -> DITOLAK
        $secondApply = $this->actingAs($leader)->post(route('applications.store'), [
            'group_id'   => $group->id,
            'company_id' => $companyB->id,
            'notes'      => 'Mencoba mendaftar ganda saat masih menunggu',
        ]);

        // Memastikan tidak tersimpan pengajuan ke Company B
        $this->assertDatabaseMissing('internship_applications', [
            'group_id'   => $group->id,
            'company_id' => $companyB->id,
        ]);
    }
}
