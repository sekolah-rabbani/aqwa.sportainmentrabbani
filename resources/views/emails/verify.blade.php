@extends('emails.layout')

@section('subject', 'Verifikasi email akun AQWA')

@section('content')
  <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-.02em;">Halo, {{ $name }}</h1>
  <p style="margin:0 0 18px;font-size:15px;line-height:1.65;color:#3a3a38;">
    Terima kasih sudah mendaftar di AQWA Gym &amp; Fitness Center. Satu langkah lagi —
    verifikasi email kamu supaya akun aktif sepenuhnya dan bisa menerima informasi tagihan.
  </p>

  <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 22px;">
    <tr>
      <td style="background:#fdcf0a;border-radius:999px;">
        <a href="{{ $url }}" style="display:inline-block;padding:14px 30px;font-size:14px;font-weight:700;color:#111030;text-decoration:none;">
          Verifikasi email saya
        </a>
      </td>
    </tr>
  </table>

  <p style="margin:0 0 8px;font-size:13px;line-height:1.6;color:#6e6e73;">
    Kalau tombol tidak berfungsi, salin tautan berikut ke browser:
  </p>
  <p style="margin:0 0 20px;font-size:12px;line-height:1.6;word-break:break-all;color:#111030;">
    {{ $url }}
  </p>

  <p style="margin:0;font-size:13px;line-height:1.6;color:#6e6e73;">
    Tautan berlaku 60 menit. Kalau kamu tidak merasa mendaftar, abaikan email ini.
  </p>
@endsection
