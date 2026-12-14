<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Referral;
use App\Models\Setting;
use App\Models\User;
use App\Models\Voucher;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Kode referral: member lama mengajak member baru.
 *
 * Alur:
 *  1. Member B memasukkan nomor HP atau kode member A di kolom kode saat checkout.
 *  2. resolve() mencari A dan mengembalikan data untuk ditampilkan.
 *  3. Saat order B dibuat, attachToOrder() mencatat referral (status pending).
 *  4. Saat order B lunas, reward() memberi voucher khusus untuk A.
 *
 * Voucher personal dibedakan lewat kolom owner_user_id pada aq_mst_vouchers.
 */
class ReferralService
{
    /**
     * Cari member dari kode referral (nomor HP atau kode member).
     *
     * @return array{ok: bool, user?: User, message?: string}
     */
    public function resolve(?string $code, ?User $referee = null): array
    {
        if (! (bool) Setting::get('referral_enabled', true)) {
            return ['ok' => false, 'message' => 'Program referral sedang tidak aktif.'];
        }

        $raw = trim((string) $code);

        if ($raw === '') {
            return ['ok' => false, 'message' => 'Masukkan nomor HP atau kode member.'];
        }

        $user = $this->findMember($raw);

        if (! $user) {
            return ['ok' => false, 'message' => 'Kode referral tidak ditemukan.'];
        }

        if ($referee && $user->id === $referee->id) {
            return ['ok' => false, 'message' => 'Kamu tidak bisa memakai kode referral milik sendiri.'];
        }

        // Referrer harus member aktif.
        if (! $this->isActiveMember($user)) {
            return ['ok' => false, 'message' => 'Member ini belum punya membership aktif, kode referralnya belum bisa dipakai.'];
        }

        // Member baru hanya boleh dirujuk sekali.
        if ($referee && Referral::where('referee_user_id', $referee->id)->exists()) {
            return ['ok' => false, 'message' => 'Kamu sudah pernah memakai kode referral.'];
        }

        // Referral hanya untuk transaksi pertama.
        //
        // Mencegah celah: member lama membuat akun baru lalu memakai kode
        // referralnya sendiri berulang kali untuk mengumpulkan voucher.
        if ($referee && (bool) Setting::get('referral_first_transaction_only', true)) {
            if ($this->hasPreviousTransaction($referee)) {
                return [
                    'ok' => false,
                    'message' => 'Kode referral hanya bisa dipakai pada transaksi pertama. Akun ini sudah pernah bertransaksi.',
                ];
            }
        }

        return ['ok' => true, 'user' => $user];
    }

    /**
     * Member ini sudah pernah punya transaksi sah (lunas)?
     *
     * Yang dihitung hanya order berstatus paid, supaya order yang gagal
     * atau kedaluwarsa tidak menghanguskan kesempatan memakai referral.
     */
    public function hasPreviousTransaction(User $user): bool
    {
        return Order::where('user_id', $user->id)
            ->where('status', 'paid')
            ->exists();
    }

    /**
     * Cari member dari nomor HP (dinormalisasi) atau kode member.
     */
    public function findMember(string $raw): ?User
    {
        $raw = trim($raw);

        // Coba sebagai kode member dulu (mis. AQW2612VVI).
        $byCode = User::whereRaw('UPPER(member_code) = ?', [Str::upper($raw)])->first();

        if ($byCode) {
            return $byCode;
        }

        // Coba sebagai nomor HP.
        $phone = PhoneNumber::normalize($raw);

        if ($phone !== null) {
            $byPhone = User::where('phone', $phone)->first();

            if ($byPhone) {
                return $byPhone;
            }
        }

        return null;
    }

    /**
     * Member masih punya membership aktif?
     */
    public function isActiveMember(User $user): bool
    {
        return $user->memberships()
            ->where('status', 'active')
            ->whereDate('ends_at', '>=', now('Asia/Jakarta')->toDateString())
            ->exists();
    }

