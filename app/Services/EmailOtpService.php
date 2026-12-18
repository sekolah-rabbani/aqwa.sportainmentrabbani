<?php

namespace App\Services;

use App\Mail\EmailOtpMail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Verifikasi email memakai kode OTP (bukan tautan yang diklik).
 *
 * Aturan:
 *  - kode 6 digit angka
 *  - berlaku 10 menit
 *  - kirim ulang maksimal 3x per 15 menit per akun
 *  - kode disimpan di kolom aq_users.otp_code (di-hash) + otp_expires_at
 */
class EmailOtpService
{
    public const CODE_LENGTH = 6;

    public const TTL_MINUTES = 10;

    public const MAX_SENDS = 3;

    public const SEND_WINDOW_MINUTES = 15;

    public function now(): Carbon
    {
        return Carbon::now('Asia/Jakarta');
    }

    /**
     * Buat kode baru, simpan, lalu kirim ke email user.
     *
     * @return array{ok: bool, message: string, code: ?string}
     */
    public function send(User $user): array
    {
        if ($user->email_verified_at) {
            return ['ok' => false, 'message' => 'Email kamu sudah terverifikasi.', 'code' => null];
        }

        $email = trim((string) $user->email);

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'Email akun tidak valid. Hubungi admin AQWA.', 'code' => null];
        }

        // Batas kirim ulang.
        $throttleKey = 'email-otp:'.$user->id;
        $sends = (int) Cache::get($throttleKey, 0);

        if ($sends >= self::MAX_SENDS) {
            return [
                'ok' => false,
                'message' => 'Terlalu sering meminta kode. Coba lagi dalam '
                    .self::SEND_WINDOW_MINUTES.' menit.',
                'code' => null,
            ];
        }

        $code = $this->generateCode();

        $user->forceFill([
            'otp_code' => hash('sha256', $code),
            'otp_expires_at' => $this->now()->addMinutes(self::TTL_MINUTES),
            'otp_enabled' => true,
        ])->save();

        Cache::put($throttleKey, $sends + 1, $this->now()->addMinutes(self::SEND_WINDOW_MINUTES));

        try {
            app(MailService::class)->send($user, new EmailOtpMail($user, $code, self::TTL_MINUTES), 'email-otp');
        } catch (Throwable $e) {
            Log::warning('Gagal mengirim OTP email', ['user_id' => $user->id, 'error' => $e->getMessage()]);

            return [
                'ok' => false,
                'message' => 'Kode dibuat tapi email gagal dikirim. Coba kirim ulang sebentar lagi.',
                'code' => null,
            ];
        }

        return [
            'ok' => true,
            'message' => 'Kode verifikasi sudah dikirim ke '.$this->maskEmail($email).'.',
            'code' => null,
        ];
    }

    /**
     * Periksa kode yang dimasukkan user.
     *
     * @return array{ok: bool, message: string}
     */
    public function verify(User $user, string $code): array
    {
        if ($user->email_verified_at) {
            return ['ok' => true, 'message' => 'Email kamu sudah terverifikasi.'];
        }

        $code = preg_replace('/\D+/', '', $code) ?? '';

        if (strlen($code) !== self::CODE_LENGTH) {
            return ['ok' => false, 'message' => 'Kode harus '.self::CODE_LENGTH.' digit angka.'];
        }

        if (! $user->otp_code || ! $user->otp_expires_at) {
            return ['ok' => false, 'message' => 'Belum ada kode aktif. Minta kode baru dulu.'];
        }

        if ($this->now()->gt($user->otp_expires_at)) {
            return ['ok' => false, 'message' => 'Kode sudah kedaluwarsa. Minta kode baru.'];
        }

        if (! hash_equals((string) $user->otp_code, hash('sha256', $code))) {
            return ['ok' => false, 'message' => 'Kode salah. Periksa kembali email kamu.'];
        }

        $user->forceFill([
            'email_verified_at' => $this->now(),
            'otp_code' => null,
            'otp_expires_at' => null,
            'otp_enabled' => false,
        ])->save();

        Cache::forget('email-otp:'.$user->id);

        return ['ok' => true, 'message' => 'Email berhasil diverifikasi.'];
    }

    /**
     * Sisa percobaan kirim dalam jendela waktu saat ini.
     */
    public function remainingSends(User $user): int
    {
        $sends = (int) Cache::get('email-otp:'.$user->id, 0);

        return max(0, self::MAX_SENDS - $sends);
    }

    /**
     * Kode 6 digit acak (cryptographic).
     */
    protected function generateCode(): string
    {
        return str_pad((string) random_int(0, 999999), self::CODE_LENGTH, '0', STR_PAD_LEFT);
    }

    /**
     * "akomuharom@gmail.com" -> "ako***@gmail.com"
     */
    protected function maskEmail(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');

        $visible = mb_substr($name, 0, 3);
        $masked = $visible.str_repeat('*', max(1, mb_strlen($name) - 3));

        return $masked.'@'.$domain;
    }
}
