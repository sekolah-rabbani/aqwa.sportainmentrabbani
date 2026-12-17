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

    /**
     * Membership dianggap aktif hanya kalau statusnya active DAN hari ini
     * berada di antara starts_at dan ends_at. Tanpa cek starts_at,
     * membership yang baru akan mulai (mis. perpanjangan ke depan) salah
     * dianggap aktif.
     */
    public function getIsActiveAttribute(): bool
    {
        $today = now('Asia/Jakarta')->startOfDay();

        return $this->status === 'active'
            && $this->starts_at->lte($today)
            && $this->ends_at->gte($today);
    }

    /**
     * Label status untuk tampilan (Bahasa Indonesia, konsisten).
     */
    public function getStatusLabelAttribute(): string
    {
        $today = now('Asia/Jakarta')->startOfDay();

        if ($this->is_active) {
            return 'Aktif';
        }

        if ($this->status === 'cancelled') {
            return 'Dibatalkan';
        }

        if ($this->status === 'pending') {
            return 'Menunggu';
        }

        if ($this->status === 'expired') {
            return 'Kadaluwarsa';
        }

        if ($this->status === 'active') {
            if ($this->ends_at->lt($today)) {
                return 'Kadaluwarsa';
            }

            if ($this->starts_at->gt($today)) {
                return 'Akan datang';
            }
        }

        return match ($this->status) {
            'active' => 'Aktif',
            default => ucfirst((string) $this->status),
        };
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
