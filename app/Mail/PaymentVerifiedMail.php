<?php

namespace App\Mail;

use App\Models\Membership;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Dikirim saat admin memverifikasi pembayaran (transfer manual / tunai).
 */
class PaymentVerifiedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public ?Membership $membership = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pembayaran kamu sudah diverifikasi — membership aktif',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.payment-verified',
            with: [
                'name' => $this->order->user->name,
                'order' => $this->order,
                'plan' => $this->order->plan,
                'membership' => $this->membership,
            ],
        );
    }
}
