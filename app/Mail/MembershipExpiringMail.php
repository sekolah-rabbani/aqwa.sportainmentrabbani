<?php

namespace App\Mail;

use App\Models\Membership;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Pengingat membership akan segera berakhir.
 */
class MembershipExpiringMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Membership $membership,
        public int $daysLeft,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Membership kamu akan segera berakhir',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.membership-expiring',
            with: [
                'name' => $this->membership->user->name,
                'membership' => $this->membership,
                'plan' => $this->membership->plan,
                'daysLeft' => $this->daysLeft,
            ],
        );
    }
}
