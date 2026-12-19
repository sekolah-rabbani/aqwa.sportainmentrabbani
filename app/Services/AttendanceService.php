<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\CheckinToken;
use App\Models\Membership;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Satu sumber kebenaran untuk presensi (check-in / check-out).
 *
 * Sumber akses yang sah:
 *  - Membership aktif (tanggal hari ini di antara starts_at..ends_at)
 *  - Visit pass yang sudah lunas dan tanggal kunjungannya hari ini
 *
 * Aturan jumlah check-in:
 *  - Member boleh check-in berkali-kali dalam sehari (pagi & malam),
 *    selama tanggalnya sesuai jadwal ganjil/genap.
 *  - Tiket visit hanya sekali pakai: setelah check-in, tiket hangus.
 */
class AttendanceService
{
    public const SOURCE_MEMBER = 'member';
    public const SOURCE_VISIT = 'visit';
    public const SOURCE_ADMIN = 'admin';
    public const SOURCE_QR = 'qr';

    /**
     * Durasi minimum sebelum scan QR kedua dianggap check-out.
     *
     * Mencegah check-in langsung diikuti check-out karena double submit
     * atau scan ganda beruntun (bug production: durasi 0j 0m).
     */
    public const MIN_SESSION_MINUTES = 5;

    public const MIN_SESSION_SECONDS = self::MIN_SESSION_MINUTES * 60;

    public function now(): Carbon
    {
        return Carbon::now('Asia/Jakarta');
    }

    /**
     * Cek apakah user boleh masuk hari ini.
     *
     * @return array{ok:bool,reason:?string,type:?string,membership:?Membership,order:?Order}
     */
    public function accessFor(User $user, ?Carbon $at = null): array
    {
        $at = ($at ?? $this->now())->copy();
        $today = $at->toDateString();

        // 1. Membership aktif
        $membership = Membership::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereDate('starts_at', '<=', $today)
            ->whereDate('ends_at', '>=', $today)
            ->orderByDesc('ends_at')
            ->first();

        if ($membership) {
            return [
                'ok' => true,
                'reason' => null,
                'type' => self::SOURCE_MEMBER,
                'membership' => $membership,
                'order' => null,
            ];
        }

        // 2. Visit pass lunas untuk hari ini yang belum dipakai
        $visit = Order::query()
            ->where('user_id', $user->id)
            ->where('status', 'paid')
            ->whereDate('visit_date', $today)
            ->whereHas('plan', fn ($q) => $q->where('type', 'visit'))
            ->whereDoesntHave('attendances')
            ->latest('id')
            ->first();

        if ($visit) {
            return [
                'ok' => true,
                'reason' => null,
                'type' => self::SOURCE_VISIT,
                'membership' => null,
                'order' => $visit,
            ];
        }

        // 3. Diagnosa alasan penolakan
        return [
            'ok' => false,
            'reason' => $this->rejectReason($user, $at),
            'type' => null,
            'membership' => null,
            'order' => null,
        ];
    }

    protected function rejectReason(User $user, Carbon $at): string
    {
        $today = $at->toDateString();

        $expired = Membership::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereDate('ends_at', '<', $today)
            ->orderByDesc('ends_at')
            ->first();

        if ($expired) {
            return 'Membership kamu berakhir pada '.$expired->ends_at->translatedFormat('d F Y').'. Perpanjang dulu untuk masuk.';
        }

        $future = Membership::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereDate('starts_at', '>', $today)
            ->orderBy('starts_at')
            ->first();

        if ($future) {
            return 'Membership kamu baru aktif pada '.$future->starts_at->translatedFormat('d F Y').'.';
        }

        // Tiket visit hari ini tapi sudah dipakai
        $usedVisit = Order::query()
            ->where('user_id', $user->id)
            ->where('status', 'paid')
            ->whereDate('visit_date', $today)
            ->whereHas('plan', fn ($q) => $q->where('type', 'visit'))
            ->whereHas('attendances')
            ->latest('id')
            ->first();

        if ($usedVisit) {
            return 'Tiket visit hari ini sudah dipakai untuk check-in. Tiket visit hanya berlaku sekali kunjungan.';
        }

        $visitLain = Order::query()
            ->where('user_id', $user->id)
            ->where('status', 'paid')
            ->whereNotNull('visit_date')
            ->whereHas('plan', fn ($q) => $q->where('type', 'visit'))
            ->latest('visit_date')
            ->first();

        if ($visitLain) {
            if ($visitLain->visit_date->lt($at->copy()->startOfDay())) {
                return 'Tiket visit untuk '.$visitLain->visit_date->translatedFormat('d F Y').' sudah hangus. Tiket visit hanya berlaku pada hari pembelian dan tidak bisa di-reschedule.';
            }

            return 'Tiket visit kamu untuk '.$visitLain->visit_date->translatedFormat('d F Y').', bukan hari ini.';
        }

        return 'Belum ada membership aktif atau tiket visit untuk hari ini.';
    }

