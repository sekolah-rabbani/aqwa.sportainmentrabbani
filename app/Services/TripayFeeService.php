<?php

namespace App\Services;

class TripayFeeService
{
    /**
     * Kelompokkan channel Tripay ke kategori: VA, E-Wallet, QRIS.
     */
    public function categoryOf(array $channel): string
    {
        $group = strtoupper((string) ($channel['group'] ?? ''));
        $code = strtoupper((string) ($channel['code'] ?? ''));
        $name = strtoupper((string) ($channel['name'] ?? ''));

        if (str_contains($group, 'QRIS') || str_contains($code, 'QRIS') || str_contains($name, 'QRIS')) {
            return 'qris';
        }

        if (str_contains($group, 'EWALLET') || str_contains($group, 'E-WALLET')
            || str_contains($code, 'DANA') || str_contains($code, 'OVO')
            || str_contains($code, 'SHOPEE') || str_contains($code, 'LINKAJA')
            || str_contains($code, 'GOPAY')) {
            return 'ewallet';
        }

        return 'va';
    }

    /**
     * Hitung biaya admin untuk nominal tertentu.
     */
    public function feeFor(string $category, int $amount, ?string $channelCode = null): int
    {
        $fees = config('aqwa.tripay.fees');

        return match ($category) {
            'va' => $this->isBca($channelCode)
                ? (int) $fees['va_bca']
                : (int) $fees['va_flat'],
            'ewallet' => (int) round($amount * (float) $fees['ewallet_percent'] / 100),
            'qris' => (int) round($amount * (float) $fees['qris_percent'] / 100) + (int) $fees['qris_flat'],
            default => 0,
        };
    }

    /**
     * Apakah biaya admin ditanggung merchant (ditambahkan ke nominal)?
     */
    public function borneByMerchant(): bool
    {
        return strtolower((string) config('aqwa.tripay.fee_borne_by', 'merchant')) === 'merchant';
    }

    /**
     * Total akhir yang harus dibayar customer.
     */
    public function totalFor(string $category, int $amount, ?string $channelCode = null): int
    {
        if (! $this->borneByMerchant()) {
            return $amount;
        }

        return $amount + $this->feeFor($category, $amount, $channelCode);
    }

    private function isBca(?string $code): bool
    {
        return $code !== null && str_contains(strtoupper($code), 'BCA');
    }
}
