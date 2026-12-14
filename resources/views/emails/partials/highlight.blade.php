{{--
  Kotak sorotan untuk nominal / rekening / QRIS.

  Pemakaian:
    @include('emails.partials.highlight', [
        'eyebrow' => 'Nominal transfer',
        'amount'  => 'Rp110.000',
        'lines'   => ['BCA Syariah · 0354911919', 'a.n. Sportainment Rabbani'],
    ])
--}}
@php
  $lines = $lines ?? [];
  $eyebrow = $eyebrow ?? null;
  $amount = $amount ?? null;
  $amountLabel = $amountLabel ?? null;
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
       style="margin:0 0 18px;background:#111030;border-radius:14px;">
  <tr>
    <td style="padding:18px 20px;color:#ffffff;">
      @if ($eyebrow)
        <p style="margin:0 0 4px;font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:rgba(255,255,255,.6);">
          {{ $eyebrow }}
        </p>
      @endif

      @foreach ($lines as $line)
        <p style="margin:0 0 6px;font-size:15px;font-weight:700;line-height:1.5;color:#ffffff;word-break:break-word;">
          {!! $line !!}
        </p>
      @endforeach

      @if ($amount)
        <p style="margin:{{ $lines ? '12px' : '0' }} 0 0;font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:rgba(255,255,255,.6);">
          {{ $amountLabel ?? 'Nominal' }}
        </p>
        <p class="aq-amount" style="margin:0;font-size:22px;font-weight:700;line-height:1.3;color:#fdcf0a;">
          {{ $amount }}
        </p>
      @endif
    </td>
  </tr>
</table>
