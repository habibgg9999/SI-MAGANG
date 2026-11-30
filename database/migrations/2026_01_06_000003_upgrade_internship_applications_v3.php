<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 1 — Item 3:
 * Tambahan kolom pada tabel `internship_applications` untuk mendukung
 * tipe pengajuan individu/kelompok, penugasan DPL & Mentor Mitra, serta LOA.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('internship_applications', function (Blueprint $table) {
            // Tipe pengajuan: individu (MBKM) atau kelompok (reguler)
            if (!Schema::hasColumn('internship_applications', 'apply_type')) {
                $table->enum('apply_type', ['individu', 'kelompok'])
                      ->default('kelompok')
                      ->after('status');
            }

            // Dosen Pembimbing Lapangan (DPL)
            if (!Schema::hasColumn('internship_applications', 'dpl_id')) {
                $table->foreignId('dpl_id')
                      ->nullable()
                      ->after('apply_type')
                      ->constrained('users')
                      ->nullOnDelete();
            }

            // Mentor dari pihak mitra/industri
            if (!Schema::hasColumn('internship_applications', 'mentor_id')) {
                $table->foreignId('mentor_id')
                      ->nullable()
                      ->after('dpl_id')
                      ->constrained('users')
                      ->nullOnDelete();
            }

            // Letter of Acceptance (LOA) dari instansi
            if (!Schema::hasColumn('internship_applications', 'loa_file')) {
                $table->string('loa_file')->nullable()->after('mentor_id');
            }

            if (!Schema::hasColumn('internship_applications', 'loa_uploaded_at')) {
                $table->timestamp('loa_uploaded_at')->nullable()->after('loa_file');
            }
        });
    }

    public function down(): void
    {
        Schema::table('internship_applications', function (Blueprint $table) {
            // Drop FK dahulu sebelum drop kolom
            $cols = ['dpl_id', 'mentor_id'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('internship_applications', $col)) {
                    $table->dropForeign([$col]);
                }
            }

            $dropCols = ['apply_type', 'dpl_id', 'mentor_id', 'loa_file', 'loa_uploaded_at'];
            foreach ($dropCols as $col) {
                if (Schema::hasColumn('internship_applications', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
