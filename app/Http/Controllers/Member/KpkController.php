<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\EmployeeLink;
use App\Models\Order;
use App\Services\EmployeeService;
use Illuminate\Contracts\View\View;

/**
 * Halaman status KPK untuk member.
 *
 * Dipakai untuk dua hal:
 *  - member yang SUDAH punya akun dan ingin perpanjang lewat KPK
 *    (lihat status relasi NIK-nya di sini, lalu lanjut ke checkout),
 *  - member yang relasinya masih menunggu verifikasi / ditolak admin.
 */
class KpkController extends Controller
{
    public function __construct(protected EmployeeService $employees) {}

    public function index(): View
    {
        $user = auth()->user();

        $link = EmployeeLink::where('user_id', $user->id)->first();

        // Riwayat pesanan KPK milik member ini.
        $orders = Order::with('plan')
            ->where('user_id', $user->id)
            ->whereNotNull('employee_nik')
            ->orderByDesc('created_at')
            ->limit(12)
            ->get();

        // Paket 1 bulan, satu-satunya yang boleh memakai KPK.
        $monthlyPlan = \App\Models\Plan::purchasable()
            ->where('type', '!=', 'visit')
            ->where('duration_months', 1)
            ->first();

        return view('member.kpk', [
            'link' => $link,
            'orders' => $orders,
            'monthlyPlan' => $monthlyPlan,
            'relationLabels' => EmployeeLink::relationLabels(),
        ]);
    }
}
