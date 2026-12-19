<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('member.profile', [
            'user' => $user,
            'membership' => $user->activeMembership()->with('plan')->first(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', new \App\Rules\PhoneNumberRule, new \App\Rules\UniquePhoneNumber($user->id)],
            'gender' => ['required', 'in:ikhwan,akhwat'],
            'weight_kg' => ['nullable', 'numeric', 'min:25', 'max:300'],
            'height_cm' => ['nullable', 'numeric', 'min:100', 'max:250'],
            'address' => ['nullable', 'string', 'max:500'],
            'emergency_name' => ['required', 'string', 'max:100'],
            'emergency_relation' => ['required', 'string', 'max:60'],
            'emergency_phone' => ['required', 'string', 'max:20', new \App\Rules\PhoneNumberRule],
            'activity_level' => ['nullable', 'in:pemula,menengah,lanjutan'],
        ], [
            'phone.unique' => 'Nomor WhatsApp ini sudah dipakai akun lain.',
            'emergency_name.required' => 'Nama kontak darurat wajib diisi.',
            'emergency_relation.required' => 'Hubungan kontak darurat wajib diisi.',
            'emergency_phone.required' => 'Nomor WhatsApp kontak darurat wajib diisi.',
        ]);

        $user->update($data);

        return back()->with('status', 'Profil berhasil diperbarui.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        if (! Hash::check($data['current_password'], $request->user()->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Password saat ini salah.',
            ]);
        }

        $request->user()->update([
            'password' => Hash::make($data['password']),
            'password_set_at' => now(),
        ]);

        return back()->with('status', 'Password berhasil diubah.');
    }
}
