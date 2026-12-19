<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendance) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $now = $this->attendance->now();

        $bulan = $request->filled('bulan')
            ? Carbon::createFromFormat('Y-m', $request->query('bulan'), 'Asia/Jakarta')->startOfMonth()
            : $now->copy()->startOfMonth();

        $riwayat = Attendance::query()
            ->where('user_id', $user->id)
            ->whereBetween('date', [$bulan->toDateString(), $bulan->copy()->endOfMonth()->toDateString()])
            ->orderByDesc('date')
            ->orderByDesc('checked_in_at')
            ->get();

        $status = $this->attendance->todayStatus($user);

        $closed = Attendance::where('user_id', $user->id)->whereNotNull('checked_out_at')->get();

        $statistik = [
            'bulan_ini' => $riwayat->count(),
            'hari_ini' => $status['sessions']->count(),
            'total' => Attendance::where('user_id', $user->id)->count(),
            'rata_menit' => (int) round(
                $closed->avg(fn ($a) => $a->checked_in_at->diffInMinutes($a->checked_out_at)) ?: 0
            ),
        ];

        return view('member.attendance', [
            'user' => $user,
            'status' => $status,
            'riwayat' => $riwayat,
            'statistik' => $statistik,
            'bulan' => $bulan,
            'now' => $now,
            'hours' => app(\App\Services\OperatingHoursService::class)->forDate($now),
            'remaining' => app(\App\Services\OperatingHoursService::class)->remainingLabel($now),
        ]);
    }

    public function checkOut(Request $request): RedirectResponse
    {
        $result = $this->attendance->checkOut($request->user());

        return back()->with($result['ok'] ? 'status' : 'error', $result['message']);
    }

    /**
     * Scan QR statis di gym: otomatis check-in kalau belum masuk,
     * check-out kalau sedang di dalam.
     *
     * Dilindungi idempotency key: kalau form terkirim dua kali (double tap,
     * browser retry, atau scanner memicu submit ganda), hanya yang pertama
     * diproses.
     */
    public function scan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:64'],
            'scan_key' => ['nullable', 'string', 'max:64'],
        ], [
            'token.required' => 'Masukkan kode QR lokasi.',
        ]);

        $key = trim((string) ($data['scan_key'] ?? ''));

        if ($key !== '') {
            $cacheKey = 'attendance-scan:'.$request->user()->id.':'.$key;

            // Cache::add() hanya berhasil sekali untuk key yang sama.
            if (! \Illuminate\Support\Facades\Cache::add($cacheKey, true, now()->addMinutes(2))) {
                return back()->with('status', 'Scan sudah diproses. Tidak ada perubahan baru.');
            }
        }

        $result = $this->attendance->toggleByLocation($request->user(), $data['token']);

        return back()->with($result['ok'] ? 'status' : 'error', $result['message']);
    }
}
