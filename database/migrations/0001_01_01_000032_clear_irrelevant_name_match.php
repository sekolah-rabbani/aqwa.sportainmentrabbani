<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bersihkan name_match yang tidak relevan.
 *
 * Migration backfill sebelumnya menghitung name_match untuk SEMUA relasi,
 * termasuk keluarga. Akibatnya relasi keluarga bisa menampilkan badge
 * "Sama persis" padahal nama keluarga memang berbeda dari nama karyawan —
 * sinyal palsu yang membingungkan admin.
 *
 * Sekarang name_match hanya bermakna untuk relation = 'self'.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('aq_employee_links')) {
            return;
        }

        // Keluarga: name_match tidak relevan.
        DB::table('aq_employee_links')
            ->where('relation', '!=', 'self')
            ->whereNotNull('name_match')
            ->update(['name_match' => null]);

        // 'self' yang belum punya name_match: hitung ulang.
        $rows = DB::table('aq_employee_links')
            ->where('relation', 'self')
            ->whereNull('name_match')
            ->get(['id', 'declared_name', 'employee_name']);

        foreach ($rows as $row) {
            DB::table('aq_employee_links')
                ->where('id', $row->id)
                ->update(['name_match' => $this->matchName($row->declared_name, $row->employee_name)]);
        }
    }

    public function down(): void
    {
        // Tidak dikembalikan: data lama memang tidak akurat.
    }

    protected function matchName(?string $declared, ?string $official): ?string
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

    protected function normalizeName(?string $name): string
    {
        $name = strtolower(trim((string) $name));
        $name = preg_replace('/[^a-z\s]/', ' ', $name) ?? '';
        $name = preg_replace('/\b(sdr|sdri|bpk|bapak|ibu|hj|h|dr|drs|dra|sh|se|mm|st|ir|prof)\b/', ' ', $name) ?? '';

        return trim(preg_replace('/\s+/', ' ', $name) ?? '');
    }
};
