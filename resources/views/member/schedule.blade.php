@extends('layouts.member')

@section('title', 'Jadwal Latihan — AQWA Member')
@section('crumb', 'Aktivitas')
@section('heading', 'Jadwal Latihan')

@push('head')
<style>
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
    align-items: center; justify-content: center;
    gap: 2px;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: #fff;
    font-size: .86rem; font-weight: 700;
    color: var(--ink);
    min-height: 46px;
  }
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
    position: absolute; bottom: 3px;
    font-size: .5rem; font-weight: 800; letter-spacing: .04em;
    text-transform: uppercase; color: var(--amber);
  }
  .cal-day--past { opacity: .55; }
  .cal-day small {
    font-size: .55rem; font-weight: 700; letter-spacing: .02em;
    text-transform: uppercase; opacity: .8;
  }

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
    .cal-day { min-height: 40px; font-size: .78rem; border-radius: 10px; }
    .cal-day small { display: none; }
    .cal-day--today::after { display: none; }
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
  <div class="alert alert-warning" style="margin-bottom:16px">
    <strong>Belum ada membership aktif.</strong>
    Kalender akan menampilkan jadwal setelah membership kamu aktif.
    <a href="{{ route('checkout.index') }}" style="font-weight:700;text-decoration:underline">Beli paket</a>.
  </div>
@else
  <div class="alert alert-info" style="margin-bottom:16px">
    Masa aktif <strong>{{ $s['membership']->starts_at->translatedFormat('d F Y') }}</strong>
    sampai <strong>{{ $s['membership']->ends_at->translatedFormat('d F Y') }}</strong>
    ({{ $s['membership']->plan?->name ?? '—' }}).
    @if ($s['parity'] === 'odd')
      Kamu <strong>ikhwan</strong>, jadi boleh datang pada <strong>tanggal ganjil</strong>.
    @elseif ($s['parity'] === 'even')
      Kamu <strong>akhwat</strong>, jadi boleh datang pada <strong>tanggal genap</strong>.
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
        @endphp
        <div class="{{ $cls }}" title="{{ $day['reason'] ?? ($day['state'] === 'allowed' ? 'Bisa latihan' : '') }}">
          <span>{{ $day['day'] }}</span>
          @if ($day['in_month'] && $day['state'] === 'allowed')
            <small>Bisa</small>
          @elseif ($day['in_month'] && $day['state'] === 'blocked')
            <small>Libur</small>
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
