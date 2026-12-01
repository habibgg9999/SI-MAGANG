<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('admin_audit_logs')) {
            Schema::create('admin_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action'); // e.g., user.created, user.updated, user.password_reset, period.activated, application.cancel_approved
                $table->string('target_type')->nullable();
                $table->unsignedBigInteger('target_id')->nullable();
                $table->text('description');
                $table->json('metadata')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();

                $table->index(['action', 'created_at']);
            });
        }

        if (!Schema::hasColumn('internship_applications', 'cancel_requested_at')) {
            Schema::table('internship_applications', function (Blueprint $table) {
                $table->timestamp('cancel_requested_at')->nullable()->after('responded_at');
                $table->text('cancel_reason')->nullable()->after('cancel_requested_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_audit_logs');
        if (Schema::hasColumn('internship_applications', 'cancel_requested_at')) {
            Schema::table('internship_applications', function (Blueprint $table) {
                $table->dropColumn(['cancel_requested_at', 'cancel_reason']);
            });
        }
    }
};
