<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Bersihkan kolom foto member yang tidak valid.
 *
 * Pernah terjadi kolom member_photo_path terisi path tanda tangan, sehingga
 * admin menampilkan tanda tangan sebagai "foto member" dan presensi
 * menampilkan gambar yang salah.
 *
 * Aturan: kalau member_photo_path sama dengan signature_path, atau filenya
 * tidak ada di disk, kosongkan supaya admin mengambil foto ulang.
 */
return new class extends Migration
{
    public function up(): void
    {
        $roots = [
            public_path(),
            storage_path('app/public'),
        ];

        DB::table('aq_users')
            ->select('id', 'member_photo_path', 'member_photo_url', 'signature_path')
            ->orderBy('id')
            ->chunk(200, function ($rows) use ($roots) {
                foreach ($rows as $row) {
                    $photo = trim((string) $row->member_photo_path);

                    if ($photo === '') {
                        continue;
                    }

                    $invalid = false;

                    // Path foto tidak boleh sama dengan tanda tangan.
                    if (trim((string) $row->signature_path) === $photo) {
                        $invalid = true;
                    }

                    // File harus benar-benar ada.
                    if (! $invalid) {
                        $found = false;

                        foreach ($roots as $root) {
                            if (is_file(rtrim($root, '/\\').'/'.ltrim($photo, '/'))) {
                                $found = true;
                                break;
                            }
                        }

                        if (! $found) {
                            $invalid = true;
                        }
                    }

                    if ($invalid) {
                        DB::table('aq_users')->where('id', $row->id)->update([
                            'member_photo_path' => null,
                            'member_photo_url' => null,
                            'member_photo_at' => null,
                            'documents_completed_at' => null,
                        ]);
                    }
                }
            });
    }

    public function down(): void
    {
        // Data yang sudah dibersihkan tidak bisa dikembalikan.
    }
};
