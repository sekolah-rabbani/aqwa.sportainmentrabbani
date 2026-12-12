<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('aq_mst_plans')) {
            Schema::create('aq_mst_plans', function (Blueprint $table) {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('name');
                $table->unsignedTinyInteger('duration_months');
                $table->unsignedInteger('price');
                $table->unsignedInteger('compare_price')->nullable();
                $table->text('description')->nullable();
                $table->json('features')->nullable();
                $table->boolean('is_popular')->default(false);
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('aq_memberships')) {
            Schema::create('aq_memberships', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('aq_users')->cascadeOnDelete();
                $table->foreignId('plan_id')->nullable()->constrained('aq_mst_plans')->nullOnDelete();
                $table->string('member_code', 30)->unique();
                $table->date('starts_at');
                $table->date('ends_at');
                $table->enum('status', ['pending', 'active', 'expired', 'cancelled'])->default('pending');
                $table->timestamps();

                $table->index(['user_id', 'status']);
            });
        }

        if (! Schema::hasTable('aq_orders')) {
            Schema::create('aq_orders', function (Blueprint $table) {
                $table->id();
                $table->string('reference', 40)->unique();
                $table->foreignId('user_id')->constrained('aq_users')->cascadeOnDelete();
                $table->foreignId('plan_id')->constrained('aq_mst_plans');
                $table->unsignedInteger('amount');
                $table->unsignedInteger('fee')->default(0);
                $table->unsignedInteger('total')->default(0);
                $table->enum('status', ['unpaid', 'paid', 'failed', 'expired', 'refunded'])->default('unpaid');
                $table->string('payment_method', 40)->nullable();
                $table->string('payment_channel', 40)->nullable();
                $table->string('tripay_reference', 60)->nullable();
                $table->string('checkout_url', 500)->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->json('meta')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status']);
            });
        }

        if (! Schema::hasTable('aq_payments')) {
            Schema::create('aq_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('aq_orders')->cascadeOnDelete();
                $table->string('provider', 30)->default('tripay');
                $table->string('provider_reference', 60)->nullable();
                $table->string('method', 40)->nullable();
                $table->unsignedInteger('amount');
                $table->unsignedInteger('fee_merchant')->default(0);
                $table->unsignedInteger('fee_customer')->default(0);
                $table->unsignedInteger('total_fee')->default(0);
                $table->unsignedInteger('amount_received')->default(0);
                $table->enum('status', ['pending', 'paid', 'failed', 'expired', 'refund'])->default('pending');
                $table->json('raw_payload')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();

                $table->index(['order_id', 'status']);
            });
        }

        if (! Schema::hasTable('aq_attendances')) {
            Schema::create('aq_attendances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('aq_users')->cascadeOnDelete();
                $table->foreignId('membership_id')->nullable()->constrained('aq_memberships')->nullOnDelete();
                $table->date('date');
                $table->timestamp('checked_in_at')->nullable();
                $table->timestamp('checked_out_at')->nullable();
                $table->string('note')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'date']);
            });
        }

        if (! Schema::hasTable('aq_settings')) {
            Schema::create('aq_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 60)->unique();
                $table->text('value')->nullable();
                $table->string('type', 20)->default('string');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('aq_settings');
        Schema::dropIfExists('aq_attendances');
        Schema::dropIfExists('aq_payments');
        Schema::dropIfExists('aq_orders');
        Schema::dropIfExists('aq_memberships');
        Schema::dropIfExists('aq_mst_plans');
    }
};
