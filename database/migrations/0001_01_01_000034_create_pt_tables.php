<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Personal Trainer (PT).
 *
 * Skema:
 *  - Paket PT disimpan di aq_mst_plans dengan type = 'pt'.
 *    Kolom tambahan: session_count (jumlah sesi) & validity_months (masa berlaku).
 *  - aq_orders dapat kolom pt_plan_id + pt_amount supaya satu order bisa
 *    berisi membership + paket PT sekaligus.
 *  - aq_pt_trainers: data Personal Trainer (nama, gender, kontak, foto).
 *  - aq_pt_packages: paket PT yang dibeli member (hasil verifikasi order).
 *  - aq_pt_sessions: jadwal & presensi tiap sesi PT.
 */
return new class extends Migration
{
    public function up(): void
    {
        /* ---------------------------------------------------------
         | Paket PT di aq_mst_plans
         | --------------------------------------------------------- */
        Schema::table('aq_mst_plans', function (Blueprint $table) {
            if (! Schema::hasColumn('aq_mst_plans', 'session_count')) {
                $table->unsignedSmallInteger('session_count')->nullable()->after('duration_months');
            }

            if (! Schema::hasColumn('aq_mst_plans', 'validity_months')) {
                $table->unsignedSmallInteger('validity_months')->nullable()->after('session_count');
            }

            if (! Schema::hasColumn('aq_mst_plans', 'session_duration_minutes')) {
                $table->unsignedSmallInteger('session_duration_minutes')->default(60)->after('validity_months');
            }
        });

        /* ---------------------------------------------------------
         | Order: paket PT yang ikut dibeli
         | --------------------------------------------------------- */
        Schema::table('aq_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('aq_orders', 'pt_plan_id')) {
                $table->unsignedBigInteger('pt_plan_id')->nullable()->after('plan_id')->index();
            }

            if (! Schema::hasColumn('aq_orders', 'pt_amount')) {
                $table->unsignedInteger('pt_amount')->default(0)->after('pt_plan_id');
            }
        });

        /* ---------------------------------------------------------
         | Personal Trainer
         | --------------------------------------------------------- */
        if (! Schema::hasTable('aq_pt_trainers')) {
            Schema::create('aq_pt_trainers', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->enum('gender', ['ikhwan', 'akhwat']);
                $table->string('phone', 20);
                $table->string('email', 150)->nullable();
                $table->string('photo_path', 255)->nullable();
                $table->string('photo_url', 500)->nullable();
                $table->text('bio')->nullable();
                $table->string('specialization', 150)->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(0);
                // Akun admin sportainment (users.id) kalau PT punya login sendiri.
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->timestamps();

                $table->index(['is_active', 'gender', 'sort_order']);
            });
        }

        /* ---------------------------------------------------------
         | Paket PT yang dimiliki member (setelah order lunas)
         | --------------------------------------------------------- */
        if (! Schema::hasTable('aq_pt_packages')) {
            Schema::create('aq_pt_packages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('aq_users')->cascadeOnDelete();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->unsignedBigInteger('plan_id')->nullable()->index();
                $table->unsignedBigInteger('trainer_id')->nullable()->index();

                $table->string('package_name', 150);
                $table->unsignedSmallInteger('total_sessions');
                $table->unsignedSmallInteger('used_sessions')->default(0);
                $table->unsignedSmallInteger('session_duration_minutes')->default(60);

                $table->date('starts_at');
                $table->date('expires_at');
                $table->enum('status', ['pending', 'active', 'completed', 'expired', 'cancelled'])
                    ->default('pending');

                $table->timestamp('assigned_at')->nullable();
                $table->string('assigned_by', 100)->nullable();
                $table->text('note')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status']);
                $table->index(['expires_at', 'status']);
            });
        }

        /* ---------------------------------------------------------
         | Sesi PT (jadwal + presensi)
         | --------------------------------------------------------- */
        if (! Schema::hasTable('aq_pt_sessions')) {
            Schema::create('aq_pt_sessions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pt_package_id')->constrained('aq_pt_packages')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('aq_users')->cascadeOnDelete();
                $table->unsignedBigInteger('trainer_id')->nullable()->index();

                $table->unsignedSmallInteger('session_no');
                $table->date('session_date');
                $table->string('start_time', 5)->nullable();
                $table->string('end_time', 5)->nullable();
                $table->unsignedSmallInteger('duration_minutes')->default(60);

                $table->enum('status', ['scheduled', 'ongoing', 'done', 'missed', 'cancelled'])
                    ->default('scheduled');

                $table->timestamp('checked_in_at')->nullable();
                $table->timestamp('checked_out_at')->nullable();
                $table->string('checked_in_by', 100)->nullable();
                $table->string('checked_out_by', 100)->nullable();

                $table->text('note')->nullable();
                $table->text('trainer_note')->nullable();
                $table->string('created_by', 100)->nullable();
                $table->timestamps();

                $table->index(['pt_package_id', 'status']);
                $table->index(['session_date', 'status']);
                $table->index(['user_id', 'session_date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('aq_pt_sessions');
        Schema::dropIfExists('aq_pt_packages');
        Schema::dropIfExists('aq_pt_trainers');

        Schema::table('aq_orders', function (Blueprint $table) {
            if (Schema::hasColumn('aq_orders', 'pt_plan_id')) {
                $table->dropColumn('pt_plan_id');
            }

            if (Schema::hasColumn('aq_orders', 'pt_amount')) {
                $table->dropColumn('pt_amount');
            }
        });

        Schema::table('aq_mst_plans', function (Blueprint $table) {
            foreach (['session_count', 'validity_months', 'session_duration_minutes'] as $col) {
                if (Schema::hasColumn('aq_mst_plans', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
