<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\VerifyEmailMail;
use App\Mail\WelcomeMail;
use App\Models\Plan;
use App\Models\User;
use App\Services\MailService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class RegisterController extends Controller
{
    public function __construct(private readonly MailService $mail) {}

    public function show(Request $request): View
    {
        return view('auth.register-wizard', [
            'plans' => Plan::purchasable()->get(),
            'preselectedPlan' => $request->query('plan'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Normalisasi: kalau hanya 1 pilihan, form mengirim string bukan array
        foreach (['health_conditions', 'goals', 'preferred_times'] as $key) {
            $value = $request->input($key);
            if (is_string($value)) {
                $request->merge([$key => [$value]]);
            }
        }

        $data = $request->validate([
            // Data diri
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:aq_users,email'],
            'gender' => ['required', 'in:ikhwan,akhwat'],
            'phone' => ['required', 'string', 'max:20', new \App\Rules\PhoneNumberRule, new \App\Rules\UniquePhoneNumber],
            'weight_kg' => ['required', 'numeric', 'min:25', 'max:300'],
            'height_cm' => ['required', 'numeric', 'min:100', 'max:250'],
            'address' => ['required', 'string', 'max:500'],

            // Kontak darurat (wajib)
            'emergency_name' => ['required', 'string', 'max:100'],
            'emergency_relation' => ['required', 'string', 'max:60'],
            'emergency_phone' => ['required', 'string', 'max:20', new \App\Rules\PhoneNumberRule],

            // Kesehatan
            'health_conditions' => ['required', 'array', 'min:1'],
            'health_conditions.*' => ['string', 'in:riwayat_cedera,penyakit_jantung,asma,tidak_ada,lainnya'],
            'health_notes' => ['nullable', 'required_if:health_conditions.*,lainnya', 'string', 'max:1000'],
            'on_medication' => ['required', 'boolean'],
            'activity_level' => ['required', 'in:pemula,menengah,lanjutan'],

            // Tujuan
            'goals' => ['required', 'array', 'min:1'],
            'goals.*' => ['string', 'in:turunkan_berat,ambah_massa,kebugaran,lainnya'],
            'goals_notes' => ['nullable', 'required_if:goals.*,lainnya', 'string', 'max:1000'],
            'preferred_times' => ['required', 'array', 'min:1'],
            'preferred_times.*' => ['string', 'in:pagi,siang,sore,malam'],

            // Keanggotaan
            'interested_plan_code' => ['nullable', 'string', 'exists:aq_mst_plans,code'],

            // Persetujuan
            'terms_accepted' => ['accepted'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'terms_accepted.accepted' => 'Kamu harus menyetujui aturan dan ketentuan AQWA Gym.',
            'health_conditions.required' => 'Pilih minimal satu kondisi kesehatan.',
            'health_notes.required_if' => 'Jelaskan kondisi kesehatan lainnya karena kamu memilih "Lainnya".',
            'goals.required' => 'Pilih minimal satu tujuan latihan.',
            'goals_notes.required_if' => 'Jelaskan tujuan lainnya karena kamu memilih "Lainnya".',
            'preferred_times.required' => 'Pilih minimal satu preferensi waktu latihan.',
            'emergency_name.required' => 'Nama kontak darurat wajib diisi.',
            'emergency_relation.required' => 'Hubungan kontak darurat wajib diisi.',
            'emergency_phone.required' => 'Nomor WhatsApp kontak darurat wajib diisi.',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'gender' => $data['gender'],
            'password' => Hash::make($data['password']),
            'weight_kg' => $data['weight_kg'],
            'height_cm' => $data['height_cm'],
            'address' => $data['address'],
            'emergency_name' => $data['emergency_name'],
            'emergency_relation' => $data['emergency_relation'],
            'emergency_phone' => $data['emergency_phone'],
            'health_conditions' => $data['health_conditions'],
            'health_notes' => $data['health_notes'] ?? null,
            'on_medication' => (bool) $data['on_medication'],
            'activity_level' => $data['activity_level'],
            'goals' => $data['goals'],
            'goals_notes' => $data['goals_notes'] ?? null,
            'preferred_times' => $data['preferred_times'],
            'interested_plan_code' => $data['interested_plan_code'] ?? null,
            'terms_accepted' => true,
            'terms_accepted_at' => now(),
            'terms_version' => 'v1.0',
            'profile_completed_at' => now(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        // Notifikasi: email verifikasi + welcome + info ke grup admin.
        $this->sendVerification($user);
        app(\App\Services\NotificationService::class)->registered($user);

        // Kalau user sudah memilih paket, langsung arahkan ke checkout
        if (! empty($data['interested_plan_code'])) {
            return redirect()->route('checkout.index', ['plan' => $data['interested_plan_code']])
                ->with('status', 'Akun berhasil dibuat. Cek email untuk verifikasi, lalu selesaikan pembayaran.');
        }

        return redirect()->route('dashboard')
            ->with('status', 'Akun berhasil dibuat. Cek email untuk verifikasi.');
    }

    public function verify(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = User::findOrFail($id);

        if (! hash_equals(sha1($user->email), $hash)) {
            throw ValidationException::withMessages(['email' => 'Tautan verifikasi tidak valid.']);
        }

        if (! $request->hasValidSignature()) {
            return redirect()->route('dashboard')
                ->with('error', 'Tautan verifikasi sudah kedaluwarsa. Kirim ulang dari dashboard.');
        }

        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return redirect()->route('dashboard')
            ->with('status', 'Email berhasil diverifikasi. Terima kasih!');
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->email_verified_at) {
            return back()->with('status', 'Email kamu sudah terverifikasi.');
        }

        $this->sendVerification($user);

        return back()->with('status', 'Email verifikasi sudah dikirim ulang.');
    }

    private function sendVerification(User $user): void
    {
        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        app(\App\Services\NotificationService::class)->verificationLink($user, $url);
    }
}
