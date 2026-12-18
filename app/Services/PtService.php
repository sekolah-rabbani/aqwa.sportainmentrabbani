<?php

namespace App\Services;

use App\Models\Membership;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PtPackage;
use App\Models\PtSession;
use App\Models\PtTrainer;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Personal Trainer (PT).
 *
 * Satu sumber kebenaran untuk:
 *  - membuat paket PT dari order yang sudah lunas
 *  - memilih trainer otomatis sesuai gender member
 *  - menjadwalkan sesi (dengan validasi jadwal gym & ganjil/genap)
 *  - presensi sesi (check-in / check-out)
 *  - menghitung sisa sesi & masa berlaku
 */
class PtService
{
    public function now(): Carbon
    {
        return Carbon::now('Asia/Jakarta');
    }

    /* ==================================================================
     | PAKET PT
     | ================================================================== */

    /**
     * Buat paket PT dari order yang sudah lunas.
     *
     * Dipanggil saat admin memverifikasi pembayaran. Idempoten: kalau paket
     * untuk order ini sudah ada, tidak dibuat ulang.
     */
    public function createFromOrder(Order $order, ?Carbon $paidAt = null): ?PtPackage
    {
        if (! $order->has_pt) {
            return null;
        }

        $existing = PtPackage::where('order_id', $order->id)->first();

        if ($existing) {
            return $existing;
        }

        $plan = Plan::find($order->pt_plan_id);

        if (! $plan || ! $plan->is_pt) {
            return null;
        }

        $start = ($paidAt ?? $this->now())->copy()->startOfDay();
        $validityMonths = max(1, (int) $plan->validity_months);
        $expires = $start->copy()->addMonthsNoOverflow($validityMonths);

        $package = PtPackage::create([
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'plan_id' => $plan->id,
            'trainer_id' => null,
            'package_name' => $plan->name,
            'total_sessions' => max(1, (int) $plan->session_count),
            'used_sessions' => 0,
            'session_duration_minutes' => max(1, (int) ($plan->session_duration_minutes ?: 60)),
            'starts_at' => $start->toDateString(),
            'expires_at' => $expires->toDateString(),
            'status' => PtPackage::STATUS_PENDING,
        ]);

        // Auto-assign kalau hanya ada satu PT untuk gender member.
        $user = User::find($order->user_id);

        if ($user) {
            $trainers = $this->trainersFor($user->gender);

            if ($trainers->count() === 1) {
                $this->assignTrainer($package, $trainers->first(), 'Sistem (otomatis)');
            }
        }

        return $package->refresh();
    }

    /**
     * Paket PT yang masih bisa dipakai user hari ini.
     */
    public function usablePackage(User $user): ?PtPackage
    {
        return PtPackage::query()
            ->forUser($user->id)
            ->usable()
            ->where('remaining_sessions', '>', 0)
            ->orderBy('expires_at')
            ->first();
    }

