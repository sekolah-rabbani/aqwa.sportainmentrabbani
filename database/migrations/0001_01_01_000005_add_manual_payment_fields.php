<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aq_orders', function (Blueprint $table) {
            $table->string('payment_type', 20)->default('tripay')->after('status');
            $table->unsignedInteger('base_amount')->nullable()->after('amount');
            $table->unsignedSmallInteger('unique_code')->nullable()->after('base_amount');
            $table->string('proof_path')->nullable()->after('checkout_url');
            $table->timestamp('claimed_paid_at')->nullable()->after('paid_at');
            $table->timestamp('verified_at')->nullable()->after('claimed_paid_at');
            $table->foreignId('verified_by')->nullable()->after('verified_at')
                ->constrained('aq_users')->nullOnDelete();
            $table->text('admin_note')->nullable()->after('verified_by');

            $table->index(['payment_type', 'unique_code']);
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
