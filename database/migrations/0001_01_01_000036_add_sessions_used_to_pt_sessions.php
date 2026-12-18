<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Satu presensi PT bisa memakai lebih dari satu sesi.
 *
 * Contoh: sesi dijadwalkan 07.00–08.00 tapi latihan berlanjut sampai 09.00.
 * Admin bisa menandai presensi itu memakai 2 sesi, sehingga kuota berkurang
 * 2 walau presensinya hanya satu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aq_pt_sessions', function (Blueprint $table) {
            if (! Schema::hasColumn('aq_pt_sessions', 'sessions_used')) {
                $table->unsignedSmallInteger('sessions_used')->default(1)->after('duration_minutes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('aq_pt_sessions', function (Blueprint $table) {
            if (Schema::hasColumn('aq_pt_sessions', 'sessions_used')) {
                $table->dropColumn('sessions_used');
            }
        });
    }
};
