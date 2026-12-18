<?php

namespace App\Models;

use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $table = 'aq_orders';

    protected $fillable = [
        'reference',
        'user_id',
        'plan_id',
        'pt_plan_id',
        'pt_amount',
        'visit_date',
        'checkin_code',
        'voucher_id',
        'voucher_code',
        'payment_type',
        'base_amount',
        'discount',
        'unique_code',
        'amount',
        'fee',
        'total',
        'paid_amount',
        'paid_total',
        'payment_status',
        'payment_date',
        'amount_note',
        'status',
        'payment_method',
        'employee_nik',
        'employee_name',
        'employee_email',
        'kpk_period',
        'payment_channel',
        'tripay_reference',
        'checkout_url',
        'proof_path',
        'paid_at',
        'claimed_paid_at',
        'verified_at',
        'verified_by',
        'verified_by_name',
        'admin_note',
        'expires_at',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'paid_at' => 'datetime',
            'claimed_paid_at' => 'datetime',
            'verified_at' => 'datetime',
            'expires_at' => 'datetime',
            'meta' => 'array',
            'amount' => 'integer',
            'base_amount' => 'integer',
            'discount' => 'integer',
            'unique_code' => 'integer',
            'fee' => 'integer',
            'total' => 'integer',
            'paid_amount' => 'integer',
            'paid_total' => 'integer',
            'payment_date' => 'date',
            'pt_amount' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $order) {
            if (empty($order->reference)) {
                $order->reference = 'AQW-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
            }

            if (empty($order->checkin_code)) {
                $order->checkin_code = 'AQW-'.Str::upper(Str::random(10));
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * Paket Personal Trainer yang ikut dibeli di order ini (opsional).
     */
    public function ptPlan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'pt_plan_id');
    }

    /**
     * Paket PT yang dihasilkan dari order ini.
     */
    public function ptPackages(): HasMany
    {
        return $this->hasMany(PtPackage::class, 'order_id');
    }

    public function getHasPtAttribute(): bool
    {
        return (int) ($this->pt_plan_id ?? 0) > 0;
    }

    /**
     * Order ini hanya berisi paket PT (tanpa membership).
     */
    public function getIsPtOnlyAttribute(): bool
    {
        return $this->has_pt && (bool) $this->plan?->is_pt;
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Rincian pembayaran bertahap (split payment).
     */
    public function orderPayments(): HasMany
    {
        return $this->hasMany(OrderPayment::class)->orderBy('paid_at')->orderBy('id');
    }

    /**
     * Total yang sudah dibayar (hanya baris berstatus paid).
     */
    public function getPaidTotalAttribute(): int
    {
        $stored = (int) ($this->attributes['paid_total'] ?? 0);

        if ($stored > 0) {
            return $stored;
        }

        return (int) $this->orderPayments()->where('status', 'paid')->sum('amount');
    }

    /**
     * Sisa tagihan yang belum dibayar.
     */
    public function getOutstandingAttribute(): int
    {
        return max(0, (int) $this->total - $this->paid_total);
    }

    /**
     * Kelebihan bayar (kalau ada).
     */
    public function getOverpaidAttribute(): int
    {
        return max(0, $this->paid_total - (int) $this->total);
    }

    /**
     * Status pembayaran: unpaid | partial | paid | overpaid.
     */
    public function getPaymentStatusLabelAttribute(): string
    {
        return match ($this->payment_status) {
            'paid' => 'Lunas',
            'overpaid' => 'Lunas (lebih bayar)',
            'partial' => 'Sebagian',
            default => 'Belum dibayar',
        };
    }

    public function getIsPaidAttribute(): bool
    {
        return $this->status === 'paid';
    }

    /**
     * Label status pesanan.
     *
     * 'failed' dipakai untuk pesanan yang DITOLAK admin (bukan kegagalan
     * sistem), jadi labelnya "Ditolak" supaya tidak menyesatkan.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'unpaid' => 'Belum bayar',
            'paid' => 'Lunas',
            'failed' => 'Ditolak',
            'expired' => 'Kedaluwarsa',
            'refunded' => 'Dikembalikan',
            default => ucfirst((string) $this->status),
        };
    }

    public function getIsCashAttribute(): bool
    {
        return $this->payment_type === 'cash';
    }

    /**
     * Pesanan dibayar lewat KPK (Kredit Pembelanjaan Karyawan).
     *
     * KPK memakai payment_type 'cash' (tanpa payment gateway) tapi metode
     * 'kpk', jadi pengecekannya lewat kolom employee_nik.
     */
    public function getIsKpkAttribute(): bool
    {
        return $this->employee_nik !== null && $this->employee_nik !== '';
    }

    /**
     * Label metode pembayaran untuk tampilan.
     */
    public function getPaymentMethodLabelAttribute(): string
    {
        if ($this->is_kpk) {
            return 'KPK (Kredit Pembelanjaan Karyawan)';
        }

        return match ($this->payment_method) {
            'cash' => 'Bayar di Tempat',
            'qris_static' => 'QRIS',
            null, '' => $this->payment_type === 'tripay' ? 'Payment Gateway' : 'Transfer Manual',
            default => (string) (PaymentMethod::where('code', $this->payment_method)->value('name')
                ?? ucfirst(str_replace('_', ' ', (string) $this->payment_method))),
        };
    }

    public function getIsVisitAttribute(): bool
    {
        return (bool) ($this->plan?->is_visit);
    }

    public function membership(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }
}
