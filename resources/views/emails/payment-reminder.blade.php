@extends('emails.layout')

@section('subject', 'Pengingat pembayaran membership AQWA')

@section('content')
  <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-.02em;">Pesananmu belum dibayar</h1>
  <p style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
    Halo {{ $name }}, pesanan membership {{ $plan->name }} masih menunggu pembayaran.
    Selesaikan sekarang supaya jadwal latihanmu tidak tertunda.
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 22px;background:#f5f5f7;border-radius:14px;">
    <tr>
      <td style="padding:18px 20px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;color:#3a3a38;">
          <tr>
            <td style="padding:5px 0;color:#6e6e73;">Referensi</td>
            <td style="padding:5px 0;text-align:right;font-weight:700;">{{ $order->reference }}</td>
          </tr>
          <tr>
            <td style="padding:5px 0;color:#6e6e73;">Paket</td>
            <td style="padding:5px 0;text-align:right;font-weight:700;">{{ $plan->name }}</td>
          </tr>
          <tr>
            <td style="padding:5px 0;color:#6e6e73;">Total</td>
            <td style="padding:5px 0;text-align:right;font-weight:700;">Rp{{ number_format($order->total, 0, ',', '.') }}</td>
          </tr>
          @if ($order->expires_at)
            <tr>
              <td style="padding:5px 0;color:#6e6e73;">Batas bayar</td>
              <td style="padding:5px 0;text-align:right;font-weight:700;">{{ $order->expires_at->translatedFormat('d M Y H:i') }}</td>
            </tr>
          @endif
        </table>
      </td>
    </tr>
  </table>

  <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 20px;">
    <tr>
      <td style="background:#111030;border-radius:999px;">
        <a href="{{ $order->checkout_url ?: route('checkout.show', $order->reference) }}" style="display:inline-block;padding:14px 30px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none;">
          Bayar sekarang
        </a>
      </td>
    </tr>
  </table>

  <p style="margin:0;font-size:13px;line-height:1.6;color:#6e6e73;">
    Butuh bantuan? Hubungi admin lewat WhatsApp 0851-7537-5475.
  </p>
@endsection
