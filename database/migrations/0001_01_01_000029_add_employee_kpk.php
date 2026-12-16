<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * KPK (Kredit Pembelanjaan Karyawan) — pembayaran membership 1 bulan yang
 * ditanggung Yayasan Rabbani lewat potong gaji karyawan.
 *
 * Tabel aq_employee_links menyimpan relasi NIK karyawan (DB internal HR)
 * dengan akun AQWA. Satu NIK boleh dipakai maksimal 2 akun AQWA (karyawan
 * sendiri + 1 keluarga), sesuai aturan HR.
 *
 * Data karyawan TIDAK disalin ke sini — hanya NIK yang disimpan, supaya
 * perubahan status kontrak di HR langsung terpakai tanpa sinkronisasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('aq_employee_links')) {
            Schema::create('aq_employee_links', function (Blueprint $table) {
                $table->id();

                // NIK karyawan di DB internal (hr_karyawan.nik).
                $table->string('nik', 30);

                // Akun AQWA yang memakai NIK ini.
                $table->foreignId('user_id')->constrained('aq_users')->cascadeOnDelete();

                // Hubungan pemakai NIK: karyawan itu sendiri atau keluarganya.
                $table->string('relation', 30)->default('self');

                // Nama karyawan saat link dibuat, untuk arsip kalau NIK hilang
                // dari HR (mis. karyawan resign dan datanya dihapus).
                $table->string('employee_name', 150)->nullable();

                // Email karyawan saat link dibuat (mst_email_karyawan).
                $table->string('employee_email', 150)->nullable();

                $table->timestamps();

                // Satu akun hanya boleh terhubung ke satu NIK.
                $table->unique('user_id');
                $table->index('nik');
            });
        }

        // Kolom KPK di pesanan.
        Schema::table('aq_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('aq_orders', 'employee_nik')) {
                $table->string('employee_nik', 30)->nullable()->after('payment_method');
            }

            if (! Schema::hasColumn('aq_orders', 'employee_name')) {
                $table->string('employee_name', 150)->nullable()->after('employee_nik');
            }

            if (! Schema::hasColumn('aq_orders', 'employee_email')) {
                $table->string('employee_email', 150)->nullable()->after('employee_name');
            }

            // Bulan penagihan KPK (YYYY-MM). Dipakai untuk rekap setoran ke HCD.
            if (! Schema::hasColumn('aq_orders', 'kpk_period')) {
                $table->string('kpk_period', 7)->nullable()->after('employee_email');
            }
        });

        // Metode pembayaran KPK.
        if (Schema::hasTable('aq_mst_payment_methods')) {
            $exists = DB::table('aq_mst_payment_methods')->where('code', 'kpk')->exists();

            if (! $exists) {
                DB::table('aq_mst_payment_methods')->insert([
                    'code' => 'kpk',
                    'name' => 'KPK (Kredit Pembelanjaan Karyawan)',
                    'type' => 'kpk',
                    'is_available' => 1,
                    'sort_order' => 6,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('aq_mst_payment_methods')) {
            DB::table('aq_mst_payment_methods')->where('code', 'kpk')->delete();
        }

        Schema::table('aq_orders', function (Blueprint $table) {
            foreach (['kpk_period', 'employee_email', 'employee_name', 'employee_nik'] as $column) {
                if (Schema::hasColumn('aq_orders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::dropIfExists('aq_employee_links');
    }
};
