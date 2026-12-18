<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Order;
use App\Services\AttendanceService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly AttendanceService $attendance) {}

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $now = $this->attendance->now();

        $membership = $user->activeMembership()->with('plan')->first();
        $latest = $membership ?: $user->latestMembership();
        $visitPass = $user->todayVisitPass();
        $status = $this->attendance->todayStatus($user);

        $bulanIni = Attendance::query()
            ->where('user_id', $user->id)
            ->whereBetween('date', [
                $now->copy()->startOfMonth()->toDateString(),
                $now->copy()->endOfMonth()->toDateString(),
            ])
            ->count();

        $totalKunjungan = Attendance::where('user_id', $user->id)->count();

        $riwayat = Attendance::query()
            ->where('user_id', $user->id)
            ->latest('date')
            ->limit(6)
            ->get();

        $pesananAktif = Order::query()
            ->where('user_id', $user->id)
            ->where('status', 'unpaid')
            ->with('plan')
            ->latest('id')
            ->limit(3)
            ->get();

        // Ringkasan Personal Trainer (kalau member punya paket PT).
        $pt = app(\App\Services\PtService::class)->summaryFor($user);

        return view('member.dashboard', [
            'user' => $user,
            'membership' => $membership,
            'latestMembership' => $latest,
            'visitPass' => $visitPass,
            'status' => $status,
            'bulanIni' => $bulanIni,
            'totalKunjungan' => $totalKunjungan,
            'riwayat' => $riwayat,
            'pesananAktif' => $pesananAktif,
            'pt' => $pt,
            'now' => $now,
        ]);
    }
}
