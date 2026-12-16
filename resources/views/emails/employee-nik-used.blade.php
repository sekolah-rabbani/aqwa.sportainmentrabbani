@extends('emails.layout')

@section('subject', 'NIK Anda dipakai untuk pendaftaran AQWA Gym (KPK)')
@section('preheader', 'NIK Anda dipakai untuk mendaftar AQWA Gym dengan pembayaran KPK. Kalau ini bukan Anda, segera hubungi admin.')

@section('content')
  <h1 class="aq-h1" style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-.02em;line-height:1.3;">
    NIK Anda dipakai untuk pendaftaran AQWA Gym
  </h1>

  <p class="aq-lead" style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
    Halo <strong>{{ $employeeName }}</strong>, NIK <strong>{{ $nik }}</strong> baru saja dipakai
    untuk mendaftar membership AQWA Gym dengan metode pembayaran
    <strong>KPK (Kredit Pembelanjaan Karyawan)</strong>.
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="margin:0 0 20px;background:#f5f5f7;border-radius:14px;">
    <tr>
      <td style="padding:16px 20px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:13px;color:#3a3a38;">
          @include('emails.partials.row', ['label' => 'NIK', 'value' => $nik, 'first' => true])
          @include('emails.partials.row', ['label' => 'Nama karyawan', 'value' => $employeeName])
          @include('emails.partials.row', ['label' => 'Didaftarkan atas nama', 'value' => $memberName ?? '—'])
          @if ($memberPhone)
            @include('emails.partials.row', ['label' => 'WhatsApp pendaftar', 'value' => $memberPhone])
          @endif
          @include('emails.partials.row', ['label' => 'Paket', 'value' => $planName ?? '—'])
          @include('emails.partials.row', ['label' => 'Referensi', 'value' => $order->reference])
          @if ($period)
            @include('emails.partials.row', ['label' => 'Periode tagihan', 'value' => $period])
          @endif
          @include('emails.partials.row', [
              'label' => 'Nilai dibebankan',
              'value' => 'Rp'.number_format($total, 0, ',', '.'),
              'strong' => true,
          ])
        </table>
      </td>
    </tr>
  </table>

  @include('emails.partials.highlight', [
      'eyebrow' => 'Kalau ini bukan Anda',
      'lines' => [
          'Segera hubungi admin AQWA supaya pendaftaran itu dibatalkan,',
          'agar nilai KPK tidak ikut dipotong dari gaji Anda.',
      ],
  ])

  <p style="margin:20px 0 0;font-size:13px;line-height:1.7;color:#5a5a58;">
    Satu NIK hanya boleh dipakai maksimal <strong>2 akun AQWA</strong> (karyawan dan 1 anggota keluarga).
    Kalau Anda merasa tidak pernah memberi izin, hubungi admin AQWA di
    <a href="https://wa.me/{{ $whatsapp }}" style="color:#5b68e8;font-weight:700;text-decoration:none;">WhatsApp {{ $whatsapp }}</a>.
  </p>

  <p style="margin:16px 0 0;font-size:12px;line-height:1.7;color:#8a8a88;">
    Email ini dikirim otomatis ke alamat yang terdaftar di data karyawan Yayasan Rabbani.
    Tidak perlu dibalas.
  </p>
@endsection
