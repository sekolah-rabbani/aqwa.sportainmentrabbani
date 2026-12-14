<?php

namespace App\Rules;

use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Pastikan nomor HP belum dipakai akun lain.
 *
 * Rule "unique" bawaan Laravel membandingkan nilai mentah, padahal nomor HP
 * dinormalisasi ke 08xxx saat disimpan. Akibatnya "+62813...", "62813...",
 * "0813-4703-4086" semuanya lolos validasi lalu menabrak unique index di
 * database dan memunculkan halaman error 500.
 *
 * Rule ini menormalisasi dulu sebelum membandingkan.
 */
class UniquePhoneNumber implements ValidationRule
{
    /**
     * @param  int|null  $ignoreUserId  Abaikan baris milik user ini (untuk update profil).
     */
    public function __construct(private readonly ?int $ignoreUserId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || trim((string) $value) === '') {
            return;
        }

        $normalized = PhoneNumber::normalize((string) $value);

        // Format tidak valid sudah ditangani PhoneNumberRule.
        if ($normalized === null) {
            return;
        }

        $query = DB::table('aq_users')->where('phone', $normalized);

        if ($this->ignoreUserId !== null) {
            $query->where('id', '!=', $this->ignoreUserId);
        }

        if ($query->exists()) {
            $fail('Nomor WhatsApp ini sudah terdaftar. Silakan masuk dulu.');
        }
    }
}
