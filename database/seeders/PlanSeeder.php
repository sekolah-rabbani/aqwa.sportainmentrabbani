<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'code' => 'monthly',
                'name' => '1 Bulan',
                'duration_months' => 1,
                'price' => 110000,
                'compare_price' => null,
                'description' => 'Coba dulu, tanpa komitmen panjang.',
                'features' => [
                    'Akses penuh 07.00–20.00',
                    'Akses coach langsung',
                    'Full AC & air minum',
                    'Parkir gratis',
                ],
                'is_popular' => false,
                'sort_order' => 1,
            ],
            [
                'code' => 'half_year',
                'name' => '6 Bulan',
                'duration_months' => 6,
                'price' => 550000,
                'compare_price' => 660000,
                'description' => 'Hemat Rp110.000 dibanding bayar bulanan.',
                'features' => [
                    'Semua benefit paket 1 bulan',
                    'Harga terkunci 6 bulan',
                    'Fitting room & mushola',
                    'Prioritas akses coach',
                ],
                'is_popular' => true,
                'sort_order' => 2,
            ],
            [
                'code' => 'yearly',
                'name' => '12 Bulan',
                'duration_months' => 12,
                'price' => 1000000,
                'compare_price' => 1320000,
                'description' => 'Paling hemat untuk latihan jangka panjang.',
                'features' => [
                    'Semua benefit paket 6 bulan',
                    'Harga terbaik per bulan',
                    'VIP membership',
                    'Bonus sesi konsultasi program',
                ],
                'is_popular' => false,
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['code' => $plan['code']], $plan);
        }
    }
}
