<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Non-destructive schema hardening:
     * 1. Tambahkan kolom `work_system` pada `companies` (dipakai oleh template PDF & command media).
     * 2. Perlebar `users.phone` menjadi `text` agar ciphertext AES-256-CBC tidak terpotong pada MySQL.
     * 3. Tambahkan unique index `(application_id, user_id)` pada `internship_reports` (1 laporan akhir per mahasiswa per aplikasi).
     */
    public function up(): void
    {
        if (Schema::hasTable('companies') && !Schema::hasColumn('companies', 'work_system')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->string('work_system', 20)->nullable()->default('onsite')->after('city');
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'phone')) {
            Schema::table('users', function (Blueprint $table) {
                $table->text('phone')->nullable()->change();
            });
        }

        if (Schema::hasTable('internship_reports') && Schema::hasColumn('internship_reports', 'user_id')) {
            $hasDuplicates = DB::table('internship_reports')
                ->select('application_id', 'user_id')
                ->whereNotNull('user_id')
                ->groupBy('application_id', 'user_id')
                ->havingRaw('COUNT(*) > 1')
                ->exists();

            if (!$hasDuplicates) {
                try {
                    Schema::table('internship_reports', function (Blueprint $table) {
                        $table->unique(['application_id', 'user_id'], 'internship_reports_app_user_unique');
                    });
                } catch (\Throwable $e) {
                    // Index sudah ada pada DB ini
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('internship_reports')) {
            try {
                Schema::table('internship_reports', function (Blueprint $table) {
                    $table->dropUnique('internship_reports_app_user_unique');
                });
            } catch (\Throwable $e) {
                //
            }
        }

        if (Schema::hasTable('companies') && Schema::hasColumn('companies', 'work_system')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->dropColumn('work_system');
            });
        }
    }
};
