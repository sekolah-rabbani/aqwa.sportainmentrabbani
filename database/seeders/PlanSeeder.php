<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        // Semua harga promo berakhir di tanggal yang sama.
        // Ubah lewat database (kolom promo_ends_at) kalau periode promo berubah.
        $promoEndsAt = now()->addMonths(3)->endOfDay();

        $plans = [
            [
                'code' => 'daily_visit',
                'type' => 'visit',
                'name' => 'Per Visit',
                'duration_months' => 1,
                'price_unit' => 'kunjungan',
                'price' => 30000,
                'compare_price' => 50000,
                'promo_ends_at' => $promoEndsAt,
                'description' => 'Sekali datang, tanpa komitmen. Cocok buat coba dulu.',
                'features' => [
                    'Akses penuh selama jam operasional',
                    'Semua alat & fasilitas',
                    'Full AC & air minum',
                    'Parkir gratis & security',
                ],
                'is_popular' => false,
                'is_active' => true,
                'is_purchasable' => true, // bisa checkout online, tanggal kunjungan dipilih saat checkout
                'sort_order' => 4,
            ],
            [
                'code' => 'monthly',
                'type' => 'membership',
                'name' => '1 Bulan',
                'duration_months' => 1,
                'price_unit' => 'bulan',
                'price' => 110000,
                'compare_price' => 250000,
                'promo_ends_at' => $promoEndsAt,
                'description' => 'Coba dulu, tanpa komitmen panjang.',
                'features' => [
                    'Akses penuh jam operasional',
                    'Akses coach langsung',
                    'Full AC & air minum',
                    'Parkir gratis & security',
                    'Mushola, loker & fitting room',
                ],
                'is_popular' => false,
                'is_active' => true,
                'is_purchasable' => true,
                'sort_order' => 1,
            ],
            [
                'code' => 'half_year',
                'type' => 'membership',
                'name' => '6 Bulan',
                'duration_months' => 6,
                'price_unit' => 'bulan',
                'price' => 550000,
                'compare_price' => 1350000,
                'promo_ends_at' => $promoEndsAt,
                'description' => 'Hemat Rp110.000 dibanding bayar bulanan.',
                'features' => [
                    'Akses penuh jam operasional',
                    'Akses coach langsung',
                    'Full AC & air minum',
                    'Parkir gratis & security',
                    'Mushola, loker & fitting room',
                    'Harga terkunci 6 bulan',
                ],
                'is_popular' => true,
                'is_active' => true,
                'is_purchasable' => true,
                'sort_order' => 2,
            ],
            [
                'code' => 'yearly',
                'type' => 'membership',
                'name' => '12 Bulan',
                'duration_months' => 12,
                'price_unit' => 'bulan',
                'price' => 1000000,
                'compare_price' => 2500000,
                'promo_ends_at' => $promoEndsAt,
                'description' => 'Paling hemat untuk latihan jangka panjang.',
                'features' => [
                    'Akses penuh jam operasional',
                    'Akses coach langsung',
                    'Full AC & air minum',
                    'Parkir gratis & security',
                    'Mushola, loker & fitting room',
                    'Harga terkunci 12 bulan',
                ],
                'is_popular' => false,
                'is_active' => true,
                'is_purchasable' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['code' => $plan['code']], $plan);
        }
    }
}
