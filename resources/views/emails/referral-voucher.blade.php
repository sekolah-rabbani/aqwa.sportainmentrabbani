@extends('emails.layout')

@section('subject', 'Kamu dapat voucher referral dari AQWA')
@section('preheader', 'Terima kasih sudah mengajak teman. Ini voucher khusus untukmu.')

@section('content')
  <h1 class="aq-h1" style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-.02em;line-height:1.3;">
    Kamu dapat voucher, {{ $name }}!
  </h1>

  <p class="aq-lead" style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
    @if ($refereeName)
      Terima kasih sudah mengajak <strong>{{ $refereeName }}</strong> bergabung di AQWA Gym.
    @else
      Terima kasih sudah mengajak teman bergabung di AQWA Gym.
    @endif
    Sebagai apresiasi, ini voucher khusus untukmu.
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="margin:0 0 18px;background:#111030;border-radius:14px;">
    <tr>
      <td style="padding:18px 20px;color:#ffffff;">
        <p style="margin:0 0 4px;font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:rgba(255,255,255,.6);">
          Kode voucher
        </p>
        <p style="margin:0 0 12px;font-size:20px;font-weight:700;letter-spacing:.06em;line-height:1.3;color:#fdcf0a;word-break:break-all;">
          {{ $voucher->code }}
        </p>
        <p style="margin:0;font-size:12px;line-height:1.6;color:rgba(255,255,255,.75);">
          Potongan {{ $voucher->label }}
          @if ($voucher->max_discount)
            &middot; maksimal Rp{{ number_format($voucher->max_discount, 0, ',', '.') }}
          @endif
        </p>
      </td>
    </tr>
  </table>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="margin:0 0 20px;background:#f5f5f7;border-radius:14px;">
    <tr>
      <td style="padding:16px 20px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:13px;color:#3a3a38;">
          @include('emails.partials.row', ['label' => 'Potongan', 'value' => $voucher->label, 'first' => true])
          @if ($voucher->max_discount)
            @include('emails.partials.row', ['label' => 'Maksimal potongan', 'value' => 'Rp'.number_format($voucher->max_discount, 0, ',', '.')])
          @endif
          @include('emails.partials.row', [
              'label' => 'Berlaku sampai',
              'value' => $voucher->ends_at?->translatedFormat('d F Y') ?? 'tanpa batas',
              'strong' => true,
          ])
        </table>
      </td>
    </tr>
  </table>

  @include('emails.partials.button', ['url' => route('checkout.index'), 'label' => 'Pakai voucher sekarang', 'variant' => 'yellow'])

  <p style="margin:0 0 8px;font-size:13px;line-height:1.65;color:#6e6e73;">
    Voucher ini hanya bisa dipakai olehmu, saat membership masih aktif,
    dan tidak bisa digabung dengan kode voucher lain.
  </p>

  <p style="margin:0;font-size:13px;line-height:1.65;color:#6e6e73;">
    Masukkan kode di atas pada kolom kode voucher saat checkout perpanjangan.
  </p>
@endsection
