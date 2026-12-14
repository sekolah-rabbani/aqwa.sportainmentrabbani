@extends('emails.layout')

@section('subject', 'Dokumen membership kamu sudah siap')
@section('preheader', 'Surat pernyataan dan lampiran transaksi bisa diunduh sekarang.')

@section('content')
  <h1 class="aq-h1" style="margin:0 0 12px;font-size:22px;font-weight:700;letter-spacing:-.02em;line-height:1.3;">
    Dokumen kamu sudah siap
  </h1>

  <p class="aq-lead" style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#3a3a38;">
    Halo {{ $name }}, dokumen surat pernyataan dan lampiran transaksi kamu sudah tersedia.
    Kamu bisa mengunduhnya kapan saja dari halaman dokumen.
  </p>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
         style="margin:0 0 20px;background:#f5f5f7;border-radius:14px;">
    <tr>
      <td style="padding:16px 20px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:13px;color:#3a3a38;">
          @include('emails.partials.row', ['label' => 'Kode member', 'value' => $memberCode, 'first' => true])

          @if (! empty($planName))
            @include('emails.partials.row', ['label' => 'Paket', 'value' => $planName])
          @endif

          @if (! empty($documentNumber))
            @include('emails.partials.row', ['label' => 'Nomor dokumen', 'value' => $documentNumber])
          @endif

          @include('emails.partials.row', ['label' => 'Jumlah lampiran', 'value' => $documentCount.' dokumen', 'strong' => true])
        </table>
      </td>
    </tr>
  </table>

  @include('emails.partials.button', ['url' => route('member.documents'), 'label' => 'Buka halaman dokumen', 'variant' => 'yellow'])

  <p style="margin:0;font-size:13px;line-height:1.65;color:#6e6e73;">
    Simpan dokumen ini untuk keperluan administrasi. Kalau ada data yang salah,
    hubungi admin lewat WhatsApp 0851-7537-5475.
  </p>
@endsection