    /**
     * Catat referral pada order (status pending, menunggu lunas).
     */
    public function attachToOrder(Order $order, User $referrer, string $codeUsed): ?Referral
    {
        if (! $order->user_id || $order->user_id === $referrer->id) {
            return null;
        }

        // Sudah pernah dirujuk? Jangan dobel.
        if (Referral::where('referee_user_id', $order->user_id)->exists()) {
            return null;
        }

        // Referral hanya untuk transaksi pertama.
        if ((bool) Setting::get('referral_first_transaction_only', true)) {
            $referee = $order->user;

            if ($referee && $this->hasPreviousTransaction($referee)) {
                return null;
            }
        }

        return Referral::create([
            'referrer_user_id' => $referrer->id,
            'referee_user_id' => $order->user_id,
            'order_id' => $order->id,
            'code_used' => $codeUsed,
            'status' => Referral::STATUS_PENDING,
        ]);
    }

    /**
     * Beri voucher ke referrer setelah order referee lunas.
     *
     * Mengembalikan voucher yang dibuat, atau null kalau dilewati.
     */
    public function reward(Order $order): ?Voucher
    {
        $referral = Referral::where('order_id', $order->id)
            ->where('status', Referral::STATUS_PENDING)
            ->first();

        if (! $referral) {
            return null;
        }

        $referrer = $referral->referrer;

        if (! $referrer) {
            $referral->update(['status' => Referral::STATUS_SKIPPED]);

            return null;
        }

        // Batas jumlah voucher aktif per member.
        $max = (int) Setting::get('referral_max_active_vouchers', 2);

        if ($max > 0 && $this->activeVoucherCount($referrer) >= $max) {
            $referral->update(['status' => Referral::STATUS_SKIPPED]);

            return null;
        }

        $percent = (int) Setting::get('referral_discount_percent', 15);
        $maxDiscount = (int) Setting::get('referral_max_discount', 50000);
        $validDays = (int) Setting::get('referral_valid_days', 370);

        $voucher = DB::transaction(function () use ($referral, $referrer, $percent, $maxDiscount, $validDays) {
            $voucher = Voucher::create([
                'code' => $this->generateCode($referrer),
                'name' => 'Voucher Referral '.$referrer->name,
                'type' => 'percent',
                'value' => $percent,
                'max_discount' => $maxDiscount > 0 ? $maxDiscount : null,
                'min_purchase' => null,
                'quota' => 1,
                'used_count' => 0,
                'per_user_limit' => 1,
                'starts_at' => now('Asia/Jakarta'),
                'ends_at' => now('Asia/Jakarta')->addDays($validDays),
                'is_active' => true,
                'owner_user_id' => $referrer->id,
                'source' => 'referral',
                'note' => 'Dari referral '.$referral->referee?->name,
            ]);

            $referral->update([
                'status' => Referral::STATUS_REWARDED,
                'voucher_id' => $voucher->id,
                'rewarded_at' => now('Asia/Jakarta'),
            ]);

            return $voucher;
        });

        return $voucher;
    }

    /**
     * Jumlah voucher referral milik member yang masih bisa dipakai
     * (belum dipakai & belum kedaluwarsa).
     */
    public function activeVoucherCount(User $user): int
    {
        return Voucher::where('owner_user_id', $user->id)
            ->where('source', 'referral')
            ->where('is_active', true)
            ->where('used_count', 0)
            ->where(function ($q) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', now('Asia/Jakarta'));
            })
            ->count();
    }

    /**
     * Daftar voucher referral milik member (untuk ditampilkan).
     */
    public function vouchersFor(User $user)
    {
        return Voucher::where('owner_user_id', $user->id)
            ->where('source', 'referral')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Buat kode voucher unik, mis. REF-AQW2612VVI-7K.
     */
    protected function generateCode(User $user): string
    {
        $base = 'REF-'.($user->member_code ?: 'U'.$user->id);

        for ($i = 0; $i < 20; $i++) {
            $code = $base.'-'.Str::upper(Str::random(2));

            if (! Voucher::where('code', $code)->exists()) {
                return $code;
            }
        }

        return $base.'-'.Str::upper(Str::random(6));
    }
}
