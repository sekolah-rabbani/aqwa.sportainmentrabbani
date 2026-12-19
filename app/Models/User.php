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
        'password_set_at',
        'otp_code',
        'otp_expires_at',
        'otp_enabled',
        'gender',
        'member_code',
        'avatar',
        'signature_path',
        'signature_url',
        'signature_signed_at',
        'member_photo_path',
        'member_photo_url',
        'member_photo_at',
        'documents_completed_at',
        'is_admin',
        'is_demo',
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

    /**
     * Normalisasi nomor HP ke format 08xxx setiap kali disimpan.
     */
    protected static function booted(): void
    {
        static::saving(function (self $user) {
            if ($user->isDirty('phone')) {
                $user->phone = \App\Support\PhoneNumber::normalizeOrKeep($user->phone);
            }

            if ($user->isDirty('emergency_phone')) {
                $user->emergency_phone = \App\Support\PhoneNumber::normalizeOrKeep($user->emergency_phone);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'otp_enabled' => 'boolean',
            'is_admin' => 'boolean',
            'is_demo' => 'boolean',
            'password' => 'hashed',
            'password_set_at' => 'datetime',
            'birth_date' => 'date',
            'signature_signed_at' => 'datetime',
            'member_photo_at' => 'datetime',
            'documents_completed_at' => 'datetime',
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

    /**
     * Jadwal gym dipisah: laki-laki di tanggal ganjil,
     * perempuan di tanggal genap.
     */
    public function allowedDayParity(): ?string
    {
        return match ($this->gender) {
            'ikhwan' => 'odd',
            'akhwat' => 'even',
            default => null,
        };
    }

    public function canAttendOn(\DateTimeInterface|string $date): bool
    {
        $parity = $this->allowedDayParity();

        if ($parity === null) {
            return true;
        }

        $day = (int) (\Carbon\Carbon::parse($date)->day);

        return $parity === 'odd' ? $day % 2 === 1 : $day % 2 === 0;
    }

    /**
     * Tanggal kunjungan berikutnya yang sesuai jadwal gender.
     */
    public function nextAllowedDate(\DateTimeInterface|string|null $from = null): \Carbon\Carbon
    {
        $date = $from ? \Carbon\Carbon::parse($from)->startOfDay() : now('Asia/Jakarta')->startOfDay();

        for ($i = 0; $i < 3; $i++) {
            if ($this->canAttendOn($date)) {
                return $date->copy();
            }
            $date->addDay();
        }

        return $date;
    }

    /**
     * Tanggal visit yang boleh dipilih.
     *
     * Aturan baru: tiket Per Visit hanya berlaku pada hari pembelian dan
     * tidak bisa di-reschedule. Jadi kalau hari ini jadwalnya tidak cocok
     * (mis. perempuan di tanggal ganjil), tanggal visit bergeser ke besok.
     */
    public function visitDate(): \Carbon\Carbon
    {
        return $this->nextAllowedDate(now('Asia/Jakarta'));
    }

    /**
     * Apakah hari ini jadwal user? Dipakai untuk memberi peringatan di checkout.
     */
    public function canVisitToday(): bool
    {
        return $this->canAttendOn(now('Asia/Jakarta'));
    }

    /**
     * Label jadwal gender, mis. "ganjil (laki-laki)".
     */
    public function parityLabel(): ?string
    {
        return match ($this->allowedDayParity()) {
            'odd' => 'ganjil (laki-laki)',
            'even' => 'genap (perempuan)',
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

    public function memberDocuments(): HasMany
    {
        return $this->hasMany(MemberDocument::class)->orderBy('sequence');
    }

    /**
     * Nomor member permanen. Kalau kolom aq_users.member_code kosong,
     * ambil dari membership pertama.
     */
    public function permanentMemberCode(): ?string
    {
        $code = trim((string) $this->member_code);

        if ($code !== '') {
            return $code;
        }

        return $this->memberships()->orderBy('id')->value('member_code');
    }

    /**
     * Sudah tanda tangan surat pernyataan?
     */
    public function hasSignature(): bool
    {
        return ! empty($this->signature_path) && $this->signature_signed_at !== null;
    }

    /**
     * Foto member sudah diambil admin?
     */
    public function hasMemberPhoto(): bool
    {
        return ! empty($this->member_photo_path) || ! empty($this->member_photo_url);
    }

    /**
     * URL tanda tangan untuk ditampilkan di web.
     */
    public function signatureImageUrl(): ?string
    {
        return \App\Support\SharedImage::url(
            $this->signature_path,
            $this->signature_url,
            (string) config('aqwa.public_url')
        );
    }

    /**
     * URL foto member untuk ditampilkan di web.
     */
    public function memberPhotoUrl(): ?string
    {
        return \App\Support\SharedImage::url(
            $this->member_photo_path,
            $this->member_photo_url,
            (string) config('aqwa.public_url')
        );
    }

    /**
     * Dokumen lengkap (tanda tangan + foto)?
     */
    public function hasCompleteDocuments(): bool
    {
        return $this->hasSignature() && $this->hasMemberPhoto();
    }

    /**
     * Daftar dokumen yang belum lengkap, untuk ditampilkan di UI.
     *
     * @return array<int, string>
     */
    public function missingDocuments(): array
    {
        $missing = [];

        if (! $this->hasSignature()) {
            $missing[] = 'Tanda tangan surat pernyataan';
        }

        if (! $this->hasMemberPhoto()) {
            $missing[] = 'Foto member (diambil admin saat kunjungan pertama)';
        }

        return $missing;
    }

    /**
     * Hanya akun asli (bukan akun demo).
     *
     * Dipakai di rekap & laporan supaya data demo tidak mengotori angka.
     */
    public function scopeReal(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('is_demo', false);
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

    /**
     * Visit pass yang sudah lunas dan belum dipakai.
     */
    public function visitPasses(): HasMany
    {
        return $this->hasMany(Order::class)
            ->where('status', 'paid')
            ->whereNotNull('visit_date')
            ->whereHas('plan', fn ($q) => $q->where('type', 'visit'));
    }

    /**
     * Visit pass yang berlaku hari ini.
     */
    public function todayVisitPass(): ?Order
    {
        return $this->visitPasses()
            ->whereDate('visit_date', now('Asia/Jakarta')->toDateString())
            ->latest('id')
            ->first();
    }

    /**
     * Membership terakhir (aktif maupun sudah berakhir) untuk tampilan kartu.
     */
    public function latestMembership(): ?Membership
    {
        return $this->memberships()->with('plan')->latest('ends_at')->first();
    }

    public function isMember(): bool
    {
        return $this->activeMembership()->exists();
    }
}
