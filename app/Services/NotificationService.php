<?php

namespace App\Services;

use App\Mail\CheckinSuccessMail;
use App\Mail\DocumentsReadyMail;
use App\Mail\MembershipExpiringMail;
use App\Mail\OrderCreatedMail;
use App\Mail\OrderRejectedMail;
use App\Mail\PaymentReminderMail;
use App\Mail\PaymentStatusMail;
use App\Mail\PaymentVerifiedMail;
use App\Mail\ResetPasswordMail;
use App\Mail\VerifyEmailMail;
use App\Mail\WelcomeMail;
use App\Models\Membership;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Pusat notifikasi AQWA: email ke member + pesan Telegram ke grup admin.
 *
 * Semua pengiriman dibungkus try/catch supaya kegagalan notifikasi tidak
 * pernah menggagalkan alur utama (pendaftaran, pembayaran, check-in).
 *
 * Pemakaian:
 *   app(NotificationService::class)->orderCreated($order);
 *   app(NotificationService::class)->paymentVerified($order, $membership);
 */
class NotificationService
{
    public function __construct(
        protected MailService $mail,
        protected TelegramService $telegram,
    ) {}

    /* ==================================================================
     | AKUN
     | ================================================================== */

    public function registered(User $user): void
    {
        $this->safe(function () use ($user) {
            $this->mail->send($user, new WelcomeMail($user), 'welcome');
        }, 'registered.email', $user->id);

        $this->safe(function () use ($user) {
            $this->telegram->toAdmin(implode("\n", [
                '<b>👤 Pendaftaran member baru</b>',
                '',
                '<b>Nama</b>: '.$this->telegram->escape($user->name),
                '<b>Email</b>: '.$this->telegram->escape((string) $user->email),
                '<b>WhatsApp</b>: '.$this->telegram->escape((string) $user->phone),
                '<b>Kategori</b>: '.($user->gender === 'akhwat' ? 'Perempuan' : 'Laki-laki'),
                '',
                '<i>'.$this->now().'</i>',
            ]), 'user.registered');
        }, 'registered.telegram', $user->id);
    }

    public function verificationLink(User $user, string $url): void
    {
        $this->safe(function () use ($user, $url) {
            $this->mail->send($user, new VerifyEmailMail($user, $url), 'verify-email');
        }, 'verify.email', $user->id);
    }

    public function passwordResetLink(User $user, string $url): bool
    {
        return (bool) $this->safe(function () use ($user, $url) {
            return $this->mail->send($user, new ResetPasswordMail($user, $url), 'reset-password');
        }, 'reset.email', $user->id);
    }

    /* ==================================================================
     | PESANAN
     | ================================================================== */

    public function orderCreated(Order $order): void
    {
        $order->loadMissing('user', 'plan');

        $this->safe(function () use ($order) {
            $this->mail->send($order->user, new OrderCreatedMail($order), 'order-created');
        }, 'order.created.email', $order->id);

        $this->safe(function () use ($order) {
            $this->telegram->toAdmin(implode("\n", [
                '<b>🧾 Pesanan baru</b>',
                '',
                '<b>Referensi</b>: '.$this->telegram->escape((string) $order->reference),
                '<b>Member</b>: '.$this->telegram->escape((string) $order->user?->name),
                '<b>Paket</b>: '.$this->telegram->escape((string) $order->plan?->name),
                '<b>Total</b>: Rp'.number_format((int) $order->total, 0, ',', '.'),
                '<b>Metode</b>: '.$this->telegram->escape($this->paymentLabel($order)),
                '',
                '<i>'.$this->now().'</i>',
            ]), 'order.created');
        }, 'order.created.telegram', $order->id);
    }

    /**
     * Beri tahu email karyawan bahwa NIK-nya dipakai untuk pendaftaran KPK.
     *
     * Dilewati kalau karyawan tidak punya email di mst_email_karyawan —
     * sesuai kesepakatan, pendaftaran tetap boleh jalan.
     */
    public function employeeNikUsed(Order $order): void
    {
        $order->loadMissing('user', 'plan');

        $email = trim((string) $order->employee_email);

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Log::info('KPK: email karyawan tidak tersedia, notifikasi dilewati', [
                'order_id' => $order->id,
                'nik' => $order->employee_nik,
            ]);

            return;
        }

        $this->safe(function () use ($order, $email) {
            $this->mail->sendRaw(
                $email,
                new \App\Mail\EmployeeNikUsedMail(
                    $order,
                    (string) ($order->employee_name ?? 'Karyawan'),
                    (string) $order->employee_nik,
                ),
                'employee-nik-used'
            );
        }, 'employee.nik.used.email', $order->id);

