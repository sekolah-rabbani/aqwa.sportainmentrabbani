<?php

use App\Support\MemberCode;
use App\Support\PhoneNumber;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Normalisasi data AQWA:
 *
 * 1. Semua nomor HP (aq_users.phone, aq_users.emergency_phone) → 08xxxxxxxxxx
 * 2. Semua member_code → format baru AQW{YYMM}{2 acak}{I/A}
 *
 * Format lama (AQW-XXXXXXXX) diganti. Tanggal pembuatan diambil dari
 * aq_memberships.created_at supaya YYMM tetap mencerminkan kapan dibuat.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->normalizePhones();
        $this->regenerateMemberCodes();
    }

    public function down(): void
    {
        // Tidak bisa dikembalikan: format lama acak dan tidak tersimpan.
    }

    protected function normalizePhones(): void
    {
        DB::table('aq_users')
            ->select('id', 'phone', 'emergency_phone')
            ->orderBy('id')
            ->chunk(200, function ($rows) {
                foreach ($rows as $row) {
                    $phone = PhoneNumber::normalizeOrKeep($row->phone);
                    $emergency = PhoneNumber::normalizeOrKeep($row->emergency_phone);

                    if ($phone === $row->phone && $emergency === $row->emergency_phone) {
                        continue;
                    }

                    DB::table('aq_users')->where('id', $row->id)->update([
                        'phone' => $phone,
                        'emergency_phone' => $emergency,
                    ]);
                }
            });
    }

    protected function regenerateMemberCodes(): void
    {
        $rows = DB::table('aq_memberships')
            ->join('aq_users', 'aq_users.id', '=', 'aq_memberships.user_id')
            ->select(
                'aq_memberships.id',
                'aq_memberships.member_code',
                'aq_memberships.created_at',
                'aq_users.gender'
            )
            ->orderBy('aq_memberships.id')
            ->get();

        $used = [];

        foreach ($rows as $row) {
            // Lewati kalau sudah format baru.
            if (MemberCode::isValidFormat((string) $row->member_code)) {
                $used[$row->member_code] = true;
                continue;
            }

            $date = $row->created_at
                ? \Carbon\Carbon::parse($row->created_at)
                : \Carbon\Carbon::now('Asia/Jakarta');

            $suffix = MemberCode::genderSuffix($row->gender);
            $attempts = 0;

            do {
                $code = MemberCode::PREFIX
                    .$date->format('ym')
                    .$this->randomChars(2)
                    .$suffix;

                $attempts++;
            } while (isset($used[$code]) && $attempts < 100);

            $used[$code] = true;

            DB::table('aq_memberships')->where('id', $row->id)->update([
                'member_code' => $code,
            ]);
        }
    }

    protected function randomChars(int $length): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $out = '';

        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $out;
    }
};
