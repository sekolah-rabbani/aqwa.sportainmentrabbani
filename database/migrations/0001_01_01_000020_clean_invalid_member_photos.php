<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Bersihkan kolom foto member yang menunjuk ke file tanda tangan.
 *
 * Pernah terjadi kolom member_photo_path terisi path tanda tangan, sehingga
 * admin menampilkan tanda tangan sebagai "foto member" dan presensi
 * menampilkan gambar yang salah.
 *
 * Sengaja HANYA menghapus baris yang path fotonya identik dengan path tanda
 * tangan. Pengecekan "file tidak ada" tidak dipakai karena foto member
 * disimpan di folder project sportainment, bukan di project ini — kalau
 * dicek dari sini, semua foto yang valid akan dianggap hilang dan terhapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('aq_users')
            ->select('id', 'member_photo_path', 'signature_path')
            ->whereNotNull('member_photo_path')
            ->where('member_photo_path', '!=', '')
            ->orderBy('id')
            ->chunk(200, function ($rows) {
                foreach ($rows as $row) {
                    $photo = trim((string) $row->member_photo_path);
                    $signature = trim((string) $row->signature_path);

                    if ($photo === '' || $signature === '' || $photo !== $signature) {
                        continue;
                    }

                    DB::table('aq_users')->where('id', $row->id)->update([
                        'member_photo_path' => null,
                        'member_photo_url' => null,
                        'member_photo_at' => null,
                        'documents_completed_at' => null,
                    ]);
                }
            });
    }

    public function down(): void
    {
        // Data yang sudah dibersihkan tidak bisa dikembalikan.
    }
};
