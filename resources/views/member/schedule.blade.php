@extends('layouts.member')

@section('title', 'Jadwal Latihan — AQWA Member')
@section('crumb', 'Aktivitas')
@section('heading', 'Jadwal Latihan')

@push('head')
<style>
  /* ---------- hero karakter ---------- */
  .cal-hero {
    position: relative;
    display: flex; align-items: flex-end; gap: 18px;
    padding: 20px 22px;
    min-height: 224px;
    border-radius: var(--r);
    overflow: hidden;
    margin-bottom: 16px;
    color: #fff;
    background: linear-gradient(150deg, var(--navy) 0%, var(--navy-2) 58%, #221f52 100%);
    box-shadow: var(--shadow-sm);
  }
  .cal-hero::before {
    content: '';
    position: absolute; inset: 0;
    background:
      radial-gradient(120% 130% at 100% 0%, rgba(253,207,10,.16), transparent 58%),
      radial-gradient(90% 110% at 0% 100%, rgba(91,104,232,.28), transparent 62%);
    pointer-events: none;
  }
  .cal-hero--akhwat::before {
    background:
      radial-gradient(120% 130% at 100% 0%, rgba(232,106,154,.22), transparent 58%),
      radial-gradient(90% 110% at 0% 100%, rgba(253,207,10,.14), transparent 62%);
  }
  .cal-hero-figure {
    position: relative;
    flex: 0 0 auto;
    align-self: flex-end;
    margin-bottom: -20px;
    filter: drop-shadow(0 12px 26px rgba(0,0,0,.4));
    animation: cal-float 4.5s ease-in-out infinite;
  }
  .cal-hero-figure img {
    display: block;
    width: clamp(76px, 9vw, 96px);
    height: auto;
  }
  @keyframes cal-float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-6px); }
  }
  @media (prefers-reduced-motion: reduce) {
    .cal-hero-figure { animation: none; }
  }
  .cal-hero-body { position: relative; min-width: 0; padding-bottom: 6px; }
  .cal-hero-eyebrow {
    margin: 0 0 6px;
    font-size: .62rem; font-weight: 800;
    letter-spacing: .14em; text-transform: uppercase;
    color: var(--yellow);
  }
  .cal-hero-title {
    margin: 0 0 8px;
    font-family: var(--font-display, 'Archivo Black', sans-serif);
    font-size: clamp(1.05rem, 3.4vw, 1.45rem);
    line-height: 1.15;
    letter-spacing: -.02em;
    text-transform: uppercase;
  }
  .cal-hero-title em { font-style: normal; color: var(--yellow); }
  .cal-hero-sub {
    margin: 0;
    font-size: .8rem; line-height: 1.6;
    color: rgba(255,255,255,.72);
  }

  .cal-head {
    display: flex; align-items: center; justify-content: space-between;
    gap: 12px; flex-wrap: wrap; margin-bottom: 16px;
  }
  .cal-nav { display: flex; align-items: center; gap: 8px; }
  .cal-nav a {
    display: grid; place-items: center;
    width: 38px; height: 38px; border-radius: 11px;
    border: 1px solid var(--line-strong); background: #fff;
    color: var(--ink); text-decoration: none; font-size: 15px;
    transition: background .18s ease, transform .18s ease;
  }
  .cal-nav a:hover { background: var(--paper); transform: translateY(-1px); }
  .cal-month {
    font-family: var(--font-display, 'Archivo Black', sans-serif);
    font-size: 1.05rem; letter-spacing: -.02em; text-transform: uppercase;
    min-width: 150px; text-align: center;
  }

  .cal-legend {
    display: flex; gap: 14px; flex-wrap: wrap;
    font-size: .74rem; color: var(--mut); margin-bottom: 14px;
  }
  .cal-legend span { display: inline-flex; align-items: center; gap: 6px; }
  .cal-dot { width: 11px; height: 11px; border-radius: 4px; display: inline-block; }
  .cal-dot--ok { background: var(--green); }
  .cal-dot--no { background: var(--red); }
  .cal-dot--out { background: #d6d6db; }

  .cal-grid {
    display: grid; grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 6px;
  }
  .cal-dow {
    text-align: center; font-size: .68rem; font-weight: 800;
    letter-spacing: .08em; text-transform: uppercase; color: var(--mut);
    padding: 6px 0;
  }
  .cal-day {
    position: relative;
    aspect-ratio: 1;
    display: flex; flex-direction: column;
    align-items: center; justify-content: flex-start;
    gap: 0;
    padding: 6px 3px 3px;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: #fff;
    font-size: .86rem; font-weight: 700;
    color: var(--ink);
    min-height: 46px;
    overflow: hidden;
  }
  .cal-day-num { line-height: 1.1; }
  .cal-day-char {
    position: absolute;
    left: 50%; bottom: 1px;
    transform: translateX(-50%);
    width: 54%;
    max-width: 30px;
    display: flex; justify-content: center;
    pointer-events: none;
  }
  .cal-day-char .cal-mini {
    display: block; width: 100%; line-height: 0;
  }
  .cal-day-char .cal-mini-img {
    width: 100%; height: auto; display: block;
  }
  .cal-day--allowed .cal-day-char { opacity: 1; }
  .cal-day--blocked .cal-day-char { opacity: .35; filter: grayscale(.6); }
  .cal-day--outside .cal-day-char { opacity: .18; filter: grayscale(1); }
  .cal-day--other { background: transparent; border-color: transparent; color: #c9c9cf; }
  .cal-day--allowed {
    background: var(--green-soft); border-color: rgba(28,107,58,.28); color: var(--green);
  }
  .cal-day--blocked {
    background: var(--red-soft); border-color: rgba(138,28,28,.2); color: var(--red);
  }
  .cal-day--outside {
    background: #f2f2f5; border-color: var(--line); color: #a5a5ad;
  }
  .cal-day--today {
    box-shadow: 0 0 0 2px var(--yellow) inset;
  }
  .cal-day--today::after {
    content: 'Hari ini';
    position: absolute; top: 2px; right: 3px;
    font-size: .44rem; font-weight: 800; letter-spacing: .02em;
    text-transform: uppercase; color: var(--amber);
  }
  .cal-day--past { opacity: .55; }

  .cal-summary {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
    gap: 10px; margin-bottom: 16px;
  }
  .cal-stat {
    padding: 12px 14px; border-radius: 12px;
    border: 1px solid var(--line); background: #fff;
  }
  .cal-stat small {
    display: block; font-size: .62rem; font-weight: 800;
    letter-spacing: .08em; text-transform: uppercase; color: var(--mut);
    margin-bottom: 4px;
  }
  .cal-stat strong { font-size: 1.05rem; }

  .cal-hours { display: flex; flex-direction: column; gap: 6px; }
  .cal-hours-row {
    display: flex; justify-content: space-between; gap: 12px;
    font-size: .82rem; padding: 7px 0;
    border-bottom: 1px solid var(--line);
  }
  .cal-hours-row:last-child { border-bottom: 0; }
  .cal-hours-row span { color: var(--mut); }
  .cal-hours-row strong { font-variant-numeric: tabular-nums; }

  @media (max-width: 560px) {
    .cal-hero { flex-direction: column; align-items: center; text-align: center; padding: 18px; min-height: 0; }
    .cal-hero-figure { align-self: center; margin-bottom: 0; }
    .cal-hero-figure img { width: 92px; height: auto; }
    .cal-day { min-height: 40px; font-size: .78rem; border-radius: 10px; padding: 4px 2px 2px; }
    .cal-day--today::after { display: none; }
    .cal-day-char { width: 58%; max-width: 26px; }
    .cal-grid { gap: 4px; }
  }
</style>
@endpush

@section('content')

<div class="mb-page-head">
  <div>
    <h2>Jadwal <em>Latihan</em></h2>
    <p>Hari yang boleh kamu pakai latihan selama masa membership berjalan.</p>
  </div>
  <div class="mb-page-actions">
    <a class="mb-btn mb-btn-yellow" href="{{ route('member.attendance') }}">Check-in</a>
  </div>
</div>

@php $s = $calendar['summary']; @endphp

{{-- HERO: karakter + ringkasan --}}
<div class="cal-hero cal-hero--{{ $s['parity'] === 'even' ? 'akhwat' : 'ikhwan' }}">
  <div class="cal-hero-figure">
    @include('member.partials.character', [
        'gender' => $s['parity'] === 'even' ? 'akhwat' : 'ikhwan',
        'variant' => 'hero',
    ])
  </div>

  <div class="cal-hero-body">
    <p class="cal-hero-eyebrow">
      {{ $s['parity'] === 'even' ? 'Perempuan' : 'Laki-laki' }} &middot; Jadwal {{ $s['parity'] === 'even' ? 'genap' : 'ganjil' }}
    </p>
    <h3 class="cal-hero-title">
      @if ($s['parity'] === 'even')
        Kamu datang di <em>tanggal genap</em>
      @elseif ($s['parity'] === 'odd')
        Kamu datang di <em>tanggal ganjil</em>
      @else
        Jadwal belum ditentukan
      @endif
    </h3>
    <p class="cal-hero-sub">
      @if ($s['membership'])
        Masa aktif {{ $s['membership']->starts_at->translatedFormat('d M') }} –
        {{ $s['membership']->ends_at->translatedFormat('d M Y') }}
        &middot; {{ $s['allowed'] }} hari bisa latihan bulan ini.
      @else
        Belum ada membership aktif. Kalender akan terisi setelah membership aktif.
      @endif
    </p>
  </div>
</div>

{{-- RINGKASAN --}}
<div class="cal-summary">
  <div class="cal-stat">
    <small>Kategori</small>
    <strong>{{ $s['gender_label'] }}</strong>
  </div>
  <div class="cal-stat">
    <small>Jadwal</small>
    <strong>{{ $s['parity_label'] ?? '—' }}</strong>
  </div>
  <div class="cal-stat">
    <small>Hari bisa latihan</small>
    <strong style="color:var(--green)">{{ $s['allowed'] }} hari</strong>
  </div>
  <div class="cal-stat">
    <small>Hari terlarang</small>
    <strong style="color:var(--red)">{{ $s['blocked'] }} hari</strong>
  </div>
</div>

@if (! $s['membership'])
  <div class="mb-card" style="margin-bottom:16px;text-align:center;padding:28px 20px">
    <div style="display:flex;justify-content:center;margin-bottom:12px">
      @include('member.partials.character', ['gender' => $s['parity'] === 'even' ? 'akhwat' : 'ikhwan', 'size' => 96])
    </div>
    <h3 style="margin:0 0 8px;font-size:1rem">Belum ada membership aktif</h3>
    <p style="margin:0 0 16px;font-size:.84rem;line-height:1.6;color:var(--mut)">
      Kalender jadwal akan terisi otomatis setelah membership kamu aktif.
    </p>
    <a class="mb-btn mb-btn-yellow" href="{{ route('checkout.index') }}">Beli paket</a>
  </div>
@else
  <div class="alert alert-info" style="margin-bottom:16px">
    Masa aktif <strong>{{ $s['membership']->starts_at->translatedFormat('d F Y') }}</strong>
    sampai <strong>{{ $s['membership']->ends_at->translatedFormat('d F Y') }}</strong>
    ({{ $s['membership']->plan?->name ?? '—' }}).
    @if ($s['parity'] === 'odd')
      Kamu <strong>laki-laki</strong>, jadi boleh datang pada <strong>tanggal ganjil</strong>.
    @elseif ($s['parity'] === 'even')
      Kamu <strong>perempuan</strong>, jadi boleh datang pada <strong>tanggal genap</strong>.
    @endif
  </div>
@endif

<div class="mb-card" style="margin-bottom:16px">
  <div class="cal-head">
    <div class="cal-nav">
      <a href="{{ route('member.schedule', ['bulan' => $calendar['prev']]) }}" aria-label="Bulan sebelumnya">&larr;</a>
      <span class="cal-month">{{ $calendar['label'] }}</span>
      <a href="{{ route('member.schedule', ['bulan' => $calendar['next']]) }}" aria-label="Bulan berikutnya">&rarr;</a>
    </div>
    <a class="mb-btn mb-btn-ghost mb-btn-sm" href="{{ route('member.schedule') }}">Bulan ini</a>
  </div>

  <div class="cal-legend">
    <span><i class="cal-dot cal-dot--ok"></i> Bisa latihan</span>
    <span><i class="cal-dot cal-dot--no"></i> Bukan jadwal kamu</span>
    <span><i class="cal-dot cal-dot--out"></i> Di luar masa aktif</span>
  </div>

  <div class="cal-grid">
    @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dow)
      <div class="cal-dow">{{ $dow }}</div>
    @endforeach

    @foreach ($calendar['weeks'] as $week)
      @foreach ($week as $day)
        @php
          $cls = 'cal-day';
          $cls .= match ($day['state']) {
              'allowed' => ' cal-day--allowed',
              'blocked' => ' cal-day--blocked',
              'outside' => ' cal-day--outside',
              default => ' cal-day--other',
          };
          if ($day['is_today']) $cls .= ' cal-day--today';
          if ($day['is_past'] && $day['in_month']) $cls .= ' cal-day--past';

          // Karakter mini: laki-laki untuk tanggal ganjil, perempuan untuk genap.
          $dayGender = ((int) $day['day']) % 2 === 1 ? 'ikhwan' : 'akhwat';
        @endphp
        <div class="{{ $cls }}" title="{{ $day['reason'] ?? ($day['state'] === 'allowed' ? 'Bisa latihan' : '') }}">
          @if ($day['in_month'])
            <span class="cal-day-num">{{ $day['day'] }}</span>
            <span class="cal-day-char">
              @include('member.partials.character-mini', ['gender' => $dayGender])
            </span>
          @else
            <span class="cal-day-num">{{ $day['day'] }}</span>
          @endif
        </div>
      @endforeach
    @endforeach
  </div>
</div>

<div class="mb-card">
  <div class="mb-card-head">
    <h3>Jam operasional</h3>
    <small>Waktu Indonesia Barat</small>
  </div>

  <div class="cal-hours">
    @foreach ($hoursByDay as $h)
      <div class="cal-hours-row">
        <span>{{ $h['label'] }}</span>
        <strong>
          @if ($h['open'] && $h['close'])
            {{ $h['open'] }} – {{ $h['close'] }}
          @else
            Tutup
          @endif
        </strong>
      </div>
    @endforeach
  </div>

  <p style="margin:14px 0 0;font-size:.78rem;line-height:1.6;color:var(--mut)">
    Jadwal ganjil/genap berlaku untuk semua member. Kalau tanggalnya tidak sesuai,
    kamu tidak bisa check-in walaupun membership masih aktif.
  </p>
</div>

@endsection
