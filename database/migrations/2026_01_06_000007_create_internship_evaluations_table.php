<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 1 — Item 7:
 * Tabel Penilaian Magang (Evaluasi Akhir).
 *
 * Komponen Nilai:
 *   50% — Nilai dari Mentor Mitra (softskills + hardskills)
 *   50% — Nilai dari DPL (logbook + laporan + sidang/defense)
 *
 * Konversi nilai akhir → Huruf Mutu → Konversi SKS MBKM (default 20 SKS).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('internship_evaluations', function (Blueprint $table) {
            $table->id();

            // Referensi ke pengajuan magang
            $table->foreignId('application_id')
                  ->constrained('internship_applications')
                  ->cascadeOnDelete();

            // Mahasiswa yang dinilai
            $table->foreignId('student_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            // ── Nilai dari Mentor Mitra (bobot 50%) ──────────────────────────
            $table->unsignedTinyInteger('mentor_softskills_score')
                  ->nullable()
                  ->comment('Nilai softskills dari mentor (0-100)');

            $table->unsignedTinyInteger('mentor_hardskills_score')
                  ->nullable()
                  ->comment('Nilai hardskills/kompetensi teknis dari mentor (0-100)');

            $table->decimal('mentor_final_score', 5, 2)
                  ->nullable()
                  ->comment('Rata-rata nilai akhir mentor (otomatis dihitung)');

            $table->text('mentor_notes')->nullable()->comment('Catatan tambahan dari mentor');

            $table->timestamp('mentor_evaluated_at')->nullable();

            // ── Nilai dari DPL (bobot 50%) ───────────────────────────────────
            $table->unsignedTinyInteger('dpl_logbook_score')
                  ->nullable()
                  ->comment('Nilai kelengkapan & kualitas logbook harian (0-100)');

            $table->unsignedTinyInteger('dpl_report_score')
                  ->nullable()
                  ->comment('Nilai laporan akhir magang (0-100)');

            $table->unsignedTinyInteger('dpl_defense_score')
                  ->nullable()
                  ->comment('Nilai sidang/presentasi laporan magang (0-100)');

            $table->decimal('dpl_final_score', 5, 2)
                  ->nullable()
                  ->comment('Rata-rata nilai akhir DPL (otomatis dihitung)');

            $table->timestamp('dpl_evaluated_at')->nullable();

            // ── Hasil Akhir ───────────────────────────────────────────────────
            $table->decimal('final_combined_score', 5, 2)
                  ->nullable()
                  ->comment('Nilai akhir gabungan = (mentor 50%) + (dpl 50%)');

            $table->enum('grade_letter', ['A', 'AB', 'B', 'BC', 'C', 'D', 'E'])
                  ->nullable()
                  ->comment('Huruf mutu berdasarkan final_combined_score');

            $table->unsignedTinyInteger('mbkm_credits_converted')
                  ->default(20)
                  ->comment('Jumlah SKS yang dikonversi program MBKM (default 20)');

            $table->boolean('is_synced_to_siakad')
                  ->default(false)
                  ->comment('Apakah nilai sudah disinkronkan ke SIAKAD');

            $table->timestamps();

            // Pastikan satu mahasiswa hanya punya satu evaluasi per pengajuan
            $table->unique(['application_id', 'student_id']);
            $table->index('student_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('internship_evaluations');
    }
};
