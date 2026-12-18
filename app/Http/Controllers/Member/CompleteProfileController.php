<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureMemberProfileComplete;
use App\Services\EmailOtpService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Halaman "Lengkapi Data" — satu tempat untuk member menyelesaikan
 * semua syarat sebelum bisa memakai area member.
 */
class CompleteProfileController extends Controller
{
    public function __construct(protected EnsureMemberProfileComplete $gate) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($this->gate->isComplete($user)) {
            return redirect()->route('dashboard')
                ->with('status', 'Data akun kamu sudah lengkap.');
        }

        return view('member.complete', [
            'user' => $user,
            'emailVerified' => (bool) $user->email_verified_at,
            'hasSignature' => $user->hasSignature(),
            'profileMissing' => $this->gate->profileMissing($user),
            'otpRemaining' => app(EmailOtpService::class)->remainingSends($user),
            'otpTtl' => EmailOtpService::TTL_MINUTES,
            'otpLength' => EmailOtpService::CODE_LENGTH,
        ]);
    }

    /**
     * Simpan data profil yang belum lengkap.
     */
    public function save(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'weight_kg' => ['nullable', 'numeric', 'min:25', 'max:300'],
            'height_cm' => ['nullable', 'numeric', 'min:100', 'max:250'],
            'address' => ['nullable', 'string', 'max:500'],
            'emergency_name' => ['nullable', 'string', 'max:100'],
            'emergency_relation' => ['nullable', 'string', 'max:60'],
            'emergency_phone' => ['nullable', 'string', 'max:20', new \App\Rules\PhoneNumberRule],
            'health_conditions' => ['nullable', 'array'],
            'health_conditions.*' => ['string', 'in:riwayat_cedera,penyakit_jantung,asma,tidak_ada,lainnya'],
            'health_notes' => ['nullable', 'string', 'max:1000'],
            'on_medication' => ['nullable', 'boolean'],
            'activity_level' => ['nullable', 'in:pemula,menengah,lanjutan'],
            'goals' => ['nullable', 'array'],
            'goals.*' => ['string', 'in:turunkan_berat,ambah_massa,kebugaran,lainnya'],
            'goals_notes' => ['nullable', 'string', 'max:1000'],
            'preferred_times' => ['nullable', 'array'],
            'preferred_times.*' => ['string', 'in:pagi,siang,sore,malam'],
        ], [
            'weight_kg.numeric' => 'Berat badan harus berupa angka.',
            'height_cm.numeric' => 'Tinggi badan harus berupa angka.',
        ]);

        // Normalisasi: satu pilihan bisa terkirim sebagai string.
        foreach (['health_conditions', 'goals', 'preferred_times'] as $key) {
            $value = $request->input($key);

            if (is_string($value)) {
                $data[$key] = [$value];
            }
        }

        $update = [];

        foreach (['weight_kg', 'height_cm', 'address', 'emergency_name', 'emergency_relation',
            'emergency_phone', 'health_conditions', 'health_notes', 'activity_level',
            'goals', 'goals_notes', 'preferred_times'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] !== null && $data[$field] !== '') {
                $update[$field] = $data[$field];
            }
        }

        if ($request->has('on_medication')) {
            $update['on_medication'] = $request->boolean('on_medication');
        }

        if ($update !== []) {
            $user->update($update);
        }

        // Tandai profil lengkap kalau semua syarat profil terpenuhi.
        $user->refresh();

        if ($this->gate->profileMissing($user) === [] && ! $user->profile_completed_at) {
            $user->forceFill(['profile_completed_at' => now()])->save();
        }

        if ($this->gate->isComplete($user)) {
            return redirect()->route('dashboard')
                ->with('status', 'Data akun kamu sudah lengkap. Selamat datang di area member!');
        }

        return back()->with('status', 'Data profil disimpan.');
    }
}
