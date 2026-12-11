<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CheckinToken extends Model
{
    protected $table = 'aq_checkin_tokens';

    protected $fillable = [
        'token',
        'purpose',
        'expires_at',
        'used_at',
        'used_by',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'used_by');
    }

    public function getIsValidAttribute(): bool
    {
        return $this->used_at === null && $this->expires_at->isFuture();
    }
}
