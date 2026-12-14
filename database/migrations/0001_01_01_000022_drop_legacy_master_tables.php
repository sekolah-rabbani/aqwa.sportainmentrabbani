<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Hapus tabel master versi lama yang tertinggal.
 *
 * Sejarahnya:
 *  - Versi awal memakai nama `aq_plans` dan `aq_vouchers`.
 *  - Migrasi 000008 me-rename keduanya menjadi `aq_mst_plans` dan
 *    `aq_mst_vouchers`.
 *  - Di database yang dimigrasikan bertahap, `aq_plans` dan `aq_vouchers`
 *    sempat dibuat ulang oleh versi migrasi yang lebih lama, sehingga
 *    sekarang ada dua tabel kembar.
 *
 * Aplikasi hanya memakai `aq_mst_plans` dan `aq_mst_vouchers`. Tabel lama
 * tidak dirujuk kode mana pun dan tidak punya foreign key, jadi aman dihapus.
 *
 * Data di tabel lama TIDAK dipindahkan: isinya sudah ada di tabel `aq_mst_*`
 * (kode dan tanggal pembuatannya sama).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Jangan hapus kalau tabel penggantinya belum ada.
        if (Schema::hasTable('aq_mst_plans') && Schema::hasTable('aq_plans')) {
            Schema::drop('aq_plans');
        }

        if (Schema::hasTable('aq_mst_vouchers') && Schema::hasTable('aq_vouchers')) {
            Schema::drop('aq_vouchers');
        }
    }

    public function down(): void
    {
        // Tidak dipulihkan: tabel lama sudah tidak dipakai.
    }
};
