@extends('layouts.app')

@section('title', 'Simulator Pembayaran — AQWA')

@push('head')
<style>
  .sim-wrap { padding: clamp(20px, 3vw, 40px) 0 clamp(40px, 6vw, 64px); max-width: 860px; margin: 0 auto; }
  .sim-badge {
    display: inline-flex; align-items: center; gap: 7px;
    margin-bottom: 14px; padding: 6px 14px; border-radius: 999px;
    font-size: .72rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase;
    background: #fff4e0; color: #8a5a00;
    box-shadow: inset 0 0 0 1px rgba(138,90,0,.2);
  }
  .sim-card {
    background: #fff; border-radius: var(--r);
    box-shadow: 0 0 0 1px rgba(10,10,10,.05), 0 2px 24px rgba(10,10,10,.05);
    padding: clamp(20px, 2.6vw, 30px);
  }
  .sim-card + .sim-card { margin-top: var(--tight); }
  .sim-label { font-size: .74rem; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: var(--mut); margin-bottom: 14px; }

  .sim-form { display: flex; flex-direction: column; gap: 14px; }
  .sim-field { display: flex; flex-direction: column; gap: 7px; }
  .sim-field > span { font-size: .82rem; font-weight: 700; color: var(--body); }
  .sim-field input, .sim-field select {
    width: 100%; padding: 12px 14px;
    font: inherit; font-size: .95rem; color: var(--ink);
    background: var(--paper); border: 1px solid rgba(10,10,10,.1); border-radius: 12px;
  }
  .sim-field input:focus, .sim-field select:focus {
    outline: none; background: #fff; border-color: var(--navy);
    box-shadow: 0 0 0 3px rgba(17,16,48,.1);
  }
  .sim-hint { font-size: .78rem; line-height: 1.5; color: var(--mut); }

  .sim-status-row { display: flex; gap: 8px; flex-wrap: wrap; }
  .sim-status { position: relative; }
  .sim-status input { position: absolute; opacity: 0; pointer-events: none; }
  .sim-status span {
    display: inline-flex; align-items: center; gap: 7px;
    padding: 9px 15px; border-radius: 11px;
    font-size: .84rem; font-weight: 600; color: var(--body);
    background: var(--paper); box-shadow: inset 0 0 0 1px rgba(10,10,10,.1);
    cursor: pointer; transition: all .22s var(--ease);
  }
  .sim-status span::before {
    content: ""; width: 13px; height: 13px; border-radius: 50%;
    box-shadow: inset 0 0 0 1.5px rgba(10,10,10,.25);
  }
  .sim-status input:checked + span { background: var(--navy); color: #fff; box-shadow: inset 0 0 0 1px var(--navy); }
  .sim-status input:checked + span::before { background: var(--yellow); box-shadow: inset 0 0 0 1px var(--navy); }

  .sim-order {
    display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 10px 24px;
    padding: 16px 18px; border-radius: 14px; background: var(--paper);
    font-size: .88rem; margin: 0;
  }
  @media (max-width: 560px) { .sim-order { grid-template-columns: 1fr; } }
  .sim-order div { display: flex; justify-content: space-between; gap: 12px; }
  .sim-order dt { color: var(--mut); }
  .sim-order dd { margin: 0; font-weight: 700; text-align: right; }

  .sim-list { display: flex; flex-direction: column; gap: 8px; }
  .sim-item {
    display: flex; align-items: center; justify-content: space-between; gap: 12px;
    padding: 11px 14px; border-radius: 12px;
    background: var(--paper); font-size: .84rem;
    text-decoration: none; color: inherit;
    transition: background-color .2s ease;
  }
  .sim-item:hover { background: #ececf0; }
  .sim-item-ref { font-weight: 700; letter-spacing: .02em; }
  .sim-item-meta { font-size: .74rem; color: var(--mut); }
  .sim-pill { padding: 3px 9px; border-radius: 999px; font-size: .68rem; font-weight: 700; text-transform: uppercase; }
  .sim-pill--paid { background: #e6f6ec; color: #1c6b3a; }
  .sim-pill--unpaid { background: #fff4e0; color: #8a5a00; }
  .sim-pill--expired, .sim-pill--failed { background: #fdecec; color: #8a1c1c; }
</style>
@endpush

@section('content')
<section class="sim-wrap">
  <span class="sim-badge">Mode Simulator</span>
  <h1 class="section-heading" style="margin-bottom:10px;">Simulasi pembayaran Tripay</h1>
  <p class="section-sub" style="margin-bottom:24px;">
    Tandai pesanan sebagai lunas tanpa membayar sungguhan. Membership aktif dan email terkirim otomatis.
  </p>

  @if (session('status'))
    <div class="alert alert-info">{{ session('status') }}</div>
  @endif
  @if ($errors->any())
    <div class="alert alert-error">{{ $errors->first() }}</div>
  @endif

  <div class="sim-card">
    <p class="sim-label">Cari pesanan</p>

    <form method="POST" action="{{ route('simulator.pay') }}" class="sim-form">
      @csrf

      <label class="sim-field">
        <span>Nomor pesanan atau referensi Tripay</span>
        <input type="text" name="reference" value="{{ old('reference', $reference) }}"
               placeholder="AQW-261203-1JNCSG atau DEV-T7614425627SR0L1" required autofocus>
        <p class="sim-hint">Bisa pakai nomor pesanan AQWA (AQW-...) atau referensi Tripay (DEV-...).</p>
      </label>

      <div class="sim-field">
        <span>Ubah status menjadi</span>
        <div class="sim-status-row">
          <label class="sim-status"><input type="radio" name="status" value="PAID" checked><span>PAID — lunas</span></label>
          <label class="sim-status"><input type="radio" name="status" value="EXPIRED"><span>EXPIRED</span></label>
          <label class="sim-status"><input type="radio" name="status" value="FAILED"><span>FAILED</span></label>
          <label class="sim-status"><input type="radio" name="status" value="REFUND"><span>REFUND</span></label>
        </div>
      </div>

      <button class="btn btn-solid" type="submit">Proses simulasi</button>
    </form>
  </div>

  @if ($order)
    <div class="sim-card">
      <p class="sim-label">Pesanan ditemukan</p>
      <dl class="sim-order">
        <div><dt>Referensi</dt><dd>{{ $order->reference }}</dd></div>
        <div><dt>Status</dt><dd>{{ strtoupper($order->status) }}</dd></div>
        <div><dt>Member</dt><dd>{{ $order->user->name ?? '—' }}</dd></div>
        <div><dt>Email</dt><dd>{{ $order->user->email ?? '—' }}</dd></div>
        <div><dt>Paket</dt><dd>{{ $order->plan->name ?? '—' }}</dd></div>
        <div><dt>Total</dt><dd>Rp{{ number_format($order->total, 0, ',', '.') }}</dd></div>
        <div><dt>Tripay ref</dt><dd>{{ $order->tripay_reference ?: '—' }}</dd></div>
        <div><dt>Metode</dt><dd>{{ $order->payment_method ?: '—' }}</dd></div>
      </dl>
    </div>
  @endif

  @if ($recent->count())
    <div class="sim-card">
      <p class="sim-label">Pesanan terakhir</p>
      <div class="sim-list">
        @foreach ($recent as $item)
          <a class="sim-item" href="{{ route('simulator.index', ['reference' => $item->reference]) }}">
            <span>
              <span class="sim-item-ref">{{ $item->reference }}</span>
              <span class="sim-item-meta"> · {{ $item->user->name ?? '—' }} · {{ $item->plan->name ?? '—' }}</span>
            </span>
            <span class="sim-pill sim-pill--{{ $item->status }}">{{ $item->status }}</span>
          </a>
        @endforeach
      </div>
    </div>
  @endif
</section>
@endsection
