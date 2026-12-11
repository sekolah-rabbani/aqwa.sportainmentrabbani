<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Member boleh check-in lebih dari sekali dalam sehari (mis. pagi dan malam),
 * jadi kombinasi user_id + date tidak lagi unik.
 *
 * Tiket visit tetap sekali pakai — dijaga di AttendanceService, bukan di DB,
 * karena aturannya bergantung pada jenis akses.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Index unik dipakai MySQL untuk foreign key user_id, jadi index
        // pengganti harus dibuat dulu sebelum yang unik dihapus.
        Schema::table('aq_attendances', function (Blueprint $table) {
            $table->index(['user_id', 'date'], 'aq_attendances_user_date_index');
            $table->index(['order_id', 'checked_in_at'], 'aq_attendances_order_checkin_index');
        });

        Schema::table('aq_attendances', function (Blueprint $table) {
            $table->dropUnique('aq_attendances_user_id_date_unique');
        });
    }

    public function down(): void
    {
        Schema::table('aq_attendances', function (Blueprint $table) {
            $table->dropIndex('aq_attendances_user_date_index');
            $table->dropIndex('aq_attendances_order_checkin_index');
        });

        Schema::table('aq_attendances', function (Blueprint $table) {
            $table->unique(['user_id', 'date'], 'aq_attendances_user_id_date_unique');
        });
    }
};
