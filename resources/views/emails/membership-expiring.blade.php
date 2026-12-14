@extends('emails.layout')

@section('subject', 'Membership kamu akan segera berakhir')
@section('preheader', 'Perpanjang sekarang supaya latihanmu tidak terputus.')

@section('content')
  <h1 class="aq-h1" style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-.02em;line-height:1.3;">
    Membership segera berakhir
  </h1>

  <p class="aq-lead" style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
    Halo {{ $name }}, membership <strong>{{ $plan->name }}</strong> kamu akan berakhir dalam
    <strong>{{ $daysLeft }} hari</strong> lagi. Perpanjang sekarang supaya latihanmu tidak terputus.
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="margin:0 0 20px;background:#f5f5f7;border-radius:14px;">
    <tr>
      <td style="padding:16px 20px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:13px;color:#3a3a38;">
          @include('emails.partials.row', ['label' => 'Kode member', 'value' => $membership->member_code, 'first' => true])
          @include('emails.partials.row', ['label' => 'Paket', 'value' => $plan->name])
          @include('emails.partials.row', [
              'label' => 'Berakhir pada',
              'value' => $membership->ends_at->translatedFormat('d F Y'),
              'strong' => true,
              'valueColor' => '#a33',
          ])
        </table>
      </td>
    </tr>
  </table>

  @include('emails.partials.button', ['url' => route('checkout.index'), 'label' => 'Perpanjang membership', 'variant' => 'yellow'])

  <p style="margin:0;font-size:13px;line-height:1.65;color:#6e6e73;">
    Sisa hari dihitung dari tanggal hari ini. Kalau kamu sudah memperpanjang, abaikan email ini.
  </p>
@endsection
