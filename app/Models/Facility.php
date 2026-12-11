<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Facility extends Model
{
    protected $table = 'aq_mst_facilities';

    protected $fillable = [
        'label',
        'caption',
        'image',
        'image_alt',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    public function getImageUrlAttribute(): string
    {
        return asset($this->image);
    }

    /**
     * Caption untuk lightbox: "Area beban — Mesin beban & free weight lengkap"
     */
    public function getLightboxCaptionAttribute(): string
    {
        return trim($this->label.($this->caption ? ' — '.$this->caption : ''));
    }
}
