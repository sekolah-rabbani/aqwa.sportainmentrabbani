@extends('emails.layout')

@section('subject', 'Terima kasih! Selesaikan pembayaran membership AQWA')

@section('content')
  <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-.02em;">Terima kasih, {{ $name }}!</h1>
  <p style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
    Pesanan membership <strong>{{ $plan->name }}</strong> kamu sudah kami buat.
    Selesaikan pembayaran supaya membership langsung aktif.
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
          @if ($order->discount > 0)
            <tr>
              <td style="padding:5px 0;color:#6e6e73;">Voucher {{ $order->voucher_code }}</td>
              <td style="padding:5px 0;text-align:right;font-weight:700;color:#1c6b3a;">− Rp{{ number_format($order->discount, 0, ',', '.') }}</td>
            </tr>
          @endif
          @if ($order->fee > 0)
            <tr>
              <td style="padding:5px 0;color:#6e6e73;">Biaya admin</td>
              <td style="padding:5px 0;text-align:right;font-weight:700;">Rp{{ number_format($order->fee, 0, ',', '.') }}</td>
            </tr>
          @endif
          <tr>
            <td style="padding:9px 0 0;color:#6e6e73;border-top:1px solid #e5e5e8;">Total bayar</td>
            <td style="padding:9px 0 0;text-align:right;font-weight:700;font-size:16px;border-top:1px solid #e5e5e8;">Rp{{ number_format($order->total, 0, ',', '.') }}</td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  @if ($order->payment_type === 'tripay' && $order->checkout_url)
    <p style="margin:0 0 14px;font-size:14px;line-height:1.6;color:#3a3a38;">
      Pembayaranmu diproses lewat payment gateway. Klik tombol di bawah untuk menyelesaikan pembayaran:
    </p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 18px;">
      <tr>
        <td style="background:#fdcf0a;border-radius:999px;">
          <a href="{{ $order->checkout_url }}" style="display:inline-block;padding:14px 30px;font-size:14px;font-weight:700;color:#111030;text-decoration:none;">
            Bayar sekarang
          </a>
        </td>
      </tr>
    </table>
    <p style="margin:0 0 20px;font-size:12px;line-height:1.6;word-break:break-all;color:#6e6e73;">
      Atau buka tautan ini: {{ $order->checkout_url }}
    </p>

  @elseif ($order->payment_type === 'qris_static')
    {{-- ============ QRIS STATIS ============ --}}
    <p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#3a3a38;">
      Scan QRIS berikut dengan aplikasi bank atau e-wallet apa pun, lalu bayar
      <strong>tepat sesuai nominal</strong>.
    </p>

    @php
      $qrisImage = $paymentMethod?->image;
      $qrisExists = $qrisImage && file_exists(public_path($qrisImage));
    @endphp

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 18px;background:#111030;border-radius:14px;">
      <tr>
        <td style="padding:18px 20px;color:#ffffff;">
          <p style="margin:0 0 4px;font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:rgba(255,255,255,.6);">Merchant</p>
          <p style="margin:0 0 14px;font-size:16px;font-weight:700;">{{ $paymentMethod?->merchant_name ?? $qrisStatic['merchant_name'] ?? 'AQWA GYM & FITNESS CENTER' }}</p>

          @if ($qrisExists)
            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto 14px;background:#ffffff;border-radius:12px;">
              <tr>
                <td style="padding:12px;">
                  <img src="{{ asset($qrisImage) }}" alt="QRIS {{ $paymentMethod?->merchant_name ?? 'AQWA' }}"
                       width="220" style="display:block;width:220px;max-width:100%;height:auto;border-radius:6px;">
                </td>
              </tr>
            </table>
          @else
            <p style="margin:0 0 14px;padding:12px 14px;background:rgba(255,255,255,.1);border-radius:10px;font-size:12px;line-height:1.5;color:rgba(255,255,255,.8);">
              Gambar QR belum tersedia. Hubungi admin via WhatsApp untuk mendapatkan QR pembayaran.
            </p>
          @endif

          <p style="margin:0;font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:rgba(255,255,255,.6);">Nominal bayar</p>
          <p style="margin:0;font-size:22px;font-weight:700;color:#fdcf0a;">Rp{{ number_format($order->total, 0, ',', '.') }}</p>
        </td>
      </tr>
    </table>

    <p style="margin:0 0 16px;font-size:13px;line-height:1.6;color:#3a3a38;">
      <strong>Penting:</strong> nominal sudah termasuk kode unik
      <strong>{{ str_pad((string) $order->unique_code, 3, '0', STR_PAD_LEFT) }}</strong>
      agar pembayaranmu mudah dicocokkan.
    </p>
    <p style="margin:0 0 14px;font-size:14px;line-height:1.6;color:#3a3a38;">
      Setelah membayar, konfirmasi lewat halaman pesanan:
    </p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 18px;">
      <tr>
        <td style="background:#111030;border-radius:999px;">
          <a href="{{ route('checkout.show', $order->reference) }}" style="display:inline-block;padding:14px 30px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none;">
            Konfirmasi pembayaran
          </a>
        </td>
      </tr>
    </table>

  @else
    {{-- ============ TRANSFER BANK MANUAL ============ --}}
    @php
      $bankName = $paymentMethod?->bank_name ?? $manual['bank_name'];
      $bankNumber = $paymentMethod?->account_number ?? $manual['account_number'];
      $bankHolder = $paymentMethod?->account_holder ?? $manual['account_holder'];
    @endphp

    <p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#3a3a38;">
      Silakan transfer <strong>tepat sesuai nominal</strong> ke rekening berikut:
    </p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 18px;background:#111030;border-radius:14px;">
      <tr>
        <td style="padding:18px 20px;color:#ffffff;">
          <p style="margin:0 0 4px;font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:rgba(255,255,255,.6);">Bank tujuan</p>
          <p style="margin:0 0 10px;font-size:18px;font-weight:700;">{{ $bankName }} · {{ $bankNumber }}</p>
          <p style="margin:0 0 12px;font-size:12px;color:rgba(255,255,255,.72);">a.n. {{ $bankHolder }}</p>
          <p style="margin:0;font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:rgba(255,255,255,.6);">Nominal transfer</p>
          <p style="margin:0;font-size:22px;font-weight:700;color:#fdcf0a;">Rp{{ number_format($order->total, 0, ',', '.') }}</p>
        </td>
      </tr>
    </table>
    <p style="margin:0 0 16px;font-size:13px;line-height:1.6;color:#3a3a38;">
      <strong>Penting:</strong> transfer sampai 3 digit terakhir (kode unik
      <strong>{{ str_pad((string) $order->unique_code, 3, '0', STR_PAD_LEFT) }}</strong>)
      agar pembayaranmu bisa diverifikasi otomatis.
    </p>
    <p style="margin:0 0 14px;font-size:14px;line-height:1.6;color:#3a3a38;">
      Setelah transfer, konfirmasi lewat halaman pesanan:
    </p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 18px;">
      <tr>
        <td style="background:#111030;border-radius:999px;">
          <a href="{{ route('checkout.show', $order->reference) }}" style="display:inline-block;padding:14px 30px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none;">
            Konfirmasi pembayaran
          </a>
        </td>
      </tr>
    </table>
  @endif

  @if ($order->expires_at)
    <p style="margin:0;font-size:13px;line-height:1.6;color:#6e6e73;">
      Batas pembayaran: {{ $order->expires_at->translatedFormat('d F Y, H:i') }} WIB.
    </p>
  @endif
@endsection
