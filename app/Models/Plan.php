<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $table = 'aq_mst_plans';

    protected $fillable = [
        'code',
        'type',
        'name',
        'duration_months',
        'price_unit',
        'price',
        'compare_price',
        'promo_ends_at',
        'description',
        'features',
        'is_popular',
        'is_active',
        'is_purchasable',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'is_popular' => 'boolean',
            'is_active' => 'boolean',
            'is_purchasable' => 'boolean',
            'price' => 'integer',
            'compare_price' => 'integer',
            'promo_ends_at' => 'datetime',
        ];
    }

    /* ---------------------------------------------------------------
     | Scopes
     | --------------------------------------------------------------- */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    /**
     * Paket yang boleh dibeli lewat halaman gabung / checkout.
     * Termasuk paket "visit" (per kunjungan) yang punya tanggal kunjungan sendiri.
     */
    public function scopePurchasable(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where('is_purchasable', true)
            ->orderBy('sort_order');
    }

    public function scopeMembership(Builder $query): Builder
    {
        return $query->where('type', 'membership');
    }

    public function scopeVisit(Builder $query): Builder
    {
        return $query->where('type', 'visit');
    }

    public function getIsVisitAttribute(): bool
    {
        return $this->type === 'visit';
    }

    /**
     * Durasi dalam hari. 1 bulan = 30 hari (aturan baru).
     */
    public function getDurationDaysAttribute(): int
    {
        if ($this->is_visit) {
            return 1;
        }

        return max(1, (int) $this->duration_months) * 30;
    }

    /**
     * Label durasi siap tampil, mis. "1 bulan (30 hari)" atau "1 kunjungan".
     */
    public function getDurationLabelAttribute(): string
    {
        if ($this->is_visit) {
            return '1 kunjungan';
        }

        return $this->duration_months.' bulan ('.$this->duration_days.' hari)';
    }

    /* ---------------------------------------------------------------
     | Relations
     | --------------------------------------------------------------- */

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /* ---------------------------------------------------------------
     | Pricing helpers
     | --------------------------------------------------------------- */

    /**
     * Promo masih berjalan?
     */
    public function getIsPromoActiveAttribute(): bool
    {
        if (! $this->compare_price || $this->compare_price <= $this->price) {
            return false;
        }

        return $this->promo_ends_at === null || $this->promo_ends_at->isFuture();
    }

    /**
     * Harga normal (sebelum promo). Null kalau tidak ada harga coret.
     */
    public function getNormalPriceAttribute(): ?int
    {
        return $this->is_promo_active ? (int) $this->compare_price : null;
    }

    /**
     * Harga yang benar-benar dibayar sekarang.
     */
    public function getEffectivePriceAttribute(): int
    {
        return (int) $this->price;
    }

    public function getDiscountPercentAttribute(): int
    {
        if (! $this->is_promo_active) {
            return 0;
        }

        return (int) round((1 - $this->price / $this->compare_price) * 100);
    }

    public function getSavingsAttribute(): int
    {
        if (! $this->is_promo_active) {
            return 0;
        }

        return max(0, (int) $this->compare_price - (int) $this->price);
    }

    public function getPricePerMonthAttribute(): int
    {
        if ($this->is_visit) {
            return (int) $this->price;
        }

        return (int) round($this->price / max(1, $this->duration_months));
    }

    /**
     * Satuan harga untuk ditampilkan, mis. "per bulan" / "per kunjungan".
     */
    public function getPriceUnitLabelAttribute(): string
    {
        return 'per '.$this->price_unit;
    }
}
