<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rename tabel master yang sudah ada (aman kalau tabel lama tidak ada)
        if (Schema::hasTable('aq_plans') && ! Schema::hasTable('aq_mst_plans')) {
            Schema::rename('aq_plans', 'aq_mst_plans');
        }

        if (Schema::hasTable('aq_vouchers') && ! Schema::hasTable('aq_mst_vouchers')) {
            Schema::rename('aq_vouchers', 'aq_mst_vouchers');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('aq_mst_plans') && ! Schema::hasTable('aq_plans')) {
            Schema::rename('aq_mst_plans', 'aq_plans');
        }

        if (Schema::hasTable('aq_mst_vouchers') && ! Schema::hasTable('aq_vouchers')) {
            Schema::rename('aq_mst_vouchers', 'aq_vouchers');
        }
    }
};
