<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pembayaran bertahap (split payment).
 *
 * Satu pesanan bisa dibayar dengan beberapa metode. Contoh: tagihan Rp550.000
 * dibayar Rp200.000 tunai di tempat, sisanya Rp350.000 transfer bank.
 *
 * Rincian tiap pembayaran disimpan di aq_order_payments. Ringkasannya
 * disimpan di aq_orders supaya query daftar pesanan tetap ringan:
 *
 *   paid_total      jumlah yang sudah dibayar (semua baris berstatus paid)
 *   payment_status  unpaid | partial | paid | overpaid
 *
 * Membership TIDAK aktif otomatis saat sebagian — admin memutuskan lewat
 * centang "aktifkan sekarang" di halaman verifikasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('aq_order_payments')) {
            Schema::create('aq_order_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('aq_orders')->cascadeOnDelete();

                // Metode yang dipakai untuk baris ini (kode di aq_mst_payment_methods).
                $table->string('method_code', 40)->nullable();
                $table->string('method_name', 100)->nullable();   // snapshot nama saat dicatat
                $table->string('payment_type', 20)->default('manual'); // cash | manual | tripay | qris_static | employee_credit

                $table->unsignedInteger('amount')->default(0);
                $table->date('paid_at')->nullable();

                $table->string('received_by_name', 100)->nullable();
                $table->string('note', 255)->nullable();
                $table->string('proof_path', 255)->nullable();

                $table->enum('status', ['pending', 'paid', 'void'])->default('paid');

                // Penanda baris hasil migrasi data lama.
                $table->boolean('is_legacy')->default(false);

                $table->timestamps();

                $table->index(['order_id', 'status']);
            });
        }

        Schema::table('aq_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('aq_orders', 'paid_total')) {
                $table->unsignedInteger('paid_total')->default(0)->after('paid_amount');
            }

            if (! Schema::hasColumn('aq_orders', 'payment_status')) {
                $table->string('payment_status', 20)->default('unpaid')->after('paid_total');
            }
        });

        // Migrasi data lama: order yang sudah punya paid_amount dibuatkan
        // satu baris pembayaran supaya rincian tetap konsisten.
        //
        // Catatan: pada database yang kolomnya sudah ada (mis. hasil import
        // production), blok Schema::table di atas tidak berjalan sehingga
        // paid_total tetap 0. Karena itu penghitungan di bawah dilakukan
        // untuk SEMUA order, bukan hanya yang baru dibuatkan baris.
        $now = now();

        DB::table('aq_orders')
            ->whereNotNull('paid_amount')
            ->where('paid_amount', '>', 0)
            ->orderBy('id')
            ->each(function ($order) use ($now) {
                $exists = DB::table('aq_order_payments')->where('order_id', $order->id)->exists();

                if (! $exists) {
                    DB::table('aq_order_payments')->insert([
                        'order_id' => $order->id,
                        'method_code' => $order->payment_method,
                        'method_name' => null,
                        'payment_type' => $order->payment_type ?: 'manual',
                        'amount' => (int) $order->paid_amount,
                        'paid_at' => $order->payment_date ?: ($order->paid_at ? substr((string) $order->paid_at, 0, 10) : null),
                        'received_by_name' => $order->verified_by_name,
                        'note' => $order->amount_note,
                        'proof_path' => $order->proof_path,
                        'status' => 'paid',
                        'is_legacy' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            });

        // Sinkronkan paid_total & payment_status untuk semua order,
        // termasuk yang barisnya sudah ada dari proses sebelumnya.
        DB::table('aq_orders')->orderBy('id')->each(function ($order) {
            $paid = (int) DB::table('aq_order_payments')
                ->where('order_id', $order->id)
                ->where('status', 'paid')
                ->sum('amount');

            $total = (int) $order->total;

            $status = match (true) {
                $paid > $total => 'overpaid',
                $paid === $total && $paid > 0 => 'paid',
                $paid > 0 => 'partial',
                default => 'unpaid',
            };

            DB::table('aq_orders')->where('id', $order->id)->update([
                'paid_total' => $paid,
                'payment_status' => $status,
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aq_order_payments');

        Schema::table('aq_orders', function (Blueprint $table) {
            $table->dropColumn(['paid_total', 'payment_status']);
        });
    }
};
