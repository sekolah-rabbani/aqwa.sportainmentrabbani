@php
  /**
   * Karakter mini untuk sel kalender.
   *
   * Menandai tanggal mana milik laki-laki (ganjil) dan perempuan (genap).
   * Ukurannya kecil supaya tidak mengganggu angka tanggal.
   *
   * Pemakaian:
   *   @include('member.partials.character-mini', ['gender' => 'ikhwan'])
   */
  $gender = $gender ?? 'ikhwan';
  $isIkhwan = $gender === 'ikhwan';

  $file = $isIkhwan ? 'char_ikhwan' : 'char_akhwat';
  $webp = "assets/img/aqwa/char/{$file}.webp";
  $png = "assets/img/aqwa/char/{$file}.png";

  $hasWebp = file_exists(public_path($webp));
  $src = $hasWebp ? asset($webp) : asset($png);

  $label = $isIkhwan ? 'Laki-laki' : 'Perempuan';
@endphp

<picture class="cal-mini">
  @if ($hasWebp)
    <source srcset="{{ $src }}" type="image/webp">
  @endif
  <img src="{{ asset($png) }}" alt="{{ $label }}"
       loading="lazy" decoding="async"
       class="cal-mini-img">
</picture>
