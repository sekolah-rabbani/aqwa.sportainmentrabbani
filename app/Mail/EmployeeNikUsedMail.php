<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Pemberitahuan ke email karyawan (dari mst_email_karyawan) bahwa NIK-nya
 * dipakai untuk mendaftar AQWA Gym dengan pembayaran KPK.
 *
 * Tujuannya proteksi: kalau NIK dipakai orang lain tanpa sepengetahuan
 * karyawan, dia bisa langsung menghubungi admin AQWA.
 */
class EmployeeNikUsedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public string $employeeName,
        public string $nik,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'NIK Anda dipakai untuk pendaftaran AQWA Gym (KPK)',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.employee-nik-used',
            with: [
                'order' => $this->order,
                'employeeName' => $this->employeeName,
                'nik' => $this->nik,
                'memberName' => $this->order->user?->name,
                'memberEmail' => $this->order->user?->email,
                'memberPhone' => $this->order->user?->phone,
                'planName' => $this->order->plan?->name,
                'total' => (int) $this->order->total,
                'period' => $this->order->kpk_period,
                'whatsapp' => config('aqwa.whatsapp'),
            ],
        );
    }
}
