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

  <div class="dash-grid">
    <article class="dash-card dash-card--member">
      <p class="dash-label">Membership</p>
      @if ($membership)
        <p class="dash-big">{{ $membership->plan->name ?? 'Member' }}</p>
        <p class="dash-meta">Aktif sampai {{ $membership->ends_at->translatedFormat('d F Y') }}</p>
        <p class="dash-chip">{{ $membership->days_left }} hari lagi</p>
        <p class="dash-code">Kode member: <strong>{{ $membership->member_code }}</strong></p>
      @else
        <p class="dash-big">Belum aktif</p>
        <p class="dash-meta">Pilih paket untuk mulai latihan.</p>
        <a class="btn btn-solid btn-sm" href="{{ route('checkout.index') }}">Pilih paket</a>
      @endif
    </article>

    <article class="dash-card">
      <p class="dash-label">Jadwal kamu</p>
      @if ($user->gender === 'ikhwan')
        <p class="dash-big">Ikhwan</p>
        <p class="dash-meta">Tanggal ganjil &middot; {{ config('aqwa.open_time') }}–{{ config('aqwa.close_time') }}</p>
      @elseif ($user->gender === 'akhwat')
        <p class="dash-big">Akhwat</p>
        <p class="dash-meta">Tanggal genap &middot; {{ config('aqwa.open_time') }}–{{ config('aqwa.close_time') }}</p>
      @else
        <p class="dash-big">Belum dipilih</p>
        <p class="dash-meta">Atur jadwal latihanmu.</p>
      @endif
    </article>

    <article class="dash-card">
      <p class="dash-label">Pembayaran terakhir</p>
      @forelse ($orders as $order)
        <div class="dash-row">
          <span>{{ $order->reference }}</span>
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
  </div>
</section>
@endsection
