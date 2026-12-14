<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Konfirmasi check-in berhasil.
 */
class CheckinSuccessMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $memberCode,
        public \Carbon\Carbon $checkedInAt,
        public ?\Carbon\Carbon $membershipEndsAt = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Check-in berhasil — selamat berlatih!',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.checkin-success',
            with: [
                'name' => $this->user->name,
                'memberCode' => $this->memberCode,
                'checkedInAt' => $this->checkedInAt,
                'membershipEndsAt' => $this->membershipEndsAt,
            ],
        );
    }
}
