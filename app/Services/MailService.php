<?php

namespace App\Services;

use App\Models\EmailLog;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MailService
{
    /**
     * Kirim email dan catat hasilnya ke aq_email_logs.
     */
    public function send(User $user, Mailable $mailable, string $template): bool
    {
        $log = EmailLog::create([
            'user_id' => $user->id,
            'to_email' => $user->email,
            'subject' => $mailable->envelope()->subject ?? '(tanpa subjek)',
            'template' => $template,
            'status' => 'queued',
        ]);

        try {
            Mail::to($user->email)->send($mailable);

            $log->update(['status' => 'sent', 'sent_at' => now()]);

            return true;
        } catch (Throwable $e) {
            Log::error('Email gagal dikirim', [
                'user_id' => $user->id,
                'template' => $template,
                'error' => $e->getMessage(),
            ]);

            $log->update(['status' => 'failed', 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Kirim email ke alamat bebas (bukan akun AQWA).
     *
     * Dipakai untuk notifikasi ke email karyawan di mst_email_karyawan,
     * yang tidak punya baris di aq_users. Tetap dicatat di aq_email_logs
     * dengan user_id null supaya riwayat pengiriman tetap bisa ditelusuri.
     */
    public function sendRaw(string $email, Mailable $mailable, string $template): bool
    {
        $log = EmailLog::create([
            'user_id' => null,
            'to_email' => $email,
            'subject' => $mailable->envelope()->subject ?? '(tanpa subjek)',
            'template' => $template,
            'status' => 'queued',
        ]);

        try {
            Mail::to($email)->send($mailable);

            $log->update(['status' => 'sent', 'sent_at' => now()]);

            return true;
        } catch (Throwable $e) {
            Log::error('Email gagal dikirim', [
                'to' => $email,
                'template' => $template,
                'error' => $e->getMessage(),
            ]);

            $log->update(['status' => 'failed', 'error' => $e->getMessage()]);

            return false;
        }
    }
}
