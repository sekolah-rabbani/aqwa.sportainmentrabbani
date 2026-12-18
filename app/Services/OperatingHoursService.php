<?php

namespace App\Services;

use App\Models\GymClosure;
use App\Models\OperatingHour;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Jam operasional gym + penutupan (libur / maintenance).
 *
 * Dipakai untuk:
 *  - memberi peringatan pada paket Per Visit (tiket hanya berlaku hari pembelian)
 *  - menampilkan status buka/tutup hari ini
 *  - menandai kalender member: tanggal yang ditutup penuh atau sebagian
 */
class OperatingHoursService
{
    /** @var Collection<int, GymClosure>|null */
    protected ?Collection $closureCache = null;

    public function now(): Carbon
    {
        return Carbon::now('Asia/Jakarta');
    }

    /**
     * Semua penutupan aktif (di-cache per request).
     *
     * @return Collection<int, GymClosure>
     */
    public function closures(): Collection
    {
        return $this->closureCache ??= GymClosure::query()
            ->active()
            ->orderBy('start_date')
            ->orderBy('start_time')
            ->get();
    }

    /**
     * Penutupan yang berlaku pada satu tanggal.
     *
     * @return Collection<int, GymClosure>
     */
    public function closuresOn(Carbon $date): Collection
    {
        $day = $date->copy()->startOfDay();

        return $this->closures()
            ->filter(fn (GymClosure $c) => $c->start_date->lte($day) && $c->end_date->gte($day))
            ->values();
    }

    /**
     * Apakah tanggal ditutup penuh (tidak bisa latihan sama sekali).
     */
    public function isClosedAllDay(Carbon $date): bool
    {
        return $this->closuresOn($date)->contains(fn (GymClosure $c) => $c->coversWholeDay());
    }

    /**
     * Penutupan sebagian pada tanggal (jam tertentu saja).
     *
     * @return Collection<int, GymClosure>
     */
    public function partialClosuresOn(Carbon $date): Collection
    {
        return $this->closuresOn($date)
            ->reject(fn (GymClosure $c) => $c->coversWholeDay())
            ->values();
    }

    /**
     * Jam operasional untuk tanggal tertentu, sudah memperhitungkan penutupan.
     *
     * @return array{
     *   open:?Carbon, close:?Carbon, label:?string,
     *   is_open_now:bool, minutes_left:int, closes_at:?string,
     *   is_closed:bool, closure:?GymClosure, closures:Collection<int, GymClosure>,
     *   note:?string
     * }
     */
    public function forDate(?Carbon $date = null): array
    {
        $date = ($date ?? $this->now())->copy();
        $dayIndex = $this->dayIndex($date);

        $closures = $this->closuresOn($date);
        $fullClosure = $closures->first(fn (GymClosure $c) => $c->coversWholeDay());

        // Tutup penuh: tidak ada jam buka sama sekali.
        if ($fullClosure) {
            return [
                'open' => null,
                'close' => null,
                'label' => $fullClosure->title,
                'is_open_now' => false,
                'minutes_left' => 0,
                'closes_at' => null,
                'is_closed' => true,
                'closure' => $fullClosure,
                'closures' => $closures,
                'note' => $fullClosure->title,
            ];
        }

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
                'is_closed' => true,
                'closure' => null,
                'closures' => $closures,
                'note' => 'Tutup',
            ];
        }

        $openTime = OperatingHour::normalizeTime($match->open_time) ?? '00:00';
        $closeTime = OperatingHour::normalizeTime($match->close_time) ?? '00:00';

        $open = $date->copy()->setTimeFromTimeString($openTime.':00');
        $close = $date->copy()->setTimeFromTimeString($closeTime.':00');
        $now = $this->now();
        $isToday = $date->isSameDay($now);

        $isOpenNow = $isToday && $now->between($open, $close);
        $minutesLeft = $isToday && $now->lt($close)
            ? max(0, (int) $now->diffInMinutes($close, false))
            : 0;

        // Penutupan sebagian: jam buka tetap, tapi ada catatan.
        $partial = $closures->reject(fn (GymClosure $c) => $c->coversWholeDay())->values();
        $note = null;

        if ($partial->isNotEmpty()) {
            $note = $partial->map(fn (GymClosure $c) => $c->title.' ('.$c->time_range_label.')')->implode(', ');
        }

        return [
            'open' => $open,
            'close' => $close,
            'label' => $match->label,
            'is_open_now' => $isOpenNow,
            'minutes_left' => $minutesLeft,
            'closes_at' => $closeTime,
            'is_closed' => false,
            'closure' => null,
            'closures' => $closures,
            'note' => $note,
        ];
    }

    /**
     * Apakah rentang jam berada di dalam jam operasional.
     *
     * @return array{ok: bool, message: ?string}
     */
    public function validateRange(Carbon $date, string $startTime, string $endTime): array
    {
        $info = $this->forDate($date);

        if ($info['is_closed']) {
            return [
                'ok' => false,
                'message' => 'Gym tutup pada tanggal tersebut'
                    .($info['note'] ? ' ('.$info['note'].')' : '').'.',
            ];
        }

        $open = $this->minutesOf($info['open']?->format('H:i'));
        $close = $this->minutesOf($info['close']?->format('H:i'));
        $start = $this->minutesOf($startTime);
        $end = $this->minutesOf($endTime);

        if ($open === null || $close === null || $start === null || $end === null) {
            return ['ok' => false, 'message' => 'Jam sesi tidak valid.'];
        }

        if ($start < $open || $end > $close) {
            return [
                'ok' => false,
                'message' => 'Jam sesi harus di dalam jam operasional gym ('
                    .$info['open']->format('H:i').' – '.$info['close']->format('H:i').').',
            ];
        }

        return ['ok' => true, 'message' => null];
    }

    /**
     * Sisa waktu hari ini dalam bentuk siap tampil, mis. "2 jam 15 menit lagi".
     */
    public function remainingLabel(?Carbon $date = null): ?string
    {
        $info = $this->forDate($date);

        if ($info['is_closed']) {
            return $info['note'] ? 'Gym tutup: '.$info['note'].'.' : 'Gym tutup hari ini.';
        }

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
    }
}
