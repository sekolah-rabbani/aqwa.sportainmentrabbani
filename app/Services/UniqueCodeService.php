<?php

namespace App\Services;

use App\Models\Order;

class UniqueCodeService
{
    /**
     * Buat kode unik 3 digit (001-999) untuk pembayaran manual.
     *
     * Aturan:
     * - Utamakan kode yang belum dipakai transaksi lain pada hari yang sama.
     * - Kalau semua sudah terpakai hari ini, boleh pakai ulang kode yang
     *   terakhir dipakai lebih dari 7 hari lalu.
     * - Kalau masih tidak ada, ambil kode dengan pemakaian paling lama.
     */
    public function generate(): int
    {
        $today = now()->toDateString();

        $usedToday = Order::query()
            ->where('payment_type', 'manual')
            ->whereNotNull('unique_code')
            ->whereDate('created_at', $today)
            ->pluck('unique_code')
            ->all();

        $usedToday = array_flip($usedToday);

        // 1) kode yang belum dipakai hari ini
        $candidates = [];
        for ($i = 1; $i <= 999; $i++) {
            if (! isset($usedToday[$i])) {
                $candidates[] = $i;
            }
        }

        if ($candidates !== []) {
            return $candidates[array_rand($candidates)];
        }

        // 2) semua terpakai hari ini -> pakai kode yang terakhir dipakai > 7 hari lalu
        $stale = Order::query()
            ->where('payment_type', 'manual')
            ->whereNotNull('unique_code')
            ->where('created_at', '<', now()->subDays(7))
            ->selectRaw('unique_code, MAX(created_at) as last_used')
            ->groupBy('unique_code')
            ->orderBy('last_used')
            ->limit(50)
            ->pluck('unique_code')
            ->all();

        if ($stale !== []) {
            return (int) $stale[array_rand($stale)];
        }

        // 3) fallback: kode dengan pemakaian paling lama
        $oldest = Order::query()
            ->where('payment_type', 'manual')
            ->whereNotNull('unique_code')
            ->selectRaw('unique_code, MAX(created_at) as last_used')
            ->groupBy('unique_code')
            ->orderBy('last_used')
            ->limit(50)
            ->pluck('unique_code')
            ->all();

        return $oldest !== [] ? (int) $oldest[0] : random_int(1, 999);
    }

    /**
     * Total yang harus dibayar = harga paket + kode unik.
     */
    public function totalWithCode(int $baseAmount, int $code): int
    {
        return $baseAmount + $code;
    }
}
