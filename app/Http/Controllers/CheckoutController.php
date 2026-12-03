<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Models\Order;
use App\Models\Plan;
use App\Services\TripayService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function __construct(private readonly TripayService $tripay) {}

    public function index(Request $request): View
    {
        $plans = Plan::active()->get();
        $selected = $plans->firstWhere('code', $request->query('plan')) ?? $plans->firstWhere('is_popular') ?? $plans->first();

        return view('checkout.index', [
            'plans' => $plans,
            'selected' => $selected,
            'channels' => $this->tripay->channels(),
            'tripayReady' => $this->tripay->isConfigured(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'plan' => ['required', 'exists:aq_plans,code'],
            'method' => ['nullable', 'string', 'max:40'],
        ]);

        $plan = Plan::where('code', $data['plan'])->firstOrFail();

        $order = DB::transaction(function () use ($request, $plan, $data) {
            $order = Order::create([
                'user_id' => $request->user()->id,
                'plan_id' => $plan->id,
                'amount' => $plan->price,
                'fee' => 0,
                'total' => $plan->price,
                'status' => 'unpaid',
                'payment_method' => $data['method'] ?? null,
                'expires_at' => now()->addDay(),
            ]);

            if ($this->tripay->isConfigured() && ! empty($data['method'])) {
                $result = $this->tripay->createTransaction([
                    'method' => $data['method'],
                    'merchant_ref' => $order->reference,
                    'amount' => $order->total,
                    'customer_name' => $request->user()->name,
                    'customer_email' => $request->user()->email,
                    'customer_phone' => $request->user()->phone ?? '08000000000',
                    'order_items' => [[
                        'sku' => $plan->code,
                        'name' => 'Membership '.$plan->name,
                        'price' => $plan->price,
                        'quantity' => 1,
                    ]],
                    'callback_url' => config('aqwa.tripay.callback_url') ?: route('tripay.callback'),
                    'return_url' => route('dashboard'),
                    'expired_time' => now()->addDay()->timestamp,
                    'signature' => '',
                ]);

                if ($result['success']) {
                    $order->update([
                        'tripay_reference' => $result['data']['reference'] ?? null,
                        'checkout_url' => $result['data']['checkout_url'] ?? null,
                        'fee' => $result['data']['fee_customer'] ?? 0,
                        'total' => $result['data']['total_amount'] ?? $order->total,
                    ]);
                }
            }

            return $order;
        });

        if ($order->checkout_url) {
            return redirect()->away($order->checkout_url);
        }

        return redirect()->route('checkout.show', $order->reference)
            ->with('status', 'Pesanan dibuat. Instruksi pembayaran akan dikirim setelah pembayaran online aktif.');
    }

    public function show(Order $order): View
    {
        abort_unless($order->user_id === auth()->id(), 403);

        return view('checkout.show', ['order' => $order->load('plan')]);
    }

    /**
     * Aktifkan membership setelah pembayaran lunas.
     */
    public function activate(Order $order): Membership
    {
        $order->update(['status' => 'paid', 'paid_at' => now()]);

        $plan = $order->plan;
        $startsAt = now()->startOfDay();
        $endsAt = $startsAt->copy()->addMonths($plan->duration_months);

        return Membership::create([
            'user_id' => $order->user_id,
            'plan_id' => $plan->id,
            'member_code' => 'AQW-'.Str::upper(Str::random(8)),
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => 'active',
        ]);
    }
}
