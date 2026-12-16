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
     *
     * Relasi yang DITOLAK admin tidak dihitung, supaya kuota 2 akun tidak
     * terpakai oleh pendaftaran yang gagal verifikasi.
     */
    public function linkedCount(string $nik): int
    {
        return EmployeeLink::where('nik', $this->normalizeNik($nik))
            ->where('status', '!=', EmployeeLink::STATUS_REJECTED)
            ->count();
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
     *  - Relasi yang ditolak admin tidak boleh dipakai lagi.
     *
     * @return array{ok: bool, message: string, employee: object|null, email: string|null, link: EmployeeLink|null}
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
                'link' => null,
            ];
        }

        $employee = $lookup['employee'];
        $nik = $this->normalizeNik($nik);
        $email = $this->emailFor($nik);

        if ($user) {
            $existing = EmployeeLink::where('user_id', $user->id)->first();

            if ($existing && $existing->nik !== $nik) {
                return [
                    'ok' => false,
                    'message' => 'Akun ini sudah terhubung ke NIK '.$existing->nik
                        .'. Satu akun hanya boleh memakai satu NIK. Hubungi admin AQWA kalau perlu diubah.',
                    'employee' => $employee,
                    'email' => $email,
                    'link' => $existing,
                ];
            }

            // Sudah terhubung ke NIK ini: perpanjangan, tidak perlu cek kuota.
            if ($existing && $existing->nik === $nik) {
                if ($existing->isRejected()) {
                    // Relasi ditolak boleh DIAJUKAN ULANG, tapi kuota tetap
                    // dicek: relasi yang ditolak tidak dihitung, jadi kalau
                    // kuota sudah penuh oleh akun lain, ajukan ulang ditolak.
                    if ($this->linkedCount($nik) >= self::MAX_ACCOUNTS_PER_NIK) {
                        return [
                            'ok' => false,
                            'message' => 'Relasi NIK ini pernah ditolak admin'
                                .($existing->review_note ? ' ('.$existing->review_note.')' : '')
                                .', dan NIK ini sudah dipakai '.self::MAX_ACCOUNTS_PER_NIK
                                .' akun lain. Hubungi admin AQWA untuk menindaklanjuti.',
                            'employee' => $employee,
                            'email' => $email,
                            'link' => $existing,
                        ];
                    }

                    return [
                        'ok' => true,
                        'message' => 'Relasi sebelumnya ditolak admin'
                            .($existing->review_note ? ' ('.$existing->review_note.')' : '')
                            .'. Pilih hubungan lagi untuk mengajukan ulang.',
                        'employee' => $employee,
                        'email' => $email,
                        'link' => $existing,
                        'needs_redeclare' => true,
                    ];
                }

                return [
                    'ok' => true,
                    'message' => $existing->isPending()
                        ? 'NIK karyawan aktif. Relasi menunggu verifikasi admin.'
                        : 'NIK karyawan aktif.',
                    'employee' => $employee,
                    'email' => $email,
                    'link' => $existing,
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
                'link' => null,
            ];
        }

        return [
            'ok' => true,
            'message' => 'NIK karyawan aktif.',
            'employee' => $employee,
            'email' => $email,
            'link' => null,
        ];
    }

    /**
     * Hubungkan akun AQWA ke NIK dengan deklarasi hubungan dari member.
     *
     * Relasi baru selalu berstatus pending sampai admin menyetujui.
     * Aman dipanggil berulang (idempotent) untuk perpanjangan.
     *
     * Nama TIDAK ditanyakan ke member: admin memakai nama akun AQWA sebagai
     * pembanding. Untuk hubungan "diri sendiri", nama akun dibandingkan
     * otomatis dengan nama di hr_karyawan sebagai sinyal tambahan.
     */
    public function link(
        User $user,
        string $nik,
        ?object $employee = null,
        ?string $email = null,
        string $relation = 'self',
    ): ?EmployeeLink {
        $nik = $this->normalizeNik($nik);

        if ($nik === '') {
            return null;
        }

        $relation = array_key_exists($relation, EmployeeLink::relationLabels())
            ? $relation
            : 'self';

        // Nama akun dipakai sebagai nama deklarasi (tidak ada input terpisah).
        $declaredName = $this->cleanName($user->name);

        // Perbandingan nama hanya bermakna kalau member mengaku sebagai
        // karyawan itu sendiri. Untuk keluarga, nama pasti berbeda.
        $nameMatch = $relation === 'self'
            ? $this->matchName($declaredName, $employee->nama ?? null)
            : null;

        $existing = EmployeeLink::where('user_id', $user->id)->first();

        if ($existing) {
            // Sudah terhubung ke NIK ini.
            if ($existing->nik === $nik) {
                // Relasi yang DITOLAK boleh diajukan ulang: perbarui hubungan
                // dan kembalikan ke pending supaya admin meninjau lagi.
                if ($existing->isRejected()) {
                    $existing->update([
                        'relation' => $relation,
                        'status' => EmployeeLink::STATUS_PENDING,
                        'declared_name' => $declaredName,
                        'name_match' => $nameMatch,
                        'employee_name' => $employee->nama ?? $existing->employee_name,
                        'employee_email' => $email ?? $existing->employee_email,
                        'reviewed_at' => null,
                        'reviewed_by' => null,
                        'review_note' => null,
                    ]);

                    return $existing;
                }

                // Perpanjangan: jangan reset status persetujuan yang sudah ada.
                $existing->update(array_filter([
                    'employee_name' => $employee->nama ?? $existing->employee_name,
                    'employee_email' => $email ?? $existing->employee_email,
                ]));

                return $existing;
            }

            // Terhubung ke NIK lain: jangan ditimpa diam-diam.
            return null;
        }

        return EmployeeLink::create([
            'nik' => $nik,
            'user_id' => $user->id,
            'relation' => $relation,
            'status' => EmployeeLink::STATUS_PENDING,
            'declared_name' => $declaredName,
            'name_match' => $nameMatch,
            'employee_name' => $employee->nama ?? null,
            'employee_email' => $email,
        ]);
    }

    /**
     * Setujui relasi. Setelah ini KPK boleh diverifikasi.
     *
     * Menolak persetujuan kalau kuota 2 akun per NIK sudah penuh — mis. ada
     * relasi yang tadinya ditolak lalu diajukan ulang setelah slot terisi.
     */
    public function approve(EmployeeLink $link, string $reviewer, ?string $note = null): array
    {
        // Hitung akun aktif lain (selain relasi ini) untuk NIK yang sama.
        $others = EmployeeLink::where('nik', $link->nik)
            ->where('id', '!=', $link->id)
            ->where('status', '!=', EmployeeLink::STATUS_REJECTED)
            ->count();

        if ($others >= self::MAX_ACCOUNTS_PER_NIK) {
            return [
                'ok' => false,
                'message' => 'Tidak bisa disetujui: NIK '.$link->nik.' sudah dipakai '
                    .$others.' akun aktif (batas '.self::MAX_ACCOUNTS_PER_NIK.'). '
                    .'Tolak atau hapus salah satu relasi lain dulu.',
            ];
        }

        $link->update([
            'status' => EmployeeLink::STATUS_APPROVED,
            'reviewed_at' => now(),
            'reviewed_by' => $reviewer,
            'review_note' => $note,
        ]);

        return ['ok' => true, 'message' => 'Relasi disetujui.', 'link' => $link];
    }

    /**
     * Tolak relasi. KPK tidak boleh dipakai sampai admin mengubahnya.
     */
    public function reject(EmployeeLink $link, string $reviewer, ?string $note = null): EmployeeLink
    {
        $link->update([
            'status' => EmployeeLink::STATUS_REJECTED,
            'reviewed_at' => now(),
            'reviewed_by' => $reviewer,
            'review_note' => $note,
        ]);

        return $link;
    }

    /**
     * Bandingkan nama yang dideklarasikan dengan nama di hr_karyawan.
     *
     * Hasilnya hanya ALAT BANTU admin, bukan keputusan otomatis:
     *  exact     = sama persis (setelah normalisasi)
     *  similar   = mirip (kemungkinan salah ketik / nama panggilan)
     *  different = berbeda
     */
    public function matchName(?string $declared, ?string $official): ?string
    {
        $a = $this->normalizeName($declared);
        $b = $this->normalizeName($official);

        if ($a === '' || $b === '') {
            return null;
        }

        if ($a === $b) {
            return 'exact';
        }

        similar_text($a, $b, $percent);

        return $percent >= 70 ? 'similar' : 'different';
    }

    /**
     * Nama untuk perbandingan: huruf kecil, tanpa gelar/tanda baca.
     */
    protected function normalizeName(?string $name): string
    {
        $name = strtolower(trim((string) $name));

        // Buang gelar umum dan tanda baca.
        $name = preg_replace('/[^a-z\s]/', ' ', $name) ?? '';
        $name = preg_replace('/\b(sdr|sdri|bpk|bapak|ibu|hj|h|dr|drs|dra|sh|se|mm|st|ir|prof)\b/', ' ', $name) ?? '';

        return trim(preg_replace('/\s+/', ' ', $name) ?? '');
    }

    protected function cleanName(?string $name): string
    {
        return trim(preg_replace('/\s+/', ' ', (string) $name) ?? '');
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
