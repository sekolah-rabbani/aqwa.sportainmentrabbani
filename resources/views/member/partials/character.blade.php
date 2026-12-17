@php
  /**
   * Karakter ilustrasi AQWA Gym.
   *
   * Memakai aset resmi di public/assets/img/aqwa/char/ (WebP, fallback PNG).
   *
   * Pemakaian:
   *   @include('member.partials.character', ['gender' => 'ikhwan'])
   *   @include('member.partials.character', ['gender' => 'akhwat', 'size' => 160])
   *   @include('member.partials.character', ['gender' => 'ikhwan', 'variant' => 'mini'])
   */
  $gender = $gender ?? 'ikhwan';
  $size = $size ?? null;
  $variant = $variant ?? 'full';
  $isIkhwan = $gender === 'ikhwan';

  $file = $isIkhwan ? 'char_ikhwan' : 'char_akhwat';
  $webp = "assets/img/aqwa/char/{$file}.webp";
  $png = "assets/img/aqwa/char/{$file}.png";

  $hasWebp = file_exists(public_path($webp));
  $src = $hasWebp ? asset($webp) : asset($png);

  $label = $isIkhwan ? 'Laki-laki' : 'Perempuan';

  // Tanpa 'size', ukuran sepenuhnya diatur CSS pemanggil.
  $style = $size
      ? 'display:block;width:'.(int) $size.'px;height:auto'
      : 'display:block';

  // Karakter hero tampil di atas fold, jadi jangan lazy-load.
  $loading = $variant === 'hero' ? 'eager' : 'lazy';
@endphp

<picture class="aq-char-wrap aq-char-wrap--{{ $variant }}">
  @if ($hasWebp)
    <source srcset="{{ $src }}" type="image/webp">
  @endif
  <img src="{{ asset($png) }}" alt="Karakter {{ $label }} AQWA Gym"
       @if ($size) width="{{ (int) $size }}" @endif
       loading="{{ $loading }}" decoding="async"
       class="aq-char aq-char--{{ $variant }}"
       style="{{ $style }}">
</picture>
