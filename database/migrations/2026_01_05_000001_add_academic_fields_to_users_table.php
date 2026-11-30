<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan kolom akademik: semester, sks_lulus, ipk ke tabel users.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'semester')) {
                $table->unsignedTinyInteger('semester')->nullable()->after('angkatan');
            }
            if (!Schema::hasColumn('users', 'sks_lulus')) {
                $table->unsignedSmallInteger('sks_lulus')->nullable()->after('semester');
            }
            if (!Schema::hasColumn('users', 'ipk')) {
                $table->decimal('ipk', 3, 2)->nullable()->after('sks_lulus');
            }
        });
    }

    /**
     * Rollback: hapus kolom akademik dari tabel users.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('users', 'semester'))  $cols[] = 'semester';
            if (Schema::hasColumn('users', 'sks_lulus')) $cols[] = 'sks_lulus';
            if (Schema::hasColumn('users', 'ipk'))       $cols[] = 'ipk';
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};

