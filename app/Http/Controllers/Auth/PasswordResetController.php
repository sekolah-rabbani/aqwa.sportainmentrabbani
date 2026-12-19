<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\ResetPasswordMail;
use App\Models\User;
use App\Services\MailService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Lupa password: kirim tautan reset lewat email, lalu simpan password baru.
 *
 * Memakai password broker bawaan Laravel dengan tabel aq_password_reset_tokens
 * (lihat config/auth.php).
 */
class PasswordResetController extends Controller
{
    public function __construct(private readonly MailService $mail) {}

    public function showRequest(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email', 'max:150'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = Str::lower(trim((string) $request->input('email')));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        // Selalu beri pesan yang sama, baik email terdaftar maupun tidak.
        // Ini mencegah orang menebak email mana yang punya akun.
        $generic = 'Kalau email itu terdaftar, kami sudah mengirim tautan untuk mengatur ulang password. Cek kotak masuk dan folder spam.';

        if (! $user) {
            return back()->withInput()->with('status', $generic);
        }

        $token = Password::broker()->createToken($user);

        $url = route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]);

        $sent = app(\App\Services\NotificationService::class)->passwordResetLink($user, $url);

        if (! $sent) {
            return back()->withInput()->with(
                'error',
                'Email gagal dikirim. Coba lagi beberapa saat, atau hubungi admin AQWA lewat WhatsApp 0851-7537-5475.'
            );
        }

        return back()->with('status', $generic);
    }

    public function showReset(Request $request, string $token): View|RedirectResponse
    {
        $email = (string) $request->query('email', '');

        if ($email === '') {
            return redirect()->route('password.request')
                ->with('error', 'Tautan tidak lengkap. Masukkan email kamu untuk meminta tautan baru.');
        }

        return view('auth.reset-password', [
            'token' => $token,
            'email' => $email,
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $status = Password::broker()->reset(
            [
                'email' => $data['email'],
                'password' => $data['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $data['token'],
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'password_set_at' => now(),
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')
                ->with('status', 'Password berhasil diubah. Silakan masuk dengan password baru.');
        }

        throw ValidationException::withMessages([
            'email' => [match ($status) {
                Password::INVALID_TOKEN => 'Tautan reset sudah kedaluwarsa atau tidak valid. Minta tautan baru.',
                Password::INVALID_USER => 'Email tidak terdaftar.',
                default => 'Gagal mengatur ulang password. Coba lagi.',
            }],
        ]);
    }
}
