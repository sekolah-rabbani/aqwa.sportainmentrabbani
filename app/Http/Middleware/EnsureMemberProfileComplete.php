<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gerbang kelengkapan data member.
 *
 * Member yang datanya belum lengkap tidak boleh memakai area member sama
 * sekali — hanya boleh membuka halaman "Lengkapi Data" dan aksi yang
 * dibutuhkan untuk melengkapinya (verifikasi email, tanda tangan, profil).
 *
 * Syarat lengkap:
 *  1. Email terverifikasi (OTP)
 *  2. Tanda tangan surat pernyataan sudah dibuat
 *  3. Profil terisi: berat, tinggi, alamat, kontak darurat, kondisi
 *     kesehatan, aktivitas, tujuan latihan, waktu latihan
 *
 * Foto member TIDAK termasuk syarat: foto diambil admin saat kunjungan
 * pertama, jadi member tidak bisa memenuhinya sendiri.
 */
class EnsureMemberProfileComplete
{
    /**
     * Route yang tetap boleh diakses walau data belum lengkap.
     *
     * @var array<int, string>
     */
    protected array $allowed = [
        'member.complete',
        'member.complete.save',
        'verification.notice',
        'verification.otp.send',
        'verification.otp.verify',
        'verification.resend',
        'logout',
        'member.signature',
        'member.signature.store',
        'member.image.signature',
        'member.image.photo',
        'member.profile',
        'member.profile.update',
        'member.profile.password',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        // Admin tidak terkena gerbang ini.
        if ((int) ($user->is_admin ?? 0) === 1) {
            return $next($request);
        }

        if ($this->isComplete($user)) {
            return $next($request);
        }

        $route = $request->route()?->getName();

        if ($route && in_array($route, $this->allowed, true)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Data akun belum lengkap. Lengkapi dulu sebelum melanjutkan.',
                'redirect' => route('member.complete'),
            ], 409);
        }

        return redirect()
            ->route('member.complete')
            ->with('error', 'Lengkapi data akun kamu dulu sebelum memakai area member.');
    }

    /**
     * Apakah data member sudah lengkap.
     */
    public function isComplete($user): bool
    {
        if (! $user->email_verified_at) {
            return false;
        }

        if (! $user->hasSignature()) {
            return false;
        }

        return $this->profileMissing($user) === [];
    }

    /**
     * Daftar data profil yang belum diisi.
     *
     * @return array<int, string>
     */
    public function profileMissing($user): array
    {
        $missing = [];

        if (! $user->weight_kg) {
            $missing[] = 'Berat badan';
        }

        if (! $user->height_cm) {
            $missing[] = 'Tinggi badan';
        }

        if (trim((string) $user->address) === '') {
            $missing[] = 'Alamat';
        }

        if (trim((string) $user->emergency_name) === '') {
            $missing[] = 'Nama kontak darurat';
        }

        if (trim((string) $user->emergency_relation) === '') {
            $missing[] = 'Hubungan kontak darurat';
        }

        if (trim((string) $user->emergency_phone) === '') {
            $missing[] = 'Nomor kontak darurat';
        }

        $health = is_array($user->health_conditions) ? $user->health_conditions : [];

        if ($health === []) {
            $missing[] = 'Kondisi kesehatan';
        }

        if (trim((string) $user->activity_level) === '') {
            $missing[] = 'Tingkat aktivitas';
        }

        $goals = is_array($user->goals) ? $user->goals : [];

        if ($goals === []) {
            $missing[] = 'Tujuan latihan';
        }

        $times = is_array($user->preferred_times) ? $user->preferred_times : [];

        if ($times === []) {
            $missing[] = 'Waktu latihan favorit';
        }

        return $missing;
    }
}
