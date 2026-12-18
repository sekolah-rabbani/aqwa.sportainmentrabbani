<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\EmailOtpService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Verifikasi email dengan kode OTP.
 *
 * Menggantikan alur tautan yang diklik: user menerima 6 digit kode
 * lewat email, lalu memasukkannya di halaman verifikasi.
 */
class EmailVerificationController extends Controller
{
    public function __construct(protected EmailOtpService $otp) {}

    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->email_verified_at) {
            return redirect()->route('dashboard')
                ->with('status', 'Email kamu sudah terverifikasi.');
        }

        return view('auth.verify-otp', [
            'user' => $user,
            'remaining' => $this->otp->remainingSends($user),
            'ttl' => EmailOtpService::TTL_MINUTES,
            'length' => EmailOtpService::CODE_LENGTH,
        ]);
    }

    /**
     * Kirim (atau kirim ulang) kode OTP.
     */
    public function send(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->email_verified_at) {
            return redirect()->route('dashboard')
                ->with('status', 'Email kamu sudah terverifikasi.');
        }

        $result = $this->otp->send($user);

        return back()->with($result['ok'] ? 'status' : 'error', $result['message']);
    }

    /**
     * Periksa kode yang dimasukkan.
     */
    public function verify(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'code' => ['required', 'string', 'max:10'],
        ], [
            'code.required' => 'Masukkan kode verifikasi dari email.',
        ]);

        $result = $this->otp->verify($user, $data['code']);

        if (! $result['ok']) {
            return back()->with('error', $result['message']);
        }

        return redirect()->route('dashboard')->with('status', $result['message']);
    }
}
