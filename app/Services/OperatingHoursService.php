<?php

namespace App\Services;

use App\Models\OperatingHour;
use Carbon\Carbon;

/**
 * Jam operasional gym + hitungan sisa waktu hari ini.
 *
 * Dipakai untuk memberi peringatan pada paket Per Visit, karena tiket visit
 * hanya berlaku pada hari pembelian dan tidak bisa di-reschedule.
 */
class OperatingHoursService
{
    public function now(): Carbon
    {
        return Carbon::now('Asia/Jakarta');
    }

    /**
     * Jam operasional untuk tanggal tertentu.
     *
     * @return array{open:?Carbon,close:?Carbon,label:?string,is_open_now:bool,minutes_left:int,closes_at:?string}
     */
    public function forDate(?Carbon $date = null): array
    {
        $date = ($date ?? $this->now())->copy();
        $dayIndex = $this->dayIndex($date);

        $rows = OperatingHour::query()->where('is_active', true)->orderBy('sort_order')->get();

        $match = null;

        foreach ($rows as $row) {
            $days = is_array($row->days) ? array_map('intval', $row->days) : [];

            if ($days === [] || in_array($dayIndex, $days, true)) {
                $match = $row;
                break;
            }
        }

        if (! $match) {
            return [
                'open' => null,
                'close' => null,
                'label' => null,
                'is_open_now' => false,
                'minutes_left' => 0,
                'closes_at' => null,
            ];
        }

        $openTime = \App\Models\OperatingHour::normalizeTime($match->open_time) ?? '00:00';
        $closeTime = \App\Models\OperatingHour::normalizeTime($match->close_time) ?? '00:00';

        $open = $date->copy()->setTimeFromTimeString($openTime.':00');
        $close = $date->copy()->setTimeFromTimeString($closeTime.':00');
        $now = $this->now();
        $isToday = $date->isSameDay($now);

        $isOpenNow = $isToday && $now->between($open, $close);
        $minutesLeft = $isToday && $now->lt($close)
            ? max(0, (int) $now->diffInMinutes($close, false))
            : 0;

        return [
            'open' => $open,
            'close' => $close,
            'label' => $match->label,
            'is_open_now' => $isOpenNow,
            'minutes_left' => $minutesLeft,
            'closes_at' => $closeTime,
        ];
    }

    /**
     * Sisa waktu hari ini dalam bentuk siap tampil, mis. "2 jam 15 menit lagi".
     */
    public function remainingLabel(?Carbon $date = null): ?string
    {
        $info = $this->forDate($date);

        if ($info['close'] === null) {
            return null;
        }

        $now = $this->now();

        if ($now->gte($info['close'])) {
            return 'Jam operasional hari ini sudah tutup.';
        }

        if ($now->lt($info['open'])) {
            return 'Gym buka pukul '.$info['open']->format('H:i').'.';
        }

        $minutes = $info['minutes_left'];
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        $parts = [];

        if ($hours > 0) {
            $parts[] = $hours.' jam';
        }

        if ($rest > 0 || $hours === 0) {
            $parts[] = $rest.' menit';
        }

        return implode(' ', $parts).' lagi sebelum tutup ('.$info['closes_at'].').';
    }

    /**
     * Indeks hari: 0 = Senin ... 6 = Minggu (sesuai kolom aq_mst_operating_hours.days).
     */
    protected function dayIndex(Carbon $date): int
    {
        return (int) $date->dayOfWeekIso - 1;
    }}
