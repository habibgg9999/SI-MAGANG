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
        Schema::table('initial_student_documents', function (Blueprint $table) {
            if (!Schema::hasColumn('initial_student_documents', 'tu_letter_path')) {
                $table->string('tu_letter_path')->nullable()->after('rejection_note');
            }
            if (!Schema::hasColumn('initial_student_documents', 'tu_letter_issued_at')) {
                $table->timestamp('tu_letter_issued_at')->nullable()->after('tu_letter_path');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('initial_student_documents', function (Blueprint $table) {
            $cols = array_filter(['tu_letter_path', 'tu_letter_issued_at'], fn ($c) => Schema::hasColumn('initial_student_documents', $c));
            if ($cols) {
                $table->dropColumn(array_values($cols));
            }
        });
    }
};
