<?php

namespace App\Services;

use App\Models\GymClosure;
use App\Models\Membership;
use App\Models\User;
use Carbon\Carbon;

/**
 * Kalender jadwal latihan member.
 *
 * Menentukan hari mana saja yang boleh dipakai latihan selama masa
 * membership berjalan, berdasarkan aturan ganjil/genap:
 *   - Laki-laki : tanggal ganjil
 *   - Perempuan : tanggal genap
 *
 * Hari di luar masa membership, tanggal yang tidak sesuai jadwal gender,
 * dan tanggal yang ditutup admin (libur/maintenance) ditandai tidak tersedia.
 */
class ScheduleCalendarService
{
    public function __construct(
        protected OperatingHoursService $hours,
    ) {}
    /**
     * Bangun satu bulan kalender untuk user.
     *
     * @return array{
     *   month: Carbon,
     *   label: string,
     *   prev: string,
     *   next: string,
     *   weeks: array<int, array<int, array<string, mixed>>>,
     *   summary: array<string, mixed>
     * }
     */
    public function month(User $user, ?string $month = null): array
    {
        $now = Carbon::now('Asia/Jakarta')->startOfDay();

        $target = $month
            ? Carbon::createFromFormat('Y-m', $month, 'Asia/Jakarta')->startOfMonth()
            : $now->copy()->startOfMonth();

        $membership = $this->activeMembership($user);

        $start = $target->copy()->startOfMonth();
        $end = $target->copy()->endOfMonth();

        // Grid dimulai Senin.
        $gridStart = $start->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $end->copy()->endOfWeek(Carbon::SUNDAY);

        $weeks = [];
        $cursor = $gridStart->copy();

        $allowedCount = 0;
        $blockedCount = 0;
        $outsideCount = 0;
        $closedCount = 0;

        while ($cursor->lte($gridEnd)) {
            $week = [];

            for ($i = 0; $i < 7; $i++) {
                $day = $cursor->copy();
                $info = $this->dayInfo($user, $day, $target, $membership, $now);

                if ($info['state'] === 'allowed') {
                    $allowedCount++;
                } elseif ($info['state'] === 'blocked') {
                    $blockedCount++;
                } elseif ($info['state'] === 'closed') {
                    $closedCount++;
                } else {
                    $outsideCount++;
                }

                $week[] = $info;
                $cursor->addDay();
            }

            $weeks[] = $week;
        }

        return [
            'month' => $target,
            'label' => $target->copy()->locale('id')->translatedFormat('F Y'),
            'prev' => $target->copy()->subMonthNoOverflow()->format('Y-m'),
            'next' => $target->copy()->addMonthNoOverflow()->format('Y-m'),
            'weeks' => $weeks,
            'summary' => [
                'allowed' => $allowedCount,
                'blocked' => $blockedCount,
                'outside' => $outsideCount,
                'closed' => $closedCount,
                'membership' => $membership,
                'parity' => $user->allowedDayParity(),
                'parity_label' => $user->parityLabel(),
                'gender_label' => match ($user->gender) {
                    'ikhwan' => 'Laki-laki',
                    'akhwat' => 'Perempuan',
                    default => '-',
                },
            ],
        ];
    }

