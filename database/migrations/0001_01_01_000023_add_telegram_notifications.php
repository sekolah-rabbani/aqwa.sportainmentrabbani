<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Log pengiriman Telegram + key pengaturan untuk bot.
 *
 * Semua nilai disimpan di aq_settings supaya bisa diubah dari halaman admin
 * tanpa deploy ulang. Selama token/group masih kosong, pengiriman dilewati
 * dengan aman (tidak error).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('aq_telegram_logs')) {
            Schema::create('aq_telegram_logs', function (Blueprint $table) {
                $table->id();
                $table->string('channel', 20)->default('admin');   // admin | developer
                $table->string('event', 60)->nullable();           // mis. order.paid
                $table->string('chat_id', 60)->nullable();
                $table->text('message')->nullable();
                $table->string('status', 20)->default('queued');   // queued | sent | failed | skipped
                $table->text('error')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();

                $table->index(['channel', 'status']);
                $table->index('event');
            });
        }

        $now = now();

        $defaults = [
            // Token bot dari @BotFather. Kosong = Telegram dimatikan.
            ['key' => 'telegram_bot_token', 'value' => '', 'type' => 'string'],
            ['key' => 'telegram_bot_username', 'value' => '', 'type' => 'string'],

            // Group ID (boleh negatif, mis. -1001234567890).
            ['key' => 'telegram_admin_chat_id', 'value' => '', 'type' => 'string'],
            ['key' => 'telegram_developer_chat_id', 'value' => '', 'type' => 'string'],

            // Saklar per kanal.
            ['key' => 'telegram_admin_enabled', 'value' => '1', 'type' => 'boolean'],
            ['key' => 'telegram_developer_enabled', 'value' => '1', 'type' => 'boolean'],

            // Kirim juga error aplikasi ke grup developer.
            ['key' => 'telegram_error_alerts', 'value' => '1', 'type' => 'boolean'],
        ];

        foreach ($defaults as $row) {
            $exists = DB::table('aq_settings')->where('key', $row['key'])->exists();

            if (! $exists) {
                DB::table('aq_settings')->insert($row + [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('aq_telegram_logs');

        DB::table('aq_settings')->whereIn('key', [
            'telegram_bot_token',
            'telegram_bot_username',
            'telegram_admin_chat_id',
            'telegram_developer_chat_id',
            'telegram_admin_enabled',
            'telegram_developer_enabled',
            'telegram_error_alerts',
        ])->delete();
    }
};
