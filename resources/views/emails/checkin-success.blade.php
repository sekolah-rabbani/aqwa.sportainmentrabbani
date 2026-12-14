@extends('emails.layout')

@section('subject', 'Check-in berhasil — selamat berlatih!')
@section('preheader', 'Kamu sudah tercatat masuk. Ini detail kunjunganmu.')

@section('content')
  <h1 class="aq-h1" style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-.02em;line-height:1.3;">
    Check-in berhasil
  </h1>

  <p class="aq-lead" style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
    Halo {{ $name }}, kamu sudah tercatat masuk AQWA Gym. Selamat berlatih!
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="margin:0 0 20px;background:#f5f5f7;border-radius:14px;">
    <tr>
      <td style="padding:16px 20px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:13px;color:#3a3a38;">
          @include('emails.partials.row', ['label' => 'Kode member', 'value' => $memberCode, 'first' => true])
          @include('emails.partials.row', ['label' => 'Tanggal', 'value' => $checkedInAt->translatedFormat('d F Y')])
          @include('emails.partials.row', ['label' => 'Jam masuk', 'value' => $checkedInAt->format('H:i').' WIB', 'strong' => true])

          @if (! empty($membershipEndsAt))
            @include('emails.partials.row', [
                'label' => 'Masa aktif sampai',
                'value' => $membershipEndsAt->translatedFormat('d F Y'),
                'borderTop' => true,
            ])
          @endif
        </table>
      </td>
    </tr>
  </table>

  @include('emails.partials.button', ['url' => route('member.attendance'), 'label' => 'Lihat riwayat kunjungan'])

  <p style="margin:0;font-size:13px;line-height:1.65;color:#6e6e73;">
    Jangan lupa check-out saat pulang supaya durasi latihanmu tercatat.
  </p>
@endsection
