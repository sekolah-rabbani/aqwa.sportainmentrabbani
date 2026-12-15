<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perbaiki aq_orders.verified_by agar menunjuk ke tabel users.
 *
 * Admin yang memverifikasi pembayaran adalah user dari tabel `users`
 * (admin Sportainment), bukan member AQWA di `aq_users`. Foreign key lama
 * salah arah dan kolomnya tidak pernah diisi (selalu NULL).
 *
 * Langkah:
 *  1. Lepas foreign key lama.
 *  2. Kosongkan nilai lama (semuanya NULL, jadi aman).
 *  3. Pasang foreign key baru ke users.id, nullOnDelete.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('aq_orders', 'verified_by')) {
            return;
        }

        // 1. Lepas FK lama kalau masih ada.
        $this->dropForeignIfExists('aq_orders', 'aq_orders_verified_by_foreign');

        // 2. Pastikan tidak ada nilai yatim yang menunjuk aq_users.
        DB::table('aq_orders')->update(['verified_by' => null]);

        // 3. Samakan tipe kolom dengan users.id (int signed, bukan unsigned).
        Schema::table('aq_orders', function (Blueprint $table) {
            $table->integer('verified_by')->nullable()->change();
        });

        // 4. Pasang FK baru ke users.
        Schema::table('aq_orders', function (Blueprint $table) {
            $table->foreign('verified_by')
                ->references('id')->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        $this->dropForeignIfExists('aq_orders', 'aq_orders_verified_by_foreign');

        DB::table('aq_orders')->update(['verified_by' => null]);

        Schema::table('aq_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('verified_by')->nullable()->change();
        });

        Schema::table('aq_orders', function (Blueprint $table) {
            $table->foreign('verified_by')
                ->references('id')->on('aq_users')
                ->nullOnDelete();
        });
    }

    /**
     * Lepas foreign key kalau ada (aman dijalankan berulang).
     */
    protected function dropForeignIfExists(string $table, string $name): void
    {
        $exists = DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', $table)
            ->where('CONSTRAINT_NAME', $name)
            ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
            ->exists();

        if ($exists) {
            Schema::table($table, function (Blueprint $t) use ($name) {
                $t->dropForeign($name);
            });
        }
    }
};
