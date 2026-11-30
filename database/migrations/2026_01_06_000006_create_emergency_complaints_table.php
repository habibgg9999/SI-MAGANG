<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 1 — Item 6:
 * Tabel Pengaduan Darurat Mahasiswa selama magang.
 * Mahasiswa dapat melaporkan masalah serius kepada koordinator.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emergency_complaints', function (Blueprint $table) {
            $table->id();

            // Pelapor (mahasiswa)
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            // Instansi tempat magang yang dipermasalahkan
            $table->foreignId('company_id')
                  ->constrained('companies')
                  ->cascadeOnDelete();

            // Isi pengaduan
            $table->string('title');
            $table->text('description');

            // Lampiran pendukung (opsional: foto, dokumen, dsb.)
            $table->string('attachment_file')->nullable();

            // Status penanganan oleh koordinator
            $table->enum('status', ['open', 'in_review', 'resolved'])
                  ->default('open');

            // Respons / tanggapan koordinator
            $table->text('coordinator_response')->nullable();

            // Timestamp penyelesaian
            $table->timestamp('resolved_at')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emergency_complaints');
    }
};
