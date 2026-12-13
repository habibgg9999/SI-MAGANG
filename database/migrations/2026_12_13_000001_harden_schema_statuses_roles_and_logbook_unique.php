<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        // 1. Pastikan users.role mendukung semua 7 role lintas database (SQLite/MySQL/PostgreSQL)
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM(
                'mahasiswa','koordinator','cdc','dpl','mentor_mitra','tu','kaprodi'
            ) NOT NULL DEFAULT 'mahasiswa'");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role', 30)->default('mahasiswa')->change();
            });
        }

        // 2. Pastikan internship_applications.status mendukung 'selesai', 'draft', 'under_review'
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement("ALTER TABLE internship_applications MODIFY COLUMN status ENUM(
                'draft','menunggu','under_review','diterima','selesai','ditolak','dibatalkan'
            ) NOT NULL DEFAULT 'menunggu'");
        } else {
            Schema::table('internship_applications', function (Blueprint $table) {
                $table->string('status', 30)->default('menunggu')->change();
            });
        }

        // 3. Set default min_sks menjadi 0 (syarat kelayakan hanya minimal Semester 5, tanpa SKS)
        if (Schema::hasTable('internship_periods') && Schema::hasColumn('internship_periods', 'min_sks')) {
            Schema::table('internship_periods', function (Blueprint $table) {
                $table->unsignedInteger('min_sks')->default(0)->change();
            });
        }

        // 4. Deduplikasi logbook tanggal ganda (jika ada) lalu pasang unique index (application_id, user_id, date)
        if (Schema::hasTable('daily_logbooks')) {
            $duplicates = DB::table('daily_logbooks')
                ->select('application_id', 'user_id', 'date', DB::raw('MAX(id) as keep_id'), DB::raw('COUNT(*) as cnt'))
                ->groupBy('application_id', 'user_id', 'date')
                ->havingRaw('COUNT(*) > 1')
                ->get();

            foreach ($duplicates as $dup) {
                DB::table('daily_logbooks')
                    ->where('application_id', $dup->application_id)
                    ->where('user_id', $dup->user_id)
                    ->where('date', $dup->date)
                    ->where('id', '!=', $dup->keep_id)
                    ->delete();
            }

            Schema::table('daily_logbooks', function (Blueprint $table) {
                $table->unique(['application_id', 'user_id', 'date'], 'daily_logbooks_app_user_date_unique');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('daily_logbooks')) {
            Schema::table('daily_logbooks', function (Blueprint $table) {
                $table->dropUnique('daily_logbooks_app_user_date_unique');
            });
        }
    }
};
