<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 1 — Item 5:
 * Tabel Logbook Harian Mahasiswa selama pelaksanaan magang.
 * Dicatat setiap hari oleh mahasiswa, diakui (acknowledge) oleh Mentor Mitra.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_logbooks', function (Blueprint $table) {
            $table->id();

            // Referensi ke pengajuan magang yang aktif
            $table->foreignId('application_id')
                  ->constrained('internship_applications')
                  ->cascadeOnDelete();

            // Mahasiswa yang mengisi logbook
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            // Tanggal & waktu kehadiran
            $table->date('date');
            $table->time('time_in')->nullable()->comment('Jam masuk');
            $table->time('time_out')->nullable()->comment('Jam keluar');

            // Status kehadiran
            $table->enum('attendance_status', ['hadir', 'izin', 'sakit'])
                  ->default('hadir');

            // Isi laporan kegiatan harian
            $table->text('activity_description');

            // Bukti foto kehadiran / kegiatan
            $table->string('photo_proof')->nullable();

            // Konfirmasi dari mentor mitra
            $table->boolean('is_acknowledged')->default(false);

            $table->timestamps();

            // Index untuk query cepat per mahasiswa per tanggal
            $table->index(['application_id', 'date']);
            $table->index(['user_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_logbooks');
    }
};
