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
}
