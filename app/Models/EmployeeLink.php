<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Relasi NIK karyawan (DB internal HR) dengan akun AQWA.
 *
 * Satu NIK boleh dipakai maksimal 2 akun AQWA: karyawan itu sendiri dan
 * satu anggota keluarga. Data karyawan tidak disalin, hanya NIK.
 */
class EmployeeLink extends Model
{
    protected $table = 'aq_employee_links';

    protected $fillable = [
        'nik',
        'user_id',
        'relation',
        'employee_name',
        'employee_email',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function relationLabel(): string
    {
        return match ($this->relation) {
            'self' => 'Karyawan',
            'family' => 'Keluarga',
            default => ucfirst($this->relation),
        };
    }
}
