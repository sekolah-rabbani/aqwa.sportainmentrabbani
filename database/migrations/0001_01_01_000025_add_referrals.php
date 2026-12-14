<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kode referral + voucher personal milik member.
 *
 * Alur:
 *  - Member A (sudah aktif) mengajak B.
 *  - Saat checkout, B memasukkan nomor HP atau kode member A di kolom kode.
 *  - Setelah pembayaran B lunas, A menerima voucher khusus (hanya untuk A).
 *
 * Voucher personal dibedakan dari voucher umum lewat kolom owner_user_id:
 *  - owner_user_id NULL  -> voucher umum (bisa dipakai siapa saja)
 *  - owner_user_id terisi -> voucher milik member itu saja
 *
 * Batas jumlah voucher aktif per member disimpan di aq_settings
 * (referral_max_active_vouchers), begitu juga besaran potongan
 * (referral_discount_percent, referral_max_discount, referral_valid_days).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aq_mst_vouchers', function (Blueprint $table) {
            if (! Schema::hasColumn('aq_mst_vouchers', 'owner_user_id')) {
                $table->foreignId('owner_user_id')->nullable()->after('code')
                    ->constrained('aq_users')->nullOnDelete();
            }

            if (! Schema::hasColumn('aq_mst_vouchers', 'source')) {
                $table->string('source', 30)->default('manual')->after('owner_user_id');
            }

            if (! Schema::hasColumn('aq_mst_vouchers', 'note')) {
                $table->string('note', 255)->nullable()->after('source');
            }
        });

        if (! Schema::hasTable('aq_referrals')) {
            Schema::create('aq_referrals', function (Blueprint $table) {
                $table->id();

                // Member yang mengajak.
                $table->foreignId('referrer_user_id')->constrained('aq_users')->cascadeOnDelete();

                // Member baru yang memakai kode referral.
                $table->foreignId('referee_user_id')->constrained('aq_users')->cascadeOnDelete();

                // Order yang membuat referral ini sah (lunas).
                $table->foreignId('order_id')->nullable()->constrained('aq_orders')->nullOnDelete();

                // Kode yang dimasukkan (nomor HP atau kode member).
                $table->string('code_used', 60)->nullable();

                // pending = menunggu lunas, rewarded = voucher sudah diberikan,
                // skipped = tidak diberi karena slot penuh.
                $table->string('status', 20)->default('pending');

                // Voucher yang diberikan ke referrer.
                $table->foreignId('voucher_id')->nullable()->constrained('aq_mst_vouchers')->nullOnDelete();

                $table->timestamp('rewarded_at')->nullable();
                $table->timestamps();

                // Satu member baru hanya bisa dirujuk sekali.
                $table->unique('referee_user_id');
                $table->index(['referrer_user_id', 'status']);
            });
        }

        // Key pengaturan referral.
        $now = now();

        $defaults = [
            ['key' => 'referral_enabled', 'value' => '1', 'type' => 'boolean'],
            ['key' => 'referral_discount_percent', 'value' => '15', 'type' => 'integer'],
            ['key' => 'referral_max_discount', 'value' => '50000', 'type' => 'integer'],
            ['key' => 'referral_valid_days', 'value' => '370', 'type' => 'integer'],
            ['key' => 'referral_max_active_vouchers', 'value' => '2', 'type' => 'integer'],
        ];

        foreach ($defaults as $row) {
            $exists = DB::table('aq_settings')->where('key', $row['key'])->exists();

            if (! $exists) {
                DB::table('aq_settings')->insert($row + [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('aq_referrals');

        Schema::table('aq_mst_vouchers', function (Blueprint $table) {
            $table->dropColumn(['owner_user_id', 'source', 'note']);
        });

        DB::table('aq_settings')->whereIn('key', [
            'referral_enabled',
            'referral_discount_percent',
            'referral_max_discount',
            'referral_valid_days',
            'referral_max_active_vouchers',
        ])->delete();
    }
};
