<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Support\SharedImage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Menyajikan gambar member (tanda tangan & foto) lewat route aplikasi.
 *
 * Dipakai supaya halaman tidak bergantung pada symlink public/storage
 * yang bisa rusak, dan supaya gambar yang file fisiknya ada di project
 * lain tetap bisa ditampilkan.
 */
class MemberImageController extends Controller
{
    public function signature(Request $request): Response
    {
        $user = $request->user();

        return $this->serve($user->signature_path, $user->signature_url);
    }

    public function photo(Request $request): Response
    {
        $user = $request->user();

        return $this->serve($user->member_photo_path, $user->member_photo_url);
    }

    protected function serve(?string $path, ?string $url): Response
    {
        $data = SharedImage::contents($path, $url, (string) config('aqwa.public_url'));

        if ($data === null) {
            abort(404, 'Gambar tidak ditemukan.');
        }

        return response($data, 200, [
            'Content-Type' => SharedImage::mimeFrom($path ?? $url ?? ''),
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
