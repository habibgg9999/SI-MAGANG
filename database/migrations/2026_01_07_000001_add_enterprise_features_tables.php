<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('role');
            });
        }

        if (!Schema::hasTable('internship_periods')) {
            Schema::create('internship_periods', function (Blueprint $table) {
                $table->id();
                $table->string('name'); // e.g. "Semester Gasal 2026/2027"
                $table->string('academic_year')->nullable();
                $table->date('registration_start');
                $table->date('registration_end');
                $table->date('internship_start')->nullable();
                $table->date('internship_end')->nullable();
                $table->unsignedInteger('min_sks')->default(80);
                $table->unsignedInteger('min_semester')->default(5);
                $table->boolean('is_active')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('app_notifications')) {
            Schema::create('app_notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('title');
                $table->text('message');
                $table->string('type')->default('info'); // info, success, warning, danger
                $table->string('action_url')->nullable();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'read_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_notifications');
        Schema::dropIfExists('internship_periods');
        if (Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }
};
