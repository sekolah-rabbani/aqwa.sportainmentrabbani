<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak pembatalan pembayaran.
 *
 * Dipakai kalau admin salah memverifikasi pembayaran. Pembatalan mengembalikan
 * pesanan ke belum dibayar, membatalkan membership yang terlanjur aktif, dan
 * menandai baris pembayaran sebagai void (tidak dihapus, supaya jejaknya ada).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aq_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('aq_orders', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable()->after('verified_by_name');
            }

            if (! Schema::hasColumn('aq_orders', 'cancelled_by_name')) {
                $table->string('cancelled_by_name', 100)->nullable()->after('cancelled_at');
            }

            if (! Schema::hasColumn('aq_orders', 'cancel_reason')) {
                $table->string('cancel_reason', 500)->nullable()->after('cancelled_by_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('aq_orders', function (Blueprint $table) {
            $table->dropColumn(['cancelled_at', 'cancelled_by_name', 'cancel_reason']);
        });
    }
};
