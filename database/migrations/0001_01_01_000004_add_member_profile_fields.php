<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aq_users', function (Blueprint $table) {
            if (! Schema::hasColumn('aq_users', 'birth_date')) {
                $table->date('birth_date')->nullable()->after('gender');
            }
            if (! Schema::hasColumn('aq_users', 'weight_kg')) {
                $table->decimal('weight_kg', 5, 2)->nullable()->after('birth_date');
            }
            if (! Schema::hasColumn('aq_users', 'height_cm')) {
                $table->decimal('height_cm', 5, 2)->nullable()->after('weight_kg');
            }
            if (! Schema::hasColumn('aq_users', 'address')) {
                $table->text('address')->nullable()->after('height_cm');
            }

            if (! Schema::hasColumn('aq_users', 'emergency_name')) {
                $table->string('emergency_name')->nullable()->after('address');
            }
            if (! Schema::hasColumn('aq_users', 'emergency_relation')) {
                $table->string('emergency_relation', 60)->nullable()->after('emergency_name');
            }
            if (! Schema::hasColumn('aq_users', 'emergency_phone')) {
                $table->string('emergency_phone', 20)->nullable()->after('emergency_relation');
            }

            if (! Schema::hasColumn('aq_users', 'health_conditions')) {
                $table->json('health_conditions')->nullable()->after('emergency_phone');
            }
            if (! Schema::hasColumn('aq_users', 'health_notes')) {
                $table->text('health_notes')->nullable()->after('health_conditions');
            }
            if (! Schema::hasColumn('aq_users', 'on_medication')) {
                $table->boolean('on_medication')->nullable()->after('health_notes');
            }
            if (! Schema::hasColumn('aq_users', 'activity_level')) {
                $table->string('activity_level', 20)->nullable()->after('on_medication');
            }

            if (! Schema::hasColumn('aq_users', 'goals')) {
                $table->json('goals')->nullable()->after('activity_level');
            }
            if (! Schema::hasColumn('aq_users', 'goals_notes')) {
                $table->text('goals_notes')->nullable()->after('goals');
            }
            if (! Schema::hasColumn('aq_users', 'preferred_times')) {
                $table->json('preferred_times')->nullable()->after('goals_notes');
            }

            if (! Schema::hasColumn('aq_users', 'preferred_start_date')) {
                $table->date('preferred_start_date')->nullable()->after('preferred_times');
            }
            if (! Schema::hasColumn('aq_users', 'interested_plan_code')) {
                $table->string('interested_plan_code', 40)->nullable()->after('preferred_start_date');
            }

            if (! Schema::hasColumn('aq_users', 'terms_accepted')) {
                $table->boolean('terms_accepted')->default(false)->after('interested_plan_code');
            }
            if (! Schema::hasColumn('aq_users', 'terms_accepted_at')) {
                $table->timestamp('terms_accepted_at')->nullable()->after('terms_accepted');
            }
            if (! Schema::hasColumn('aq_users', 'terms_version')) {
                $table->string('terms_version', 20)->nullable()->after('terms_accepted_at');
            }

            if (! Schema::hasColumn('aq_users', 'profile_completed_at')) {
                $table->timestamp('profile_completed_at')->nullable()->after('terms_version');
            }
        });

        if (! Schema::hasTable('aq_email_logs')) {
            Schema::create('aq_email_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('aq_users')->nullOnDelete();
                $table->string('to_email');
                $table->string('subject');
                $table->string('template', 60)->nullable();
                $table->enum('status', ['queued', 'sent', 'failed'])->default('queued');
                $table->text('error')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('aq_email_logs');

        Schema::table('aq_users', function (Blueprint $table) {
            $table->dropColumn([
                'birth_date', 'weight_kg', 'height_cm', 'address',
                'emergency_name', 'emergency_relation', 'emergency_phone',
                'health_conditions', 'health_notes', 'on_medication', 'activity_level',
                'goals', 'goals_notes', 'preferred_times',
                'preferred_start_date', 'interested_plan_code',
                'terms_accepted', 'terms_accepted_at', 'terms_version',
                'profile_completed_at',
            ]);
        });
    }
};
