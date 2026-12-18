<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Plan;
use App\Services\PtService;
use App\Services\UniqueCodeService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Checkout paket Personal Trainer saja (tanpa membership).
 *
 * Dipakai member yang sudah aktif dan ingin menambah paket PT di
 * pesanan terpisah — mis. setelah membership dibayar lewat KPK.
 */
class PtCheckoutController extends Controller
{
    public function __construct(
        protected PtService $pt,
        protected UniqueCodeService $uniqueCode,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        // Harus punya membership aktif untuk bisa latihan PT.
        if (! $this->pt->activeMembership($user)) {
            return redirect()
                ->route('member.pt')
                ->with('error', 'Paket Personal Trainer hanya bisa dibeli saat membership kamu masih aktif. Perpanjang membership dulu.');
        }

        // Sudah punya paket PT aktif -> tidak boleh beli lagi.
        if ($this->pt->hasActivePackage($user)) {
            return redirect()
                ->route('member.pt')
                ->with('error', 'Kamu masih punya paket Personal Trainer yang aktif. Selesaikan dulu paket tersebut.');
        }

        $plans = Plan::purchasable()->pt()->get();

        if ($plans->isEmpty()) {
            return redirect()
                ->route('member.pt')
                ->with('error', 'Belum ada paket Personal Trainer yang tersedia. Hubungi admin AQWA.');
        }

        $selected = $plans->firstWhere('code', $request->query('paket'))
            ?? $plans->firstWhere('is_popular')
            ?? $plans->first();

        // Metode pembayaran: tanpa KPK (KPK hanya untuk membership).
        // Tetap tampilkan yang belum tersedia supaya member tahu statusnya.
        $paymentMethods = PaymentMethod::visible()
            ->where('code', '!=', 'kpk')
            ->get();

        $bankList = $paymentMethods->filter(fn ($m) => $m->is_bank)->values();
        $qrisList = $paymentMethods->filter(fn ($m) => $m->is_qris)->values();
        $cashList = $paymentMethods->filter(fn ($m) => $m->is_cash)->values();

        // Hanya yang benar-benar bisa dipakai.
        $bankUsable = $bankList->filter(fn ($m) => $m->is_available && $m->bank_detail !== null);
        $qrisUsable = $qrisList->filter(fn ($m) => $m->is_available);
        $cashUsable = $cashList->filter(fn ($m) => $m->is_available);

        return view('checkout.pt', [
            'plans' => $plans,
            'selected' => $selected,
            'bankList' => $bankList,
            'qrisList' => $qrisList,
            'cashList' => $cashList,
            'bankUsable' => $bankUsable,
            'qrisUsable' => $qrisUsable,
            'cashUsable' => $cashUsable,
            'manual' => config('aqwa.manual'),
            'qrisStatic' => config('aqwa.qris_static'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'pt_plan' => ['required', 'exists:aq_mst_plans,code'],
            'payment_type' => ['required', 'in:manual,qris_static,cash'],
            'payment_method_code' => ['nullable', 'string', 'max:40'],
        ], [
            'pt_plan.required' => 'Pilih paket Personal Trainer dulu.',
            'payment_type.required' => 'Pilih metode pembayaran.',
        ]);

        if (! $this->pt->activeMembership($user)) {
            throw ValidationException::withMessages([
                'pt_plan' => 'Membership kamu tidak aktif. Perpanjang membership dulu sebelum membeli paket PT.',
            ]);
        }

        if ($this->pt->hasActivePackage($user)) {
            throw ValidationException::withMessages([
                'pt_plan' => 'Kamu masih punya paket Personal Trainer yang aktif.',
            ]);
        }

        $plan = Plan::purchasable()->pt()->where('code', $data['pt_plan'])->first();

        if (! $plan) {
            throw ValidationException::withMessages(['pt_plan' => 'Paket Personal Trainer tidak ditemukan.']);
        }

        $isManual = in_array($data['payment_type'], ['manual', 'qris_static'], true);
        $isCash = $data['payment_type'] === 'cash';

        $methodCode = $data['payment_method_code'] ?? null;

        if ($isCash) {
            $methodCode = 'cash';
        }

        $method = $methodCode ? PaymentMethod::where('code', $methodCode)->first() : null;

        // Metode harus benar-benar tersedia (bukan yang berstatus tutup).
        if (! $method || ! $method->is_available) {
            throw ValidationException::withMessages([
                'payment_method_code' => 'Metode pembayaran yang kamu pilih belum tersedia. Pilih metode lain.',
            ]);
        }

        // Bank harus punya nomor rekening supaya bisa ditransfer.
        if ($method->is_bank && $method->bank_detail === null) {
            throw ValidationException::withMessages([
                'payment_method_code' => 'Rekening '.$method->name.' belum diatur admin. Pilih metode lain.',
            ]);
        }

        $amount = (int) $plan->effective_price;
        $code = $isManual ? $this->uniqueCode->generate() : null;
        $total = $isManual ? $this->uniqueCode->totalWithCode($amount, $code) : $amount;

        $order = DB::transaction(function () use ($user, $plan, $data, $methodCode, $method, $amount, $code, $total, $isCash) {
            return Order::create([
                'user_id' => $user->id,
                // Order PT saja: plan_id memakai paket PT supaya kolom
                // NOT NULL tetap terisi, dan pt_plan_id menandai ini order PT.
                'plan_id' => $plan->id,
                'pt_plan_id' => $plan->id,
                'pt_amount' => $amount,
                'payment_type' => $data['payment_type'],
                'base_amount' => $amount,
                'discount' => 0,
                'unique_code' => $code,
                'amount' => $amount,
                'fee' => 0,
                'total' => $total,
                'status' => 'unpaid',
                'payment_method' => $methodCode,
                'expires_at' => $isCash
                    ? null
                    : now()->addHours((int) config('aqwa.manual.expires_hours', 24)),
                'meta' => $method ? ['payment_method_code' => $method->code, 'pt_only' => true] : ['pt_only' => true],
            ]);
        });

        app(\App\Services\NotificationService::class)->orderCreated($order);

        return redirect()->route('checkout.show', $order->reference);
    }
}
