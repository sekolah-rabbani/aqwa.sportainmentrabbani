<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Membership extends Model
{
    protected $table = 'aq_memberships';

    protected $fillable = [
        'user_id',
        'plan_id',
        'order_id',
        'member_code',
        'starts_at',
        'ends_at',
        'duration_days',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
            'duration_days' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function getDaysLeftAttribute(): int
    {
        return max(0, (int) now()->startOfDay()->diffInDays($this->ends_at->startOfDay(), false));
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->status === 'active' && $this->ends_at->isFuture();
    }

    /**
     * Total hari masa aktif. 1 bulan = 30 hari.
     */
    public function getTotalDaysAttribute(): int
    {
        return $this->duration_days
            ?? max(1, (int) $this->starts_at->diffInDays($this->ends_at));
    }
}
