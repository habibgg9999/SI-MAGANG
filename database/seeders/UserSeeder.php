<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Akun Koordinator Magang
        User::updateOrCreate(
            ['email' => 'koordinator@simagang.ac.id'],
            [
                'username' => 'admin',
                'nim' => null,
                'name' => 'Dr. Ir. Hendra Wijaya, M.Kom.',
                'phone' => '081234567890',
                'prodi' => 'Teknik Informatika',
                'angkatan' => null,
                'role' => 'koordinator',
                'password' => Hash::make('password123'),
                'avatar' => null,
            ]
        );

        // Koordinator cadangan / staf
        User::updateOrCreate(
            ['email' => 'admin.magang@simagang.ac.id'],
            [
                'username' => 'koordinator',
                'nim' => null,
                'name' => 'Staf Administrasi Magang',
                'phone' => '081234567899',
                'prodi' => 'Sistem Informasi',
                'angkatan' => null,
                'role' => 'koordinator',
                'password' => Hash::make('password123'),
                'avatar' => null,
            ]
        );

        // 2. Akun Mahasiswa Dummy
        $mahasiswaList = [
            [
                'username'  => 'aditya',
                'nim'       => '22.11.4821',
                'name'      => 'Aditya Nugraha',
                'email'     => 'aditya@mahasiswa.ac.id',
                'phone'     => '082198765400',
                'prodi'     => 'Informatika',
                'angkatan'  => '2022',
                'semester'  => 5,
                'sks_lulus' => 85,
                'ipk'       => 3.52,
                'role'      => 'mahasiswa',
                'password'  => Hash::make('password123'),
                'avatar'    => null,
            ],
            [
                'username'  => 'nadia',
                'nim'       => '22.11.4822',
                'name'      => 'Nadia Amelia',
                'email'     => 'nadia@mahasiswa.ac.id',
                'phone'     => '082198765401',
                'prodi'     => 'Informatika',
                'angkatan'  => '2022',
                'semester'  => 5,
                'sks_lulus' => 83,
                'ipk'       => 3.65,
                'role'      => 'mahasiswa',
                'password'  => Hash::make('password123'),
                'avatar'    => null,
            ],
            [
                'username'  => 'fajar',
                'nim'       => '22.11.4823',
                'name'      => 'Fajar Ramadhan',
                'email'     => 'fajar.r@mahasiswa.ac.id',
                'phone'     => '082198765402',
                'prodi'     => 'Informatika',
                'angkatan'  => '2022',
                'semester'  => 5,
                'sks_lulus' => 79,  // Belum memenuhi syarat SKS (< 80)
                'ipk'       => 3.30,
                'role'      => 'mahasiswa',
                'password'  => Hash::make('password123'),
                'avatar'    => null,
            ],
            [
                'username'  => 'dina',
                'nim'       => '22.11.4824',
                'name'      => 'Dina Permata',
                'email'     => 'dina@mahasiswa.ac.id',
                'phone'     => '082198765403',
                'prodi'     => 'Informatika',
                'angkatan'  => '2022',
                'semester'  => 4,   // Belum memenuhi syarat semester (< 5)
                'sks_lulus' => 68,
                'ipk'       => 3.10,
                'role'      => 'mahasiswa',
                'password'  => Hash::make('password123'),
                'avatar'    => null,
            ],
            [
                'username'  => 'habib',
                'nim'       => '21081010001',
                'name'      => 'Muhammad Habib Hanafi',
                'email'     => 'habib@mahasiswa.ac.id',
                'phone'     => '082198765432',
                'prodi'     => 'Teknik Informatika',
                'angkatan'  => '2021',
                'semester'  => 7,
                'sks_lulus' => 112,
                'ipk'       => 3.75,
                'role'      => 'mahasiswa',
                'password'  => Hash::make('password123'),
                'avatar'    => null,
            ],
            [
                'username'  => 'fauzi',
                'nim'       => '21081010002',
                'name'      => 'Ahmad Fauzi',
                'email'     => 'fauzi@mahasiswa.ac.id',
                'phone'     => '082198765433',
                'prodi'     => 'Teknik Informatika',
                'angkatan'  => '2021',
                'semester'  => 7,
                'sks_lulus' => 108,
                'ipk'       => 3.40,
                'role'      => 'mahasiswa',
                'password'  => Hash::make('password123'),
                'avatar'    => null,
            ],
            [
                'username'  => 'siti',
                'nim'       => '21081010003',
                'name'      => 'Siti Rahmawati',
                'email'     => 'siti@mahasiswa.ac.id',
                'phone'     => '082198765434',
                'prodi'     => 'Sistem Informasi',
                'angkatan'  => '2021',
                'semester'  => 7,
                'sks_lulus' => 95,
                'ipk'       => 3.60,
                'role'      => 'mahasiswa',
                'password'  => Hash::make('password123'),
                'avatar'    => null,
            ],
            [
                'username'  => 'budi',
                'nim'       => '22081010004',
                'name'      => 'Budi Pratama',
                'email'     => 'budi@mahasiswa.ac.id',
                'phone'     => '082198765435',
                'prodi'     => 'Teknik Informatika',
                'angkatan'  => '2022',
                'semester'  => 5,
                'sks_lulus' => 72,  // Belum memenuhi syarat SKS (< 80)
                'ipk'       => 3.20,
                'role'      => 'mahasiswa',
                'password'  => Hash::make('password123'),
                'avatar'    => null,
            ],
            [
                'username'  => 'putri',
                'nim'       => '22081010005',
                'name'      => 'Putri Ayu Lestari',
                'email'     => 'putri@mahasiswa.ac.id',
                'phone'     => '082198765436',
                'prodi'     => 'Sistem Informasi',
                'angkatan'  => '2022',
                'semester'  => 5,
                'sks_lulus' => 88,
                'ipk'       => 3.45,
                'role'      => 'mahasiswa',
                'password'  => Hash::make('password123'),
                'avatar'    => null,
            ],
        ];

        foreach ($mahasiswaList as $mhs) {
            User::updateOrCreate(
                ['email' => $mhs['email']],
                $mhs
            );
        }
    }
}
