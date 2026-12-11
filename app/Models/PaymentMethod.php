<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    protected $table = 'aq_mst_payment_methods';

    public const TYPE_BANK = 'bank_transfer';

    public const TYPE_QRIS = 'qris';

    public const TYPE_TRIPAY = 'tripay';

    public const TYPE_CASH = 'cash';

    protected $fillable = [
        'code',
        'type',
        'name',
        'logo',
        'description',
        'group_key',
        'bank_name',
        'account_number',
        'account_holder',
        'image',
        'merchant_name',
        'instructions',
        'is_visible',
        'is_available',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
            'is_available' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /* ---------------------------------------------------------------
     | Scopes
     | --------------------------------------------------------------- */

    /**
     * Semua metode yang ditampilkan di checkout (termasuk yang belum tersedia).
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true)->orderBy('sort_order');
    }

    /**
     * Metode yang benar-benar bisa dipakai sekarang.
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_visible', true)
            ->where('is_available', true)
            ->orderBy('sort_order');
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /* ---------------------------------------------------------------
     | Helpers
     | --------------------------------------------------------------- */

    public function getIsBankAttribute(): bool
    {
        return $this->type === self::TYPE_BANK;
    }

    public function getIsQrisAttribute(): bool
    {
        return $this->type === self::TYPE_QRIS;
    }

    public function getIsTripayAttribute(): bool
    {
        return $this->type === self::TYPE_TRIPAY;
    }

    public function getIsCashAttribute(): bool
    {
        return $this->type === self::TYPE_CASH;
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? asset($this->image) : null;
    }

    /**
     * URL logo bank/metode, atau null kalau belum diisi.
     */
    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? asset($this->logo) : null;
    }

    /**
     * Logo siap pakai: pakai file kalau ada, kalau tidak null.
     */
    public function getLogoExistsAttribute(): bool
    {
        return $this->logo !== null && file_exists(public_path($this->logo));
    }

    /**
     * Data rekening siap tampil, atau null kalau belum lengkap.
     */
    public function getBankDetailAttribute(): ?array
    {
        if (! $this->is_bank) {
            return null;
        }

        if (! $this->bank_name || ! $this->account_number) {
            return null;
        }

        return [
            'bank_name' => $this->bank_name,
            'account_number' => $this->account_number,
            'account_holder' => $this->account_holder,
        ];
    }

    /**
     * Metode manual (bank / qris) memakai kode unik.
     */
    public function getUsesUniqueCodeAttribute(): bool
    {
        return $this->is_bank || $this->is_qris;
    }}
