<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 1 — Item 2:
 * Tabel dokumen persyaratan awal mahasiswa sebelum pengajuan magang resmi.
 * Alur: draft → submitted → verified_koordinator → approved_cdc | rejected
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('initial_student_documents', function (Blueprint $table) {
            $table->id();

            // Pemilik dokumen (mahasiswa)
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            // Berkas yang diunggah mahasiswa
            $table->string('krs_file')->nullable()->comment('Path file KRS semester aktif');
            $table->string('cv_file')->nullable()->comment('Path file Curriculum Vitae');
            $table->string('proposal_file')->nullable()->comment('Path file Proposal Magang');
            $table->string('ukt_proof_file')->nullable()->comment('Path bukti pembayaran UKT');

            // Status pengajuan dokumen
            $table->enum('status', [
                'draft',
                'submitted',
                'verified_koordinator',
                'approved_cdc',
                'rejected',
            ])->default('draft');

            // Catatan penolakan dari koordinator / CDC
            $table->text('rejection_note')->nullable();

            // Surat Pengantar dari kampus (diterbitkan oleh TU/Koordinator setelah approved_cdc)
            $table->string('introduction_letter_path')->nullable();

            // Timestamp verifikasi CDC
            $table->timestamp('cdc_verified_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('initial_student_documents');
    }
};
