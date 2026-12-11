@extends('layouts.member')

@section('title', 'Kartu & Tiket — AQWA Member')
@section('crumb', 'Aktivitas')
@section('heading', 'Kartu & Tiket')

@section('content')

@php
  $aktif = $membership !== null;
  $expired = ! $aktif && $latestMembership !== null;
@endphp

<div class="mb-page-head">
  <div>
    <h2>Kartu <em>Member</em></h2>
    <p>Kartu member untuk check-in gym, dan tiket kunjungan untuk paket Per Visit.</p>
  </div>
</div>

<div class="mb-grid mb-grid-main">
  <div>
    {{-- KARTU MEMBER --}}
    <div class="mb-card">
      <div class="mb-card-head">
        <h3>Kartu Member</h3>
        @if ($aktif)
          <span class="mb-badge mb-badge-ok">Aktif</span>
        @elseif ($expired)
          <span class="mb-badge mb-badge-danger">Kadaluwarsa</span>
        @else
          <span class="mb-badge mb-badge-muted">Belum ada</span>
        @endif
      </div>

      @if ($latestMembership)
        <div class="mb-card-wrap">
          @include('components.member-card', [
            'membership' => $latestMembership,
            'expired' => ! $aktif,
          ])

          <div class="mcard-tools">
            <a class="mb-btn mb-btn-yellow mb-btn-sm" href="{{ route('member.card.download') }}">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="M7 11l5 5 5-5"/><path d="M4 21h16"/></svg>
              Unduh PNG
            </a>
            <a class="mb-btn mb-btn-ghost mb-btn-sm" href="{{ route('member.card.print') }}" target="_blank" rel="noopener">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M6 17h12v4H6z"/></svg>
              Cetak PDF
            </a>
            <a class="mb-btn mb-btn-ghost mb-btn-sm" href="{{ route('member.card.downloadBack') }}">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="M7 11l5 5 5-5"/><path d="M4 21h16"/></svg>
              Sisi belakang
            </a>
          </div>

          @unless ($aktif)
            <div class="mb-alert mb-alert-warn" style="margin:0">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><path d="M12 16h.01"/></svg>
              <div>
                <strong>Kartu ini sudah tidak berlaku.</strong>
                Masa aktif berakhir {{ $latestMembership->ends_at->translatedFormat('d F Y') }}.
                QR pada kartu tidak bisa dipakai untuk check-in.
                <div style="margin-top:8px">
                  <a class="mb-btn mb-btn-yellow mb-btn-sm" href="{{ route('checkout.index') }}">Perpanjang sekarang</a>
                </div>
              </div>
            </div>
          @endunless
        </div>
      @else
        <div class="mb-empty">
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 10h19"/></svg>
          <h4>Belum ada kartu member</h4>
          <p>Kartu dibuat otomatis setelah membership aktif.</p>
          <a class="mb-btn mb-btn-yellow mb-btn-sm" style="margin-top:12px" href="{{ route('checkout.index') }}">Pilih paket</a>
        </div>
      @endif
    </div>

    {{-- TIKET VISIT --}}
    <div class="mb-card">
      <div class="mb-card-head">
        <h3>Tiket Kunjungan</h3>
        <small>{{ $visitPasses->count() }} tiket</small>
      </div>

      @if ($visitPasses->count())
        <div style="display:flex;flex-direction:column;gap:14px">
          @foreach ($visitPasses as $pass)
            @php
              $isToday = $pass->visit_date?->isToday();
              $isPast = $pass->visit_date?->isPast() && ! $isToday;
            @endphp

            <div class="vpass {{ $isPast ? 'is-expired' : '' }}">
              <div class="vpass-top">
                <p class="mb-label">Tiket kunjungan</p>
                <h3>{{ $pass->plan->name ?? 'Per Visit' }}</h3>
                <p class="vpass-date">
                  {{ $pass->visit_date?->translatedFormat('l, d F Y') ?? 'Tanggal belum dipilih' }}
                  @if ($isToday)
                    &middot; <strong style="color:var(--yellow)">Hari ini</strong>
                  @elseif ($isPast)
                    &middot; <strong style="color:#ffb4b4">Sudah lewat</strong>
                  @endif
                </p>
              </div>

              <div class="vpass-body">
                <div class="vpass-qr">
                  {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(220)->margin(0)->errorCorrection('H')->generate((string) $pass->checkin_code) !!}
                </div>
                <div class="vpass-info">
                  <p class="vpass-code">{{ $pass->checkin_code }}</p>
                  <p class="vpass-meta">
                    Tunjukkan QR ini ke resepsionis saat datang.<br>
                    Referensi: {{ $pass->reference }}
                  </p>
                </div>
              </div>

              <div class="vpass-foot">
                <a class="mb-btn mb-btn-sm" style="background:rgba(255,255,255,.16);color:#fff;border-color:rgba(255,255,255,.24)"
                   href="{{ route('member.card.downloadVisit', $pass->reference) }}">
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="M7 11l5 5 5-5"/><path d="M4 21h16"/></svg>
                  Unduh PNG
                </a>
                <a class="mb-btn mb-btn-sm" style="background:rgba(255,255,255,.16);color:#fff;border-color:rgba(255,255,255,.24)"
                   href="{{ route('member.card.printVisit', $pass->reference) }}" target="_blank" rel="noopener">
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M6 17h12v4H6z"/></svg>
                  Cetak PDF
                </a>
                <a class="mb-btn mb-btn-sm" style="background:rgba(255,255,255,.16);color:#fff;border-color:rgba(255,255,255,.24)"
                   href="{{ route('member.orders.show', $pass->reference) }}">
                  Detail
                </a>
              </div>
            </div>
          @endforeach
        </div>
      @else
        <div class="mb-empty">
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9V6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v3a3 3 0 0 0 0 6v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-3a3 3 0 0 0 0-6z"/></svg>
          <h4>Belum ada tiket visit</h4>
          <p>Beli paket Per Visit untuk mendapat tiket kunjungan.</p>
          <a class="mb-btn mb-btn-yellow mb-btn-sm" style="margin-top:12px" href="{{ route('checkout.index', ['plan' => 'daily_visit']) }}">Beli Per Visit</a>
        </div>
      @endif
    </div>
  </div>

  <div>
    <div class="mb-card">
      <div class="mb-card-head"><h3>Info kartu</h3></div>
      <div class="mb-rows">
        <div class="mb-row"><span>Nama</span><strong>{{ $user->name }}</strong></div>
        <div class="mb-row"><span>Kategori</span><strong>{{ $user->gender === 'ikhwan' ? 'Laki-laki' : ($user->gender === 'akhwat' ? 'Perempuan' : '—') }}</strong></div>
        @if ($latestMembership)
          <div class="mb-row"><span>Kode</span><strong>{{ $latestMembership->member_code }}</strong></div>
          <div class="mb-row"><span>Berlaku sampai</span><strong>{{ $latestMembership->ends_at->translatedFormat('d M Y') }}</strong></div>
        @endif
      </div>
    </div>

    <div class="mb-card">
      <div class="mb-card-head"><h3>Catatan</h3></div>
      <ul style="display:flex;flex-direction:column;gap:8px;font-size:12.5px;line-height:1.6;color:var(--body)">
        <li>&bull; Kartu member dipakai untuk check-in harian.</li>
        <li>&bull; Tiket visit hanya berlaku pada tanggal kunjungan.</li>
        <li>&bull; Kartu kadaluwarsa tidak bisa dipakai, tapi tetap bisa diunduh sebagai arsip.</li>
        <li>&bull; Kehilangan kartu? Cukup buka halaman ini di HP.</li>
      </ul>
    </div>
  </div>
</div>

@endsection
