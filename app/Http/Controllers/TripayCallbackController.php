<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\MailService;
use App\Services\TripayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TripayCallbackController extends Controller
{
    public function __construct(
        private readonly TripayService $tripay,
        private readonly CheckoutController $checkout,
        private readonly MailService $mail,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $raw = $request->getContent();
        $signature = $request->header('X-Callback-Signature');

        if (! $this->tripay->verifyCallback($raw, $signature)) {
            Log::warning('Tripay callback signature mismatch');

            return response()->json(['success' => false, 'message' => 'Invalid signature'], 403);
        }

        $payload = json_decode($raw, true) ?: [];
        $reference = $payload['merchant_ref'] ?? null;
        $status = strtoupper((string) ($payload['status'] ?? ''));

        $order = Order::where('reference', $reference)->first();

        if (! $order) {
            return response()->json(['success' => false, 'message' => 'Order not found'], 404);
        }

        DB::transaction(function () use ($order, $payload, $status) {
            $order->payments()->create([
                'provider' => 'tripay',
                'provider_reference' => $payload['reference'] ?? null,
                'method' => $payload['payment_method'] ?? null,
                'amount' => (int) ($payload['amount'] ?? $order->amount),
                'fee_merchant' => (int) ($payload['fee_merchant'] ?? 0),
                'fee_customer' => (int) ($payload['fee_customer'] ?? 0),
                'total_fee' => (int) ($payload['total_fee'] ?? 0),
                'amount_received' => (int) ($payload['amount_received'] ?? 0),
                'status' => $status === 'PAID' ? 'paid' : strtolower($status),
                'raw_payload' => $payload,
                'paid_at' => $status === 'PAID' ? now() : null,
            ]);

            if ($status === 'PAID' && $order->status !== 'paid') {
                $this->checkout->activate($order);

                $order->load('user', 'plan');
                if ($order->user) {
                    $this->mail->send($order->user, new \App\Mail\PaymentStatusMail($order, 'paid'), 'payment-paid');
                }
            } elseif (in_array($status, ['EXPIRED', 'FAILED', 'REFUND'], true)) {
                $order->update(['status' => strtolower($status)]);

                $order->load('user', 'plan');
                if ($order->user) {
                    $this->mail->send(
                        $order->user,
                        new \App\Mail\PaymentStatusMail($order, strtolower($status)),
                        'payment-'.strtolower($status)
                    );
                }
            }
        });

        return response()->json(['success' => true]);
    }
}
