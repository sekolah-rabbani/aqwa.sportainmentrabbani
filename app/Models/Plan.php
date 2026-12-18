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
        'session_count',
        'validity_months',
        'session_duration_minutes',
        'price_unit',
        'price',
        'promo_price',
        'promo_starts_at',
        'promo_ends_at',
        'compare_price',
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
            'promo_price' => 'integer',
            'compare_price' => 'integer',
            'promo_starts_at' => 'datetime',
            'promo_ends_at' => 'datetime',
            'session_count' => 'integer',
            'validity_months' => 'integer',
            'session_duration_minutes' => 'integer',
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

    public function scopePt(Builder $query): Builder
    {
        return $query->where('type', 'pt');
    }

    public function getIsVisitAttribute(): bool
    {
        return $this->type === 'visit';
    }

    public function getIsPtAttribute(): bool
    {
        return $this->type === 'pt';
    }

    /**
     * Durasi dalam hari. 1 bulan = 30 hari (aturan baru).
     */
    public function getDurationDaysAttribute(): int
    {
        if ($this->is_visit) {
            return 1;
        }

        if ($this->is_pt) {
            return max(1, (int) $this->validity_months) * 30;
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

        if ($this->is_pt) {
            return $this->session_count.' sesi · maks. '.$this->validity_months.' bulan';
        }

        return $this->duration_months.' bulan';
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
     *
     * Promo aktif kalau ada promo_price yang lebih murah dari harga normal
     * DAN sekarang berada di dalam rentang promo. Batas awal & akhir opsional:
     * kosong berarti tidak dibatasi.
     */
    public function getIsPromoActiveAttribute(): bool
    {
        if (! $this->promo_price || $this->promo_price <= 0) {
            return false;
        }

        if ($this->promo_price >= $this->price) {
            return false;
        }

        $now = now('Asia/Jakarta');

        if ($this->promo_starts_at && $now->lt($this->promo_starts_at)) {
            return false;
        }

        if ($this->promo_ends_at && $now->gt($this->promo_ends_at)) {
            return false;
        }

        return true;
    }

    /**
     * Harga normal (sebelum promo). Null kalau tidak ada promo aktif.
     */
    public function getNormalPriceAttribute(): ?int
    {
        return $this->is_promo_active ? (int) $this->price : null;
    }

    /**
     * Harga yang benar-benar dibayar sekarang.
     *
     * Otomatis memakai harga promo kalau sedang di dalam rentang promo.
     */
    public function getEffectivePriceAttribute(): int
    {
        return $this->is_promo_active ? (int) $this->promo_price : (int) $this->price;
    }

    public function getDiscountPercentAttribute(): int
    {
        if (! $this->is_promo_active || $this->price <= 0) {
            return 0;
        }

        return (int) round((1 - $this->promo_price / $this->price) * 100);
    }

    public function getSavingsAttribute(): int
    {
        if (! $this->is_promo_active) {
            return 0;
        }

        return max(0, (int) $this->price - (int) $this->promo_price);
    }

    public function getPricePerMonthAttribute(): int
    {
        if ($this->is_visit) {
            return $this->effective_price;
        }

        if ($this->is_pt) {
            return (int) round($this->effective_price / max(1, (int) $this->session_count));
        }

        return (int) round($this->effective_price / max(1, $this->duration_months));
    }

    /**
     * Satuan harga untuk ditampilkan, mis. "per bulan" / "per kunjungan".
     */
    public function getPriceUnitLabelAttribute(): string
    {
        return 'per '.$this->price_unit;
    }

    /**
     * Harga per sesi untuk paket PT.
     */
    public function getPricePerSessionAttribute(): int
    {
        if (! $this->is_pt || ! $this->session_count) {
            return $this->effective_price;
        }

        return (int) round($this->effective_price / $this->session_count);
    }
}
