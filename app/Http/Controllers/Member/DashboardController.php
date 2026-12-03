<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('dashboard.index', [
            'user' => $user,
            'membership' => $user->activeMembership()->with('plan')->first(),
            'orders' => $user->orders()->with('plan')->latest()->limit(5)->get(),
            'attendances' => $user->attendances()->latest('date')->limit(5)->get(),
        ]);
    }
}
