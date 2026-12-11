<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nomor member sekarang permanen per user (disimpan di aq_users.member_code).
 *
 * Karena satu user bisa punya banyak baris membership (perpanjangan),
 * kolom aq_memberships.member_code tidak boleh unik lagi — cukup index biasa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aq_memberships', function (Blueprint $table) {
            // Index pengganti harus dibuat dulu sebelum unique dihapus.
            $table->index('member_code', 'aq_memberships_member_code_index');
        });

        Schema::table('aq_memberships', function (Blueprint $table) {
            $table->dropUnique('aq_memberships_member_code_unique');
        });
    }

    public function down(): void
    {
        Schema::table('aq_memberships', function (Blueprint $table) {
            $table->dropIndex('aq_memberships_member_code_index');
        });

        Schema::table('aq_memberships', function (Blueprint $table) {
            $table->unique('member_code', 'aq_memberships_member_code_unique');
        });
    }
};
