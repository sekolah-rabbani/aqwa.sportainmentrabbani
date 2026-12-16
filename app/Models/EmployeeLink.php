<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Relasi NIK karyawan (DB internal HR) dengan akun AQWA.
 *
 * Satu NIK boleh dipakai maksimal 2 akun AQWA: karyawan itu sendiri dan
 * satu anggota keluarga. Data karyawan tidak disalin, hanya NIK.
 *
 * Hubungan (karyawan/keluarga) DIDEFINISIKAN member saat checkout, bukan
 * ditebak dari urutan pendaftaran, lalu diverifikasi admin.
 */
class EmployeeLink extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $table = 'aq_employee_links';

    protected $fillable = [
        'nik',
        'user_id',
        'relation',
        'status',
        'declared_name',
        'name_match',
        'reviewed_at',
        'reviewed_by',
        'review_note',
        'employee_name',
        'employee_email',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function relationLabel(): string
    {
        // 'family' adalah nilai lama dari versi yang menebak hubungan.
        // Ditampilkan sebagai "Keluarga lainnya" supaya konsisten.
        if ($this->relation === 'family') {
            return 'Keluarga lainnya';
        }

        return self::relationLabels()[$this->relation] ?? ucfirst((string) $this->relation);
    }

    /**
     * Pilihan hubungan yang boleh dipilih member.
     *
     * @return array<string, string>
     */
    public static function relationLabels(): array
    {
        return [
            'self' => 'Diri sendiri (karyawan)',
            'spouse' => 'Suami / Istri',
            'child' => 'Anak',
            'parent' => 'Orang tua',
            'sibling' => 'Saudara kandung',
            'other' => 'Keluarga lainnya',
        ];
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'Disetujui',
            self::STATUS_REJECTED => 'Ditolak',
            default => 'Menunggu verifikasi',
        };
    }

    /**
     * Apakah deklarasi ini mengaku sebagai karyawan pemilik NIK?
     */
    public function claimsSelf(): bool
    {
        return $this->relation === 'self';
    }

    /**
     * Label hasil pencocokan nama (alat bantu admin).
     *
     * null berarti tidak relevan — hanya dihitung untuk hubungan
     * "diri sendiri", karena nama keluarga pasti berbeda dari nama karyawan.
     */
    public function nameMatchLabel(): string
    {
        return match ($this->name_match) {
            'exact' => 'Sama persis',
            'similar' => 'Mirip',
            'different' => 'Berbeda',
            default => 'Tidak relevan',
        };
    }
}
