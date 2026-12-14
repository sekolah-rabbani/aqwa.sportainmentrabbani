{{--
  Tombol utama. Di mobile otomatis melebar penuh supaya mudah ditekan.

  Pemakaian:
    @include('emails.partials.button', ['url' => route('dashboard'), 'label' => 'Buka dashboard'])
    @include('emails.partials.button', ['url' => $url, 'label' => 'Bayar', 'variant' => 'yellow'])
--}}
@php
  $variant = $variant ?? 'navy';
  $bg = $variant === 'yellow' ? '#fdcf0a' : '#111030';
  $fg = $variant === 'yellow' ? '#111030' : '#ffffff';
@endphp
<table role="presentation" cellpadding="0" cellspacing="0" border="0" class="aq-btn" style="margin:0 0 18px;width:100%;">
  <tr>
    <td align="center" style="background:{{ $bg }};border-radius:999px;">
      <a href="{{ $url }}"
         style="display:inline-block;padding:14px 30px;font-size:14px;font-weight:700;color:{{ $fg }};text-decoration:none;border-radius:999px;">
        {{ $label }}
      </a>
    </td>
  </tr>
</table>
