<?php

namespace App\Services;

use App\Models\EmployeeLink;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Layanan data karyawan Yayasan Rabbani untuk fitur KPK.
 *
 * Sumber data ada di database internal (koneksi "internal"), bukan di
 * database AQWA. Yang disimpan di AQWA hanya NIK-nya, supaya perubahan
 * status kontrak di HR langsung terpakai tanpa sinkronisasi manual.
 */
class EmployeeService
{
    /** Maksimal akun AQWA per NIK (karyawan + 1 keluarga). */
    public const MAX_ACCOUNTS_PER_NIK = 2;

    /**
     * Cari karyawan aktif berdasarkan NIK.
     *
     * @return array{ok: bool, message: string, employee: object|null}
     */
    public function lookup(string $nik): array
    {
        $nik = $this->normalizeNik($nik);

        if ($nik === '') {
            return $this->fail('NIK tidak boleh kosong.');
        }

        try {
            $employee = DB::connection('internal')
                ->table('hr_karyawan')
                ->where('nik', $nik)
                ->first();
        } catch (Throwable $e) {
            Log::error('KPK: gagal membaca hr_karyawan', ['nik' => $nik, 'error' => $e->getMessage()]);

            return $this->fail('Data karyawan sedang tidak bisa diakses. Coba lagi beberapa saat atau hubungi admin AQWA.');
        }

        if (! $employee) {
            return $this->fail('NIK tidak terdaftar sebagai karyawan Yayasan Rabbani.');
        }

        // kontrak = 1 berarti masih aktif. Selain itu (0 / NULL) sudah tidak
        // berhak memakai KPK.
        if ((int) $employee->kontrak !== 1) {
            return $this->fail('NIK ini sudah tidak aktif sebagai karyawan, jadi tidak bisa memakai KPK.');
        }

        return [
            'ok' => true,
            'message' => 'NIK karyawan aktif.',
            'employee' => $employee,
        ];
    }

    /**
     * Email karyawan dari mst_email_karyawan (stat = 1).
     *
     * Tidak semua karyawan punya email di sana, jadi hasilnya bisa null.
     */
    public function emailFor(string $nik): ?string
    {
        $nik = $this->normalizeNik($nik);

        if ($nik === '') {
            return null;
        }

        try {
            $email = DB::connection('internal')
                ->table('mst_email_karyawan')
                ->where('nik', $nik)
                ->where('stat', 1)
                ->orderByDesc('updatedate')
                ->value('email');
        } catch (Throwable $e) {
            Log::warning('KPK: gagal membaca mst_email_karyawan', ['nik' => $nik, 'error' => $e->getMessage()]);

            return null;
        }

        $email = trim((string) $email);

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    /**
     * Berapa akun AQWA yang sudah memakai NIK ini?
     */
    public function linkedCount(string $nik): int
    {
        return EmployeeLink::where('nik', $this->normalizeNik($nik))->count();
    }

    /**
     * Apakah user ini sudah terhubung ke NIK tersebut?
     */
    public function isLinkedTo(User $user, string $nik): bool
    {
        return EmployeeLink::where('user_id', $user->id)
            ->where('nik', $this->normalizeNik($nik))
            ->exists();
    }

    /**
     * Apakah user ini terhubung ke NIK lain?
     */
    public function linkedNikOf(User $user): ?string
    {
        return EmployeeLink::where('user_id', $user->id)->value('nik');
    }

    /**
     * Validasi apakah user boleh memakai NIK ini untuk KPK.
     *
     * Aturan:
     *  - NIK harus aktif (kontrak = 1).
     *  - Satu akun hanya boleh terhubung ke satu NIK.
     *  - Satu NIK maksimal 2 akun berbeda. Perpanjangan oleh akun yang sudah
     *    terhubung tidak menambah hitungan.
     *
     * @return array{ok: bool, message: string, employee: object|null, email: string|null}
     */
    public function authorize(string $nik, ?User $user = null): array
    {
        $lookup = $this->lookup($nik);

        if (! $lookup['ok']) {
            return [
                'ok' => false,
                'message' => $lookup['message'],
                'employee' => null,
                'email' => null,
            ];
        }

        $employee = $lookup['employee'];
        $nik = $this->normalizeNik($nik);
        $email = $this->emailFor($nik);

        if ($user) {
            $existingNik = $this->linkedNikOf($user);

            if ($existingNik !== null && $existingNik !== $nik) {
                return [
                    'ok' => false,
                    'message' => 'Akun ini sudah terhubung ke NIK '.$existingNik
                        .'. Satu akun hanya boleh memakai satu NIK. Hubungi admin AQWA kalau perlu diubah.',
                    'employee' => $employee,
                    'email' => $email,
                ];
            }

            // Sudah terhubung ke NIK ini: perpanjangan, tidak perlu cek kuota.
            if ($existingNik === $nik) {
                return [
                    'ok' => true,
                    'message' => 'NIK karyawan aktif.',
                    'employee' => $employee,
                    'email' => $email,
                ];
            }
        }

        if ($this->linkedCount($nik) >= self::MAX_ACCOUNTS_PER_NIK) {
            return [
                'ok' => false,
                'message' => 'NIK ini sudah dipakai '.self::MAX_ACCOUNTS_PER_NIK
                    .' akun AQWA (batas maksimal). Hubungi admin AQWA kalau ada yang perlu diubah.',
                'employee' => $employee,
                'email' => $email,
            ];
        }

        return [
            'ok' => true,
            'message' => 'NIK karyawan aktif.',
            'employee' => $employee,
            'email' => $email,
        ];
    }

    /**
     * Hubungkan akun AQWA ke NIK. Aman dipanggil berulang (idempotent).
     */
    public function link(User $user, string $nik, ?object $employee = null, ?string $email = null): ?EmployeeLink
    {
        $nik = $this->normalizeNik($nik);

        if ($nik === '') {
            return null;
        }

        $existing = EmployeeLink::where('user_id', $user->id)->first();

        if ($existing) {
            // Sudah terhubung ke NIK ini: cukup perbarui arsip nama/email.
            if ($existing->nik === $nik) {
                $existing->update(array_filter([
                    'employee_name' => $employee->nama ?? $existing->employee_name,
                    'employee_email' => $email ?? $existing->employee_email,
                ]));

                return $existing;
            }

            // Terhubung ke NIK lain: jangan ditimpa diam-diam.
            return null;
        }

        $relation = $this->linkedCount($nik) === 0 ? 'self' : 'family';

        return EmployeeLink::create([
            'nik' => $nik,
            'user_id' => $user->id,
            'relation' => $relation,
            'employee_name' => $employee->nama ?? null,
            'employee_email' => $email,
        ]);
    }

    /**
     * NIK selalu huruf besar dan tanpa spasi.
     */
    public function normalizeNik(string $nik): string
    {
        return strtoupper(preg_replace('/\s+/', '', trim($nik)) ?? '');
    }

    /**
     * Apakah kode yang dimasukkan berbentuk NIK karyawan?
     *
     * NIK Yayasan Rabbani selalu diawali "Y" diikuti angka tahun, mis.
     * Y20140310004. Kode voucher/referral AQWA tidak pernah berbentuk ini.
     */
    public function looksLikeNik(string $code): bool
    {
        return (bool) preg_match('/^Y\d{6,}$/i', $this->normalizeNik($code));
    }

    /**
     * @return array{ok: bool, message: string, employee: null}
     */
    protected function fail(string $message): array
    {
        return ['ok' => false, 'message' => $message, 'employee' => null];
    }
}
