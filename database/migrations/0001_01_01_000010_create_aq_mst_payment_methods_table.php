<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('aq_mst_payment_methods')) {
            return;
        }

        Schema::create('aq_mst_payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();

            // bank_transfer | qris | tripay
            $table->string('type', 20)->default('bank_transfer');

            $table->string('name');                       // "BCA Syariah", "QRIS", "Virtual Account"
            $table->string('description')->nullable();    // teks kecil di kartu

            // untuk type = tripay: va | ewallet | qris
            $table->string('group_key', 20)->nullable();

            // untuk type = bank_transfer
            $table->string('bank_name')->nullable();
            $table->string('account_number', 40)->nullable();
            $table->string('account_holder')->nullable();

            // untuk type = qris (path relatif, mis. assets/img/qris-statis.png)
            $table->string('image')->nullable();
            $table->string('merchant_name')->nullable();

            $table->text('instructions')->nullable();

            // is_tampilkan: muncul di halaman checkout
            $table->boolean('is_visible')->default(true);
            // is_tersedia: bisa dipakai sekarang (kalau 0 -> tampil tapi disabled)
            $table->boolean('is_available')->default(true);

            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_visible', 'is_available', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aq_mst_payment_methods');
    }
};
