<?php

namespace Database\Seeders;

use App\Models\Voucher;
use Illuminate\Database\Seeder;

class VoucherSeeder extends Seeder
{
    public function run(): void
    {
        $vouchers = [
            [
                'code' => 'AQWA10',
                'name' => 'Diskon 10% semua paket',
                'type' => 'percent',
                'value' => 10,
                'max_discount' => 100000,
                'min_purchase' => null,
                'quota' => 100,
                'per_user_limit' => 1,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addMonths(3),
                'is_active' => true,
            ],
            [
                'code' => 'HEMAT50',
                'name' => 'Potongan Rp50.000',
                'type' => 'fixed',
                'value' => 50000,
                'max_discount' => null,
                'min_purchase' => 500000,
                'quota' => 50,
                'per_user_limit' => 1,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addMonths(3),
                'is_active' => true,
            ],
        ];

        foreach ($vouchers as $voucher) {
            Voucher::updateOrCreate(['code' => $voucher['code']], $voucher);
        }
    }
}
