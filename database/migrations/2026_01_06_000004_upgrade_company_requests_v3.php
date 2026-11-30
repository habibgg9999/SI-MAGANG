<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 1 — Item 4:
 * Tambahan kolom detail mitra pada tabel `company_requests`
 * untuk pengajuan instansi mandiri mahasiswa (lebih detail & terverifikasi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_requests', function (Blueprint $table) {
            // Bentuk badan hukum instansi
            if (!Schema::hasColumn('company_requests', 'legal_type')) {
                $table->enum('legal_type', ['PT', 'CV', 'BUMN', 'Pemerintah', 'Yayasan', 'Lainnya'])
                      ->nullable()
                      ->after('type');
            }

            // Informasi digital instansi
            if (!Schema::hasColumn('company_requests', 'website_url')) {
                $table->string('website_url')->nullable()->after('legal_type');
            }

            // Surat penawaran / MoU dari instansi
            if (!Schema::hasColumn('company_requests', 'offer_letter_file')) {
                $table->string('offer_letter_file')->nullable()->after('website_url');
            }

            // Deskripsi pekerjaan yang ditawarkan
            if (!Schema::hasColumn('company_requests', 'job_description')) {
                $table->text('job_description')->nullable()->after('offer_letter_file');
            }

            // Person in Charge (PIC) dari pihak instansi
            if (!Schema::hasColumn('company_requests', 'pic_name')) {
                $table->string('pic_name')->nullable()->after('job_description');
            }
            if (!Schema::hasColumn('company_requests', 'pic_email')) {
                $table->string('pic_email')->nullable()->after('pic_name');
            }
            if (!Schema::hasColumn('company_requests', 'pic_phone')) {
                $table->string('pic_phone', 20)->nullable()->after('pic_email');
            }

            // Sistem kerja yang ditawarkan instansi
            if (!Schema::hasColumn('company_requests', 'work_system')) {
                $table->enum('work_system', ['onsite', 'hybrid', 'remote'])
                      ->default('onsite')
                      ->after('pic_phone');
            }
        });
    }

    public function down(): void
    {
        Schema::table('company_requests', function (Blueprint $table) {
            $cols = [
                'legal_type', 'website_url', 'offer_letter_file',
                'job_description', 'pic_name', 'pic_email', 'pic_phone', 'work_system',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('company_requests', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
