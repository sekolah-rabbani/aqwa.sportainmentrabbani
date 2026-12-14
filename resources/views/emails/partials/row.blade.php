{{--
  Baris label/nilai yang aman di mobile.

  Di layar lebar tampil dua kolom (label kiri, nilai kanan).
  Di layar sempit keduanya menumpuk supaya teks tidak berdesakan.

  Pemakaian:
    @include('emails.partials.row', ['label' => 'Paket', 'value' => $plan->name])
    @include('emails.partials.row', ['label' => 'Total', 'value' => 'Rp110.000', 'strong' => true, 'first' => true])
--}}
@php
  $isFirst = $first ?? false;
  $isStrong = $strong ?? false;
  $valueColor = $valueColor ?? '#0a0a0a';
  $borderTop = $borderTop ?? false;
  $pad = $borderTop ? '10px' : '5px';
@endphp
<tr class="{{ $isFirst ? 'aq-row-first' : '' }}">
  <td class="aq-row-label"
      style="padding:{{ $pad }} 0 5px;color:#6e6e73;font-size:13px;line-height:1.5;vertical-align:top;{{ $borderTop ? 'border-top:1px solid #e5e5e8;' : '' }}">
    {{ $label }}
  </td>
  <td class="aq-row-value"
      style="padding:{{ $pad }} 0 5px;text-align:right;font-size:{{ $isStrong ? '15px' : '13px' }};line-height:1.5;font-weight:{{ $isStrong ? '700' : '600' }};color:{{ $valueColor }};vertical-align:top;{{ $borderTop ? 'border-top:1px solid #e5e5e8;' : '' }}">
    {!! $value !!}
  </td>
</tr>
