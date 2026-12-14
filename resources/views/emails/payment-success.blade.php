@extends('emails.layout')

@section('subject', 'Pembayaran berhasil — membership aktif')
@section('preheader', 'Membership AQWA kamu sudah aktif. Ini kode member kamu.')

@section('content')
  <h1 class="aq-h1" style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-.02em;line-height:1.3;">
    Pembayaran berhasil
  </h1>

  <p class="aq-lead" style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
    Halo {{ $name }}, pembayaran kamu sudah kami terima dan membership AQWA sudah aktif.
  </p>

  @if ($membership)
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
           style="margin:0 0 18px;background:#111030;border-radius:14px;">
      <tr>
        <td style="padding:18px 20px;color:#ffffff;">
          <p style="margin:0 0 4px;font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:rgba(255,255,255,.6);">
            Kode member
          </p>
          <p style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:.06em;line-height:1.3;color:#fdcf0a;word-break:break-all;">
            {{ $membership->member_code }}
          </p>
          <p style="margin:0;font-size:12px;line-height:1.6;color:rgba(255,255,255,.75);">
            Tunjukkan kode ini saat check-in di resepsionis.
          </p>
        </td>
      </tr>
    </table>
  @endif

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="margin:0 0 20px;background:#f5f5f7;border-radius:14px;">
    <tr>
      <td style="padding:16px 20px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:13px;color:#3a3a38;">
          @include('emails.partials.row', ['label' => 'Paket', 'value' => $plan->name, 'first' => true])
          @include('emails.partials.row', ['label' => 'Referensi', 'value' => $order->reference])
          @include('emails.partials.row', ['label' => 'Total dibayar', 'value' => 'Rp'.number_format($order->total, 0, ',', '.'), 'strong' => true])

          @if ($membership)
            @include('emails.partials.row', [
                'label' => 'Berlaku',
                'value' => $membership->starts_at->translatedFormat('d M Y').' – '.$membership->ends_at->translatedFormat('d M Y'),
                'borderTop' => true,
            ])
          @endif
        </table>
      </td>
    </tr>
  </table>

  @include('emails.partials.button', ['url' => route('dashboard'), 'label' => 'Lihat kartu member', 'variant' => 'yellow'])

  <p style="margin:0;font-size:13px;line-height:1.65;color:#6e6e73;">
    Sampai jumpa di gym!
  </p>
@endsection
