<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Saklar "referral hanya untuk transaksi pertama".
 *
 * Mencegah celah: member lama membuat akun baru lalu memakai kode
 * referralnya sendiri berulang kali untuk mengumpulkan voucher.
 */
return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('aq_settings')
            ->where('key', 'referral_first_transaction_only')
            ->exists();

        if (! $exists) {
            DB::table('aq_settings')->insert([
                'key' => 'referral_first_transaction_only',
                'value' => '1',
                'type' => 'boolean',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('aq_settings')->where('key', 'referral_first_transaction_only')->delete();
    }
};
