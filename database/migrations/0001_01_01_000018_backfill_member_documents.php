<?php

use App\Models\MemberDocument;
use App\Models\Membership;
use App\Models\Order;
use Illuminate\Database\Migrations\Migration;

/**
 * Backfill lampiran dokumen untuk order lama yang sudah lunas
 * tapi belum punya arsip dokumen.
 *
 * Titimangsa memakai tanggal pembayaran (paid_at), bukan created_at.
 */
return new class extends Migration
{
    public function up(): void
    {
        $orders = Order::query()
            ->where('status', 'paid')
            ->whereDoesntHave('plan', fn ($q) => $q->where('type', 'visit'))
            ->orderBy('id')
            ->get();

        foreach ($orders as $order) {
            if (MemberDocument::where('order_id', $order->id)->exists()) {
                continue;
            }

            // Membership lama belum menyimpan order_id, jadi cocokkan lewat
            // user + periode yang beririsan dengan tanggal pembayaran.
            $membership = Membership::where('order_id', $order->id)->first();

            if (! $membership) {
                $paidDate = $order->payment_date
                    ? \Carbon\Carbon::parse($order->payment_date)->toDateString()
                    : ($order->paid_at ? \Carbon\Carbon::parse($order->paid_at)->toDateString() : null);

                $membership = Membership::query()
                    ->where('user_id', $order->user_id)
                    ->when($paidDate, function ($q) use ($paidDate) {
                        $q->whereDate('starts_at', '<=', $paidDate)
                            ->whereDate('ends_at', '>=', $paidDate);
                    })
                    ->orderBy('id')
                    ->first();

                // Fallback terakhir: membership pertama milik user.
                if (! $membership) {
                    $membership = Membership::query()
                        ->where('user_id', $order->user_id)
                        ->orderBy('id')
                        ->first();
                }
            }

            if (! $membership) {
                continue;
            }

            $issued = $order->payment_date
                ? \Carbon\Carbon::parse($order->payment_date)
                : ($order->paid_at ? \Carbon\Carbon::parse($order->paid_at) : \Carbon\Carbon::now('Asia/Jakarta'));

            $sequence = (int) MemberDocument::where('user_id', $order->user_id)->max('sequence') + 1;

            MemberDocument::create([
                'user_id' => $order->user_id,
                'order_id' => $order->id,
                'membership_id' => $membership->id,
                'type' => 'membership',
                'member_code_snapshot' => $membership->member_code,
                'plan_name' => $order->plan?->name,
                'period_start' => $membership->starts_at,
                'period_end' => $membership->ends_at,
                'amount' => (int) ($order->paid_amount ?? $order->total),
                'issued_date' => $issued->toDateString(),
                'sequence' => $sequence,
            ]);
        }
    }

    public function down(): void
    {
        // Tidak dihapus: data arsip.
    }
};
