<?php

namespace App\Models;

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
        'payment_date',
        'amount_note',
        'status',
        'payment_method',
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
            'payment_date' => 'date',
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

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function getIsPaidAttribute(): bool
    {
        return $this->status === 'paid';
    }

    public function getIsCashAttribute(): bool
    {
        return $this->payment_type === 'cash';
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
