<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\PtPackage;
use App\Models\PtSession;
use App\Services\PtService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Halaman Personal Trainer untuk member.
 *
 * Menampilkan paket PT aktif, kontak PT, sisa sesi, dan jadwal sesi.
 */
class PersonalTrainerController extends Controller
{
    public function __construct(protected PtService $pt) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $packages = $this->pt->packagesFor($user);
        $active = $packages->first(fn (PtPackage $p) => in_array($p->status, [
            PtPackage::STATUS_PENDING,
            PtPackage::STATUS_ACTIVE,
        ], true));

        $sessions = $active
            ? $active->sessions()->with('trainer')->get()
            : collect();

        $upcoming = $sessions
            ->filter(fn (PtSession $s) => in_array($s->status, [
                PtSession::STATUS_SCHEDULED,
                PtSession::STATUS_ONGOING,
            ], true))
            ->sortBy([['session_date', 'asc'], ['start_time', 'asc']])
            ->values();

        // Paket PT yang bisa dibeli (kalau belum punya paket aktif).
        $ptPlans = $active
            ? collect()
            : Plan::purchasable()->pt()->get();

        return view('member.personal-trainer', [
            'user' => $user,
            'packages' => $packages,
            'active' => $active,
            'sessions' => $sessions,
            'upcoming' => $upcoming,
            'ptPlans' => $ptPlans,
            'hasActive' => $active !== null,
        ]);
    }
}
