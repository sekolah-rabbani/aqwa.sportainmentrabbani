<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $table = 'aq_plans';

    protected $fillable = [
        'code',
        'name',
        'duration_months',
        'price',
        'compare_price',
        'description',
        'features',
        'is_popular',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'is_popular' => 'boolean',
            'is_active' => 'boolean',
            'price' => 'integer',
            'compare_price' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function getPricePerMonthAttribute(): int
    {
        return (int) round($this->price / max(1, $this->duration_months));
    }

    public function getSavingsAttribute(): int
    {
        if (! $this->compare_price) {
            return 0;
        }

        return max(0, $this->compare_price - $this->price);
    }
}
