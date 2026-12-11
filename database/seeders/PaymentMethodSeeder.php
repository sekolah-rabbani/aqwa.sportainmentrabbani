<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        $methods = [
            /* ---------------- Bayar di tempat ---------------- */
            [
                'code' => 'cash',
                'type' => PaymentMethod::TYPE_CASH,
                'name' => 'Bayar di Tempat',
                'description' => 'Bayar tunai di resepsionis AQWA Gym',
                'is_visible' => true,
                'is_available' => true,
                'sort_order' => 5,
            ],

            /* ---------------- Bank Transfer ---------------- */
            [
                'code' => 'bca_syariah',
                'type' => PaymentMethod::TYPE_BANK,
                'name' => 'BCA Syariah',
                'logo' => 'assets/img/bank/bca-syariah.png',
                'description' => 'Transfer bank · kode unik 1–3 digit',
                'bank_name' => 'BCA Syariah',
                'account_number' => '1234567890',
                'account_holder' => 'AQWA GYM & FITNESS CENTER',
                'is_visible' => true,
                'is_available' => true,
                'sort_order' => 10,
            ],
            [
                'code' => 'bsi',
                'type' => PaymentMethod::TYPE_BANK,
                'name' => 'BSI',
                'logo' => 'assets/img/bank/bsi.png',
                'description' => 'Segera tersedia',
                'bank_name' => 'BSI',
                'account_number' => null,
                'account_holder' => null,
                'is_visible' => true,
                'is_available' => false,   // tampil tapi belum bisa dipakai
                'sort_order' => 11,
            ],

            /* ---------------- QRIS statis ---------------- */
            [
                'code' => 'qris_static',
                'type' => PaymentMethod::TYPE_QRIS,
                'name' => 'QRIS',
                'logo' => 'assets/img/bank/qris.svg',
                'description' => 'Scan QR · konfirmasi manual',
                'image' => 'assets/img/qris-statis.png',
                'merchant_name' => 'AQWA GYM & FITNESS CENTER',
                'instructions' => 'Scan dengan aplikasi bank atau e-wallet apa pun yang mendukung QRIS.',
                'is_visible' => true,
                'is_available' => true,
                'sort_order' => 20,
            ],

            /* ---------------- Tripay (instan) ---------------- */
            [
                'code' => 'tripay_va',
                'type' => PaymentMethod::TYPE_TRIPAY,
                'group_key' => 'va',
                'name' => 'Virtual Account',
                'description' => 'Transfer ke nomor VA · otomatis',
                'is_visible' => true,
                'is_available' => true,
                'sort_order' => 30,
            ],
            [
                'code' => 'tripay_ewallet',
                'type' => PaymentMethod::TYPE_TRIPAY,
                'group_key' => 'ewallet',
                'name' => 'E-Wallet',
                'description' => 'Bayar dari aplikasi dompet digital',
                'is_visible' => true,
                'is_available' => true,
                'sort_order' => 31,
            ],
            [
                'code' => 'tripay_qris',
                'type' => PaymentMethod::TYPE_TRIPAY,
                'group_key' => 'qris',
                'name' => 'QRIS Instan',
                'description' => 'Scan sekali · terverifikasi otomatis',
                'is_visible' => true,
                'is_available' => true,
                'sort_order' => 32,
            ],
        ];

        foreach ($methods as $method) {
            PaymentMethod::updateOrCreate(['code' => $method['code']], $method);
        }
    }
}