        $this->safe(function () use ($order) {
            $this->telegram->toAdmin(implode("\n", [
                '<b>🏦 Pendaftaran KPK</b>',
                '',
                '<b>NIK</b>: '.$this->telegram->escape((string) $order->employee_nik),
                '<b>Karyawan</b>: '.$this->telegram->escape((string) $order->employee_name),
                '<b>Pendaftar</b>: '.$this->telegram->escape((string) $order->user?->name),
                '<b>Paket</b>: '.$this->telegram->escape((string) $order->plan?->name),
                '<b>Nilai</b>: Rp'.number_format((int) $order->total, 0, ',', '.'),
                '<b>Periode</b>: '.$this->telegram->escape((string) $order->kpk_period),
                '',
                '<i>'.$this->now().'</i>',
            ]), 'order.kpk.telegram');
        }, 'order.kpk.telegram', $order->id);
    }

    public function paymentClaimed(Order $order): void
    {        $order->loadMissing('user', 'plan');

        $this->safe(function () use ($order) {
            $this->telegram->toAdmin(implode("\n", [
                '<b>💰 Konfirmasi pembayaran masuk</b>',
                '',
                '<b>Referensi</b>: '.$this->telegram->escape((string) $order->reference),
                '<b>Member</b>: '.$this->telegram->escape((string) $order->user?->name),
                '<b>Paket</b>: '.$this->telegram->escape((string) $order->plan?->name),
                '<b>Total</b>: Rp'.number_format((int) $order->total, 0, ',', '.'),
                '<b>Metode</b>: '.$this->telegram->escape($this->paymentLabel($order)),
                '',
                'Perlu diverifikasi admin.',
                '<i>'.$this->now().'</i>',
            ]), 'order.claimed');
        }, 'order.claimed.telegram', $order->id);
    }

    public function paymentVerified(Order $order, ?Membership $membership = null): void
    {
        $order->loadMissing('user', 'plan');

        $this->safe(function () use ($order, $membership) {
            $this->mail->send($order->user, new PaymentVerifiedMail($order, $membership), 'payment-verified');
        }, 'payment.verified.email', $order->id);

        // Voucher referral untuk pengajak (kalau order ini dari kode referral).
        $this->safe(function () use ($order) {
            $this->grantReferralVoucher($order);
        }, 'payment.verified.referral', $order->id);

        $this->safe(function () use ($order, $membership) {
            $lines = [
                '<b>✅ Pembayaran diverifikasi</b>',
                '',
                '<b>Referensi</b>: '.$this->telegram->escape((string) $order->reference),
                '<b>Member</b>: '.$this->telegram->escape((string) $order->user?->name),
                '<b>Paket</b>: '.$this->telegram->escape((string) $order->plan?->name),
                '<b>Diterima</b>: Rp'.number_format((int) ($order->paid_amount ?? $order->total), 0, ',', '.'),
            ];

            if ($membership) {
                $lines[] = '<b>Kode member</b>: '.$this->telegram->escape((string) $membership->member_code);
                $lines[] = '<b>Aktif</b>: '.$membership->starts_at->translatedFormat('d M Y')
                    .' – '.$membership->ends_at->translatedFormat('d M Y');
            }

            $lines[] = '';
            $lines[] = '<i>'.$this->now().'</i>';

            $this->telegram->toAdmin(implode("\n", $lines), 'order.paid');
        }, 'payment.verified.telegram', $order->id);
    }

    public function orderRejected(Order $order, ?string $reason = null): void
    {
        $order->loadMissing('user', 'plan');

        $this->safe(function () use ($order, $reason) {
            $this->mail->send($order->user, new OrderRejectedMail($order, $reason), 'order-rejected');
        }, 'order.rejected.email', $order->id);

        $this->safe(function () use ($order, $reason) {
            $this->telegram->toAdmin(implode("\n", [
                '<b>❌ Pesanan ditolak</b>',
                '',
                '<b>Referensi</b>: '.$this->telegram->escape((string) $order->reference),
                '<b>Member</b>: '.$this->telegram->escape((string) $order->user?->name),
                '<b>Alasan</b>: '.$this->telegram->escape((string) ($reason ?: '-')),
                '',
                '<i>'.$this->now().'</i>',
            ]), 'order.rejected');
        }, 'order.rejected.telegram', $order->id);
    }

    public function paymentStatus(Order $order, string $status): void
    {
        $order->loadMissing('user', 'plan');

        $this->safe(function () use ($order, $status) {
            $this->mail->send($order->user, new PaymentStatusMail($order, $status), 'payment-'.$status);
        }, 'payment.status.email', $order->id);
    }

    public function paymentReminder(Order $order): void
    {
        $order->loadMissing('user', 'plan');

        $this->safe(function () use ($order) {
            $this->mail->send($order->user, new PaymentReminderMail($order), 'payment-reminder');
        }, 'payment.reminder.email', $order->id);
    }

    /* ==================================================================
     | KUNJUNGAN & DOKUMEN
     | ================================================================== */

    public function checkedIn(User $user, string $memberCode, ?\Carbon\Carbon $membershipEndsAt = null): void
    {
        $this->safe(function () use ($user, $memberCode, $membershipEndsAt) {
            $this->mail->send(
                $user,
                new CheckinSuccessMail($user, $memberCode, now('Asia/Jakarta'), $membershipEndsAt),
                'checkin-success'
            );
        }, 'checkin.email', $user->id);

        $this->safe(function () use ($user, $memberCode) {
            $this->telegram->toAdmin(implode("\n", [
                '<b>🏋️ Check-in</b>',
                '',
                '<b>Member</b>: '.$this->telegram->escape((string) $user->name),
                '<b>Kode</b>: '.$this->telegram->escape($memberCode),
                '<b>Jam</b>: '.now('Asia/Jakarta')->format('H:i').' WIB',
                '',
                '<i>'.$this->now().'</i>',
            ]), 'attendance.checkin');
        }, 'checkin.telegram', $user->id);
    }

    public function documentsReady(User $user, string $memberCode, int $count, ?string $planName = null, ?string $documentNumber = null): void
    {
        $this->safe(function () use ($user, $memberCode, $count, $planName, $documentNumber) {
            $this->mail->send(
                $user,
                new DocumentsReadyMail($user, $memberCode, $count, $planName, $documentNumber),
                'documents-ready'
            );
        }, 'documents.email', $user->id);
    }

    public function membershipExpiring(Membership $membership, int $daysLeft): void
    {
        $membership->loadMissing('user', 'plan');

        $this->safe(function () use ($membership, $daysLeft) {
            $this->mail->send(
                $membership->user,
                new MembershipExpiringMail($membership, $daysLeft),
                'membership-expiring'
            );
        }, 'membership.expiring.email', $membership->id);
    }

    /* ==================================================================
     | REFERRAL
     | ================================================================== */

    /**
     * Beri voucher referral ke pengajak setelah order referee lunas,
     * lalu kirim email + info ke grup admin.
     */
    public function grantReferralVoucher(Order $order): void
    {
        $voucher = app(\App\Services\ReferralService::class)->reward($order);

        if (! $voucher) {
            return;
        }

        $referral = \App\Models\Referral::where('voucher_id', $voucher->id)->first();
        $referrer = $referral?->referrer;

        if (! $referrer) {
            return;
        }

        $this->safe(function () use ($referrer, $voucher, $referral) {
            $this->mail->send(
                $referrer,
                new \App\Mail\ReferralVoucherMail($referrer, $voucher, $referral?->referee),
                'referral-voucher'
            );
        }, 'referral.email', $referrer->id);

        $this->safe(function () use ($referrer, $voucher, $referral) {
            $this->telegram->toAdmin(implode("\n", [
                '<b>🎁 Voucher referral diberikan</b>',
                '',
                '<b>Untuk</b>: '.$this->telegram->escape((string) $referrer->name),
                '<b>Kode voucher</b>: '.$this->telegram->escape((string) $voucher->code),
                '<b>Potongan</b>: '.$voucher->label
                    .($voucher->max_discount ? ' (maks Rp'.number_format($voucher->max_discount, 0, ',', '.').')' : ''),
                '<b>Berlaku s/d</b>: '.$voucher->ends_at?->translatedFormat('d F Y'),
                '<b>Dari</b>: '.$this->telegram->escape((string) ($referral?->referee?->name ?? '-')),
                '',
                '<i>'.$this->now().'</i>',
            ]), 'referral.rewarded');
        }, 'referral.telegram', $referrer->id);
    }

    /* ==================================================================
     | ERROR
     | ================================================================== */

    public function error(Throwable $e, array $context = []): void
    {
        $this->safe(function () use ($e, $context) {
            $this->telegram->alertError($e, $context);
        }, 'error.telegram');
    }

    /* ==================================================================
     | BANTUAN
     | ================================================================== */

    /**
     * Jalankan aksi notifikasi tanpa pernah melempar error ke pemanggil.
     */
    protected function safe(callable $action, string $label, mixed $id = null): mixed
    {
        try {
            return $action();
        } catch (Throwable $e) {
            Log::warning('Notifikasi gagal: '.$label, [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    protected function paymentLabel(Order $order): string
    {
        $method = $order->paymentMethod?->name;

        return $method
            ? $order->payment_type_label.' — '.$method
            : $order->payment_type_label;
    }

    protected function now(): string
    {
        return now('Asia/Jakarta')->translatedFormat('d F Y, H:i').' WIB';
    }
}
