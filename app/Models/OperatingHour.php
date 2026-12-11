<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OperatingHour extends Model
{
    protected $table = 'aq_mst_operating_hours';

    protected $fillable = [
        'label',
        'open_time',
        'close_time',
        'days',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'days' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    /**
     * "07.00 – 20.00"
     */
    public function getTimeRangeAttribute(): string
    {
        return $this->formatTime($this->open_time).' – '.$this->formatTime($this->close_time);
    }

    /**
     * "07.00 – 20.00" dengan entitas HTML en-dash.
     */
    public function getTimeRangeHtmlAttribute(): string
    {
        return $this->formatTime($this->open_time).' &ndash; '.$this->formatTime($this->close_time);
    }

    /**
     * Ubah "07:00" jadi "07.00".
     */
    private function formatTime(?string $time): string
    {
        return str_replace(':', '.', substr((string) $time, 0, 5));
    }

    /**
     * Normalisasi jam ke format H:i.
     * Menerima "16", "16:0", "16:00", "7:5" → "16:00", "16:00", "16:00", "07:05".
     */
    public static function normalizeTime(?string $time): ?string
    {
        $time = trim((string) $time);

        if ($time === '') {
            return null;
        }

        if (! preg_match('/^(\d{1,2})(?::(\d{1,2}))?/', $time, $m)) {
            return null;
        }

        $hour = (int) $m[1];
        $minute = isset($m[2]) ? (int) $m[2] : 0;

        if ($hour > 23 || $minute > 59) {
            return null;
        }

        return sprintf('%02d:%02d', $hour, $minute);
    }

    /**
     * Apakah baris ini berlaku pada hari tertentu.
     *
     * Konvensi: 0 = Senin ... 6 = Minggu (sama dengan Carbon::dayOfWeekIso - 1).
     */
    public function coversDay(int $day): bool
    {
        $days = $this->days;

        if (empty($days)) {
            return true;
        }

        return in_array($day, array_map('intval', $days), true);
    }

    /**
     * Label hari yang berlaku, mis. "Senin, Selasa, Rabu".
     */
    public function getDaysLabelAttribute(): string
    {
        $names = [0 => 'Senin', 1 => 'Selasa', 2 => 'Rabu', 3 => 'Kamis', 4 => 'Jumat', 5 => 'Sabtu', 6 => 'Minggu'];

        $days = is_array($this->days) ? array_map('intval', $this->days) : [];

        if ($days === []) {
            return 'Setiap hari';
        }

        sort($days);

        return implode(', ', array_map(fn ($d) => $names[$d] ?? (string) $d, $days));
    }
}
