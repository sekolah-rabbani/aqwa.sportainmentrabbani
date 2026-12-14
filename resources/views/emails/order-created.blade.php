@extends('emails.layout')

@section('subject', 'Selesaikan pembayaran membership AQWA')
@section('preheader', 'Pesanan kamu sudah dibuat. Selesaikan pembayaran supaya membership aktif.')

@section('content')
  <h1 class="aq-h1" style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-.02em;line-height:1.3;">
    Terima kasih, {{ $name }}!
  </h1>

  <p class="aq-lead" style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
    Pesanan <strong>{{ $plan->name }}</strong> kamu sudah kami buat.
    Selesaikan pembayaran supaya membership langsung aktif.
  </p>

  {{-- RINGKASAN PESANAN --}}
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="margin:0 0 20px;background:#f5f5f7;border-radius:14px;">
    <tr>
      <td style="padding:16px 20px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:13px;color:#3a3a38;">
          @include('emails.partials.row', ['label' => 'Referensi', 'value' => $order->reference, 'first' => true])
          @include('emails.partials.row', ['label' => 'Paket', 'value' => $plan->name])

          @if ($order->discount > 0)
            @include('emails.partials.row', [
                'label' => 'Voucher '.$order->voucher_code,
                'value' => '− Rp'.number_format($order->discount, 0, ',', '.'),
                'valueColor' => '#1c6b3a',
            ])
          @endif

          @if ($order->fee > 0)
            @include('emails.partials.row', ['label' => 'Biaya admin', 'value' => 'Rp'.number_format($order->fee, 0, ',', '.')])
          @endif

          @include('emails.partials.row', [
              'label' => 'Total bayar',
              'value' => 'Rp'.number_format($order->total, 0, ',', '.'),
              'strong' => true,
              'borderTop' => true,
          ])
        </table>
      </td>
    </tr>
  </table>

  @if ($order->payment_type === 'tripay' && $order->checkout_url)
    {{-- ============ PAYMENT GATEWAY ============ --}}
    <p style="margin:0 0 16px;font-size:14px;line-height:1.65;color:#3a3a38;">
      Pembayaranmu diproses lewat payment gateway. Klik tombol di bawah untuk menyelesaikan pembayaran.
    </p>

    @include('emails.partials.button', ['url' => $order->checkout_url, 'label' => 'Bayar sekarang', 'variant' => 'yellow'])

    <p class="aq-break" style="margin:0 0 20px;font-size:12px;line-height:1.6;word-break:break-all;color:#6e6e73;">
      Atau buka tautan ini: {{ $order->checkout_url }}
    </p>

  @elseif ($order->payment_type === 'qris_static')
    {{-- ============ QRIS STATIS ============ --}}
    @php
      $qrisImage = $paymentMethod?->image;
      $qrisExists = $qrisImage && file_exists(public_path($qrisImage));
      $merchant = $paymentMethod?->merchant_name ?? $qrisStatic['merchant_name'] ?? 'AQWA GYM & FITNESS CENTER';
    @endphp

    <p style="margin:0 0 14px;font-size:14px;line-height:1.65;color:#3a3a38;">
      Scan QRIS berikut dengan aplikasi bank atau e-wallet apa pun, lalu bayar
      <strong>tepat sesuai nominal</strong>.
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
           style="margin:0 0 18px;background:#111030;border-radius:14px;">
      <tr>
        <td style="padding:18px 20px;color:#ffffff;">
          <p style="margin:0 0 4px;font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:rgba(255,255,255,.6);">
            Merchant
          </p>
          <p style="margin:0 0 14px;font-size:16px;font-weight:700;line-height:1.4;color:#ffffff;">
            {{ $merchant }}
          </p>

          @if ($qrisExists)
            <table role="presentation" cellpadding="0" cellspacing="0" border="0"
                   style="margin:0 auto 14px;background:#ffffff;border-radius:12px;">
              <tr>
                <td style="padding:12px;">
                  <img src="{{ asset($qrisImage) }}" alt="QRIS {{ $merchant }}"
                       width="220" style="display:block;width:220px;max-width:100%;height:auto;border-radius:6px;">
                </td>
              </tr>
            </table>
          @else
            <p style="margin:0 0 14px;padding:12px 14px;background:rgba(255,255,255,.1);border-radius:10px;font-size:12px;line-height:1.6;color:rgba(255,255,255,.85);">
              Gambar QR belum tersedia. Hubungi admin lewat WhatsApp untuk mendapatkan QR pembayaran.
            </p>
          @endif

          <p style="margin:0 0 4px;font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:rgba(255,255,255,.6);">
            Nominal bayar
          </p>
          <p class="aq-amount" style="margin:0;font-size:22px;font-weight:700;line-height:1.3;color:#fdcf0a;">
            Rp{{ number_format($order->total, 0, ',', '.') }}
          </p>
        </td>
      </tr>
    </table>

    <p style="margin:0 0 16px;font-size:13px;line-height:1.65;color:#3a3a38;">
      <strong>Penting:</strong> nominal sudah termasuk kode unik
      <strong>{{ str_pad((string) $order->unique_code, 3, '0', STR_PAD_LEFT) }}</strong>
      agar pembayaranmu mudah dicocokkan.
    </p>

    <p style="margin:0 0 14px;font-size:14px;line-height:1.65;color:#3a3a38;">
      Setelah membayar, konfirmasi lewat halaman pesanan:
    </p>

    @include('emails.partials.button', ['url' => route('checkout.show', $order->reference), 'label' => 'Konfirmasi pembayaran'])

  @else
    {{-- ============ TRANSFER BANK MANUAL ============ --}}
    @php
      $bankName = $paymentMethod?->bank_name ?? $manual['bank_name'];
      $bankNumber = $paymentMethod?->account_number ?? $manual['account_number'];
      $bankHolder = $paymentMethod?->account_holder ?? $manual['account_holder'];
    @endphp

    <p style="margin:0 0 14px;font-size:14px;line-height:1.65;color:#3a3a38;">
      Silakan transfer <strong>tepat sesuai nominal</strong> ke rekening berikut:
    </p>

    @include('emails.partials.highlight', [
        'eyebrow' => 'Bank tujuan',
        'lines' => [
            e($bankName).' &middot; '.e($bankNumber),
            '<span style="font-size:12px;font-weight:400;color:rgba(255,255,255,.72);">a.n. '.e($bankHolder).'</span>',
        ],
        'amount' => 'Rp'.number_format($order->total, 0, ',', '.'),
        'amountLabel' => 'Nominal transfer',
    ])

    <p style="margin:0 0 16px;font-size:13px;line-height:1.65;color:#3a3a38;">
      <strong>Penting:</strong> transfer sampai 3 digit terakhir (kode unik
      <strong>{{ str_pad((string) $order->unique_code, 3, '0', STR_PAD_LEFT) }}</strong>)
      agar pembayaranmu bisa diverifikasi otomatis.
    </p>

    <p style="margin:0 0 14px;font-size:14px;line-height:1.65;color:#3a3a38;">
      Setelah transfer, konfirmasi lewat halaman pesanan:
    </p>

    @include('emails.partials.button', ['url' => route('checkout.show', $order->reference), 'label' => 'Konfirmasi pembayaran'])
  @endif

  @if ($order->expires_at)
    <p style="margin:0;font-size:13px;line-height:1.65;color:#6e6e73;">
      Batas pembayaran: {{ $order->expires_at->translatedFormat('d F Y, H:i') }} WIB.
    </p>
  @endif
@endsection
