# SI-MAGANG — Sistem Informasi Manajemen Magang Terpadu

Aplikasi manajemen magang berbasis **Laravel 12** yang mendukung 7 peran pengguna (`Mahasiswa`, `Koordinator`, `Kaprodi`, `Tata Usaha`, `CDC`, `Dosen Pembimbing Lapangan (DPL)`, dan `Mentor Mitra`) dengan alur lengkap mulai dari pra-magang hingga sidang & penilaian akhir.

## Fitur Utama
- **Radar Kuota Instansi Mitra**: Informasi kuota & status ketersediaan tempat magang secara real-time, serta pengajuan **Usulan Instansi Mitra Baru** oleh mahasiswa.
- **Manajemen Kelompok & Forum Matchmaking**: Pembentukan kelompok magang, pencarian anggota/kelompok, dan integrasi WhatsApp.
- **Alur Pra-Magang**: Unggah 4 berkas persyaratan awal, verifikasi Koordinator, penerbitan **Surat Pengantar CDC** ber-QR Code, serta unggah & persetujuan **LOA** dengan pembuatan akun Mentor Mitra otomatis.
- **E-Logbook Harian & Pengaduan Darurat**: Pencatatan, edit, konfirmasi mentor, ekspor rekap PDF ber-QR Code, serta kanal pengaduan darurat rahasia ke Koordinator.
- **Penilaian 50:50 & Sidang Magang**: Evaluasi terpisah Mentor Mitra (50%) dan DPL (50%), unggah laporan akhir, penjadwalan & penyelesaian sidang, transkrip nilai PDF ber-QR Code, serta ekspor Excel/CSV/Berita Acara PDF.
- **Portal Eksekutif & Administrasi**: Dashboard Kaprodi, Tata Usaha (TU), Manajemen Pengguna & Role, Manajemen Periode Magang, serta Pusat Notifikasi In-App.

## Prasyarat Sistem
- PHP `^8.2` dengan ekstensi: `pdo_sqlite` / `pdo_mysql`, `mbstring`, `openssl`, `xml`, `zip`, `gd` (`ext-gd` dibutuhkan oleh `phpoffice/phpspreadsheet`).
- Composer & Node.js + npm.

## Cara Menjalankan (Lokal)
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install && npm run build
php -d extension=gd artisan serve
```

> Catatan Windows/XAMPP: jika `extension=gd` belum aktif di `php.ini`, jalankan perintah `php` dan `artisan` dengan flag `-d extension=gd`.

## Pengujian
```bash
php -d extension=gd artisan test
```
