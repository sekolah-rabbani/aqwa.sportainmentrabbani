@extends('layouts.app')

@section('title', 'Dashboard — AQWA Gym & Fitness Center')

@section('content')
<section class="dash-wrap">
  <div class="dash-head">
    <div>
      <p class="kicker">Member area</p>
      <h1 class="section-heading">Halo, {{ $user->name }}</h1>
      <p class="section-sub">{{ $user->email }}</p>
    </div>
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button class="btn btn-ghost btn-sm" type="submit">Keluar</button>
    </form>
  </div>

  @if (session('status'))
    <div class="alert alert-info">{{ session('status') }}</div>
  @endif
  @if (session('error'))
    <div class="alert alert-error">{{ session('error') }}</div>
  @endif

  @unless ($user->email_verified_at)
    <div class="verify-banner">
      <div class="verify-banner-text">
        <strong>Email belum diverifikasi</strong>
        <p>Verifikasi email supaya kamu bisa menerima informasi tagihan dan pengingat pembayaran.</p>
      </div>
      <form method="POST" action="{{ route('verification.resend') }}">
        @csrf
        <button class="btn btn-solid btn-sm" type="submit">Kirim ulang email</button>
      </form>
    </div>
  @endunless

  <div class="dash-grid">
    <article class="dash-card dash-card--member">
      <div class="dash-member-top">
        <p class="dash-label">Membership</p>
        @if ($membership)
          <p class="dash-big">{{ $membership->plan->name ?? 'Member' }}</p>
          <p class="dash-meta">Aktif sampai {{ $membership->ends_at->translatedFormat('d F Y') }}</p>
          <p class="dash-chip">{{ $membership->days_left }} hari lagi</p>
        @else
          <p class="dash-big">Belum aktif</p>
          <p class="dash-meta">Akun sudah dibuat. Pilih paket untuk mulai latihan.</p>
          <a class="btn btn-solid btn-sm" href="{{ route('checkout.index') }}">Pilih paket</a>
        @endif
      </div>

      @if ($membership)
        @php
          $totalDays = $membership->total_days;
          $usedDays = min($totalDays, max(0, (int) $membership->starts_at->diffInDays(now()->startOfDay())));
          $usedPercent = (int) round($usedDays / $totalDays * 100);
        @endphp
        <div class="dash-progress">
          <div class="dash-progress-head">
            <span>Masa aktif terpakai</span>
            <strong>{{ $usedPercent }}%</strong>
          </div>
          <div class="dash-progress-bar"><span style="width: {{ $usedPercent }}%"></span></div>
          <div class="dash-progress-foot">
            <span>{{ $membership->starts_at->translatedFormat('d M Y') }}</span>
            <span>{{ $membership->ends_at->translatedFormat('d M Y') }}</span>
          </div>
        </div>

        <div class="dash-member-list">
          <div class="dash-member-row">
            <span>Status</span>
            <strong>{{ $membership->is_active ? 'Aktif' : 'Tidak aktif' }}</strong>
          </div>
          <div class="dash-member-row">
            <span>Kode member</span>
            <strong>{{ $membership->member_code }}</strong>
          </div>
          <div class="dash-member-row">
            <span>Sisa hari</span>
            <strong>{{ $membership->days_left }} hari</strong>
          </div>
        </div>

        <div class="dash-member-foot">
          <a class="btn btn-solid btn-sm" href="{{ route('checkout.index') }}">Perpanjang membership</a>
        </div>
      @endif
    </article>

    @if ($membership)
      <article class="dash-card dash-card--card">
        <p class="dash-label">Kartu member</p>
        @include('components.member-card', ['membership' => $membership])
        <p class="dash-meta" style="margin-top:12px;">
          Tunjukkan QR ini saat check-in di gym.
        </p>
      </article>
    @endif

    <article class="dash-card">
      <p class="dash-label">Jadwal kamu</p>
      @if ($user->gender === 'ikhwan')
        <p class="dash-big">Laki-laki</p>
        <p class="dash-meta">Tanggal ganjil &middot; {{ config('aqwa.open_time') }}–{{ config('aqwa.close_time') }}</p>
      @elseif ($user->gender === 'akhwat')
        <p class="dash-big">Perempuan</p>
        <p class="dash-meta">Tanggal genap &middot; {{ config('aqwa.open_time') }}–{{ config('aqwa.close_time') }}</p>
      @else
        <p class="dash-big">Belum dipilih</p>
        <p class="dash-meta">Atur jadwal latihanmu.</p>
      @endif
    </article>

    <article class="dash-card">
      <p class="dash-label">Profil fisik</p>
      @if ($user->weight_kg && $user->height_cm)
        <div class="dash-metrics">
          <div><span>Berat</span><strong>{{ rtrim(rtrim((string) $user->weight_kg, '0'), '.') }} kg</strong></div>
          <div><span>Tinggi</span><strong>{{ rtrim(rtrim((string) $user->height_cm, '0'), '.') }} cm</strong></div>
          <div><span>BMI</span><strong>{{ $user->bmi }} <em>{{ $user->bmi_category }}</em></strong></div>
        </div>
      @else
        <p class="dash-meta">Data fisik belum lengkap.</p>
      @endif
      @if ($user->activity_level)
        <p class="dash-meta" style="margin-top:10px;">Tingkat aktivitas: <strong>{{ ucfirst($user->activity_level) }}</strong></p>
      @endif
    </article>

    <article class="dash-card">
      <p class="dash-label">Pembayaran terakhir</p>
      @forelse ($orders as $order)
        <div class="dash-row">
          <span>
            {{ $order->reference }}
            @if ($order->plan?->is_visit)
              <em style="font-style:normal;color:var(--mut);">· visit</em>
            @endif
          </span>
          <span class="dash-status dash-status--{{ $order->status }}">{{ strtoupper($order->status) }}</span>
        </div>
      @empty
        <p class="dash-meta">Belum ada pesanan.</p>
      @endforelse
    </article>

    <article class="dash-card">
      <p class="dash-label">Kehadiran</p>
      @forelse ($attendances as $attendance)
        <div class="dash-row">
          <span>{{ $attendance->date->translatedFormat('d M Y') }}</span>
          <span>{{ $attendance->checked_in_at?->format('H:i') ?? '—' }}</span>
        </div>
      @empty
        <p class="dash-meta">Belum ada catatan kehadiran.</p>
      @endforelse
    </article>

    <article class="dash-card">
      <p class="dash-label">Tujuan latihan</p>
      @if ($user->goals)
        <div class="dash-tags">
          @foreach ($user->goals as $goal)
            <span class="dash-tag">{{ ucwords(str_replace('_', ' ', $goal)) }}</span>
          @endforeach
        </div>
      @else
        <p class="dash-meta">Belum diisi.</p>
      @endif
      @if ($user->preferred_times)
        <p class="dash-meta" style="margin-top:12px;">Waktu favorit:
          <strong>{{ collect($user->preferred_times)->map(fn ($t) => ucfirst($t))->join(', ') }}</strong>
        </p>
      @endif
    </article>
  </div>
</section>
@endsection