    /**
     * Semua paket PT user (terbaru dulu).
     *
     * @return Collection<int, PtPackage>
     */
    public function packagesFor(User $user): Collection
    {
        return PtPackage::query()
            ->forUser($user->id)
            ->with(['trainer', 'sessions'])
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Apakah user sudah punya paket PT yang belum selesai.
     *
     * Dipakai untuk memblokir pembelian paket PT baru selama paket lama
     * masih aktif (sesuai keputusan: diblokir, tidak ditumpuk).
     */
    public function hasActivePackage(User $user): bool
    {
        return PtPackage::query()
            ->forUser($user->id)
            ->whereIn('status', [PtPackage::STATUS_PENDING, PtPackage::STATUS_ACTIVE])
            ->whereDate('expires_at', '>=', $this->now()->toDateString())
            ->exists();
    }

    /* ==================================================================
     | TRAINER
     | ================================================================== */

    /**
     * Trainer yang tersedia untuk gender tertentu.
     *
     * @return Collection<int, PtTrainer>
     */
    public function trainersFor(string $gender): Collection
    {
        return PtTrainer::query()->active()->gender($gender)->get();
    }

    /**
     * Pilih trainer default: kalau hanya ada satu untuk gender itu, pakai dia.
     */
    public function defaultTrainerFor(string $gender): ?PtTrainer
    {
        $trainers = $this->trainersFor($gender);

        return $trainers->count() === 1 ? $trainers->first() : null;
    }

    /**
     * Assign trainer ke paket PT.
     */
    public function assignTrainer(PtPackage $package, PtTrainer $trainer, ?string $by = null): PtPackage
    {
        $user = $package->user;

        if ($user && $trainer->gender !== $user->gender) {
            throw ValidationException::withMessages([
                'trainer_id' => 'Trainer '.$trainer->name.' ('.$trainer->gender_label.') tidak sesuai gender member ('
                    .($user->gender === 'ikhwan' ? 'Laki-laki' : 'Perempuan').').',
            ]);
        }

        $package->update([
            'trainer_id' => $trainer->id,
            'status' => $package->status === PtPackage::STATUS_PENDING
                ? PtPackage::STATUS_ACTIVE
                : $package->status,
            'assigned_at' => $this->now(),
            'assigned_by' => $by,
        ]);

        return $package->refresh();
    }

    /* ==================================================================
     | JADWAL SESI
     | ================================================================== */

    /**
     * Jadwalkan satu sesi PT.
     *
     * Aturan:
     *  - tanggal harus di dalam masa berlaku paket
     *  - tanggal harus sesuai jadwal ganjil/genap gender member
     *  - gym tidak boleh tutup penuh di tanggal itu
     *  - jumlah sesi terjadwal tidak boleh melebihi total sesi
     *  - jam tidak boleh bentrok dengan sesi lain di hari yang sama
     */
    public function scheduleSession(
        PtPackage $package,
        Carbon $date,
        ?string $startTime = null,
        ?int $durationMinutes = null,
        ?string $note = null,
        ?string $by = null,
    ): PtSession {
        $user = $package->user;

        if (! $user) {
            throw ValidationException::withMessages(['session_date' => 'Member untuk paket ini tidak ditemukan.']);
        }

        if (! $package->trainer_id) {
            throw ValidationException::withMessages([
                'trainer_id' => 'Assign Personal Trainer dulu sebelum menjadwalkan sesi.',
            ]);
        }

        $date = $date->copy()->startOfDay();

        if ($date->lt($package->starts_at->copy()->startOfDay())) {
            throw ValidationException::withMessages([
                'session_date' => 'Tanggal sesi sebelum masa berlaku paket dimulai ('.$package->starts_at->translatedFormat('d F Y').').',
            ]);
        }

        if ($date->gt($package->expires_at->copy()->startOfDay())) {
            throw ValidationException::withMessages([
                'session_date' => 'Tanggal sesi melewati masa berlaku paket ('.$package->expires_at->translatedFormat('d F Y').').',
            ]);
        }

        // Jadwal ganjil/genap gender member.
        if (! $user->canAttendOn($date)) {
            $label = $user->gender === 'ikhwan' ? 'ganjil (laki-laki)' : 'genap (perempuan)';

            throw ValidationException::withMessages([
                'session_date' => 'Tanggal '.$date->day.' tidak sesuai jadwal '.$label.'. Pilih tanggal lain.',
            ]);
        }

        // Gym tutup penuh.
        $hours = app(OperatingHoursService::class);

        if ($hours->isClosedAllDay($date)) {
            $closures = $hours->closuresOn($date);
            $title = $closures->first()?->title ?? 'Gym tutup';

            throw ValidationException::withMessages([
                'session_date' => 'Gym tutup pada tanggal tersebut ('.$title.'). Pilih tanggal lain.',
            ]);
        }

        // Kuota sesi.
        $scheduled = $package->sessions()
            ->whereIn('status', [PtSession::STATUS_SCHEDULED, PtSession::STATUS_ONGOING, PtSession::STATUS_DONE])
            ->count();

        if ($scheduled >= $package->total_sessions) {
            throw ValidationException::withMessages([
                'session_date' => 'Semua '.$package->total_sessions.' sesi sudah terjadwal atau selesai.',
            ]);
        }

        $duration = max(15, (int) ($durationMinutes ?: $package->session_duration_minutes ?: 60));
        $start = $this->normalizeTime($startTime) ?? '07:00';
        $end = $this->addMinutes($start, $duration);

        // Bentrok dengan sesi lain di hari yang sama (member atau trainer).
        $clash = PtSession::query()
            ->whereDate('session_date', $date->toDateString())
            ->whereIn('status', [PtSession::STATUS_SCHEDULED, PtSession::STATUS_ONGOING])
            ->where(function ($q) use ($package) {
                $q->where('user_id', $package->user_id)
                    ->orWhere('trainer_id', $package->trainer_id);
            })
            ->get()
            ->first(fn (PtSession $s) => $this->overlaps($s->start_time, $s->end_time, $start, $end));

        if ($clash) {
            throw ValidationException::withMessages([
                'start_time' => 'Jam bentrok dengan sesi lain ('.$clash->time_range_label.'). Pilih jam lain.',
            ]);
        }

        $nextNo = (int) $package->sessions()->max('session_no') + 1;

        return PtSession::create([
            'pt_package_id' => $package->id,
            'user_id' => $package->user_id,
            'trainer_id' => $package->trainer_id,
            'session_no' => $nextNo,
            'session_date' => $date->toDateString(),
            'start_time' => $start,
            'end_time' => $end,
            'duration_minutes' => $duration,
            'status' => PtSession::STATUS_SCHEDULED,
            'note' => $note,
            'created_by' => $by,
        ]);
    }

    /**
     * Ubah jadwal sesi (tanggal / jam / durasi).
     */
    /**
     * Ubah jadwal sesi (tanggal / jam / durasi).
     *
     * Aturan: jadwal hanya boleh diubah paling lambat 24 jam sebelum sesi
     * dimulai. Lewat dari itu, sesi dianggap terkunci dan harus ditandai
     * tidak hadir (kuota hangus).
     */
    public function rescheduleSession(
        PtSession $session,
        Carbon $date,
        ?string $startTime = null,
        ?int $durationMinutes = null,
        ?string $note = null,
    ): PtSession {
        $package = $session->package;
        $user = $session->user;

        if (! $package || ! $user) {
            throw ValidationException::withMessages(['session_date' => 'Data sesi tidak lengkap.']);
        }

        if (in_array($session->status, [PtSession::STATUS_DONE, PtSession::STATUS_CANCELLED], true)) {
            throw ValidationException::withMessages([
                'session_date' => 'Sesi yang sudah selesai atau dibatalkan tidak bisa dijadwalkan ulang.',
            ]);
        }

        // Batas 24 jam sebelum sesi dimulai.
        $deadline = $this->rescheduleDeadline($session);

        if ($this->now()->gte($deadline)) {
            throw ValidationException::withMessages([
                'session_date' => 'Jadwal sesi ini sudah terkunci. Perubahan hanya bisa dilakukan '
                    .'paling lambat 24 jam sebelum sesi dimulai (batas: '
                    .$deadline->translatedFormat('d M Y, H:i').' WIB). '
                    .'Kalau member tidak hadir, tandai sesi sebagai tidak hadir.',
            ]);
        }

        $date = $date->copy()->startOfDay();

        if ($date->lt($package->starts_at->copy()->startOfDay()) || $date->gt($package->expires_at->copy()->startOfDay())) {
            throw ValidationException::withMessages([
                'session_date' => 'Tanggal harus di dalam masa berlaku paket ('
                    .$package->starts_at->translatedFormat('d M Y').' – '
                    .$package->expires_at->translatedFormat('d M Y').').',
            ]);
        }

        if (! $user->canAttendOn($date)) {
            $label = $user->gender === 'ikhwan' ? 'ganjil (laki-laki)' : 'genap (perempuan)';

            throw ValidationException::withMessages([
                'session_date' => 'Tanggal '.$date->day.' tidak sesuai jadwal '.$label.'.',
            ]);
        }

        $hours = app(OperatingHoursService::class);

        if ($hours->isClosedAllDay($date)) {
            throw ValidationException::withMessages([
                'session_date' => 'Gym tutup pada tanggal tersebut. Pilih tanggal lain.',
            ]);
        }

        $duration = max(15, (int) ($durationMinutes ?: $session->duration_minutes ?: 60));
        $start = $this->normalizeTime($startTime) ?? $session->start_time ?? '07:00';
        $end = $this->addMinutes($start, $duration);

        $clash = PtSession::query()
            ->whereDate('session_date', $date->toDateString())
            ->whereIn('status', [PtSession::STATUS_SCHEDULED, PtSession::STATUS_ONGOING])
            ->where('id', '!=', $session->id)
            ->where(function ($q) use ($session) {
                $q->where('user_id', $session->user_id)
                    ->orWhere('trainer_id', $session->trainer_id);
            })
            ->get()
            ->first(fn (PtSession $s) => $this->overlaps($s->start_time, $s->end_time, $start, $end));

        if ($clash) {
            throw ValidationException::withMessages([
                'start_time' => 'Jam bentrok dengan sesi lain ('.$clash->time_range_label.').',
            ]);
        }

        $session->update([
            'session_date' => $date->toDateString(),
            'start_time' => $start,
            'end_time' => $end,
            'duration_minutes' => $duration,
            'note' => $note ?? $session->note,
        ]);

        return $session->refresh();
    }

    /**
     * Batalkan sesi terjadwal (tidak mengurangi kuota).
     */
    public function cancelSession(PtSession $session, ?string $reason = null): PtSession
    {
        if ($session->status === PtSession::STATUS_DONE) {
            throw ValidationException::withMessages([
                'session' => 'Sesi yang sudah selesai tidak bisa dibatalkan.',
            ]);
        }

        $session->update([
            'status' => PtSession::STATUS_CANCELLED,
            'note' => $reason ?? $session->note,
        ]);

        return $session->refresh();
    }

    /* ==================================================================
     | PRESENSI SESI
     | ================================================================== */

    /**
     * Check-in sesi PT.
     *
     * Syarat:
     *  - sesi berstatus scheduled
     *  - tanggal sesi = hari ini
     *  - member masih punya membership aktif ATAU tiket visit hari ini
     */
    public function checkIn(PtSession $session, ?string $by = null): array
    {
        $now = $this->now();

        if ($session->status === PtSession::STATUS_ONGOING) {
            return ['ok' => false, 'message' => 'Sesi ini sudah check-in pukul '.$session->checked_in_at?->format('H:i').'.'];
        }

        if ($session->status !== PtSession::STATUS_SCHEDULED) {
            return ['ok' => false, 'message' => 'Sesi berstatus "'.$session->status_label.'" tidak bisa check-in.'];
        }

        if (! $session->session_date->isSameDay($now)) {
            return ['ok' => false, 'message' => 'Sesi ini dijadwalkan '.$session->session_date->translatedFormat('d F Y').', bukan hari ini.'];
        }

        $user = $session->user;

        if (! $user) {
            return ['ok' => false, 'message' => 'Member tidak ditemukan.'];
        }

        // Akses gym: membership aktif atau tiket visit hari ini.
        $access = app(AttendanceService::class)->accessFor($user, $now);

        if (! $access['ok']) {
            return ['ok' => false, 'message' => 'Member belum punya akses gym hari ini. '.($access['reason'] ?? '')];
        }

        $session->update([
            'status' => PtSession::STATUS_ONGOING,
            'checked_in_at' => $now,
            'checked_in_by' => $by,
        ]);

        return ['ok' => true, 'message' => 'Check-in sesi PT berhasil pukul '.$now->format('H:i').'.', 'session' => $session->refresh()];
    }

    /**
     * Check-out sesi PT: sesi dianggap selesai dan kuota berkurang.
     */
    public function checkOut(PtSession $session, ?string $by = null, ?string $trainerNote = null): array
    {
        if ($session->status !== PtSession::STATUS_ONGOING) {
            return ['ok' => false, 'message' => 'Sesi ini belum check-in.'];
        }

        $now = $this->now();

        DB::transaction(function () use ($session, $now, $by, $trainerNote) {
            $session->update([
                'status' => PtSession::STATUS_DONE,
                'checked_out_at' => $now,
                'checked_out_by' => $by,
                'trainer_note' => $trainerNote ?? $session->trainer_note,
            ]);

            $package = $session->package;

            if ($package) {
                $used = $package->sessions()->where('status', PtSession::STATUS_DONE)->count();

                $package->update([
                    'used_sessions' => $used,
                    'status' => $used >= $package->total_sessions
                        ? PtPackage::STATUS_COMPLETED
                        : $package->status,
                ]);
            }
        });

        return ['ok' => true, 'message' => 'Check-out sesi PT berhasil. Sesi dihitung selesai.', 'session' => $session->refresh()];
    }

    /**
     * Tandai sesi tidak hadir (missed) — kuota tetap terpakai.
     */
    public function markMissed(PtSession $session, ?string $by = null): array
    {
        if ($session->status === PtSession::STATUS_DONE) {
            return ['ok' => false, 'message' => 'Sesi ini sudah selesai.'];
        }

        DB::transaction(function () use ($session, $by) {
            $session->update([
                'status' => PtSession::STATUS_MISSED,
                'checked_out_by' => $by,
            ]);

            $package = $session->package;

            if ($package) {
                $used = $package->sessions()
                    ->whereIn('status', [PtSession::STATUS_DONE, PtSession::STATUS_MISSED])
                    ->count();

                $package->update([
                    'used_sessions' => $used,
                    'status' => $used >= $package->total_sessions
                        ? PtPackage::STATUS_COMPLETED
                        : $package->status,
                ]);
            }
        });

        return ['ok' => true, 'message' => 'Sesi ditandai tidak hadir. Kuota tetap terpakai.', 'session' => $session->refresh()];
    }

    /* ==================================================================
     | RINGKASAN
     | ================================================================== */

    /**
     * Ringkasan PT untuk dashboard member.
     *
     * @return array<string, mixed>|null
     */
    public function summaryFor(User $user): ?array
    {
        $package = PtPackage::query()
            ->forUser($user->id)
            ->whereIn('status', [PtPackage::STATUS_PENDING, PtPackage::STATUS_ACTIVE])
            ->orderByDesc('id')
            ->with('trainer')
            ->first();

        if (! $package) {
            return null;
        }

        $next = $package->nextSession();

        return [
            'package' => $package,
            'trainer' => $package->trainer,
            'remaining' => $package->remaining_sessions,
            'total' => $package->total_sessions,
            'used' => $package->used_sessions,
            'expires_at' => $package->expires_at,
            'days_left' => $package->days_left,
            'next_session' => $next,
            'is_usable' => $package->is_usable,
        ];
    }

    /**
     * Sesi PT hari ini untuk user (untuk dashboard & presensi).
     *
     * @return Collection<int, PtSession>
     */
    public function todaySessions(User $user): Collection
    {
        return PtSession::query()
            ->where('user_id', $user->id)
            ->whereDate('session_date', $this->now()->toDateString())
            ->whereIn('status', [PtSession::STATUS_SCHEDULED, PtSession::STATUS_ONGOING])
            ->orderBy('start_time')
            ->get();
    }

    /**
     * Sesi PT yang akan datang.
     *
     * @return Collection<int, PtSession>
     */
    public function upcomingSessions(User $user, int $limit = 5): Collection
    {
        return PtSession::query()
            ->where('user_id', $user->id)
            ->whereDate('session_date', '>=', $this->now()->toDateString())
            ->whereIn('status', [PtSession::STATUS_SCHEDULED, PtSession::STATUS_ONGOING])
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->limit($limit)
            ->get();
    }

    /* ==================================================================
     | HELPER
     | ================================================================== */

    /**
     * Batas waktu perubahan jadwal: 24 jam sebelum sesi dimulai.
     */
    public function rescheduleDeadline(PtSession $session): Carbon
    {
        $start = $session->session_date->copy()->startOfDay();

        if ($session->start_time) {
            $normalized = $this->normalizeTime($session->start_time);

            if ($normalized) {
                $start->setTimeFromTimeString($normalized.':00');
            }
        }

        return $start->subHours(24);
    }

    /**
     * Apakah jadwal sesi ini masih boleh diubah.
     */
    public function canReschedule(PtSession $session): bool
    {
        if (in_array($session->status, [PtSession::STATUS_DONE, PtSession::STATUS_CANCELLED], true)) {
            return false;
        }

        return $this->now()->lt($this->rescheduleDeadline($session));
    }

    public function normalizeTime(?string $time): ?string
    {
        $time = trim((string) $time);

        if ($time === '') {
            return null;
        }

        if (! preg_match('/^(\d{1,2})(?::(\d{1,2}))?/', $time, $m)) {
            return null;
        }

        $hour = (int) $m[1];
        $minute = isset($m[2]) ? (int) $m[2] : 0;

        if ($hour > 23 || $minute > 59) {
            return null;
        }

        return sprintf('%02d:%02d', $hour, $minute);
    }

    /**
     * Tambah menit ke jam "HH:MM", hasil "HH:MM" (dibatasi 23:59).
     */
    public function addMinutes(string $time, int $minutes): string
    {
        $normalized = $this->normalizeTime($time) ?? '07:00';
        [$h, $m] = array_map('intval', explode(':', $normalized));

        $total = min(23 * 60 + 59, $h * 60 + $m + max(0, $minutes));

        return sprintf('%02d:%02d', intdiv($total, 60), $total % 60);
    }

    /**
     * Apakah dua rentang jam bertumpuk.
     */
    protected function overlaps(?string $aStart, ?string $aEnd, ?string $bStart, ?string $bEnd): bool
    {
        $a1 = $this->minutesOf($aStart);
        $a2 = $this->minutesOf($aEnd);
        $b1 = $this->minutesOf($bStart);
        $b2 = $this->minutesOf($bEnd);

        if ($a1 === null || $a2 === null || $b1 === null || $b2 === null) {
            return false;
        }

        return $a1 < $b2 && $b1 < $a2;
    }

    protected function minutesOf(?string $time): ?int
    {
        $normalized = $this->normalizeTime($time);

        if ($normalized === null) {
            return null;
        }

        [$h, $m] = array_map('intval', explode(':', $normalized));

        return $h * 60 + $m;
    }

    /**
     * Membership aktif user (untuk syarat beli PT).
     */
    public function activeMembership(User $user): ?Membership
    {
        $today = $this->now()->toDateString();

        return Membership::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereDate('starts_at', '<=', $today)
            ->whereDate('ends_at', '>=', $today)
            ->orderByDesc('ends_at')
            ->first();
    }
}