    /**
     * Info satu hari.
     *
     * state:
     *   allowed  = boleh latihan
     *   blocked  = tidak sesuai jadwal gender
     *   closed   = gym tutup (libur / maintenance) — hanya sebagian jam
     *   outside  = di luar masa membership
     *   other    = di luar bulan yang ditampilkan
     *
     * @return array<string, mixed>
     */
    protected function dayInfo(
        User $user,
        Carbon $day,
        Carbon $targetMonth,
        ?Membership $membership,
        Carbon $now,
    ): array {
        $inMonth = $day->month === $targetMonth->month && $day->year === $targetMonth->year;

        $base = [
            'date' => $day->toDateString(),
            'day' => (int) $day->day,
            'in_month' => $inMonth,
            'is_today' => $day->equalTo($now),
            'is_past' => $day->lt($now),
            'state' => 'other',
            'reason' => null,
            'closure' => null,
            'closure_label' => null,
            'closure_title' => null,
            'partial' => false,
        ];

        if (! $inMonth) {
            return $base;
        }

        // Penutupan dari admin: libur / maintenance / acara internal.
        $closures = $this->hours->closuresOn($day);
        $fullClosure = $closures->first(fn (GymClosure $c) => $c->coversWholeDay());
        $partialClosures = $closures->reject(fn (GymClosure $c) => $c->coversWholeDay())->values();

        $closureMeta = [
            'closure' => $fullClosure ?? $partialClosures->first(),
            'closure_label' => $fullClosure
                ? 'Tutup'
                : ($partialClosures->isNotEmpty() ? $partialClosures->first()->short_label : null),
            'closure_title' => $fullClosure?->title ?? $partialClosures->first()?->title,
            'partial' => ! $fullClosure && $partialClosures->isNotEmpty(),
        ];

        // Tutup penuh: tidak bisa latihan sama sekali, apa pun jadwal gendernya.
        if ($fullClosure) {
            return array_merge($base, $closureMeta, [
                'state' => 'closed',
                'reason' => $fullClosure->title,
            ]);
        }

        // Belum/tidak punya membership aktif.
        if (! $membership) {
            return array_merge($base, $closureMeta, [
                'state' => 'outside',
                'reason' => 'Belum ada membership aktif',
            ]);
        }

        $startsAt = $membership->starts_at->copy()->startOfDay();
        $endsAt = $membership->ends_at->copy()->startOfDay();

        if ($day->lt($startsAt) || $day->gt($endsAt)) {
            return array_merge($base, $closureMeta, [
                'state' => 'outside',
                'reason' => $day->lt($startsAt)
                    ? 'Sebelum masa aktif dimulai'
                    : 'Setelah masa aktif berakhir',
            ]);
        }

        // Sesuai jadwal gender?
        if (! $user->canAttendOn($day)) {
            return array_merge($base, $closureMeta, [
                'state' => 'blocked',
                'reason' => 'Bukan jadwal '.($user->gender === 'ikhwan' ? 'laki-laki (ganjil)' : 'perempuan (genap)'),
            ]);
        }

        // Boleh latihan, tapi mungkin ada penutupan sebagian jam.
        return array_merge($base, $closureMeta, [
            'state' => 'allowed',
            'reason' => $partialClosures->isNotEmpty()
                ? $partialClosures->map(fn (GymClosure $c) => $c->title.' ('.$c->time_range_label.')')->implode(', ')
                : null,
        ]);
    }

    /**
     * Membership yang sedang berjalan hari ini.
     */
    public function activeMembership(User $user): ?Membership
    {
        $today = Carbon::now('Asia/Jakarta')->startOfDay();

        return Membership::with('plan')
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereDate('starts_at', '<=', $today->toDateString())
            ->whereDate('ends_at', '>=', $today->toDateString())
            ->orderByDesc('ends_at')
            ->first();
    }

    /**
     * Daftar tanggal yang boleh latihan dalam satu bulan (untuk ringkasan).
     *
     * @return array<int, string>
     */
    public function allowedDates(User $user, Carbon $month): array
    {
        $membership = $this->activeMembership($user);

        if (! $membership) {
            return [];
        }

        $out = [];
        $cursor = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();

        while ($cursor->lte($end)) {
            if (
                $cursor->gte($membership->starts_at->copy()->startOfDay())
                && $cursor->lte($membership->ends_at->copy()->startOfDay())
                && $user->canAttendOn($cursor)
                && ! $this->hours->isClosedAllDay($cursor)
            ) {
                $out[] = $cursor->toDateString();
            }

            $cursor->addDay();
        }

        return $out;
    }
}
