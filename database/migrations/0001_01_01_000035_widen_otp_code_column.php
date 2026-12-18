<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Perluas kolom OTP untuk menyimpan hash kode.
 *
 * Sebelumnya otp_code varchar(10) — cukup untuk kode mentah, tapi tidak
 * cukup untuk hash SHA-256 (64 karakter). Menyimpan hash lebih aman:
 * kalau database bocor, kode asli tidak bisa dibaca.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aq_users', function (Blueprint $table) {
            $table->string('otp_code', 64)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('aq_users', function (Blueprint $table) {
            $table->string('otp_code', 10)->nullable()->change();
        });
    }
};
