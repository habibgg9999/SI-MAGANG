<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dpl_consultations')) {
            return;
        }

        Schema::create('dpl_consultations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('internship_applications')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('dpl_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('consultation_date');
            $table->string('method', 30)->default('tatap_muka');
            $table->string('category', 40)->default('progres_magang');
            $table->string('topic', 255);
            $table->text('student_notes');
            $table->string('attachment_file')->nullable();
            $table->text('dpl_feedback')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['application_id', 'student_id']);
            $table->index(['dpl_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dpl_consultations');
    }
};
