<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda akun demo.
 *
 * Akun demo dipakai admin untuk mencoba / mendemonstrasikan area member.
 * Datanya (membership, pesanan, presensi, paket PT) TIDAK boleh ikut
 * terhitung di rekap dan laporan resmi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aq_users', function (Blueprint $table) {
            if (! Schema::hasColumn('aq_users', 'is_demo')) {
                $table->boolean('is_demo')->default(false)->after('is_admin')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('aq_users', function (Blueprint $table) {
            if (Schema::hasColumn('aq_users', 'is_demo')) {
                $table->dropColumn('is_demo');
            }
        });
    }
};
