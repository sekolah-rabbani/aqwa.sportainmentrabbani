<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Kode OTP verifikasi email.
 */
class EmailOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $code,
        public int $ttlMinutes = 10,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Kode verifikasi email AQWA: '.$this->code,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.email-otp',
            with: [
                'name' => $this->user->name,
                'code' => $this->code,
                'ttl' => $this->ttlMinutes,
            ],
        );
    }
}
