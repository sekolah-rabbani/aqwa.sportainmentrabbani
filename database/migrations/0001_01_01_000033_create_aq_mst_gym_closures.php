<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penutupan gym: libur nasional, maintenance, acara internal, dll.
 *
 * Satu baris bisa menutup penuh (is_all_day = true) atau hanya sebagian jam
 * (mis. cleaning 13.00–15.00). Rentang tanggal mendukung libur beberapa hari.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('aq_mst_gym_closures')) {
            return;
        }

        Schema::create('aq_mst_gym_closures', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('type', 20)->default('holiday');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('start_time', 5)->nullable();
            $table->string('end_time', 5)->nullable();
            $table->boolean('is_all_day')->default(true);
            $table->boolean('is_active')->default(true);
            $table->string('created_by', 100)->nullable();
            $table->string('updated_by', 100)->nullable();
            $table->timestamps();

            $table->index(['start_date', 'end_date', 'is_active'], 'aq_gym_closures_range_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aq_mst_gym_closures');
    }
};
