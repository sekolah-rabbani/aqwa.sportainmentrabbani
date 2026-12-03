@php
    /**
     * Kartu member AQWA.
     * $membership : App\Models\Membership
     */
    $qrSvg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
        ->size(320)
        ->margin(0)
        ->errorCorrection('H')
        ->generate($membership->member_code);
@endphp

<div class="mcard" role="img" aria-label="Kartu member AQWA {{ $membership->member_code }}">
  <div class="mcard-inner">
    <img class="mcard-bg" src="{{ asset('assets/img/card/card-front-blank.webp') }}" alt="">

    <div class="mcard-qr">{!! $qrSvg !!}</div>

    <div class="mcard-code">
      <span class="mcard-code-label">Nomor Membership</span>
      <span class="mcard-code-value">{{ $membership->member_code }}</span>
    </div>
  </div>
</div>

@once
@push('head')
<style>
  .mcard {
    width: 100%;
    max-width: 100%;
    aspect-ratio: 4017 / 2550;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 18px 44px rgba(17, 16, 48, .28);
    background: #111030;
  }
  .mcard-inner { position: relative; width: 100%; height: 100%; }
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
</style>
@endpush
@endonce
