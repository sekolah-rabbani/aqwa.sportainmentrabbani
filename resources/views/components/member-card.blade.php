@php
    /**
     * Kartu member AQWA — dua sisi dengan animasi flip.
     * $membership : App\Models\Membership
     * $expired    : bool (opsional) — tampilkan state kadaluwarsa
     */
    $expired = $expired ?? ! $membership->is_active;

    $qrSvg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
        ->size(320)
        ->margin(0)
        ->errorCorrection('H')
        ->generate($membership->member_code);
@endphp

<div class="mcard {{ $expired ? 'is-expired' : '' }}" data-mcard>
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

    @if ($expired)
      <span class="mcard-expired-badge">Kadaluwarsa</span>
    @endif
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
