<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Simpan URL gambar selain path.
 *
 * Tanda tangan & foto member di-upload dari project yang berbeda
 * (aqwa untuk tanda tangan, sportainment untuk foto), jadi file fisiknya
 * hanya ada di salah satu project. Dengan menyimpan URL publik, project
 * lain bisa mengambil gambar lewat HTTP.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aq_users', function (Blueprint $table) {
            if (! Schema::hasColumn('aq_users', 'signature_url')) {
                $table->string('signature_url', 500)->nullable()->after('signature_path');
            }

            if (! Schema::hasColumn('aq_users', 'member_photo_url')) {
                $table->string('member_photo_url', 500)->nullable()->after('member_photo_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('aq_users', function (Blueprint $table) {
            $table->dropColumn(['signature_url', 'member_photo_url']);
        });
    }
};
