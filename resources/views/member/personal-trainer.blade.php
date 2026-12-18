@extends('layouts.member')

@section('title', 'Personal Trainer — AQWA Member')
@section('crumb', 'Aktivitas')
@section('heading', 'Personal Trainer')

@push('head')
<style>
  .pt-hero {
    position: relative;
    display: flex; align-items: center; gap: 16px;
    padding: 18px 20px;
    border-radius: var(--r);
    overflow: hidden;
    margin-bottom: 16px;
    color: #fff;
    background: linear-gradient(150deg, var(--navy) 0%, var(--navy-2) 58%, #221f52 100%);
    box-shadow: var(--shadow-sm);
  }
  .pt-hero::before {
    content: '';
    position: absolute; inset: 0;
    background:
      radial-gradient(120% 130% at 100% 0%, rgba(253,207,10,.18), transparent 58%),
      radial-gradient(90% 110% at 0% 100%, rgba(91,104,232,.3), transparent 62%);
    pointer-events: none;
  }
  .pt-hero-avatar {
    position: relative;
    flex: 0 0 auto;
    width: 64px; height: 64px;
    border-radius: 16px;
    overflow: hidden;
    background: rgba(255,255,255,.12);
    box-shadow: inset 0 0 0 1px rgba(255,255,255,.2);
    display: grid; place-items: center;
    font-size: 20px; font-weight: 800; color: #fff;
  }
  .pt-hero-avatar img { width: 100%; height: 100%; object-fit: cover; object-position: top center; }
  .pt-hero-body { position: relative; min-width: 0; flex: 1; }
  .pt-hero-eyebrow {
    margin: 0 0 5px;
    font-size: .6rem; font-weight: 800;
    letter-spacing: .14em; text-transform: uppercase;
    color: var(--yellow);
  }
  .pt-hero-title {
    margin: 0 0 6px;
    font-family: var(--font-display, 'Archivo Black', sans-serif);
    font-size: clamp(1rem, 3.2vw, 1.3rem);
    line-height: 1.15; letter-spacing: -.02em; text-transform: uppercase;
  }
  .pt-hero-sub { margin: 0; font-size: .78rem; line-height: 1.55; color: rgba(255,255,255,.72); }

  .pt-stats {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 10px; margin-bottom: 16px;
  }
  .pt-stat {
    padding: 12px 14px; border-radius: 12px;
    border: 1px solid var(--line); background: #fff;
  }
  .pt-stat small {
    display: block; font-size: .6rem; font-weight: 800;
    letter-spacing: .08em; text-transform: uppercase; color: var(--mut);
    margin-bottom: 4px;
  }
  .pt-stat strong { font-size: 1.05rem; }

  .pt-progress {
    height: 8px; border-radius: 999px; background: rgba(10,10,20,.08);
    overflow: hidden; margin-top: 8px;
  }
  .pt-progress span {
    display: block; height: 100%; border-radius: 999px;
    background: linear-gradient(90deg, var(--yellow), #ffb703);
  }

  .pt-contact {
    display: flex; align-items: center; gap: 12px;
    padding: 12px 14px; border-radius: 12px;
    background: rgba(253,207,10,.1);
    border: 1px solid rgba(253,207,10,.3);
    margin-top: 12px;
  }
  .pt-contact-icon {
    flex: 0 0 auto; width: 36px; height: 36px; border-radius: 10px;
    display: grid; place-items: center;
    background: rgba(253,207,10,.25); color: #8a5a00;
  }
  .pt-contact-body { min-width: 0; flex: 1; }
  .pt-contact-body strong { display: block; font-size: .86rem; }
  .pt-contact-body span { font-size: .76rem; color: var(--mut); }
  .pt-contact a {
    flex: 0 0 auto;
    padding: 8px 14px; border-radius: 9px;
    font-size: .78rem; font-weight: 700; text-decoration: none;
    color: var(--navy); background: var(--yellow);
  }

  .pt-sessions { display: flex; flex-direction: column; gap: 9px; }
  .pt-session {
    display: flex; align-items: center; gap: 12px;
    padding: 11px 13px; border-radius: 12px;
    border: 1px solid var(--line); background: #fff;
  }
  .pt-session-date {
    flex: 0 0 auto; width: 46px; text-align: center;
    padding: 6px 0; border-radius: 10px;
    background: rgba(10,10,20,.05);
  }
  .pt-session-date strong { display: block; font-size: 1rem; line-height: 1; }
  .pt-session-date small {
    display: block; font-size: .56rem; font-weight: 800;
    letter-spacing: .06em; text-transform: uppercase; color: var(--mut);
    margin-top: 2px;
  }
  .pt-session-body { flex: 1; min-width: 0; }
  .pt-session-body strong { display: block; font-size: .86rem; }
  .pt-session-body span { font-size: .74rem; color: var(--mut); }
  .pt-session-badge {
    flex: 0 0 auto;
    padding: 4px 9px; border-radius: 999px;
    font-size: .62rem; font-weight: 800;
    letter-spacing: .04em; text-transform: uppercase;
  }
  .pt-session-badge--scheduled { background: rgba(245,165,36,.16); color: #a86a00; }
  .pt-session-badge--ongoing { background: rgba(28,107,58,.14); color: var(--green); }
  .pt-session-badge--done { background: rgba(10,10,20,.07); color: var(--mut); }
  .pt-session-badge--missed { background: rgba(138,28,28,.12); color: var(--red); }
  .pt-session-badge--cancelled { background: rgba(138,28,28,.12); color: var(--red); }

  .pt-empty {
    text-align: center; padding: 30px 20px;
  }
  .pt-empty h3 { margin: 0 0 8px; font-size: 1rem; }
  .pt-empty p { margin: 0 0 16px; font-size: .84rem; line-height: 1.6; color: var(--mut); }

  .pt-plans { display: flex; flex-direction: column; gap: 10px; }
  .pt-plan {
    display: flex; align-items: center; gap: 12px;
    padding: 13px 15px; border-radius: 12px;
    border: 1px solid var(--line); background: #fff;
  }
  .pt-plan-body { flex: 1; min-width: 0; }
  .pt-plan-body strong { display: block; font-size: .9rem; }
  .pt-plan-body span { font-size: .74rem; color: var(--mut); }
  .pt-plan-price { text-align: right; flex: 0 0 auto; }
  .pt-plan-price strong { display: block; font-size: .95rem; }
  .pt-plan-price small { font-size: .68rem; color: var(--mut); }

  @media (max-width: 560px) {
    .pt-hero { padding: 14px; gap: 12px; }
    .pt-hero-avatar { width: 54px; height: 54px; border-radius: 13px; font-size: 17px; }
    .pt-hero-title { font-size: .95rem; }
    .pt-contact { flex-wrap: wrap; }
    .pt-contact a { width: 100%; text-align: center; }
  }
</style>
@endpush

@section('content')

<div class="mb-page-head">
  <div>
    <h2>Personal <em>Trainer</em></h2>
    <p>Pendampingan latihan khusus sesuai targetmu.</p>
  </div>
</div>

@if ($active)
  @php
    $trainer = $active->trainer;
    $pct = $active->total_sessions > 0
        ? (int) round($active->used_sessions / $active->total_sessions * 100)
        : 0;
  @endphp

  {{-- HERO: PT yang di-assign --}}
  <div class="pt-hero">
    <div class="pt-hero-avatar">
      @if ($trainer && $trainer->photo_src)
        <img src="{{ $trainer->photo_src }}" alt="{{ $trainer->name }}">
      @elseif ($trainer)
        {{ $trainer->initials }}
      @else
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="8" r="3.5"/><path d="M5 21v-1a7 7 0 0 1 14 0v1"/>
        </svg>
      @endif
    </div>

    <div class="pt-hero-body">
      <p class="pt-hero-eyebrow">
        @if ($trainer)
          Personal Trainer kamu
        @else
          Menunggu penugasan
        @endif
      </p>
      <h3 class="pt-hero-title">
        @if ($trainer)
          {{ $trainer->name }}
        @else
          PT belum di-assign
        @endif
      </h3>
      <p class="pt-hero-sub">
        @if ($trainer)
          {{ $trainer->gender_label }}
          @if ($trainer->specialization)
            &middot; {{ $trainer->specialization }}
          @endif
          &middot; {{ $active->package_name }}
        @else
          Admin sedang menyiapkan Personal Trainer untukmu. Kami akan kabari lewat email.
        @endif
      </p>
    </div>
  </div>

  {{-- RINGKASAN --}}
  <div class="pt-stats">
    <div class="pt-stat">
      <small>Sisa sesi</small>
      <strong style="color:var(--green)">{{ $active->remaining_sessions }} sesi</strong>
    </div>
    <div class="pt-stat">
      <small>Terpakai</small>
      <strong>{{ $active->used_sessions }} / {{ $active->total_sessions }}</strong>
    </div>
    <div class="pt-stat">
      <small>Durasi per sesi</small>
      <strong>{{ $active->session_duration_minutes }} menit</strong>
    </div>
    <div class="pt-stat">
      <small>Berlaku sampai</small>
      <strong>{{ $active->expires_at?->translatedFormat('d M Y') }}</strong>
    </div>
  </div>

  <div class="mb-card" style="margin-bottom:16px">
    <div class="mb-card-head">
      <h3>Progres paket</h3>
      <small>{{ $pct }}% terpakai</small>
    </div>
    <div class="pt-progress"><span style="width:{{ $pct }}%"></span></div>
    <p style="margin:10px 0 0;font-size:.76rem;line-height:1.6;color:var(--mut)">
      @if ($active->is_expired)
        Paket ini sudah kadaluwarsa. Sisa sesi tidak bisa dipakai lagi.
      @else
        Sisa {{ $active->days_left }} hari lagi. Sesi yang tidak terpakai sampai masa berlaku habis akan hangus.
      @endif
    </p>
  </div>

  {{-- KONTAK PT --}}
  @if ($trainer && $trainer->whatsapp)
    <div class="mb-card" style="margin-bottom:16px">
      <div class="mb-card-head">
        <h3>Kontak Personal Trainer</h3>
      </div>

      <div class="pt-contact">
        <div class="pt-contact-icon" aria-hidden="true">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>
          </svg>
        </div>
        <div class="pt-contact-body">
          <strong>{{ $trainer->whatsapp }}</strong>
          <span>Koordinasi jadwal sesi langsung dengan PT via WhatsApp</span>
        </div>
        <a href="{{ $trainer->whatsapp_url }}" target="_blank" rel="noopener">Chat PT</a>
      </div>

      <p style="margin:12px 0 0;font-size:.76rem;line-height:1.6;color:var(--mut)">
        Jadwal sesi disepakati bersama PT, lalu dicatat admin di sistem.
        Sesi yang sudah terjadwal akan muncul di bawah ini.
      </p>
    </div>
  @endif

  {{-- JADWAL SESI --}}
  <div class="mb-card" style="margin-bottom:16px">
    <div class="mb-card-head">
      <h3>Jadwal sesi</h3>
      <small>{{ $upcoming->count() }} sesi mendatang</small>
    </div>

    @if ($sessions->count())
      <div class="pt-sessions">
        @foreach ($sessions as $s)
          <div class="pt-session">
            <div class="pt-session-date">
              <strong>{{ $s->session_date?->format('d') }}</strong>
              <small>{{ $s->session_date?->translatedFormat('M') }}</small>
            </div>
            <div class="pt-session-body">
              <strong>Sesi #{{ $s->session_no }} &middot; {{ $s->time_range_label }}</strong>
              <span>
                {{ $s->session_date?->translatedFormat('l, d F Y') }}
                @if ($s->note)
                  &middot; {{ $s->note }}
                @endif
              </span>
            </div>
            <span class="pt-session-badge pt-session-badge--{{ $s->status }}">{{ $s->status_label }}</span>
          </div>
        @endforeach
      </div>
    @else
      <div class="pt-empty">
        <h3>Belum ada sesi terjadwal</h3>
        <p>
          @if ($trainer)
            Hubungi PT kamu lewat WhatsApp untuk menyepakati jadwal sesi pertama.
          @else
            Sesi bisa dijadwalkan setelah admin meng-assign Personal Trainer.
          @endif
        </p>
      </div>
    @endif
  </div>
@else
  {{-- BELUM PUNYA PAKET PT --}}
  <div class="mb-card" style="margin-bottom:16px">
    <div class="pt-empty">
      <h3>Belum punya paket Personal Trainer</h3>
      <p>
        Dapatkan program latihan khusus sesuai targetmu. Pilih paket PT di bawah,
        atau tambahkan saat perpanjangan membership.
      </p>
    </div>
  </div>

  @if ($ptPlans->count())
    <div class="mb-card" style="margin-bottom:16px">
      <div class="mb-card-head">
        <h3>Paket Personal Trainer</h3>
        <small>1 sesi = 60 menit</small>
      </div>

      <div class="pt-plans">
        @foreach ($ptPlans as $p)
          <div class="pt-plan">
            <div class="pt-plan-body">
              <strong>{{ $p->name }}</strong>
              <span>
                {{ $p->session_count }} sesi &middot; maks. {{ $p->validity_months }} bulan
              </span>
            </div>
            <div class="pt-plan-price">
              @if ($p->is_promo_active)
                <small style="text-decoration:line-through">Rp{{ number_format($p->normal_price, 0, ',', '.') }}</small>
              @endif
              <strong>Rp{{ number_format($p->effective_price, 0, ',', '.') }}</strong>
              <small>Rp{{ number_format($p->price_per_session, 0, ',', '.') }}/sesi</small>
            </div>
          </div>
        @endforeach
      </div>

      <div style="margin-top:14px">
        <a class="mb-btn mb-btn-yellow" href="{{ route('member.pt.checkout') }}">Beli paket PT</a>
      </div>

      <p style="margin:12px 0 0;font-size:.76rem;line-height:1.6;color:var(--mut)">
        Paket PT dibeli di pesanan terpisah dari membership. Paket PT tidak bisa
        digabung dengan voucher, referral, atau KPK.
      </p>
    </div>
  @endif
@endif

{{-- RIWAYAT PAKET --}}
@if ($packages->count() > 1)
  <div class="mb-card">
    <div class="mb-card-head">
      <h3>Riwayat paket PT</h3>
    </div>

    <div class="pt-sessions">
      @foreach ($packages as $p)
        <div class="pt-session">
          <div class="pt-session-body">
            <strong>{{ $p->package_name }}</strong>
            <span>
              {{ $p->starts_at?->translatedFormat('d M Y') }} – {{ $p->expires_at?->translatedFormat('d M Y') }}
              &middot; {{ $p->used_sessions }}/{{ $p->total_sessions }} sesi
              @if ($p->trainer)
                &middot; {{ $p->trainer->name }}
              @endif
            </span>
          </div>
          <span class="pt-session-badge pt-session-badge--{{ $p->status === 'active' ? 'ongoing' : ($p->status === 'completed' ? 'done' : 'cancelled') }}">
            {{ $p->status_label }}
          </span>
        </div>
      @endforeach
    </div>
  </div>
@endif

@endsection
