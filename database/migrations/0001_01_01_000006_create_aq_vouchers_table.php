<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('aq_mst_vouchers')) {
            Schema::create('aq_mst_vouchers', function (Blueprint $table) {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('name')->nullable();
                $table->enum('type', ['percent', 'fixed'])->default('percent');
                $table->unsignedInteger('value');
                $table->unsignedInteger('max_discount')->nullable();
                $table->unsignedInteger('min_purchase')->nullable();
                $table->unsignedSmallInteger('quota')->nullable();
                $table->unsignedSmallInteger('used_count')->default(0);
                $table->unsignedSmallInteger('per_user_limit')->default(1);
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['is_active', 'starts_at', 'ends_at']);
            });
        }

        Schema::table('aq_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('aq_orders', 'voucher_id')) {
                $table->foreignId('voucher_id')->nullable()->after('plan_id')
                    ->constrained('aq_mst_vouchers')->nullOnDelete();
            }
            if (! Schema::hasColumn('aq_orders', 'voucher_code')) {
                $table->string('voucher_code', 40)->nullable()->after('voucher_id');
            }
            if (! Schema::hasColumn('aq_orders', 'discount')) {
                $table->unsignedInteger('discount')->default(0)->after('base_amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('aq_orders', function (Blueprint $table) {
            $table->dropForeign(['voucher_id']);
            $table->dropColumn(['voucher_id', 'voucher_code', 'discount']);
        });

        Schema::dropIfExists('aq_mst_vouchers');
    }
};
