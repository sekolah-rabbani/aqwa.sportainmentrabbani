<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aq_mst_plans', function (Blueprint $table) {
            // 'membership' = paket berlangganan, 'visit' = sekali datang (bukan membership)
            $table->string('type', 20)->default('membership')->after('code');

            // Batas akhir harga promo. Null = harga normal (tanpa promo).
            $table->timestamp('promo_ends_at')->nullable()->after('compare_price');

            // Kalau false, paket tidak muncul di halaman gabung/checkout.
            $table->boolean('is_purchasable')->default(true)->after('is_active');

            // Label satuan harga, mis. 'bulan' atau 'kunjungan'.
            $table->string('price_unit', 30)->default('bulan')->after('duration_months');
        });
    }

    public function down(): void
    {
        Schema::table('aq_mst_plans', function (Blueprint $table) {
            $table->dropColumn(['type', 'promo_ends_at', 'is_purchasable', 'price_unit']);
        });
    }
};
