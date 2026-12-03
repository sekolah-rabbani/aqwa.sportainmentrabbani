<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order, public string $status) {}

    public function envelope(): Envelope
    {
        $subject = match ($this->status) {
            'paid' => 'Pembayaran berhasil — membership AQWA aktif',
            'expired' => 'Pembayaran kedaluwarsa — pesanan AQWA dibatalkan',
            'failed' => 'Pembayaran gagal — silakan coba lagi',
            'refund' => 'Refund pembayaran AQWA diproses',
            default => 'Update status pembayaran AQWA',
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.payment-status',
            with: [
                'name' => $this->order->user->name,
                'order' => $this->order,
                'plan' => $this->order->plan,
                'status' => $this->status,
                'membership' => $this->status === 'paid'
                    ? $this->order->user->activeMembership()->first()
                    : null,
            ],
        );
    }
}
