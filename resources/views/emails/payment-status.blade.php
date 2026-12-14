@extends('emails.layout')

@php
  $titles = [
      'paid' => 'Pembayaran berhasil',
      'expired' => 'Pembayaran kedaluwarsa',
      'failed' => 'Pembayaran gagal',
      'refund' => 'Refund diproses',
  ];
  $title = $titles[$status] ?? 'Update pembayaran';

  $preheaders = [
      'paid' => 'Membership AQWA kamu sudah aktif.',
      'expired' => 'Batas waktu pembayaran sudah lewat.',
      'failed' => 'Pembayaran tidak berhasil diproses.',
      'refund' => 'Refund pesanan kamu sedang diproses.',
  ];
@endphp

@section('subject', $title.' — AQWA Gym')
@section('preheader', $preheaders[$status] ?? 'Ada pembaruan status pesanan kamu.')

@section('content')
  <h1 class="aq-h1" style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-.02em;line-height:1.3;">
    {{ $title }}
  </h1>

  @if ($status === 'paid')
    <p class="aq-lead" style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
      Halo {{ $name }}, pembayaran kamu sudah kami terima dan membership AQWA sudah aktif.
    </p>
  @elseif ($status === 'expired')
    <p class="aq-lead" style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
      Halo {{ $name }}, batas waktu pembayaran pesanan <strong>{{ $order->reference }}</strong> sudah lewat.
      Kamu masih bisa membuat pesanan baru kapan saja.
    </p>
  @elseif ($status === 'failed')
    <p class="aq-lead" style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
      Halo {{ $name }}, pembayaran pesanan <strong>{{ $order->reference }}</strong> gagal diproses.
      Silakan coba lagi atau gunakan metode lain.
    </p>
  @else
    <p class="aq-lead" style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
      Halo {{ $name }}, ada pembaruan status untuk pesanan <strong>{{ $order->reference }}</strong>.
    </p>
  @endif

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="margin:0 0 20px;background:#f5f5f7;border-radius:14px;">
    <tr>
      <td style="padding:16px 20px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:13px;color:#3a3a38;">
          @include('emails.partials.row', ['label' => 'Referensi', 'value' => $order->reference, 'first' => true])
          @include('emails.partials.row', ['label' => 'Paket', 'value' => $plan->name])
          @include('emails.partials.row', ['label' => 'Total', 'value' => 'Rp'.number_format($order->total, 0, ',', '.'), 'strong' => true])

          @if ($membership)
            @include('emails.partials.row', ['label' => 'Kode member', 'value' => $membership->member_code, 'borderTop' => true])
            @include('emails.partials.row', [
                'label' => 'Berlaku',
                'value' => $membership->starts_at->translatedFormat('d M Y').' – '.$membership->ends_at->translatedFormat('d M Y'),
            ])
          @endif
        </table>
      </td>
    </tr>
  </table>

  @include('emails.partials.button', [
      'url' => $status === 'paid' ? route('dashboard') : route('checkout.index'),
      'label' => $status === 'paid' ? 'Lihat kartu member' : 'Buat pesanan baru',
      'variant' => $status === 'paid' ? 'yellow' : 'navy',
  ])

  <p style="margin:0;font-size:13px;line-height:1.65;color:#6e6e73;">
    Butuh bantuan? Hubungi admin lewat WhatsApp 0851-7537-5475.
  </p>
@endsection
