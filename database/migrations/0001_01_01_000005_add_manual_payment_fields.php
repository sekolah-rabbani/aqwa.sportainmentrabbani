<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aq_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('aq_orders', 'payment_type')) {
                $table->string('payment_type', 20)->default('tripay')->after('status');
            }
            if (! Schema::hasColumn('aq_orders', 'base_amount')) {
                $table->unsignedInteger('base_amount')->nullable()->after('amount');
            }
            if (! Schema::hasColumn('aq_orders', 'unique_code')) {
                $table->unsignedSmallInteger('unique_code')->nullable()->after('base_amount');
            }
            if (! Schema::hasColumn('aq_orders', 'proof_path')) {
                $table->string('proof_path')->nullable()->after('checkout_url');
            }
            if (! Schema::hasColumn('aq_orders', 'claimed_paid_at')) {
                $table->timestamp('claimed_paid_at')->nullable()->after('paid_at');
            }
            if (! Schema::hasColumn('aq_orders', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('claimed_paid_at');
            }
            if (! Schema::hasColumn('aq_orders', 'verified_by')) {
                $table->foreignId('verified_by')->nullable()->after('verified_at')
                    ->constrained('aq_users')->nullOnDelete();
            }
            if (! Schema::hasColumn('aq_orders', 'admin_note')) {
                $table->text('admin_note')->nullable()->after('verified_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('aq_orders', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
            $table->dropIndex(['payment_type', 'unique_code']);
            $table->dropColumn([
                'payment_type', 'base_amount', 'unique_code', 'proof_path',
                'claimed_paid_at', 'verified_at', 'verified_by', 'admin_note',
            ]);
        });
    }
};
