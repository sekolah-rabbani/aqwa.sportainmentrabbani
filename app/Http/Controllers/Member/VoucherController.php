<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use App\Services\ReferralService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Halaman voucher milik member: voucher referral yang didapat dari
 * mengajak teman, plus cara membagikan kode referral sendiri.
 */
class VoucherController extends Controller
{
    public function __construct(private readonly ReferralService $referrals) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $vouchers = Voucher::where('owner_user_id', $user->id)
            ->orderByDesc('id')
            ->get();

        $aktif = $vouchers->filter(fn ($v) => $v->is_active
            && $v->used_count === 0
            && (! $v->ends_at || $v->ends_at->isFuture()));

        return view('member.vouchers', [
            'vouchers' => $vouchers,
            'aktifCount' => $aktif->count(),
            'maxActive' => (int) \App\Models\Setting::get('referral_max_active_vouchers', 2),
            'referralCode' => $user->permanentMemberCode(),
            'referralPhone' => $user->phone,
            'isActiveMember' => $this->referrals->isActiveMember($user),
            'referralEnabled' => (bool) \App\Models\Setting::get('referral_enabled', true),
            'percent' => (int) \App\Models\Setting::get('referral_discount_percent', 15),
            'maxDiscount' => (int) \App\Models\Setting::get('referral_max_discount', 50000),
            'validDays' => (int) \App\Models\Setting::get('referral_valid_days', 370),
        ]);
    }
}
