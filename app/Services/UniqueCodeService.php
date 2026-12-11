<?php

namespace App\Services;

use App\Models\Order;

class UniqueCodeService
{
    /**
     * Kode unik dipakai untuk membedakan transaksi pada hari yang sama.
     *
     * Strategi (dari paling ringan ke paling berat):
     *  1. 1 digit  (1-9)     -> dipakai kalau masih ada slot kosong hari ini
     *  2. 2 digit  (10-99)   -> kalau 1 digit sudah habis
     *  3. 3 digit  (100-199) -> batas maksimal, tidak pernah >= 200
     *
     * Kalau semua rentang sudah terpakai hari ini, pakai kode yang
     * pemakaian terakhirnya paling lama (rotasi).
     */
    public function generate(): int
    {
        $today = now()->toDateString();

        $usedToday = Order::query()
            ->whereNotNull('unique_code')
            ->whereDate('created_at', $today)
            ->pluck('unique_code')
            ->map(fn ($v) => (int) $v)
            ->all();

        $usedToday = array_flip($usedToday);

        // 1) 1 digit dulu
        $code = $this->pickFromRange(1, 9, $usedToday);
        if ($code !== null) {
            return $code;
        }

        // 2) 2 digit
        $code = $this->pickFromRange(10, 99, $usedToday);
        if ($code !== null) {
            return $code;
        }

        // 3) 3 digit, dibatasi di bawah 200
        $code = $this->pickFromRange(100, 199, $usedToday);
        if ($code !== null) {
            return $code;
        }

        // 4) semua terpakai hari ini -> rotasi kode yang paling lama tidak dipakai
        $stale = Order::query()
            ->whereNotNull('unique_code')
            ->where('unique_code', '<', 200)
            ->selectRaw('unique_code, MAX(created_at) as last_used')
            ->groupBy('unique_code')
            ->orderBy('last_used')
            ->limit(50)
            ->pluck('unique_code')
            ->all();

        if ($stale !== []) {
            return (int) $stale[array_rand($stale)];
        }

        return random_int(1, 9);
    }

    /**
     * Ambil satu angka acak dari rentang yang belum dipakai hari ini.
     */
    private function pickFromRange(int $min, int $max, array $used): ?int
    {
        $candidates = [];

        for ($i = $min; $i <= $max; $i++) {
            if (! isset($used[$i])) {
                $candidates[] = $i;
            }
        }

        if ($candidates === []) {
            return null;
        }

        return $candidates[array_rand($candidates)];
    }

    /**
     * Total yang harus dibayar = harga paket + kode unik.
     */
    public function totalWithCode(int $baseAmount, int $code): int
    {
        return $baseAmount + $code;
    }
}
