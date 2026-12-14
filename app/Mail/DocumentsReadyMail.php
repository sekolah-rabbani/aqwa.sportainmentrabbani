<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Dokumen membership (surat pernyataan + lampiran) sudah siap diunduh.
 */
class DocumentsReadyMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $memberCode,
        public int $documentCount,
        public ?string $planName = null,
        public ?string $documentNumber = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Dokumen membership kamu sudah siap',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.documents-ready',
            with: [
                'name' => $this->user->name,
                'memberCode' => $this->memberCode,
                'documentCount' => $this->documentCount,
                'planName' => $this->planName,
                'documentNumber' => $this->documentNumber,
            ],
        );
    }
}
