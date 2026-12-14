<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\TelegramLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Kirim pesan ke grup Telegram lewat Bot API.
 *
 * Semua kredensial dibaca dari aq_settings supaya bisa diubah dari halaman
 * admin tanpa deploy ulang:
 *
 *   telegram_bot_token          token dari @BotFather
 *   telegram_admin_chat_id      group ID untuk info operasional
 *   telegram_developer_chat_id  group ID untuk error & log teknis
 *   telegram_admin_enabled      saklar kanal admin
 *   telegram_developer_enabled  saklar kanal developer
 *   telegram_error_alerts       kirim error aplikasi ke developer
 *
 * Kalau token atau chat ID masih kosong, pengiriman dilewati dengan aman
 * (dicatat sebagai "skipped"), jadi fitur lain tidak pernah ikut gagal.
 */
class TelegramService
{
    public const CHANNEL_ADMIN = 'admin';

    public const CHANNEL_DEVELOPER = 'developer';

    /**
     * Kirim pesan ke salah satu kanal.
     *
     * @param  string  $channel  admin | developer
     * @param  string  $text  isi pesan (HTML sederhana didukung)
     * @param  string|null  $event  penanda asal pesan, mis. "order.paid"
     */
    public function send(string $channel, string $text, ?string $event = null): bool
    {
        $chatId = $this->chatIdFor($channel);

        $log = TelegramLog::create([
            'channel' => $channel,
            'event' => $event,
            'chat_id' => $chatId,
            'message' => $text,
            'status' => 'queued',
        ]);

        if (! $this->enabled($channel)) {
            $log->update(['status' => 'skipped', 'error' => 'Kanal dimatikan di pengaturan.']);

            return false;
        }

        $token = trim((string) Setting::get('telegram_bot_token', ''));

        if ($token === '' || $chatId === '') {
            $log->update([
                'status' => 'skipped',
                'error' => $token === ''
                    ? 'Token bot Telegram belum diisi.'
                    : 'Chat ID grup belum diisi.',
            ]);

            return false;
        }

        try {
            $response = Http::timeout(10)
                ->asForm()
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $text,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ]);

            if ($response->successful() && $response->json('ok') === true) {
                $log->update(['status' => 'sent', 'sent_at' => now()]);

                return true;
            }

            $log->update([
                'status' => 'failed',
                'error' => mb_substr((string) ($response->json('description') ?? $response->body()), 0, 500),
            ]);

            return false;
        } catch (Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error' => mb_substr($e->getMessage(), 0, 500),
            ]);

            Log::warning('Telegram gagal dikirim', [
                'channel' => $channel,
                'event' => $event,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Kirim ke grup admin (info operasional: pendaftaran, pesanan, check-in).
     */
    public function toAdmin(string $text, ?string $event = null): bool
    {
        return $this->send(self::CHANNEL_ADMIN, $text, $event);
    }

    /**
     * Kirim ke grup developer (error, log teknis).
     */
    public function toDeveloper(string $text, ?string $event = null): bool
    {
        return $this->send(self::CHANNEL_DEVELOPER, $text, $event);
    }

    /**
     * Kirim error aplikasi ke grup developer (kalau diaktifkan).
     */
    public function alertError(Throwable $e, array $context = []): bool
    {
        if (! (bool) Setting::get('telegram_error_alerts', true)) {
            return false;
        }

        $lines = [
            '<b>⚠️ Error AQWA</b>',
            '',
            '<b>Pesan</b>: '.$this->escape(mb_substr($e->getMessage(), 0, 400)),
            '<b>Jenis</b>: '.$this->escape(class_basename($e)),
            '<b>Lokasi</b>: '.$this->escape(basename($e->getFile()).':'.$e->getLine()),
        ];

        if ($context !== []) {
            $lines[] = '';
            $lines[] = '<b>Konteks</b>';

            foreach ($context as $key => $value) {
                $lines[] = '• '.$this->escape((string) $key).': '.$this->escape(mb_substr((string) $value, 0, 200));
            }
        }

        $lines[] = '';
        $lines[] = '<i>'.now('Asia/Jakarta')->translatedFormat('d F Y, H:i').' WIB</i>';

        return $this->toDeveloper(implode("\n", $lines), 'error');
    }

    /**
     * Cek apakah kanal aktif dan kredensialnya lengkap.
     */
    public function ready(string $channel = self::CHANNEL_ADMIN): bool
    {
        return $this->enabled($channel)
            && trim((string) Setting::get('telegram_bot_token', '')) !== ''
            && $this->chatIdFor($channel) !== '';
    }

    /**
     * Ambil chat ID untuk kanal.
     */
    public function chatIdFor(string $channel): string
    {
        $key = $channel === self::CHANNEL_DEVELOPER
            ? 'telegram_developer_chat_id'
            : 'telegram_admin_chat_id';

        return trim((string) Setting::get($key, ''));
    }

    protected function enabled(string $channel): bool
    {
        $key = $channel === self::CHANNEL_DEVELOPER
            ? 'telegram_developer_enabled'
            : 'telegram_admin_enabled';

        return (bool) Setting::get($key, true);
    }

    /**
     * Escape untuk parse_mode HTML Telegram.
     */
    public function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
