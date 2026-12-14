@extends('emails.layout')

@section('subject', 'Pesanan kamu ditolak — AQWA Gym')
@section('preheader', 'Ada kendala pada pesanan kamu. Ini penjelasannya.')

@section('content')
  <h1 class="aq-h1" style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-.02em;line-height:1.3;">
    Pesanan belum bisa kami proses
  </h1>

  <p class="aq-lead" style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
    Halo {{ $name }}, pesanan <strong>{{ $order->reference }}</strong> belum bisa kami proses.
    Kamu bisa membuat pesanan baru kapan saja.
  </p>

  @if ($reason)
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
           style="margin:0 0 20px;background:#fdf3f3;border:1px solid #f3d6d6;border-radius:14px;">
      <tr>
        <td style="padding:16px 20px;">
          <p style="margin:0 0 6px;font-size:11px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#a33;">
            Alasan
          </p>
          <p style="margin:0;font-size:14px;line-height:1.65;color:#3a3a38;">
            {{ $reason }}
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
          @include('emails.partials.row', ['label' => 'Referensi', 'value' => $order->reference, 'first' => true])
          @include('emails.partials.row', ['label' => 'Paket', 'value' => $plan->name])
          @include('emails.partials.row', ['label' => 'Total', 'value' => 'Rp'.number_format($order->total, 0, ',', '.'), 'strong' => true])
        </table>
      </td>
    </tr>
  </table>

  @include('emails.partials.button', ['url' => route('checkout.index'), 'label' => 'Buat pesanan baru'])

  <p style="margin:0;font-size:13px;line-height:1.65;color:#6e6e73;">
    Kalau kamu sudah transfer, hubungi admin lewat WhatsApp 0851-7537-5475 supaya bisa kami cek.
  </p>
@endsection
