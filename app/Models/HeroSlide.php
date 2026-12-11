<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class HeroSlide extends Model
{
    protected $table = 'aq_mst_hero_slides';

    protected $fillable = [
        'title',
        'type',
        'image',
        'image_alt',
        'eyebrow',
        'heading_line_1',
        'heading_line_2',
        'blurb',
        'primary_label',
        'primary_url',
        'secondary_label',
        'secondary_url',
        'link_url',
        'link_aria_label',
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

    public function getIsPhotoAttribute(): bool
    {
        return $this->type === 'photo';
    }

    public function getIsBannerAttribute(): bool
    {
        return $this->type === 'banner';
    }

    /**
     * URL gambar lengkap.
     */
    public function getImageUrlAttribute(): string
    {
        return asset($this->image);
    }
}