    /**
     * Check-in. Member boleh berkali-kali sehari, visit hanya sekali.
     *
     * @return array{ok:bool,message:string,attendance:?Attendance,access:array}
     */
    public function checkIn(User $user, string $source = self::SOURCE_MEMBER, ?string $by = null): array
    {
        $at = $this->now();
        $today = $at->toDateString();

        // Dokumen wajib lengkap: tanda tangan surat pernyataan + foto member.
        if (! $user->hasCompleteDocuments()) {
            $missing = $user->missingDocuments();

            return [
                'ok' => false,
                'message' => 'Dokumen belum lengkap: '.implode(', ', $missing).'. Lengkapi dulu sebelum check-in.',
                'attendance' => null,
                'access' => [],
            ];
        }

        // Jadwal gender
        if (! $user->canAttendOn($at)) {
            $label = $user->gender === 'ikhwan' ? 'ganjil (laki-laki)' : 'genap (perempuan)';

            return [
                'ok' => false,
                'message' => 'Hari ini tanggal '.$at->day.'. Jadwal kamu tanggal '.$label.'. Silakan datang di tanggal yang sesuai.',
                'attendance' => null,
                'access' => [],
            ];
        }

        // Gym tutup (libur / maintenance) dari admin.
        $hours = app(\App\Services\OperatingHoursService::class);
        $hoursToday = $hours->forDate($at);

        if ($hoursToday['is_closed']) {
            return [
                'ok' => false,
                'message' => 'Gym tutup hari ini'.($hoursToday['note'] ? ': '.$hoursToday['note'] : '').'.',
                'attendance' => null,
                'access' => [],
            ];
        }

        // Penutupan sebagian: tolak kalau sekarang di dalam jam tutup.
        foreach ($hoursToday['closures'] as $closure) {
            if (! $closure->coversWholeDay() && $closure->coversTime($at)) {
                return [
                    'ok' => false,
                    'message' => 'Gym tutup sementara: '.$closure->title.' ('.$closure->time_range_label.').',
                    'attendance' => null,
                    'access' => [],
                ];
            }
        }

        $access = $this->accessFor($user, $at);

        if (! $access['ok']) {
            return ['ok' => false, 'message' => $access['reason'], 'attendance' => null, 'access' => $access];
        }

        // Sesi yang masih terbuka → jangan buat sesi baru, minta check-out dulu.
        $open = $this->openSession($user, $at);

        if ($open) {
            return [
                'ok' => true,
                'message' => 'Kamu masih di dalam gym sejak pukul '.$open->checked_in_at->format('H:i').'. Check-out dulu sebelum check-in lagi.',
                'attendance' => $open,
                'access' => $access,
            ];
        }

        // Tiket visit: sekali pakai.
        if ($access['type'] === self::SOURCE_VISIT) {
            $used = Attendance::query()
                ->where('order_id', $access['order']->id)
                ->exists();

            if ($used) {
                return [
                    'ok' => false,
                    'message' => 'Tiket visit ini sudah dipakai. Tiket visit hanya berlaku untuk satu kali kunjungan.',
                    'attendance' => null,
                    'access' => $access,
                ];
            }
        }

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'membership_id' => $access['membership']?->id,
            'order_id' => $access['order']?->id,
            'date' => $today,
            'checked_in_at' => $at,
            'source' => $access['type'] === self::SOURCE_VISIT ? self::SOURCE_VISIT : $source,
            'checked_in_by' => $by,
        ]);

        $sesi = Attendance::query()
            ->where('user_id', $user->id)
            ->whereDate('date', $today)
            ->count();

        $message = 'Check-in berhasil pukul '.$at->format('H:i').'. Selamat berlatih!';

        if ($sesi > 1) {
            $message = 'Check-in sesi ke-'.$sesi.' berhasil pukul '.$at->format('H:i').'. Selamat berlatih!';
        }

        // Notifikasi check-in (email + grup admin). Tidak pernah menggagalkan check-in.
        app(\App\Services\NotificationService::class)->checkedIn(
            $user,
            (string) ($user->permanentMemberCode() ?? '-'),
            $access['membership']?->ends_at
        );

        return [
            'ok' => true,
            'message' => $message,
            'attendance' => $attendance,
            'access' => $access,
        ];
    }

    /**
     * Check-out dari sesi yang masih terbuka.
     *
     * @return array{ok:bool,message:string,attendance:?Attendance}
     */
    public function checkOut(User $user, ?string $by = null): array
    {
        $at = $this->now();

        $attendance = $this->openSession($user, $at);

        if (! $attendance) {
            $last = Attendance::query()
                ->where('user_id', $user->id)
                ->whereDate('date', $at->toDateString())
                ->orderByDesc('checked_in_at')
                ->first();

            if ($last?->checked_out_at) {
                return [
                    'ok' => false,
                    'message' => 'Kamu sudah check-out pukul '.$last->checked_out_at->format('H:i').'.',
                    'attendance' => $last,
                ];
            }

            return ['ok' => false, 'message' => 'Belum ada check-in hari ini.', 'attendance' => null];
        }

        // Jangan izinkan check-out sesi yang baru saja dimulai.
        $elapsed = (int) $attendance->checked_in_at->diffInSeconds($at, false);

        if ($elapsed < self::MIN_SESSION_SECONDS) {
            return [
                'ok' => false,
                'message' => 'Kamu baru check-in pukul '.$attendance->checked_in_at->format('H:i')
                    .'. Check-out bisa dilakukan setelah '.self::MIN_SESSION_MINUTES.' menit.',
                'attendance' => $attendance,
            ];
        }

        $attendance->update([
            'checked_out_at' => $at,
            'checked_out_by' => $by,
        ]);

        return [
            'ok' => true,
            'message' => 'Check-out pukul '.$at->format('H:i').' ('.$attendance->duration.'). Sampai jumpa lagi!',
            'attendance' => $attendance,
        ];
    }

    /**
     * Sesi hari ini yang belum check-out.
     */
    public function openSession(User $user, ?Carbon $at = null): ?Attendance
    {
        $at = $at ?? $this->now();

        return Attendance::query()
            ->where('user_id', $user->id)
            ->whereDate('date', $at->toDateString())
            ->whereNull('checked_out_at')
            ->orderByDesc('checked_in_at')
            ->first();
    }

    /**
     * Semua sesi hari ini, terlama dulu.
     *
     * @return Collection<int, Attendance>
     */
    public function todaySessions(User $user, ?Carbon $at = null): Collection
    {
        $at = $at ?? $this->now();

        return Attendance::query()
            ->where('user_id', $user->id)
            ->whereDate('date', $at->toDateString())
            ->orderBy('checked_in_at')
            ->get();
    }

    /**
     * Status presensi hari ini untuk ditampilkan di UI.
     *
     * @return array{checked_in:bool,checked_out:bool,attendance:?Attendance,sessions:Collection,access:array,documents_complete:bool,missing_documents:array}
     */
    public function todayStatus(User $user): array
    {
        $at = $this->now();
        $sessions = $this->todaySessions($user, $at);
        $open = $sessions->firstWhere('checked_out_at', null);

        return [
            'checked_in' => $open !== null,
            'checked_out' => $sessions->isNotEmpty() && $open === null,
            'attendance' => $open ?? $sessions->last(),
            'sessions' => $sessions,
            'access' => $this->accessFor($user, $at),
            'documents_complete' => $user->hasCompleteDocuments(),
            'missing_documents' => $user->missingDocuments(),
        ];
    }

    /**
     * QR statis di gym: satu kode untuk check-in sekaligus check-out.
     * Kalau sedang di dalam → check-out, kalau belum → check-in.
     *
     * @return array{ok:bool,message:string,attendance:?Attendance,action:?string}
     */
    /**
     * Scan QR statis di pintu masuk gym.
     *
     * Otomatis check-in kalau belum masuk, check-out kalau sedang di dalam.
     *
     * PENTING: kalau sesi baru saja dimulai (kurang dari MIN_SESSION_MINUTES),
     * scan berikutnya TIDAK dianggap check-out. Ini mencegah bug nyata di
     * production: user scan sekali, browser mengirim form dua kali (atau user
     * scan dua kali beruntun), sehingga check-in langsung diikuti check-out
     * dengan durasi 0 menit.
     */
    public function toggleByLocation(User $user, string $code): array
    {
        if (! $this->isValidLocationCode($code)) {
            return ['ok' => false, 'message' => 'QR lokasi tidak dikenali.', 'attendance' => null, 'action' => null];
        }

        $open = $this->openSession($user);

        if ($open) {
            // Sesi baru saja dimulai -> jangan check-out, anggap scan ganda.
            $elapsed = (int) $open->checked_in_at->diffInSeconds($this->now(), false);

            if ($elapsed < self::MIN_SESSION_SECONDS) {
                return [
                    'ok' => true,
                    'message' => 'Kamu sudah check-in pukul '.$open->checked_in_at->format('H:i')
                        .'. Scan berikutnya untuk check-out akan aktif setelah '
                        .self::MIN_SESSION_MINUTES.' menit.',
                    'attendance' => $open,
                    'action' => 'ignored',
                ];
            }

            $result = $this->checkOut($user);

            return [...$result, 'action' => 'checkout'];
        }

        $result = $this->checkIn($user, self::SOURCE_QR);

        return [...$result, 'action' => 'checkin'];
    }

    public function isValidLocationCode(string $code): bool
    {
        $expected = $this->locationCode();

        if ($expected === '') {
            return false;
        }

        return hash_equals($expected, trim($code));
    }

    /**
     * Kode QR statis di pintu masuk gym.
     *
     * Disimpan di tabel aq_settings supaya bisa diubah dari admin AQWA
     * (project sportainment-stagging). Fallback ke config kalau belum diisi.
     */
    public function locationCode(): string
    {
        $fromDb = \App\Models\Setting::get('gym_qr_code');

        if (is_string($fromDb) && trim($fromDb) !== '') {
            return trim($fromDb);
        }

        return (string) config('aqwa.gym_qr_code');
    }

    /**
     * Buat token QR sekali pakai (dipakai bila butuh QR berbatas waktu).
     */
    public function issueToken(string $purpose = 'checkin', int $minutes = 5): CheckinToken
    {
        return CheckinToken::create([
            'token' => Str::random(48),
            'purpose' => $purpose,
            'expires_at' => $this->now()->addMinutes($minutes),
        ]);
    }

    /**
     * Pakai token QR sekali pakai.
     *
     * @return array{ok:bool,message:string,attendance:?Attendance}
     */
    public function consumeToken(User $user, string $token): array
    {
        $row = CheckinToken::where('token', $token)->first();

        if (! $row) {
            return ['ok' => false, 'message' => 'QR tidak dikenali.', 'attendance' => null];
        }

        if ($row->used_at) {
            return ['ok' => false, 'message' => 'QR ini sudah dipakai.', 'attendance' => null];
        }

        if ($row->expires_at->isPast()) {
            return ['ok' => false, 'message' => 'QR sudah kedaluwarsa. Minta petugas menampilkan QR baru.', 'attendance' => null];
        }

        $result = $this->checkIn($user, self::SOURCE_QR);

        if ($result['ok']) {
            $row->update(['used_at' => $this->now(), 'used_by' => $user->id]);
        }

        return [
            'ok' => $result['ok'],
            'message' => $result['message'],
            'attendance' => $result['attendance'],
        ];
    }
}
