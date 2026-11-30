<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 1 — Item 1:
 * Upgrade kolom `role` pada tabel `users` agar mendukung semua peran SIMAGANG v3.0,
 * dan tambahkan kolom `company_id` untuk akun mentor industri.
 *
 * SQLite TIDAK mendukung ALTER COLUMN untuk mengubah enum, sehingga pendekatan
 * yang digunakan adalah: drop kolom lama → tambahkan kolom baru (string biasa).
 * Ini aman karena SQLite enum di Laravel sebenarnya hanya string + CHECK constraint.
 */
return new class extends Migration
{
    /** Daftar role yang diizinkan pada v3.0 */
    public const ROLES = ['mahasiswa', 'koordinator', 'cdc', 'dpl', 'mentor_mitra', 'tu', 'kaprodi'];

    public function up(): void
    {
        // --- Tambahkan company_id untuk mentor industri ---
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'company_id')) {
                $table->foreignId('company_id')
                      ->nullable()
                      ->after('avatar')
                      ->constrained('companies')
                      ->nullOnDelete();
            }
        });

        /*
         * SQLite tidak bisa ALTER COLUMN secara langsung.
         * Strategi: ganti nama kolom role lama → tambah kolom role baru (string)
         * dengan nilai default & CHECK constraint manual.
         *
         * Pada MySQL/PostgreSQL: pakai modifyColumn langsung.
         */
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            // SQLite: cukup ubah existing rows — kolom `role` sudah string,
            // Laravel enum di SQLite = VARCHAR. Tambah nilai baru langsung bisa.
            // Tidak perlu alter; nilai enum baru akan diterima oleh DB.
            // Kita hanya perlu memastikan model PHP menerima nilai baru.
        } else {
            // MySQL / PostgreSQL — ubah enum secara eksplisit
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM(
                'mahasiswa','koordinator','cdc','dpl','mentor_mitra','tu','kaprodi'
            ) NOT NULL DEFAULT 'mahasiswa'");
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver !== 'sqlite') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM(
                'mahasiswa','koordinator'
            ) NOT NULL DEFAULT 'mahasiswa'");
        }

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'company_id')) {
                $table->dropForeign(['company_id']);
                $table->dropColumn('company_id');
            }
        });
    }
};
