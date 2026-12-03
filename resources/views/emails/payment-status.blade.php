@extends('emails.layout')

@section('content')
  @php
    $titles = [
      'paid' => 'Pembayaran berhasil 🎉',
      'expired' => 'Pembayaran kedaluwarsa',
      'failed' => 'Pembayaran gagal',
      'refund' => 'Refund diproses',
    ];
    $title = $titles[$status] ?? 'Update pembayaran';
  @endphp

  <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-.02em;">{{ $title }}</h1>

  @if ($status === 'paid')
    <p style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
      Halo {{ $name }}, pembayaran kamu sudah kami terima dan membership AQWA sudah aktif.
    </p>
  @elseif ($status === 'expired')
    <p style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
      Halo {{ $name }}, batas waktu pembayaran pesanan <strong>{{ $order->reference }}</strong> sudah lewat.
      Kamu masih bisa membuat pesanan baru kapan saja.
    </p>
  @elseif ($status === 'failed')
    <p style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
      Halo {{ $name }}, pembayaran pesanan <strong>{{ $order->reference }}</strong> gagal diproses.
      Silakan coba lagi atau gunakan metode lain.
    </p>
  @else
    <p style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
      Halo {{ $name }}, ada pembaruan status untuk pesanan <strong>{{ $order->reference }}</strong>.
    </p>
  @endif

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
          @if ($membership)
            <tr>
              <td style="padding:5px 0;color:#6e6e73;">Kode member</td>
              <td style="padding:5px 0;text-align:right;font-weight:700;">{{ $membership->member_code }}</td>
            </tr>
            <tr>
              <td style="padding:5px 0;color:#6e6e73;">Berlaku</td>
              <td style="padding:5px 0;text-align:right;font-weight:700;">
                {{ $membership->starts_at->translatedFormat('d M Y') }} – {{ $membership->ends_at->translatedFormat('d M Y') }}
              </td>
            </tr>
          @endif
        </table>
      </td>
    </tr>
  </table>

  <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 18px;">
    <tr>
      <td style="background:{{ $status === 'paid' ? '#fdcf0a' : '#111030' }};border-radius:999px;">
        <a href="{{ $status === 'paid' ? route('dashboard') : route('checkout.index') }}"
           style="display:inline-block;padding:14px 30px;font-size:14px;font-weight:700;color:{{ $status === 'paid' ? '#111030' : '#ffffff' }};text-decoration:none;">
          {{ $status === 'paid' ? 'Lihat kartu member' : 'Buat pesanan baru' }}
        </a>
      </td>
    </tr>
  </table>

  <p style="margin:0;font-size:13px;line-height:1.6;color:#6e6e73;">
    Butuh bantuan? Hubungi admin lewat WhatsApp 0851-7537-5475.
  </p>
@endsection
