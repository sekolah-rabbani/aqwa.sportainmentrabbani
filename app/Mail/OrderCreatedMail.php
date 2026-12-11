<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\PaymentMethod;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderCreatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Terima kasih! Selesaikan pembayaran membership AQWA',
        );
    }

    public function content(): Content
    {
        // metode pembayaran yang dipakai pesanan ini (dari database)
        $methodCode = $this->order->meta['payment_method_code'] ?? null;

        $paymentMethod = $methodCode
            ? PaymentMethod::where('code', $methodCode)->first()
            : null;

        // fallback sesuai tipe pembayaran
        if (! $paymentMethod) {
            $fallbackType = $this->order->payment_type === 'qris_static'
                ? PaymentMethod::TYPE_QRIS
                : PaymentMethod::TYPE_BANK;

            $paymentMethod = PaymentMethod::where('type', $fallbackType)
                ->orderBy('sort_order')
                ->first();
        }

        return new Content(
            view: 'emails.order-created',
            with: [
                'name' => $this->order->user->name,
                'order' => $this->order,
                'plan' => $this->order->plan,
                'paymentMethod' => $paymentMethod,
                'manual' => config('aqwa.manual'),
                'qrisStatic' => config('aqwa.qris_static'),
            ],
        );
    }
}
