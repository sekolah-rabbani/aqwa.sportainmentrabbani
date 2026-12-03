<?php

namespace App\Http\Controllers;

use App\Mail\PaymentStatusMail;
use App\Models\Order;
use App\Services\MailService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Halaman simulasi pembayaran Tripay untuk keperluan testing.
 * Hanya aktif saat APP_ENV=local atau TRIPAY_SIMULATOR=true.
 */
class PaymentSimulatorController extends Controller
{
    public function __construct(
        private readonly CheckoutController $checkout,
        private readonly MailService $mail,
    ) {}

    public function index(Request $request): View
    {
        $this->guard();

        $order = null;
        $reference = trim((string) $request->query('reference'));

        if ($reference !== '') {
            $order = Order::with('user', 'plan')
                ->where('reference', $reference)
                ->orWhere('tripay_reference', $reference)
                ->first();
        }

        return view('simulator.index', [
            'reference' => $reference,
            'order' => $order,
            'recent' => Order::with('user', 'plan')->latest()->limit(10)->get(),
        ]);
    }

    public function pay(Request $request): RedirectResponse
    {
        $this->guard();

        $data = $request->validate([
            'reference' => ['required', 'string', 'max:60'],
            'status' => ['required', 'in:PAID,EXPIRED,FAILED,REFUND'],
        ], [
            'reference.required' => 'Masukkan nomor pesanan atau referensi Tripay.',
        ]);

        $order = Order::with('user', 'plan')
            ->where('reference', $data['reference'])
            ->orWhere('tripay_reference', $data['reference'])
            ->first();

        if (! $order) {
            return back()
                ->withInput()
                ->withErrors(['reference' => 'Pesanan dengan nomor "'.$data['reference'].'" tidak ditemukan.']);
        }

        if ($order->status === 'paid' && $data['status'] === 'PAID') {
            return back()->with('status', 'Pesanan '.$order->reference.' sudah lunas sebelumnya.');
        }

        DB::transaction(function () use ($order, $data) {
            $status = $data['status'];

            $order->payments()->create([
                'provider' => 'tripay-simulator',
                'provider_reference' => $order->tripay_reference ?: 'SIM-'.strtoupper(bin2hex(random_bytes(4))),
                'method' => $order->payment_method,
                'amount' => $order->amount,
                'fee_merchant' => 0,
                'fee_customer' => $order->fee,
                'total_fee' => $order->fee,
                'amount_received' => $status === 'PAID' ? $order->total : 0,
                'status' => $status === 'PAID' ? 'paid' : strtolower($status),
                'raw_payload' => ['source' => 'simulator', 'status' => $status],
                'paid_at' => $status === 'PAID' ? now() : null,
            ]);

            if ($status === 'PAID' && $order->status !== 'paid') {
                $this->checkout->activate($order);
            } elseif (in_array($status, ['EXPIRED', 'FAILED', 'REFUND'], true)) {
                $order->update(['status' => strtolower($status)]);
            }

            $order->load('user', 'plan');

            if ($order->user) {
                $this->mail->send(
                    $order->user,
                    new PaymentStatusMail($order, strtolower($status)),
                    'simulator-'.strtolower($status)
                );
            }
        });

        Log::info('Payment simulator used', [
            'reference' => $order->reference,
            'status' => $data['status'],
        ]);

        return redirect()
            ->route('simulator.index', ['reference' => $order->reference])
            ->with('status', 'Status pesanan '.$order->reference.' diubah menjadi '.$data['status'].'.');
    }

    private function guard(): void
    {
        $allowed = app()->environment('local')
            || config('aqwa.tripay.simulator', false);

        abort_unless($allowed, 404);
    }
}
