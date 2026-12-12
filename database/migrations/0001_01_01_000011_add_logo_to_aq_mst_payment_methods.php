<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('aq_mst_payment_methods')) {
            return;
        }

        if (Schema::hasColumn('aq_mst_payment_methods', 'logo')) {
            return;
        }

        Schema::table('aq_mst_payment_methods', function (Blueprint $table) {
            // logo bank / metode (path relatif, mis. assets/img/bank/bca-syariah.svg)
            $table->string('logo')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('aq_mst_payment_methods', function (Blueprint $table) {
            $table->dropColumn('logo');
        });
    }
};
