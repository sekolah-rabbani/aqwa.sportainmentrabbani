<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Deklarasi hubungan + persetujuan admin untuk relasi NIK karyawan.
 *
 * Sebelumnya sistem menebak "karyawan" atau "keluarga" hanya dari urutan
 * pendaftaran (akun pertama = karyawan). Itu tidak akurat: kalau istri
 * mendaftar lebih dulu, dia tercatat sebagai karyawan.
 *
 * Sekarang member WAJIB mendeklarasikan hubungannya sendiri, dan admin
 * memverifikasi sebelum pembayaran KPK boleh diverifikasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aq_employee_links', function (Blueprint $table) {
            // Status persetujuan admin.
            //  pending  = menunggu verifikasi admin
            //  approved = disetujui, KPK boleh dipakai
            //  rejected = ditolak, KPK tidak boleh dipakai
            if (! Schema::hasColumn('aq_employee_links', 'status')) {
                $table->string('status', 20)->default('pending')->after('relation');
            }

            // Nama yang diketik member saat mendeklarasikan hubungan.
            if (! Schema::hasColumn('aq_employee_links', 'declared_name')) {
                $table->string('declared_name', 150)->nullable()->after('status');
            }

            // Hasil pencocokan nama akun dengan nama di hr_karyawan.
            //  exact = sama persis, similar = mirip, different = beda
            if (! Schema::hasColumn('aq_employee_links', 'name_match')) {
                $table->string('name_match', 20)->nullable()->after('declared_name');
            }

            if (! Schema::hasColumn('aq_employee_links', 'reviewed_at')) {
                $table->timestamp('reviewed_at')->nullable()->after('name_match');
            }

            if (! Schema::hasColumn('aq_employee_links', 'reviewed_by')) {
                $table->string('reviewed_by', 150)->nullable()->after('reviewed_at');
            }

            if (! Schema::hasColumn('aq_employee_links', 'review_note')) {
                $table->text('review_note')->nullable()->after('reviewed_by');
            }
        });

        // Data lama: anggap sudah disetujui supaya tidak memblokir member
        // yang sudah terlanjur terhubung sebelum fitur ini ada.
        DB::table('aq_employee_links')
            ->whereNull('status')
            ->orWhere('status', '')
            ->update([
                'status' => 'approved',
                'reviewed_at' => now(),
                'reviewed_by' => 'sistem (migrasi)',
                'review_note' => 'Disetujui otomatis saat migrasi fitur deklarasi hubungan.',
            ]);

        // Lengkapi declared_name dari arsip employee_name kalau kosong.
        DB::table('aq_employee_links')
            ->whereNull('declared_name')
            ->update(['declared_name' => DB::raw('employee_name')]);
    }

    public function down(): void
    {
        Schema::table('aq_employee_links', function (Blueprint $table) {
            foreach (['review_note', 'reviewed_by', 'reviewed_at', 'name_match', 'declared_name', 'status'] as $column) {
                if (Schema::hasColumn('aq_employee_links', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
