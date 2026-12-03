<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'aq_users';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'otp_code',
        'otp_expires_at',
        'otp_enabled',
        'gender',
        'avatar',
        'is_admin',
        'email_verified_at',
        'phone_verified_at',
        'birth_date',
        'weight_kg',
        'height_cm',
        'address',
        'emergency_name',
        'emergency_relation',
        'emergency_phone',
        'health_conditions',
        'health_notes',
        'on_medication',
        'activity_level',
        'goals',
        'goals_notes',
        'preferred_times',
        'preferred_start_date',
        'interested_plan_code',
        'terms_accepted',
        'terms_accepted_at',
        'terms_version',
        'profile_completed_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'otp_code',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'otp_enabled' => 'boolean',
            'is_admin' => 'boolean',
            'password' => 'hashed',
            'birth_date' => 'date',
            'weight_kg' => 'decimal:2',
            'height_cm' => 'decimal:2',
            'health_conditions' => 'array',
            'goals' => 'array',
            'preferred_times' => 'array',
            'on_medication' => 'boolean',
            'preferred_start_date' => 'date',
            'terms_accepted' => 'boolean',
            'terms_accepted_at' => 'datetime',
            'profile_completed_at' => 'datetime',
        ];
    }

    public function getBmiAttribute(): ?float
    {
        if (! $this->weight_kg || ! $this->height_cm) {
            return null;
        }

        $m = (float) $this->height_cm / 100;

        return $m > 0 ? round((float) $this->weight_kg / ($m * $m), 1) : null;
    }

    public function getBmiCategoryAttribute(): ?string
    {
        $bmi = $this->bmi;

        if ($bmi === null) {
            return null;
        }

        return match (true) {
            $bmi < 18.5 => 'Kurang',
            $bmi < 25 => 'Normal',
            $bmi < 30 => 'Berlebih',
            default => 'Obesitas',
        };
    }

    public function getTrainingDayTypeAttribute(): ?string
    {
        return match ($this->gender) {
            'ikhwan' => 'Tanggal ganjil',
            'akhwat' => 'Tanggal genap',
            default => null,
        };
    }

    public function hasCompletedProfile(): bool
    {
        return $this->profile_completed_at !== null;
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function activeMembership(): HasOne
    {
        return $this->hasOne(Membership::class)
            ->where('status', 'active')
            ->whereDate('ends_at', '>=', now())
            ->latestOfMany();
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function isMember(): bool
    {
        return $this->activeMembership()->exists();
    }
}
