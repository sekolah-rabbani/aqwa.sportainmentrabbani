@extends('emails.layout')

@section('subject', 'Selamat datang di AQWA Gym')

@section('content')
  <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-.02em;">Selamat datang, {{ $name }}!</h1>
  <p style="margin:0 0 18px;font-size:15px;line-height:1.65;color:#3a3a38;">
    Akun AQWA kamu sudah dibuat. Sekarang kamu bisa melengkapi profil, memilih paket membership,
    dan mulai latihan.
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 22px;background:#f5f5f7;border-radius:14px;">
    <tr>
      <td style="padding:18px 20px;">
        <p style="margin:0 0 10px;font-size:12px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#6e6e73;">Langkah berikutnya</p>
        <p style="margin:0 0 6px;font-size:14px;line-height:1.6;color:#3a3a38;">1. Lengkapi profil &amp; data kesehatan</p>
        <p style="margin:0 0 6px;font-size:14px;line-height:1.6;color:#3a3a38;">2. Pilih paket membership</p>
        <p style="margin:0;font-size:14px;line-height:1.6;color:#3a3a38;">3. Bayar online, membership langsung aktif</p>
      </td>
    </tr>
  </table>

  <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 20px;">
    <tr>
      <td style="background:#111030;border-radius:999px;">
        <a href="{{ route('dashboard') }}" style="display:inline-block;padding:14px 30px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none;">
          Buka dashboard
        </a>
      </td>
    </tr>
  </table>

  <p style="margin:0;font-size:13px;line-height:1.6;color:#6e6e73;">
    Jadwal latihan: Laki-laki tanggal ganjil, Perempuan tanggal genap. Buka setiap hari 07.00–20.00.
  </p>
@endsection
