<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Dikirim saat admin menolak pesanan.
 */
class OrderRejectedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public ?string $reason = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pesanan kamu ditolak — AQWA Gym',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-rejected',
            with: [
                'name' => $this->order->user->name,
                'order' => $this->order,
                'plan' => $this->order->plan,
                'reason' => $this->reason,
            ],
        );
    }
}
