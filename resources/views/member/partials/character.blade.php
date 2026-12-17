@php
  /**
   * Karakter ilustrasi AQWA Gym.
   *
   * Dua varian: ikhwan (laki-laki) dan akhwat (perempuan). Digambar sebagai
   * SVG inline supaya ikut warna tema dan tidak butuh file gambar.
   *
   * Pemakaian:
   *   @include('member.partials.character', ['gender' => 'ikhwan'])
   *   @include('member.partials.character', ['gender' => 'akhwat', 'size' => 160])
   */
  $gender = $gender ?? 'ikhwan';
  $size = $size ?? 140;
  $isIkhwan = $gender === 'ikhwan';

  // Palet mengikuti tema member.css
  $navy = '#111030';
  $yellow = '#fdcf0a';
  $skin = $isIkhwan ? '#f0c9a0' : '#f6d3b3';
  $accent = $isIkhwan ? '#5b68e8' : '#e86a9a';
@endphp

<svg viewBox="0 0 200 240" width="{{ $size }}" height="{{ (int) round($size * 1.2) }}"
     role="img" aria-label="Karakter {{ $isIkhwan ? 'ikhwan' : 'akhwat' }} AQWA Gym"
     style="display:block;overflow:visible">

  {{-- bayangan lantai --}}
  <ellipse cx="100" cy="228" rx="62" ry="9" fill="{{ $navy }}" opacity=".12"/>

  @if ($isIkhwan)
    {{-- ================= IKHWAN ================= --}}

    {{-- barbel di belakang badan --}}
    <line x1="34" y1="150" x2="166" y2="150" stroke="{{ $navy }}" stroke-width="7" stroke-linecap="round"/>
    <rect x="20" y="132" width="16" height="36" rx="5" fill="{{ $yellow }}"/>
    <rect x="164" y="132" width="16" height="36" rx="5" fill="{{ $yellow }}"/>

    {{-- kaki --}}
    <path d="M78 196 L74 222" stroke="{{ $navy }}" stroke-width="15" stroke-linecap="round"/>
    <path d="M122 196 L126 222" stroke="{{ $navy }}" stroke-width="15" stroke-linecap="round"/>
    <path d="M62 226 h26" stroke="{{ $navy }}" stroke-width="9" stroke-linecap="round"/>
    <path d="M112 226 h26" stroke="{{ $navy }}" stroke-width="9" stroke-linecap="round"/>

    {{-- badan / kaos --}}
    <path d="M100 96
             c-26 0 -40 14 -42 34
             l-4 46
             c-1 10 6 16 15 16
             h62
             c9 0 16 -6 15 -16
             l-4 -46
             c-2 -20 -16 -34 -42 -34 z"
          fill="{{ $accent }}"/>

    {{-- garis kaos --}}
    <path d="M100 104 v72" stroke="{{ $navy }}" stroke-width="3" opacity=".18"/>
    <path d="M74 128 h52" stroke="{{ $navy }}" stroke-width="3" opacity=".18"/>

    {{-- lengan --}}
    <path d="M62 112 c-12 6 -18 18 -18 32" stroke="{{ $skin }}" stroke-width="14" stroke-linecap="round" fill="none"/>
    <path d="M138 112 c12 6 18 18 18 32" stroke="{{ $skin }}" stroke-width="14" stroke-linecap="round" fill="none"/>

    {{-- tangan menggenggam barbel --}}
    <circle cx="44" cy="150" r="10" fill="{{ $skin }}"/>
    <circle cx="156" cy="150" r="10" fill="{{ $skin }}"/>

    {{-- leher --}}
    <rect x="92" y="82" width="16" height="18" rx="7" fill="{{ $skin }}"/>

    {{-- kepala --}}
    <circle cx="100" cy="58" r="30" fill="{{ $skin }}"/>

    {{-- rambut pendek --}}
    <path d="M70 52
             a30 30 0 0 1 60 0
             c0 -6 -4 -10 -10 -12
             c-8 -4 -18 -6 -20 -6
             c-2 0 -12 2 -20 6
             c-6 2 -10 6 -10 12 z"
          fill="{{ $navy }}"/>

    {{-- mata --}}
    <circle cx="89" cy="58" r="3.4" fill="{{ $navy }}"/>
    <circle cx="111" cy="58" r="3.4" fill="{{ $navy }}"/>

    {{-- senyum --}}
    <path d="M90 70 q10 8 20 0" stroke="{{ $navy }}" stroke-width="3" stroke-linecap="round" fill="none"/>

    {{-- keringat / semangat --}}
    <path d="M140 34 q6 8 0 14 q-6 -6 0 -14 z" fill="{{ $yellow }}"/>

  @else
    {{-- ================= AKHWAT ================= --}}

    {{-- matras yoga di belakang --}}
    <rect x="26" y="196" width="148" height="14" rx="7" fill="{{ $accent }}" opacity=".28"/>

    {{-- kaki --}}
    <path d="M82 190 L78 220" stroke="{{ $navy }}" stroke-width="14" stroke-linecap="round"/>
    <path d="M118 190 L122 220" stroke="{{ $navy }}" stroke-width="14" stroke-linecap="round"/>
    <path d="M66 224 h24" stroke="{{ $navy }}" stroke-width="8" stroke-linecap="round"/>
    <path d="M110 224 h24" stroke="{{ $navy }}" stroke-width="8" stroke-linecap="round"/>

    {{-- badan / kaos --}}
    <path d="M100 96
             c-24 0 -37 13 -39 32
             l-4 44
             c-1 10 6 16 15 16
             h56
             c9 0 16 -6 15 -16
             l-4 -44
             c-2 -19 -15 -32 -39 -32 z"
          fill="{{ $accent }}"/>

    {{-- garis kaos --}}
    <path d="M100 104 v70" stroke="{{ $navy }}" stroke-width="3" opacity=".16"/>

    {{-- lengan --}}
    <path d="M64 112 c-11 7 -16 18 -16 30" stroke="{{ $skin }}" stroke-width="13" stroke-linecap="round" fill="none"/>
    <path d="M136 112 c11 7 16 18 16 30" stroke="{{ $skin }}" stroke-width="13" stroke-linecap="round" fill="none"/>

    {{-- tangan --}}
    <circle cx="48" cy="142" r="9" fill="{{ $skin }}"/>
    <circle cx="152" cy="142" r="9" fill="{{ $skin }}"/>

    {{-- leher --}}
    <rect x="93" y="82" width="14" height="18" rx="7" fill="{{ $skin }}"/>

    {{-- kepala --}}
    <circle cx="100" cy="58" r="29" fill="{{ $skin }}"/>

    {{-- hijab --}}
    <path d="M100 22
             c-24 0 -38 16 -38 38
             c0 16 6 28 12 36
             l-6 22
             c-2 8 4 12 10 10
             l14 -6
             h16
             l14 6
             c6 2 12 -2 10 -10
             l-6 -22
             c6 -8 12 -20 12 -36
             c0 -22 -14 -38 -38 -38 z"
          fill="{{ $navy }}"/>

    {{-- wajah di dalam hijab --}}
    <ellipse cx="100" cy="60" rx="21" ry="24" fill="{{ $skin }}"/>

    {{-- mata --}}
    <circle cx="92" cy="58" r="3.2" fill="{{ $navy }}"/>
    <circle cx="108" cy="58" r="3.2" fill="{{ $navy }}"/>

    {{-- senyum --}}
    <path d="M93 69 q7 6 14 0" stroke="{{ $navy }}" stroke-width="2.8" stroke-linecap="round" fill="none"/>

    {{-- aksen hijab --}}
    <path d="M100 22 c-24 0 -38 16 -38 38" stroke="{{ $yellow }}" stroke-width="4" fill="none" opacity=".9"/>

    {{-- bintang semangat --}}
    <path d="M150 40 l3 7 7 3 -7 3 -3 7 -3 -7 -7 -3 7 -3 z" fill="{{ $yellow }}"/>
  @endif
</svg>
