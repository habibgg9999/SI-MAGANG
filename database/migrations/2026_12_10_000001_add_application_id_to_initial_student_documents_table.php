<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('initial_student_documents', 'application_id')) {
            Schema::table('initial_student_documents', function (Blueprint $table) {
                $table->foreignId('application_id')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('internship_applications')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('initial_student_documents', 'application_id')) {
            Schema::table('initial_student_documents', function (Blueprint $table) {
                $table->dropConstrainedForeignId('application_id');
            });
        }
    }
};
