@extends('emails.layout')

@section('subject', 'Pengingat pembayaran membership AQWA')
@section('preheader', 'Pesanan kamu masih menunggu pembayaran.')

@section('content')
  <h1 class="aq-h1" style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-.02em;line-height:1.3;">
    Pesananmu belum dibayar
  </h1>

  <p class="aq-lead" style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
    Halo {{ $name }}, pesanan <strong>{{ $plan->name }}</strong> masih menunggu pembayaran.
    Selesaikan sekarang supaya jadwal latihanmu tidak tertunda.
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="margin:0 0 20px;background:#f5f5f7;border-radius:14px;">
    <tr>
      <td style="padding:16px 20px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:13px;color:#3a3a38;">
          @include('emails.partials.row', ['label' => 'Referensi', 'value' => $order->reference, 'first' => true])
          @include('emails.partials.row', ['label' => 'Paket', 'value' => $plan->name])
          @include('emails.partials.row', ['label' => 'Total', 'value' => 'Rp'.number_format($order->total, 0, ',', '.'), 'strong' => true])

          @if ($order->expires_at)
            @include('emails.partials.row', [
                'label' => 'Batas bayar',
                'value' => $order->expires_at->translatedFormat('d M Y, H:i').' WIB',
                'valueColor' => '#a33',
            ])
          @endif
        </table>
      </td>
    </tr>
  </table>

  @include('emails.partials.button', [
      'url' => $order->checkout_url ?: route('checkout.show', $order->reference),
      'label' => 'Bayar sekarang',
  ])

  <p style="margin:0;font-size:13px;line-height:1.65;color:#6e6e73;">
    Butuh bantuan? Hubungi admin lewat WhatsApp 0851-7537-5475.
  </p>
@endsection
