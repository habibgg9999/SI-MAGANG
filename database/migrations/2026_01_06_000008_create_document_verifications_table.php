<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('document_verifications')) {
            Schema::create('document_verifications', function (Blueprint $table) {
                $table->id();
                $table->string('verification_code', 32)->unique()->index();
                $table->string('document_type', 50)->index(); // surat_pengantar, surat_tugas_dpl, berita_acara_nilai, rekap_akademik, logbook
                $table->string('document_title');
                $table->string('document_number')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('student_name')->nullable();
                $table->string('student_nim')->nullable()->index();
                $table->string('student_prodi')->nullable();
                $table->string('company_name')->nullable();
                $table->string('signatory_name')->nullable();
                $table->string('signatory_nip')->nullable();
                $table->string('signatory_title')->nullable();
                $table->json('metadata')->nullable();
                $table->dateTime('issued_at');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_verifications');
    }
};
