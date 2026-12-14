@extends('emails.layout')

@section('subject', 'Atur ulang password akun AQWA')

@section('content')
  <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-.02em;">Halo, {{ $name }}</h1>
  <p style="margin:0 0 18px;font-size:15px;line-height:1.65;color:#3a3a38;">
    Kami menerima permintaan untuk mengatur ulang password akun AQWA Gym kamu.
    Klik tombol di bawah untuk membuat password baru.
  </p>

  <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 22px;">
    <tr>
      <td style="background:#fdcf0a;border-radius:999px;">
        <a href="{{ $url }}" style="display:inline-block;padding:14px 30px;font-size:14px;font-weight:700;color:#111030;text-decoration:none;">
          Atur ulang password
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

  <p style="margin:0 0 8px;font-size:13px;line-height:1.6;color:#6e6e73;">
    Tautan berlaku 60 menit dan hanya bisa dipakai sekali.
  </p>

  <p style="margin:0;font-size:13px;line-height:1.6;color:#6e6e73;">
    Kalau kamu tidak meminta pengaturan ulang password, abaikan email ini.
    Password kamu tidak akan berubah.
  </p>
@endsection
