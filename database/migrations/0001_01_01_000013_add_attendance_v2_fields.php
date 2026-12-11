<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Presensi v2:
 * - aq_attendances: kaitkan ke order (visit pass) dan catat sumber check-in.
 * - aq_checkin_tokens: QR sekali pakai untuk check-in mandiri di lokasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aq_attendances', function (Blueprint $table) {
            if (! Schema::hasColumn('aq_attendances', 'order_id')) {
                $table->foreignId('order_id')->nullable()->after('membership_id')
                    ->constrained('aq_orders')->nullOnDelete();
            }
            if (! Schema::hasColumn('aq_attendances', 'source')) {
                $table->string('source', 20)->default('member')->after('note');
            }
            if (! Schema::hasColumn('aq_attendances', 'checked_in_by')) {
                $table->string('checked_in_by', 100)->nullable()->after('source');
            }
            if (! Schema::hasColumn('aq_attendances', 'checked_out_by')) {
                $table->string('checked_out_by', 100)->nullable()->after('checked_in_by');
            }
        });

        Schema::create('aq_checkin_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->string('purpose', 20)->default('checkin');
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->foreignId('used_by')->nullable()->constrained('aq_users')->nullOnDelete();
            $table->timestamps();

            $table->index(['purpose', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aq_checkin_tokens');

        Schema::table('aq_attendances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('order_id');
            $table->dropColumn(['source', 'checked_in_by', 'checked_out_by']);
        });
    }
};
