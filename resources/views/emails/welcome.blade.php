@extends('emails.layout')

@section('subject', 'Selamat datang di AQWA Gym')
@section('preheader', 'Akun kamu sudah aktif. Ini langkah berikutnya sebelum mulai latihan.')

@section('content')
  <h1 class="aq-h1" style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-.02em;line-height:1.3;">
    Selamat datang, {{ $name }}!
  </h1>

  <p class="aq-lead" style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
    Akun AQWA kamu sudah dibuat. Tinggal beberapa langkah sebelum bisa mulai latihan.
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="margin:0 0 20px;background:#f5f5f7;border-radius:14px;">
    <tr>
      <td style="padding:18px 20px;">
        <p style="margin:0 0 12px;font-size:11px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#6e6e73;">
          Langkah berikutnya
        </p>

        <p style="margin:0 0 10px;font-size:14px;line-height:1.6;color:#3a3a38;">
          <strong style="color:#111030;">1.</strong> Verifikasi email lewat tautan yang kami kirim terpisah
        </p>
        <p style="margin:0 0 10px;font-size:14px;line-height:1.6;color:#3a3a38;">
          <strong style="color:#111030;">2.</strong> Lengkapi profil &amp; data kesehatan
        </p>
        <p style="margin:0 0 10px;font-size:14px;line-height:1.6;color:#3a3a38;">
          <strong style="color:#111030;">3.</strong> Pilih paket membership
        </p>
        <p style="margin:0;font-size:14px;line-height:1.6;color:#3a3a38;">
          <strong style="color:#111030;">4.</strong> Bayar, lalu membership langsung aktif
        </p>
      </td>
    </tr>
  </table>

  @include('emails.partials.button', ['url' => route('dashboard'), 'label' => 'Buka dashboard'])

  <p style="margin:0;font-size:13px;line-height:1.65;color:#6e6e73;">
    Jadwal latihan: laki-laki tanggal ganjil, perempuan tanggal genap.
    Buka setiap hari 07.00–20.00.
  </p>
@endsection
