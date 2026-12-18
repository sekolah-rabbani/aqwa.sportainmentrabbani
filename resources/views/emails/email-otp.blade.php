@extends('emails.layout')

@section('subject', 'Kode verifikasi email AQWA: '.$code)
@section('preheader', 'Kode verifikasi kamu berlaku '.$ttl.' menit.')

@section('content')
  <h1 class="aq-h1" style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-.02em;line-height:1.3;">
    Halo, {{ $name }}
  </h1>

  <p class="aq-lead" style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
    Masukkan kode berikut di halaman verifikasi AQWA untuk mengaktifkan email akun kamu.
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="margin:0 0 20px;">
    <tr>
      <td align="center" style="padding:22px 16px;background:#111030;border-radius:14px;">
        <div style="font-size:11px;font-weight:800;letter-spacing:.16em;text-transform:uppercase;color:rgba(255,255,255,.55);margin-bottom:8px;">
          Kode verifikasi
        </div>
        <div style="font-size:34px;font-weight:800;letter-spacing:.22em;color:#fdcf0a;font-variant-numeric:tabular-nums;">
          {{ $code }}
        </div>
      </td>
    </tr>
  </table>

  <p style="margin:0 0 16px;font-size:14px;line-height:1.65;color:#3a3a38;">
    Kode ini berlaku <strong>{{ $ttl }} menit</strong> sejak email dikirim.
    Jangan bagikan kode ini ke siapa pun.
  </p>

  <p style="margin:0;font-size:13px;line-height:1.65;color:#6e6e73;">
    Kalau kamu tidak merasa mendaftar di AQWA Gym, abaikan email ini —
    tanpa kode, email tidak bisa diverifikasi.
  </p>
@endsection
