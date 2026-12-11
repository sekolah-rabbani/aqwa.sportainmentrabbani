@extends('layouts.member')

@section('title', 'Detail Pesanan — AQWA Member')
@section('crumb', 'Pesanan')
@section('heading', $order->reference)

@section('content')

@php
  $isVisit = (bool) $order->plan?->is_visit;
  $isUnpaid = $order->status === 'unpaid';
@endphp

<div class="mb-page-head">
  <div>
    <h2>{{ $order->plan->name ?? 'Pesanan' }}</h2>
    <p>{{ $order->reference }} &middot; dibuat {{ $order->created_at?->translatedFormat('d F Y, H:i') }}</p>
  </div>
  <div class="mb-page-actions">
    <a class="mb-btn mb-btn-ghost" href="{{ route('member.orders') }}">Kembali</a>
    @if ($isUnpaid)
      <a class="mb-btn mb-btn-yellow" href="{{ route('checkout.show', $order->reference) }}">Lanjutkan Pembayaran</a>
    @endif
  </div>
</div>

<div class="mb-grid mb-grid-main">
  <div>
    <div class="mb-card">
      <div class="mb-card-head">
        <h3>Rincian</h3>
        @if ($order->status === 'paid')
          <span class="mb-badge mb-badge-ok">Lunas</span>
        @elseif ($isUnpaid)
          <span class="mb-badge mb-badge-warn">Belum bayar</span>
        @else
          <span class="mb-badge mb-badge-danger">{{ ucfirst($order->status) }}</span>
        @endif
      </div>

      <div class="mb-rows">
        <div class="mb-row"><span>Paket</span><strong>{{ $order->plan->name ?? '—' }}</strong></div>
        <div class="mb-row"><span>Durasi</span><strong>{{ $order->plan->duration_label ?? '—' }}</strong></div>
        @if ($isVisit && $order->visit_date)
          <div class="mb-row"><span>Tanggal kunjungan</span><strong>{{ $order->visit_date->translatedFormat('d F Y') }}</strong></div>
        @endif
        <div class="mb-row"><span>Harga paket</span><strong>Rp{{ number_format($order->base_amount ?? $order->amount, 0, ',', '.') }}</strong></div>
        @if ($order->discount > 0)
          <div class="mb-row"><span>Voucher {{ $order->voucher_code }}</span><strong>− Rp{{ number_format($order->discount, 0, ',', '.') }}</strong></div>
        @endif
        @if ($order->unique_code)
          <div class="mb-row"><span>Kode unik</span><strong>{{ str_pad((string) $order->unique_code, 3, '0', STR_PAD_LEFT) }}</strong></div>
        @endif
        <div class="mb-row"><span>Total</span><strong>Rp{{ number_format($order->total, 0, ',', '.') }}</strong></div>
      </div>
    </div>

    @if ($isVisit && $order->checkin_code)
      <div class="mb-card">
        <div class="mb-card-head"><h3>Tiket Kunjungan</h3></div>
        <div class="vpass {{ $order->visit_date?->isPast() && ! $order->visit_date?->isToday() ? 'is-expired' : '' }}">
          <div class="vpass-top">
            <p class="mb-label">Kode check-in</p>
            <h3>{{ $order->plan->name }}</h3>
            <p class="vpass-date">{{ $order->visit_date?->translatedFormat('l, d F Y') }}</p>
          </div>
          <div class="vpass-body">
            <div class="vpass-qr">
              {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(220)->margin(0)->errorCorrection('H')->generate((string) $order->checkin_code) !!}
            </div>
            <div class="vpass-info">
              <p class="vpass-code">{{ $order->checkin_code }}</p>
              <p class="vpass-meta">Tunjukkan QR ini ke resepsionis saat datang.</p>
            </div>
          </div>
          <div class="vpass-foot">
            <a class="mb-btn mb-btn-sm" style="background:rgba(255,255,255,.16);color:#fff;border-color:rgba(255,255,255,.24)"
               href="{{ route('member.card.downloadVisit', $order->reference) }}">Unduh PNG</a>
          </div>
        </div>
      </div>
    @endif
  </div>

  <div>
    <div class="mb-card">
      <div class="mb-card-head"><h3>Status</h3></div>
      <div class="mb-rows">
        <div class="mb-row"><span>Dibuat</span><strong>{{ $order->created_at?->translatedFormat('d M Y, H:i') }}</strong></div>
        @if ($order->expires_at)
          <div class="mb-row"><span>Batas bayar</span><strong>{{ $order->expires_at->translatedFormat('d M Y, H:i') }}</strong></div>
        @endif
        @if ($order->claimed_paid_at)
          <div class="mb-row"><span>Dikonfirmasi</span><strong>{{ $order->claimed_paid_at->translatedFormat('d M Y, H:i') }}</strong></div>
        @endif
        @if ($order->paid_at)
          <div class="mb-row"><span>Lunas</span><strong>{{ $order->paid_at->translatedFormat('d M Y, H:i') }}</strong></div>
        @endif
        <div class="mb-row"><span>Metode</span><strong>{{ ucfirst($order->payment_type) }}</strong></div>
      </div>
    </div>

    @if ($order->payments->count())
      <div class="mb-card">
        <div class="mb-card-head"><h3>Pembayaran</h3></div>
        <div class="mb-timeline">
          @foreach ($order->payments as $pay)
            <div class="mb-timeline-item {{ $pay->status === 'paid' ? 'is-ok' : '' }}">
              <strong>{{ ucfirst($pay->status) }} &middot; Rp{{ number_format($pay->amount_received ?: $pay->amount, 0, ',', '.') }}</strong>
              <small>{{ $pay->provider }} &middot; {{ $pay->paid_at?->translatedFormat('d M Y, H:i') ?? $pay->created_at?->translatedFormat('d M Y, H:i') }}</small>
            </div>
          @endforeach
        </div>
      </div>
    @endif
  </div>
</div>

@endsection
