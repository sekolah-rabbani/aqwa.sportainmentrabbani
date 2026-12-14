<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use App\Models\Voucher;

class VoucherService
{
    /**
     * Validasi kode voucher untuk user & nominal tertentu.
     *
     * @return array{ok: bool, voucher?: Voucher, discount?: int, message?: string}
     */
    public function validate(?string $code, int $amount, ?User $user = null): array
    {
        $code = strtoupper(trim((string) $code));

        if ($code === '') {
            return ['ok' => false, 'message' => 'Masukkan kode voucher.'];
        }

        $voucher = Voucher::whereRaw('UPPER(code) = ?', [$code])->first();

        if (! $voucher) {
            return ['ok' => false, 'message' => 'Kode voucher tidak ditemukan.'];
        }

        if (! $voucher->is_active) {
            return ['ok' => false, 'message' => 'Voucher ini sudah tidak aktif.'];
        }

        if ($voucher->starts_at && $voucher->starts_at->isFuture()) {
            return ['ok' => false, 'message' => 'Voucher belum bisa dipakai.'];
        }

        if ($voucher->ends_at && $voucher->ends_at->isPast()) {
            return ['ok' => false, 'message' => 'Voucher sudah kedaluwarsa.'];
        }

        if ($voucher->is_exhausted) {
            return ['ok' => false, 'message' => 'Kuota voucher sudah habis.'];
        }

        // Voucher personal (mis. dari referral) hanya untuk pemiliknya.
        if ($voucher->owner_user_id) {
            if (! $user || (int) $voucher->owner_user_id !== (int) $user->id) {
                return ['ok' => false, 'message' => 'Voucher ini bukan milikmu.'];
            }

            // Pemilik harus masih member aktif.
            if (! app(\App\Services\ReferralService::class)->isActiveMember($user)) {
                return ['ok' => false, 'message' => 'Voucher ini hanya bisa dipakai saat membership kamu masih aktif.'];
            }
        }

        if ($voucher->min_purchase && $amount < $voucher->min_purchase) {
            return [
                'ok' => false,
                'message' => 'Minimal pembelian Rp'.number_format($voucher->min_purchase, 0, ',', '.').' untuk voucher ini.',
            ];
        }

        if ($user && $voucher->per_user_limit) {
            $used = Order::where('user_id', $user->id)
                ->where('voucher_id', $voucher->id)
                ->whereIn('status', ['paid', 'unpaid'])
                ->count();

            if ($used >= $voucher->per_user_limit) {
                return ['ok' => false, 'message' => 'Kamu sudah memakai voucher ini.'];
            }
        }

        $discount = $voucher->discountFor($amount);

        if ($discount <= 0) {
            return ['ok' => false, 'message' => 'Voucher tidak memberi potongan untuk paket ini.'];
        }

        return ['ok' => true, 'voucher' => $voucher, 'discount' => $discount];
    }

    /**
     * Tandai voucher terpakai (dipanggil saat order dibuat).
     */
    public function consume(Voucher $voucher): void
    {
        $voucher->increment('used_count');
    }
}
