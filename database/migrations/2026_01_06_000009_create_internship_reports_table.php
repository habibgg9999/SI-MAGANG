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
        if (!Schema::hasTable('internship_reports')) {
            Schema::create('internship_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('application_id')->constrained('internship_applications')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('title');
                $table->string('report_file'); // path PDF
                $table->string('repo_url')->nullable();
                $table->string('demo_url')->nullable();
                $table->enum('mentor_approval_status', ['pending', 'approved', 'revision'])->default('pending');
                $table->text('mentor_feedback')->nullable();
                $table->dateTime('mentor_approved_at')->nullable();
                $table->enum('dpl_approval_status', ['pending', 'approved', 'revision'])->default('pending');
                $table->text('dpl_feedback')->nullable();
                $table->dateTime('dpl_approved_at')->nullable();
                $table->enum('defense_status', ['belum_daftar', 'terdaftar', 'terjadwal', 'selesai'])->default('belum_daftar');
                $table->dateTime('defense_date')->nullable();
                $table->string('defense_room')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('internship_reports');
    }
};
