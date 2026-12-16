<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lengkapi data relasi lama:
 *
 *  - name_match dihitung dari declared_name vs employee_name, supaya admin
 *    tetap punya alat bantu walau relasinya dibuat sebelum fitur ini ada.
 *  - relation 'family' (nilai lama hasil tebakan) dipetakan ke 'other'
 *    supaya konsisten dengan pilihan hubungan yang baru.
 *
 * Status TIDAK diubah: relasi lama tetap 'pending' agar admin meninjaunya.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('aq_employee_links')) {
            return;
        }

        // Petakan nilai lama.
        DB::table('aq_employee_links')
            ->where('relation', 'family')
            ->update(['relation' => 'other']);

        // Hitung name_match untuk baris yang belum punya.
        $rows = DB::table('aq_employee_links')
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
        // Tidak dikembalikan: pemetaan 'family' -> 'other' bersifat perbaikan data.
    }

    /**
     * Samakan dengan logika EmployeeService::matchName().
     */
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
