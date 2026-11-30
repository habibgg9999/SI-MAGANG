<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthenticationAndRoleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Skenario 1:
     * Memastikan tamu melihat tombol Login/Register di navbar dan tidak bisa mengakses /dashboard tanpa login.
     */
    public function test_guest_cannot_see_impersonation_switcher_and_is_redirected_from_dashboard(): void
    {
        // Akses halaman publik (katalog instansi) sebagai guest/tamu
        $publicResponse = $this->get(route('companies.index'));
        $publicResponse->assertStatus(200);

        // Tamu melihat tombol Masuk dan Daftar
        $publicResponse->assertSee('Masuk');
        $publicResponse->assertSee('Daftar');

        // Memastikan tidak ada impersonation switcher lama
        $publicResponse->assertDontSee('dev-switch-user');
        $publicResponse->assertDontSee('Beralih Akun (Demo)');
        $publicResponse->assertDontSee('Mode Tamu (Guest)');

        // Guest mencoba akses route privat /dashboard -> wajib diarahkan ke halaman login
        $dashboardResponse = $this->get(route('dashboard'));
        $dashboardResponse->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /**
     * Skenario 2:
     * Memastikan mahasiswa berhasil mendaftar, tersimpan dengan role 'mahasiswa', dan langsung diarahkan ke dashboard pribadinya.
     */
    public function test_mahasiswa_can_register_with_nim_and_prodi(): void
    {
        $payload = [
            'name'                  => 'Muhammad Fadhil Ramadhan',
            'email'                 => 'fadhil.ramadhan@mhs.ac.id',
            'role'                  => 'mahasiswa',
            'nim'                   => '22081010077',
            'prodi'                 => 'Informatika',
            'angkatan'              => '2022',
            'phone'                 => '081234567899',
            'password'              => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ];

        $response = $this->post(route('register'), $payload);

        // Diarahkan langsung ke dashboard mahasiswa
        $response->assertRedirect(route('dashboard'));

        // Data tersimpan di database dengan role mahasiswa
        $this->assertDatabaseHas('users', [
            'email' => 'fadhil.ramadhan@mhs.ac.id',
            'role'  => 'mahasiswa',
            'nim'   => '22081010077',
            'prodi' => 'Informatika',
        ]);

        // Pengguna langsung terautentikasi dalam sesi
        $this->assertAuthenticated();
        $this->assertEquals('mahasiswa', Auth::user()->role);
    }

    /**
     * Skenario 3:
     * Memastikan koordinator dapat login dan mengakses rute /admin/dashboard.
     */
    public function test_koordinator_can_register_and_access_admin_panel(): void
    {
        // 1. Registrasi akun koordinator dengan kode otorisasi resmi
        $registerResponse = $this->post(route('register'), [
            'name'                  => 'Dr. Siti Nurhaliza, M.Kom.',
            'email'                 => 'siti.nurhaliza@univ.ac.id',
            'role'                  => 'koordinator',
            'nip'                   => '198203152008122001',
            'jabatan'               => 'Koordinator Magang & MBKM',
            'phone'                 => '081987654321',
            'coordinator_code'      => 'KOORDINATOR2026',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $registerResponse->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();
        $this->assertEquals('koordinator', Auth::user()->role);

        // 2. Mengakses rute /admin/dashboard secara langsung
        $adminResponse = $this->get('/admin/dashboard');
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee('Dashboard Koordinator Magang');
    }

    /**
     * Skenario 4:
     * Memastikan user dengan role 'mahasiswa' mendapat response status 403 saat mengakses /admin/dashboard.
     */
    public function test_mahasiswa_is_forbidden_from_admin_panel(): void
    {
        $student = User::factory()->create([
            'role'  => 'mahasiswa',
            'nim'   => '22081010099',
            'prodi' => 'Sistem Informasi',
        ]);

        // Mahasiswa mengakses URL /admin/dashboard langsung via browser
        $response = $this->actingAs($student)->get('/admin/dashboard');

        // Menerima HTTP 403 Forbidden
        $response->assertStatus(403);
    }

    /**
     * Skenario 5:
     * Memastikan navbar menampilkan nama user yang sedang aktif dan tombol logout berfungsi mengakhiri sesi autentikasi.
     */
    public function test_navbar_displays_correct_user_name_and_logout_terminates_session(): void
    {
        $user = User::factory()->create([
            'name'  => 'Ananda Kevin Saputra',
            'email' => 'kevin.saputra@mhs.ac.id',
            'role'  => 'mahasiswa',
            'nim'   => '22081010011',
        ]);

        // Login dan kunjungi halaman utama
        $response = $this->actingAs($user)->get(route('companies.index'));
        $response->assertStatus(200);

        // Navbar menampilkan nama user aktif dan badge role
        $response->assertSee('Ananda Kevin Saputra');
        $response->assertSee('Mahasiswa');

        // Tombol login/register publik tidak ditampilkan
        $response->assertDontSee('Masuk');
        $response->assertSee('Profil Saya');
        $response->assertSee('Keluar / Logout');

        // Melakukan Logout
        $logoutResponse = $this->post(route('logout'));
        $logoutResponse->assertRedirect(route('companies.index'));

        // Sesi telah berakhir
        $this->assertGuest();
    }

    /**
     * Skenario 6:
     * Memastikan dashboard mahasiswa baru tidak melempar error 500 saat belum memiliki data kelompok atau pengajuan magang.
     */
    public function test_newly_registered_student_without_group_sees_clean_empty_state_without_errors(): void
    {
        // Buat akun mahasiswa baru yang murni belum tergabung kelompok manapun
        $freshStudent = User::factory()->create([
            'name'  => 'Rizky Noval Pratama',
            'email' => 'rizky.noval@mhs.ac.id',
            'role'  => 'mahasiswa',
            'nim'   => '23081010088',
            'prodi' => 'Teknologi Informasi',
        ]);

        // Pastikan tidak ada data kelompok
        $this->assertNull($freshStudent->groups()->wherePivot('status', 'aktif')->first());

        // Buka dashboard mahasiswa
        $response = $this->actingAs($freshStudent)->get(route('dashboard'));

        // Status WAJIB 200 OK (Bukan 500 Server Error atau null-pointer)
        $response->assertStatus(200);

        // Memastikan komponen penting termuat dengan aman
        $response->assertSee('Tahapan Progres Magang');
        $response->assertSee('Tahap 1 dari 4');
        $response->assertSee('Belum Ada Pengajuan');
        $response->assertSee('Anda belum bergabung dengan kelompok magang manapun');
        $response->assertSee('+ Buat Kelompok');
        $response->assertSee('Cari Kelompok');
    }
}
