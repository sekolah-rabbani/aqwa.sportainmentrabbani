<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Aturan baru:
 * - Membership mulai mengikuti tanggal pembayaran diverifikasi (bukan pilihan user).
 * - 1 bulan = 30 hari.
 * - Paket "visit" bisa dipilih dan punya tanggal kunjungan sendiri.
 * - Metode pembayaran "Bayar di Tempat" (cash).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aq_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('aq_orders', 'visit_date')) {
                $table->date('visit_date')->nullable()->after('plan_id');
            }
            if (! Schema::hasColumn('aq_orders', 'checkin_code')) {
                $table->string('checkin_code', 40)->nullable()->unique()->after('visit_date');
            }
            if (! Schema::hasColumn('aq_orders', 'verified_by_name')) {
                $table->string('verified_by_name', 100)->nullable()->after('verified_by');
            }
        });

        Schema::table('aq_memberships', function (Blueprint $table) {
            if (! Schema::hasColumn('aq_memberships', 'order_id')) {
                $table->foreignId('order_id')->nullable()->after('plan_id')
                    ->constrained('aq_orders')->nullOnDelete();
            }
            if (! Schema::hasColumn('aq_memberships', 'duration_days')) {
                $table->unsignedSmallInteger('duration_days')->nullable()->after('ends_at');
            }
        });

        // Metode pembayaran cash (bayar di tempat).
        $exists = Schema::hasTable('aq_mst_payment_methods')
            && \Illuminate\Support\Facades\DB::table('aq_mst_payment_methods')
                ->where('code', 'cash')->exists();

        if (! $exists && Schema::hasTable('aq_mst_payment_methods')) {
            \Illuminate\Support\Facades\DB::table('aq_mst_payment_methods')->insert([
                'code' => 'cash',
                'type' => 'cash',
                'name' => 'Bayar di Tempat',
                'description' => 'Bayar tunai di resepsionis AQWA Gym',
                'group_key' => null,
                'is_visible' => 1,
                'is_available' => 1,
                'sort_order' => 5,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('aq_memberships', function (Blueprint $table) {
            $table->dropConstrainedForeignId('order_id');
            $table->dropColumn('duration_days');
        });

        Schema::table('aq_orders', function (Blueprint $table) {
            $table->dropColumn(['visit_date', 'checkin_code', 'verified_by_name']);
        });

        \Illuminate\Support\Facades\DB::table('aq_mst_payment_methods')
            ->where('code', 'cash')->delete();
    }
};
