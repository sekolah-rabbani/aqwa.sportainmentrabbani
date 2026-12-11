<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dokumen keanggotaan AQWA.
 *
 * - aq_users: nomor member permanen, tanda tangan digital, foto member,
 *   dan penanda kelengkapan dokumen.
 * - aq_orders: nominal diterima + tanggal transaksi masuk (patokan tanggal
 *   membership), plus jejak verifikasi.
 * - aq_member_documents: arsip lampiran per transaksi (tanpa file PDF,
 *   hanya data supaya bisa digenerate ulang).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aq_users', function (Blueprint $table) {
            if (! Schema::hasColumn('aq_users', 'member_code')) {
                $table->string('member_code', 30)->nullable()->unique()->after('gender');
            }

            if (! Schema::hasColumn('aq_users', 'signature_path')) {
                $table->string('signature_path', 255)->nullable()->after('avatar');
            }

            if (! Schema::hasColumn('aq_users', 'signature_signed_at')) {
                $table->timestamp('signature_signed_at')->nullable()->after('signature_path');
            }

            if (! Schema::hasColumn('aq_users', 'member_photo_path')) {
                $table->string('member_photo_path', 255)->nullable()->after('signature_signed_at');
            }

            if (! Schema::hasColumn('aq_users', 'member_photo_at')) {
                $table->timestamp('member_photo_at')->nullable()->after('member_photo_path');
            }

            if (! Schema::hasColumn('aq_users', 'documents_completed_at')) {
                $table->timestamp('documents_completed_at')->nullable()->after('member_photo_at');
            }
        });

        Schema::table('aq_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('aq_orders', 'paid_amount')) {
                $table->unsignedInteger('paid_amount')->nullable()->after('total');
            }

            if (! Schema::hasColumn('aq_orders', 'payment_date')) {
                $table->date('payment_date')->nullable()->after('paid_amount');
            }

            if (! Schema::hasColumn('aq_orders', 'amount_note')) {
                $table->string('amount_note', 255)->nullable()->after('payment_date');
            }
        });

        if (! Schema::hasTable('aq_member_documents')) {
            Schema::create('aq_member_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('aq_users')->cascadeOnDelete();
                $table->foreignId('order_id')->nullable()->constrained('aq_orders')->nullOnDelete();
                $table->foreignId('membership_id')->nullable()->constrained('aq_memberships')->nullOnDelete();

                // Jenis transaksi: membership | visit
                $table->string('type', 20)->default('membership');

                // Nomor member saat dokumen dibuat (bisa "NON MEMBERSHIP" untuk visit pertama)
                $table->string('member_code_snapshot', 40)->nullable();

                // Data paket saat transaksi
                $table->string('plan_name', 120)->nullable();
                $table->date('period_start')->nullable();
                $table->date('period_end')->nullable();
                $table->unsignedInteger('amount')->nullable();

                // Titimangsa = tanggal pembayaran terverifikasi
                $table->date('issued_date')->nullable();

                // Nomor dokumen berurutan per user
                $table->unsignedInteger('sequence')->default(1);

                $table->timestamps();

                $table->index(['user_id', 'sequence']);
                $table->index(['order_id']);
            });
        }

        // Isi member_code di aq_users dari membership pertama (kalau ada).
        $rows = DB::table('aq_memberships')
            ->select('user_id', 'member_code')
            ->orderBy('id')
            ->get();

        $seen = [];

        foreach ($rows as $row) {
            if (isset($seen[$row->user_id])) {
                continue;
            }

            $seen[$row->user_id] = true;

            DB::table('aq_users')
                ->where('id', $row->user_id)
                ->whereNull('member_code')
                ->update(['member_code' => $row->member_code]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('aq_member_documents');

        Schema::table('aq_orders', function (Blueprint $table) {
            $table->dropColumn(['paid_amount', 'payment_date', 'amount_note']);
        });

        Schema::table('aq_users', function (Blueprint $table) {
            $table->dropColumn([
                'member_code',
                'signature_path',
                'signature_signed_at',
                'member_photo_path',
                'member_photo_at',
                'documents_completed_at',
            ]);
        });
    }
};
