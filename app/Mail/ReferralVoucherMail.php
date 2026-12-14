<?php

namespace App\Mail;

use App\Models\User;
use App\Models\Voucher;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Voucher referral untuk member yang mengajak teman.
 */
class ReferralVoucherMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public Voucher $voucher,
        public ?User $referee = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Kamu dapat voucher referral dari AQWA',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.referral-voucher',
            with: [
                'name' => $this->user->name,
                'voucher' => $this->voucher,
                'refereeName' => $this->referee?->name,
            ],
        );
    }
}
