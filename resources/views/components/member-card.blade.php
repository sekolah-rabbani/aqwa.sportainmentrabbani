@php
    /**
     * Kartu member AQWA — dua sisi dengan animasi flip.
     * $membership : App\Models\Membership
     */
    $qrSvg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
        ->size(320)
        ->margin(0)
        ->errorCorrection('H')
        ->generate($membership->member_code);
@endphp

<div class="mcard" data-mcard>
  <div class="mcard-stage">
    <div class="mcard-face mcard-face--front">
      <div class="mcard-clip">
        <img class="mcard-bg" src="{{ asset('assets/img/card/card-front-blank.webp') }}" alt="Kartu member AQWA sisi depan">

        <div class="mcard-qr">{!! $qrSvg !!}</div>

        <div class="mcard-code">
          <span class="mcard-code-label">Nomor Membership</span>
          <span class="mcard-code-value">{{ $membership->member_code }}</span>
        </div>
      </div>
    </div>

    <div class="mcard-face mcard-face--back">
      <div class="mcard-clip">
        <img class="mcard-bg" src="{{ asset('assets/img/card/card-back.webp') }}" alt="Kartu member AQWA sisi belakang">
      </div>
    </div>
  </div>

  <button type="button" class="mcard-flip" data-mcard-flip aria-label="Lihat sisi belakang kartu">
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M3 12a9 9 0 0 1 15.5-6.2L21 8"/><path d="M21 3v5h-5"/>
      <path d="M21 12a9 9 0 0 1-15.5 6.2L3 16"/><path d="M3 21v-5h5"/>
    </svg>
    <span>Lihat sisi belakang</span>
  </button>
</div>

@once
@push('head')
<style>
  .mcard {
    width: 100%;
    max-width: 100%;
    display: flex; flex-direction: column; gap: 12px;
  }

  .mcard-stage {
    position: relative;
    width: 100%;
    aspect-ratio: 4017 / 2550;
    perspective: 1600px;
  }

  .mcard-face {
    position: absolute; inset: 0;
    border-radius: 18px;
    background: #111030;
    box-shadow: 0 18px 44px rgba(17, 16, 48, .28);
    backface-visibility: hidden;
    -webkit-backface-visibility: hidden;
    transition: transform .8s cubic-bezier(.32,.72,0,1);
    transform-style: preserve-3d;
  }
  .mcard-face--front { transform: rotateY(0deg); }
  .mcard-face--back { transform: rotateY(180deg); }

  .mcard.is-flipped .mcard-face--front { transform: rotateY(-180deg); }
  .mcard.is-flipped .mcard-face--back { transform: rotateY(0deg); }

  .mcard-clip {
    position: absolute; inset: 0;
    border-radius: 18px;
    overflow: hidden;
  }

  .mcard-bg { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; display: block; }

  .mcard-qr {
    position: absolute;
    left: 59.273%; top: 25.059%;
    width: 23.948%; height: 37.765%;
    display: flex; align-items: center; justify-content: center;
    background: #fff;
    border-radius: 2px;
    padding: 1.2%;
  }
  .mcard-qr svg { width: 100%; height: 100%; display: block; }

  .mcard-code {
    position: absolute;
    left: 52.104%; top: 67.294%;
    width: 38.287%; height: 11.882%;
    display: flex; flex-direction: column;
    align-items: center; justify-content: center;
    gap: 4%;
    background: #fff;
    border-radius: 2px;
    text-align: center;
    padding: 0 1.5%;
    overflow: hidden;
  }
  .mcard-code-label {
    font-size: clamp(.34rem, .82vw, .52rem);
    font-weight: 700; letter-spacing: .12em; text-transform: uppercase;
    color: #6e6e73; line-height: 1;
    white-space: nowrap;
  }
  .mcard-code-value {
    font-size: clamp(.6rem, 1.75vw, 1.05rem);
    font-weight: 800; letter-spacing: .04em;
    color: #111030; line-height: 1;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
  }

  .mcard-flip {
    align-self: flex-start;
    display: inline-flex; align-items: center; gap: 7px;
    padding: 8px 15px; border-radius: 999px;
    font-size: .78rem; font-weight: 700;
    color: var(--body);
    background: #fff;
    box-shadow: 0 0 0 1px rgba(10,10,10,.1);
    transition: background-color .2s ease, color .2s ease, transform .25s var(--ease);
  }
  .mcard-flip:hover { background: var(--navy); color: #fff; transform: translateY(-1px); }
  .mcard-flip svg { flex: 0 0 auto; }

  @media (prefers-reduced-motion: reduce) {
    .mcard-face { transition: none; }
  }
</style>
@endpush

@push('scripts')
<script>
(function () {
  document.querySelectorAll('[data-mcard]').forEach(function (card) {
    var btn = card.querySelector('[data-mcard-flip]');
    if (!btn) return;
    btn.addEventListener('click', function () {
      var flipped = card.classList.toggle('is-flipped');
      btn.querySelector('span').textContent = flipped ? 'Lihat sisi depan' : 'Lihat sisi belakang';
      btn.setAttribute('aria-label', flipped ? 'Lihat sisi depan kartu' : 'Lihat sisi belakang kartu');
    });
  });
})();
</script>
@endpush
@endonce
