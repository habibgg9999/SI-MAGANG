<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_masuk_and_daftar_buttons_in_navbar(): void
    {
        $response = $this->get(route('companies.index'));

        $response->assertStatus(200);
        $response->assertSee('Masuk');
        $response->assertSee('Daftar');
        $response->assertDontSee('Mode Tamu');
    }

    public function test_user_can_view_login_page(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
        $response->assertSee('Selamat Datang');
        $response->assertSee('Email / NIM / NIP');
    }

    public function test_user_can_login_with_email(): void
    {
        $user = User::factory()->create([
            'email'    => 'student@univ.ac.id',
            'password' => Hash::make('secret123'),
            'role'     => 'mahasiswa',
        ]);

        $response = $this->post(route('login'), [
            'login'    => 'student@univ.ac.id',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_login_with_nim(): void
    {
        $user = User::factory()->create([
            'email'    => 'student2@univ.ac.id',
            'nim'      => '21081010099',
            'password' => Hash::make('secret123'),
            'role'     => 'mahasiswa',
        ]);

        $response = $this->post(route('login'), [
            'login'    => '21081010099',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_coordinator_can_login_with_nip_and_redirects_to_admin(): void
    {
        $coordinator = User::factory()->create([
            'email'    => 'coord@univ.ac.id',
            'nip'      => '198001012010011001',
            'password' => Hash::make('secret123'),
            'role'     => 'koordinator',
        ]);

        $response = $this->post(route('login'), [
            'login'    => '198001012010011001',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($coordinator);
    }

    public function test_student_can_register_with_student_fields(): void
    {
        $response = $this->post(route('register'), [
            'name'                  => 'Ahmad Fauzi',
            'email'                 => 'ahmad@mhs.ac.id',
            'role'                  => 'mahasiswa',
            'nim'                   => '22081010045',
            'prodi'                 => 'Teknik Informatika',
            'angkatan'              => '2022',
            'phone'                 => '081298765432',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('users', [
            'email'    => 'ahmad@mhs.ac.id',
            'role'     => 'mahasiswa',
            'nim'      => '22081010045',
            'prodi'    => 'Teknik Informatika',
            'angkatan' => '2022',
        ]);

        $this->assertAuthenticated();
    }

    public function test_coordinator_can_register_with_nip_and_jabatan(): void
    {
        $response = $this->post(route('register'), [
            'name'                  => 'Prof. Dr. Ir. Budi Santoso, M.T.',
            'email'                 => 'budi.santoso@univ.ac.id',
            'role'                  => 'koordinator',
            'coordinator_code'      => 'KOORDINATOR2026',
            'nip'                   => '197505122000031002',
            'jabatan'               => 'Ketua Tim Koordinasi Magang Fakultas',
            'phone'                 => '081234567890',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertDatabaseHas('users', [
            'email'   => 'budi.santoso@univ.ac.id',
            'role'    => 'koordinator',
            'nip'     => '197505122000031002',
            'jabatan' => 'Ketua Tim Koordinasi Magang Fakultas',
        ]);

        $this->assertAuthenticated();
    }

    public function test_user_can_login_with_username(): void
    {
        $user = User::factory()->create([
            'username' => 'testuser',
            'password' => bcrypt('password123'),
            'role'     => 'mahasiswa',
        ]);

        $response = $this->post(route('login'), [
            'login'    => 'testuser',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_student_registration_does_not_require_nim_or_nip(): void
    {
        $response = $this->post(route('register'), [
            'name'                  => 'Incomplete Student',
            'username'              => 'incompletestudent',
            'email'                 => 'incomplete@mhs.ac.id',
            'role'                  => 'mahasiswa',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('users', [
            'username' => 'incompletestudent',
            'email'    => 'incomplete@mhs.ac.id',
            'role'     => 'mahasiswa',
        ]);
        $this->assertAuthenticated();
    }

    public function test_coordinator_registration_does_not_require_nip(): void
    {
        $response = $this->post(route('register'), [
            'name'                  => 'Incomplete Coord',
            'username'              => 'incompletecoord',
            'email'                 => 'incomplete.coord@univ.ac.id',
            'role'                  => 'koordinator',
            'coordinator_code'      => 'KOORDINATOR2026',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertDatabaseHas('users', [
            'username' => 'incompletecoord',
            'email'    => 'incomplete.coord@univ.ac.id',
            'role'     => 'koordinator',
        ]);
        $this->assertAuthenticated();
    }

    public function test_authenticated_user_sees_name_and_role_in_navbar(): void
    {
        $user = User::factory()->create([
            'name' => 'Muhammad Habib Hanafi',
            'role' => 'mahasiswa',
        ]);

        $response = $this->actingAs($user)->get(route('companies.index'));

        $response->assertStatus(200);
        $response->assertSee('Muhammad Habib Hanafi');
        $response->assertSee('Mahasiswa');
        $response->assertSee('Profil Saya');
        $response->assertSee('Keluar / Logout');
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('companies.index'));
        $this->assertGuest();
    }

    public function test_student_accessing_admin_gets_403_unauthorized(): void
    {
        $student = User::factory()->create([
            'role' => 'mahasiswa',
        ]);

        $response = $this->actingAs($student)->get('/admin');

        $response->assertStatus(403);
    }
}
