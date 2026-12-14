<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Harga promo berperiode + URL gambar hero.
 *
 * Sebelumnya hanya ada satu kolom harga (`price`) dan `compare_price` yang
 * dipakai sebagai harga coret. Sekarang dipisah:
 *
 *   price          = harga normal (selalu ada)
 *   promo_price    = harga promo (opsional)
 *   promo_starts_at/promo_ends_at = rentang promo
 *
 * Harga yang dipakai otomatis: promo_price kalau sekarang di dalam rentang,
 * kalau tidak price.
 *
 * `image_url` di hero dipakai supaya gambar yang di-upload dari admin
 * (project sportainment) tetap terbaca di project aqwa lewat URL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aq_mst_plans', function (Blueprint $table) {
            if (! Schema::hasColumn('aq_mst_plans', 'promo_price')) {
                $table->unsignedInteger('promo_price')->nullable()->after('price');
            }

            if (! Schema::hasColumn('aq_mst_plans', 'promo_starts_at')) {
                $table->timestamp('promo_starts_at')->nullable()->after('promo_price');
            }
        });

        Schema::table('aq_mst_hero_slides', function (Blueprint $table) {
            if (! Schema::hasColumn('aq_mst_hero_slides', 'image_url')) {
                $table->string('image_url', 500)->nullable()->after('image');
            }
        });

        // Data lama: `price` sebenarnya harga promo dan `compare_price` harga
        // normal. Pindahkan supaya artinya konsisten dengan aturan baru.
        DB::table('aq_mst_plans')
            ->whereNotNull('compare_price')
            ->where('compare_price', '>', 0)
            ->orderBy('id')
            ->each(function ($plan) {
                $promo = (int) $plan->price;
                $normal = (int) $plan->compare_price;

                if ($normal <= $promo) {
                    return;
                }

                DB::table('aq_mst_plans')->where('id', $plan->id)->update([
                    'price' => $normal,
                    'promo_price' => $promo,
                    'promo_starts_at' => null,
                    'promo_ends_at' => $plan->promo_ends_at,
                    'compare_price' => null,
                ]);
            });
    }

    public function down(): void
    {
        Schema::table('aq_mst_plans', function (Blueprint $table) {
            $table->dropColumn(['promo_price', 'promo_starts_at']);
        });

        Schema::table('aq_mst_hero_slides', function (Blueprint $table) {
            $table->dropColumn('image_url');
        });
    }
};
