<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Voucher extends Model
{
    protected $table = 'aq_mst_vouchers';

    protected $fillable = [
        'code',
        'owner_user_id',
        'source',
        'note',
        'name',
        'type',
        'value',
        'max_discount',
        'min_purchase',
        'quota',
        'used_count',
        'per_user_limit',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'owner_user_id' => 'integer',
            'value' => 'integer',
            'max_discount' => 'integer',
            'min_purchase' => 'integer',
            'quota' => 'integer',
            'used_count' => 'integer',
            'per_user_limit' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function owner(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    /**
     * Voucher khusus milik satu member (mis. dari referral)?
     */
    public function getIsPersonalAttribute(): bool
    {
        return $this->owner_user_id !== null;
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function scopeUsable(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(function (Builder $q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function (Builder $q) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            });
    }

    public function getIsExhaustedAttribute(): bool
    {
        return $this->quota !== null && $this->used_count >= $this->quota;
    }

    public function getLabelAttribute(): string
    {
        return $this->type === 'percent'
            ? $this->value.'%'
            : 'Rp'.number_format($this->value, 0, ',', '.');
    }

    /**
     * Hitung potongan untuk nominal tertentu.
     */
    public function discountFor(int $amount): int
    {
        if ($this->min_purchase && $amount < $this->min_purchase) {
            return 0;
        }

        $discount = $this->type === 'percent'
            ? (int) floor($amount * $this->value / 100)
            : $this->value;

        if ($this->max_discount) {
            $discount = min($discount, $this->max_discount);
        }

        return max(0, min($discount, $amount));
    }
}
