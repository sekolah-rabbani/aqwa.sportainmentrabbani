@extends('layouts.member')

@section('title', 'Beli Paket Personal Trainer — AQWA Member')
@section('crumb', 'Personal Trainer')
@section('heading', 'Beli Paket PT')

@push('head')
<style>
  .ptc-grid {
    display: grid; grid-template-columns: minmax(0, 1fr) 330px;
    gap: 16px; align-items: start;
  }
  @media (max-width: 900px) { .ptc-grid { grid-template-columns: 1fr; } }

  .ptc-card {
    padding: 18px 20px; border-radius: var(--r);
    border: 1px solid var(--line); background: #fff;
    margin-bottom: 14px;
  }
  .ptc-step {
    display: flex; align-items: center; gap: 9px;
    margin: 0 0 16px;
    font-size: .68rem; font-weight: 800;
    letter-spacing: .1em; text-transform: uppercase; color: var(--mut);
  }
  .ptc-step-num {
    display: grid; place-items: center;
    width: 21px; height: 21px; border-radius: 50%;
    background: var(--navy); color: var(--yellow);
    font-size: .62rem; font-weight: 800;
  }

  /* ---------- paket PT ---------- */
  .ptc-plans { display: flex; flex-direction: column; gap: 10px; }
  .ptc-plan { position: relative; display: block; }
  .ptc-plan input { position: absolute; opacity: 0; pointer-events: none; }
  .ptc-plan-body {
    display: flex; align-items: center; gap: 14px;
    padding: 15px 18px; border-radius: 14px;
    background: var(--paper); box-shadow: inset 0 0 0 1px rgba(10,10,10,.09);
    cursor: pointer; transition: all .25s var(--ease);
  }
  .ptc-plan-radio {
    flex: 0 0 auto; width: 18px; height: 18px; border-radius: 50%;
    box-shadow: inset 0 0 0 1.5px rgba(10,10,10,.25);
    transition: all .22s var(--ease);
  }
  .ptc-plan-main { flex: 1; display: flex; flex-direction: column; gap: 3px; min-width: 0; }
  .ptc-plan-name {
    font-size: .95rem; font-weight: 700;
    display: flex; align-items: center; gap: 7px; flex-wrap: wrap;
  }
  .ptc-plan-popular {
    padding: 2px 7px; border-radius: 999px;
    font-size: .56rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase;
    color: var(--navy); background: var(--yellow); white-space: nowrap;
  }
  .ptc-plan-meta { font-size: .78rem; color: var(--mut); }
  .ptc-plan-price {
    display: flex; flex-direction: column; align-items: flex-end; gap: 2px;
    flex: 0 0 auto;
  }
  .ptc-plan-now { font-size: 1.05rem; font-weight: 700; font-variant-numeric: tabular-nums; }
  .ptc-plan-was { display: flex; align-items: center; gap: 6px; font-size: .74rem; color: var(--mut); }
  .ptc-plan-strike { position: relative; font-weight: 600; font-variant-numeric: tabular-nums; color: #a1a1a6; }
  .ptc-plan-strike::after {
    content: ""; position: absolute; left: -2px; right: -2px; top: 52%;
    height: 1.5px; border-radius: 2px; background: #ff3b30; transform: rotate(-7deg);
  }
  .ptc-plan-save {
    padding: 2px 7px; border-radius: 999px;
    font-size: .58rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase;
    color: #fff; background: linear-gradient(135deg, #ff3b30, #ff6b3d); white-space: nowrap;
  }
  .ptc-plan-per { font-size: .68rem; color: var(--mut); font-variant-numeric: tabular-nums; }
  .ptc-plan input:checked + .ptc-plan-body {
    background: #fff; box-shadow: inset 0 0 0 2px var(--navy), 0 8px 22px rgba(17,16,48,.1);
  }
  .ptc-plan input:checked + .ptc-plan-body .ptc-plan-radio {
    box-shadow: inset 0 0 0 5px var(--navy); background: var(--yellow);
  }

  /* ---------- accordion metode pembayaran ---------- */
  .ptc-acc-hidden { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); }
  .ptc-acc { display: flex; flex-direction: column; gap: 10px; }

  .ptc-acc-item {
    position: relative;
    border-radius: 16px;
    background: var(--paper);
    box-shadow: inset 0 0 0 1px rgba(10,10,10,.09);
    overflow: hidden;
    transition: background-color .3s var(--ease), box-shadow .3s var(--ease);
  }
  .ptc-acc-item.is-open {
    background: #fff;
    box-shadow: inset 0 0 0 2px var(--navy), 0 12px 30px rgba(17,16,48,.12);
  }
  .ptc-acc-item.is-open::before {
    content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 4px;
    background: linear-gradient(180deg, var(--yellow), var(--yellow-deep));
  }
  .ptc-acc-item.is-disabled { opacity: .5; }

  .ptc-acc-head {
    display: flex; align-items: center; gap: 13px;
    width: 100%; padding: 14px 16px; text-align: left;
    transition: background-color .25s ease;
  }
  .ptc-acc-head:disabled { cursor: not-allowed; }
  @media (hover: hover) {
    .ptc-acc-item:not(.is-disabled):not(.is-open) .ptc-acc-head:hover { background: rgba(17,16,48,.04); }
  }

  .ptc-acc-logo {
    flex: 0 0 auto;
    display: flex; align-items: center; justify-content: center;
    width: 44px; height: 44px; border-radius: 13px;
    background: #fff;
    box-shadow: 0 0 0 1px rgba(10,10,10,.07), 0 2px 6px rgba(10,10,10,.05);
    color: var(--navy);
    transition: background-color .3s var(--ease), color .3s var(--ease),
                box-shadow .3s var(--ease), transform .3s var(--ease);
  }
  .ptc-acc-logo svg { width: 21px; height: 21px; }
  .ptc-acc-item.is-open .ptc-acc-logo {
    background: var(--navy); color: var(--yellow);
    box-shadow: 0 6px 16px rgba(17,16,48,.28); transform: scale(1.04);
  }
  .ptc-acc-logo--cash { color: #1c6b3a; }
  .ptc-acc-logo--bank { color: #1f4fd8; }
  .ptc-acc-logo--qris { color: #b3261e; }
  .ptc-acc-item.is-open .ptc-acc-logo--cash,
  .ptc-acc-item.is-open .ptc-acc-logo--bank,
  .ptc-acc-item.is-open .ptc-acc-logo--qris { color: var(--yellow); }

  .ptc-acc-main { flex: 1; display: flex; flex-direction: column; gap: 3px; min-width: 0; }
  .ptc-acc-name { font-size: .93rem; font-weight: 700; color: var(--ink); letter-spacing: -.01em; }
  .ptc-acc-meta { font-size: .76rem; line-height: 1.4; color: var(--mut); }

  .ptc-acc-tag {
    display: inline-flex; align-items: center; gap: 4px;
    flex: 0 0 auto;
    padding: 4px 9px; border-radius: 999px;
    font-size: .58rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase;
    white-space: nowrap;
  }
  .ptc-acc-tag svg { flex: 0 0 auto; }
  .ptc-acc-tag--cash { background: #e6f6ec; color: #1c6b3a; }
  .ptc-acc-tag--manual { background: #fff4e0; color: #8a5a00; }
  .ptc-acc-tag--off { background: #ececef; color: #8a8a92; }

  .ptc-acc-chevron {
    position: relative; flex: 0 0 22px; height: 22px;
    border-radius: 50%; background: rgba(17,16,48,.07);
    transition: transform .35s var(--ease), background-color .25s ease;
  }
  .ptc-acc-chevron::before {
    content: ""; position: absolute; left: 7px; top: 7px;
    width: 7px; height: 7px;
    border-right: 2.2px solid var(--body); border-bottom: 2.2px solid var(--body);
    transform: rotate(45deg);
    transition: border-color .25s ease;
  }
  .ptc-acc-item.is-open .ptc-acc-chevron { transform: rotate(180deg); background: var(--navy); }
  .ptc-acc-item.is-open .ptc-acc-chevron::before { border-color: var(--yellow); }

  .ptc-acc-body {
    display: grid; grid-template-rows: 0fr;
    transition: grid-template-rows .4s var(--ease);
  }
  .ptc-acc-item.is-open .ptc-acc-body { grid-template-rows: 1fr; }
  .ptc-acc-inner { overflow: hidden; min-height: 0; }
  .ptc-acc-item.is-open .ptc-acc-inner { padding: 0 16px 16px; }

  .ptc-acc-note { margin: 0; font-size: .8rem; line-height: 1.6; color: var(--body); }
  .ptc-acc-note strong { color: var(--ink); }
  .ptc-acc-note + .ptc-acc-note { margin-top: 8px; font-size: .74rem; color: var(--mut); }

  .ptc-channel-title {
    margin: 0 0 10px;
    font-size: .62rem; font-weight: 800;
    letter-spacing: .12em; text-transform: uppercase; color: var(--mut);
  }

  /* pilihan bank di dalam accordion */
  .ptc-method-list { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 10px; }
  @media (max-width: 620px) { .ptc-method-list { grid-template-columns: 1fr; } }

  .ptc-method { position: relative; display: block; }
  .ptc-method input { position: absolute; opacity: 0; pointer-events: none; }
  .ptc-method-body {
    display: flex; align-items: center; gap: 12px;
    height: 100%; padding: 13px 15px;
    border-radius: 14px; background: var(--paper);
    box-shadow: inset 0 0 0 1px rgba(10,10,10,.09);
    cursor: pointer; transition: all .25s var(--ease);
  }
  .ptc-method-logo {
    flex: 0 0 auto; width: 64px; height: 34px;
    display: flex; align-items: center; justify-content: center;
    border-radius: 7px; background: #fff;
    box-shadow: 0 0 0 1px rgba(10,10,10,.07);
    font-size: .58rem; font-weight: 800; letter-spacing: -.02em;
    color: var(--navy); text-align: center; line-height: 1.1;
    overflow: hidden;
  }
  .ptc-method-logo img { width: 100%; height: 100%; object-fit: contain; padding: 3px; }
  .ptc-method-text { display: flex; flex-direction: column; gap: 1px; min-width: 0; }
  .ptc-method-name {
    font-size: .86rem; font-weight: 700;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
  }
  .ptc-method-fee { font-size: .72rem; color: var(--mut); font-variant-numeric: tabular-nums; }
  .ptc-method input:checked + .ptc-method-body {
    background: #fff;
    box-shadow: inset 0 0 0 2px var(--navy), 0 8px 20px rgba(17,16,48,.1);
  }
  .ptc-method input:disabled + .ptc-method-body { opacity: .45; cursor: not-allowed; }
  .ptc-method.is-disabled .ptc-method-body { opacity: .45; cursor: not-allowed; }

  /* ---------- ringkasan ---------- */
  .ptc-summary {
    padding: 18px 20px; border-radius: var(--r);
    border: 1px solid var(--line); background: #fff;
    position: sticky; top: 16px;
  }
  .ptc-summary-title {
    margin: 0 0 14px;
    font-size: .68rem; font-weight: 800;
    letter-spacing: .1em; text-transform: uppercase; color: var(--mut);
  }
  .ptc-sum-row {
    display: flex; align-items: baseline; justify-content: space-between;
    gap: 12px; padding: 7px 0; font-size: .84rem;
  }
  .ptc-sum-row dt { color: var(--mut); flex: 0 0 auto; }
  .ptc-sum-row dd {
    margin: 0; font-weight: 700; font-variant-numeric: tabular-nums;
    text-align: right; min-width: 0;
  }
  .ptc-sum-plan {
    display: inline-flex; align-items: center; gap: 6px;
    justify-content: flex-end; flex-wrap: wrap;
  }
  .ptc-sum-badge {
    padding: 2px 7px; border-radius: 999px;
    font-size: .54rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase;
    color: var(--navy); background: var(--yellow); white-space: nowrap;
  }
  .ptc-sum-strike {
    position: relative; font-weight: 600; color: #a1a1a6;
    font-size: .78rem; margin-right: 6px;
  }
  .ptc-sum-strike::after {
    content: ""; position: absolute; left: -2px; right: -2px; top: 52%;
    height: 1.5px; border-radius: 2px; background: #ff3b30; transform: rotate(-7deg);
  }
  .ptc-sum-total {
    display: flex; align-items: baseline; justify-content: space-between;
    gap: 12px; margin-top: 10px; padding-top: 12px;
    border-top: 1px solid var(--line);
  }
  .ptc-sum-total dt { font-size: .8rem; font-weight: 700; color: var(--mut); }
  .ptc-sum-total dd {
    margin: 0; font-size: 1.25rem; font-weight: 800;
    font-variant-numeric: tabular-nums; text-align: right;
  }
  .ptc-note { margin: 12px 0 0; font-size: .74rem; line-height: 1.6; color: var(--mut); }

  .ptc-alert {
    padding: 12px 14px; border-radius: 12px; margin-bottom: 14px;
    font-size: .8rem; line-height: 1.6;
  }
  .ptc-alert--error { background: rgba(138,28,28,.1); color: var(--red); }

  @media (max-width: 560px) {
    .ptc-card { padding: 15px 16px; }
    .ptc-plan-body { padding: 13px 14px; gap: 11px; }
    .ptc-plan-name { font-size: .9rem; }
    .ptc-acc-head { padding: 13px 14px; gap: 11px; }
    .ptc-acc-logo { width: 38px; height: 38px; border-radius: 11px; }
    .ptc-acc-logo svg { width: 18px; height: 18px; }
    .ptc-acc-name { font-size: .88rem; }
    .ptc-acc-meta { font-size: .72rem; }
    .ptc-acc-tag { display: none; }
    .ptc-acc-item.is-open .ptc-acc-inner { padding: 0 14px 14px; }
  }
</style>
@endpush

@section('content')

<div class="mb-page-head">
  <div>
    <h2>Beli Paket <em>Personal Trainer</em></h2>
    <p>Pesanan terpisah dari membership. Tanpa voucher, referral, atau KPK.</p>
  </div>
  <div class="mb-page-actions">
    <a class="mb-btn mb-btn-ghost" href="{{ route('member.pt') }}">Kembali</a>
  </div>
</div>

@if (session('error'))
  <div class="ptc-alert ptc-alert--error">{{ session('error') }}</div>
@endif

@if ($errors->any())
  <div class="ptc-alert ptc-alert--error">
    <strong style="display:block;margin-bottom:4px">Ada yang perlu diperbaiki:</strong>
    <ul style="margin:0;padding-left:18px">
      @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
  </div>
@endif

<form method="POST" action="{{ route('member.pt.checkout.store') }}" class="ptc-grid" id="ptcForm">
  @csrf

  <div>
    {{-- 1. PAKET PT --}}
    <div class="ptc-card">
      <p class="ptc-step"><span class="ptc-step-num">1</span> Pilih paket PT</p>

      <div class="ptc-plans">
        @foreach ($plans as $plan)
          <label class="ptc-plan">
            <input type="radio" name="pt_plan" value="{{ $plan->code }}"
                   data-price="{{ $plan->effective_price }}"
                   data-normal="{{ $plan->normal_price ?? '' }}"
                   data-name="{{ $plan->name }}"
                   data-popular="{{ $plan->is_popular ? '1' : '0' }}"
                   data-sessions="{{ $plan->session_count }}"
                   data-validity="{{ $plan->validity_months }}"
                   @checked(old('pt_plan', $selected?->code) === $plan->code) required>
            <span class="ptc-plan-body">
              <span class="ptc-plan-radio" aria-hidden="true"></span>
              <span class="ptc-plan-main">
                <span class="ptc-plan-name">
                  {{ $plan->name }}
                  @if ($plan->is_popular)
                    <span class="ptc-plan-popular">Populer</span>
                  @endif
                </span>
                <span class="ptc-plan-meta">
                  {{ $plan->session_count }} sesi &middot; 1 sesi = {{ $plan->session_duration_minutes }} menit
                </span>
                <span class="ptc-plan-meta">Maks. {{ $plan->validity_months }} bulan masa berlaku</span>
              </span>
              <span class="ptc-plan-price">
                @if ($plan->is_promo_active)
                  <span class="ptc-plan-was">
                    <span class="ptc-plan-strike">Rp{{ number_format($plan->normal_price, 0, ',', '.') }}</span>
                    <span class="ptc-plan-save">−{{ $plan->discount_percent }}%</span>
                  </span>
                @endif
                <span class="ptc-plan-now">Rp{{ number_format($plan->effective_price, 0, ',', '.') }}</span>
                <span class="ptc-plan-per">Rp{{ number_format($plan->price_per_session, 0, ',', '.') }}/sesi</span>
              </span>
            </span>
          </label>
        @endforeach
      </div>
    </div>

    {{-- 2. METODE PEMBAYARAN (accordion) --}}
    <div class="ptc-card">
      <p class="ptc-step"><span class="ptc-step-num">2</span> Metode pembayaran</p>

      @php
        $accIcons = [
          'cash' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="6" width="19" height="12" rx="2.5"/><circle cx="12" cy="12" r="2.6"/><path d="M6 12h.01"/><path d="M18 12h.01"/></svg>',
          'bank' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10h18"/><path d="M5 10V6.5L12 3l7 3.5V10"/><path d="M5 10v9"/><path d="M19 10v9"/><path d="M3 19h18"/><path d="M9 14h6"/></svg>',
          'qris' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8V5.5A2.5 2.5 0 0 1 5.5 3H8"/><path d="M16 3h2.5A2.5 2.5 0 0 1 21 5.5V8"/><path d="M21 16v2.5a2.5 2.5 0 0 1-2.5 2.5H16"/><path d="M8 21H5.5A2.5 2.5 0 0 1 3 18.5V16"/><rect x="8" y="8" width="8" height="8" rx="1.5"/></svg>',
        ];
      @endphp

      {{-- radio tersembunyi, diatur JS --}}
      <div class="ptc-acc-hidden" aria-hidden="true">
        <input type="radio" name="payment_type" value="manual" id="ptcTypeManual"
               @checked(old('payment_type', 'manual') === 'manual')>
        <input type="radio" name="payment_type" value="qris_static" id="ptcTypeQris"
               @checked(old('payment_type') === 'qris_static')>
        <input type="radio" name="payment_type" value="cash" id="ptcTypeCash"
               @checked(old('payment_type') === 'cash')>
        <input type="hidden" name="payment_method_code" id="ptcMethodCode" value="{{ old('payment_method_code') }}">
      </div>

      <div class="ptc-acc" id="ptcAcc">

        {{-- BAYAR DI TEMPAT --}}
        @if ($cashList->count())
          @php $cashOk = $cashUsable->count() > 0; @endphp
          <div class="ptc-acc-item {{ $cashOk ? '' : 'is-disabled' }}"
               data-acc="cash" data-type="cash"
               data-method-code="{{ $cashUsable->first()->code ?? '' }}">
            <button type="button" class="ptc-acc-head" aria-expanded="false" @disabled(! $cashOk)>
              <span class="ptc-acc-logo ptc-acc-logo--cash">{!! $accIcons['cash'] !!}</span>
              <span class="ptc-acc-main">
                <span class="ptc-acc-name">Bayar di Tempat (Cash)</span>
                <span class="ptc-acc-meta">
                  @if ($cashOk)
                    Bayar tunai di resepsionis &middot; verifikasi di tempat
                  @else
                    Tidak tersedia saat ini
                  @endif
                </span>
              </span>
              @if ($cashOk)
                <span class="ptc-acc-tag ptc-acc-tag--cash">
                  <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                  Di tempat
                </span>
              @else
                <span class="ptc-acc-tag ptc-acc-tag--off">Tutup</span>
              @endif
              <span class="ptc-acc-chevron" aria-hidden="true"></span>
            </button>

            <div class="ptc-acc-body">
              <div class="ptc-acc-inner">
                <p class="ptc-acc-note">
                  Setelah klik <strong>Buat pesanan</strong>, kamu mendapat halaman pesanan berisi
                  <strong>QR code</strong>. Tunjukkan halaman itu ke resepsionis untuk verifikasi
                  dan pembayaran tunai. Paket PT aktif setelah pembayaran diverifikasi.
                </p>
              </div>
            </div>
          </div>
        @endif

        {{-- TRANSFER BANK --}}
        @if ($bankList->count())
          @php $bankOk = $bankUsable->count() > 0; @endphp
          <div class="ptc-acc-item {{ $bankOk ? '' : 'is-disabled' }}"
               data-acc="bank" data-type="manual"
               data-method-code="{{ $bankUsable->first()->code ?? '' }}">
            <button type="button" class="ptc-acc-head" aria-expanded="false" @disabled(! $bankOk)>
              <span class="ptc-acc-logo ptc-acc-logo--bank">{!! $accIcons['bank'] !!}</span>
              <span class="ptc-acc-main">
                <span class="ptc-acc-name">Transfer Bank</span>
                <span class="ptc-acc-meta">
                  @if ($bankOk)
                    {{ $bankUsable->pluck('name')->implode(', ') }} &middot; kode unik
                  @else
                    Tidak tersedia saat ini
                  @endif
                </span>
              </span>
              @if ($bankOk)
                <span class="ptc-acc-tag ptc-acc-tag--manual">
                  <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                  Manual
                </span>
              @else
                <span class="ptc-acc-tag ptc-acc-tag--off">Tutup</span>
              @endif
              <span class="ptc-acc-chevron" aria-hidden="true"></span>
            </button>

            <div class="ptc-acc-body">
              <div class="ptc-acc-inner">
                <p class="ptc-channel-title">Pilih bank</p>
                <div class="ptc-method-list">
                  @foreach ($bankList as $bank)
                    @php $ok = $bank->is_available && $bank->bank_detail !== null; @endphp
                    <label class="ptc-method {{ $ok ? '' : 'is-disabled' }}">
                      <input type="radio" name="method" value="{{ $bank->code }}"
                             data-method-code="{{ $bank->code }}"
                             @checked(old('method') === $bank->code)
                             @disabled(! $ok)>
                      <span class="ptc-method-body">
                        <span class="ptc-method-logo">
                          @if ($bank->logo_exists)
                            <img src="{{ $bank->logo_url }}" alt="{{ $bank->name }}">
                          @else
                            {{ strtoupper(substr($bank->name, 0, 6)) }}
                          @endif
                        </span>
                        <span class="ptc-method-text">
                          <span class="ptc-method-name">{{ $bank->name }}</span>
                          <span class="ptc-method-fee">
                            {{ $ok ? 'Transfer manual' : 'Belum tersedia' }}
                          </span>
                        </span>
                      </span>
                    </label>
                  @endforeach
                </div>

                <p class="ptc-acc-note" style="margin-top:12px">
                  Nomor rekening dan total transfer muncul di halaman pesanan setelah kamu klik
                  <strong>Buat pesanan</strong>.
                </p>
              </div>
            </div>
          </div>
        @endif

        {{-- QRIS --}}
        @if ($qrisList->count())
          @php $qrisOk = $qrisUsable->count() > 0; @endphp
          <div class="ptc-acc-item {{ $qrisOk ? '' : 'is-disabled' }}"
               data-acc="qris" data-type="qris_static"
               data-method-code="{{ $qrisUsable->first()->code ?? '' }}">
            <button type="button" class="ptc-acc-head" aria-expanded="false" @disabled(! $qrisOk)>
              <span class="ptc-acc-logo ptc-acc-logo--qris">{!! $accIcons['qris'] !!}</span>
              <span class="ptc-acc-main">
                <span class="ptc-acc-name">QRIS</span>
                <span class="ptc-acc-meta">
                  @if ($qrisOk)
                    Scan QR &middot; konfirmasi manual
                  @else
                    Tidak tersedia saat ini
                  @endif
                </span>
              </span>
              @if ($qrisOk)
                <span class="ptc-acc-tag ptc-acc-tag--manual">
                  <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                  Manual
                </span>
              @else
                <span class="ptc-acc-tag ptc-acc-tag--off">Tutup</span>
              @endif
              <span class="ptc-acc-chevron" aria-hidden="true"></span>
            </button>

            <div class="ptc-acc-body">
              <div class="ptc-acc-inner">
                <p class="ptc-acc-note">
                  QR pembayaran muncul di halaman pesanan setelah kamu klik
                  <strong>Buat pesanan</strong>, lengkap dengan total yang harus dibayar.
                </p>
              </div>
            </div>
          </div>
        @endif

      </div>
    </div>
  </div>

  {{-- RINGKASAN --}}
  <div>
    <div class="ptc-summary">
      <p class="ptc-summary-title">Ringkasan</p>

      <dl style="margin:0">
        <div class="ptc-sum-row">
          <dt>Paket</dt>
          <dd><span class="ptc-sum-plan" id="ptcSumPlan">—</span></dd>
        </div>
        <div class="ptc-sum-row">
          <dt>Harga</dt>
          <dd id="ptcSumPrice">—</dd>
        </div>
        <div class="ptc-sum-row">
          <dt>Durasi</dt>
          <dd id="ptcSumDuration">—</dd>
        </div>
        <div class="ptc-sum-row" id="ptcSumCodeRow" style="display:none">
          <dt>Kode unik</dt>
          <dd>1–3 digit (acak)</dd>
        </div>
      </dl>

      <div class="ptc-sum-total">
        <dt>Total bayar</dt>
        <dd id="ptcSumTotal">—</dd>
      </div>

      <p class="ptc-note" id="ptcSumNote">
        Kode unik 1–3 digit ditambahkan ke total agar pembayaranmu mudah diverifikasi.
      </p>

      <div style="margin-top:16px">
        <button type="submit" class="mb-btn mb-btn-yellow" style="width:100%">Buat Pesanan</button>
      </div>

      <p class="ptc-note">
        Setelah pembayaran diverifikasi, admin akan meng-assign Personal Trainer
        sesuai gender kamu. Koordinasi jadwal sesi dilakukan langsung dengan PT.
      </p>
    </div>
  </div>
</form>

<script>
(function () {
  var form = document.getElementById('ptcForm');
  if (!form) return;

  var acc = document.getElementById('ptcAcc');
  var items = acc ? Array.prototype.slice.call(acc.querySelectorAll('.ptc-acc-item')) : [];

  var sumPlan = document.getElementById('ptcSumPlan');
  var sumPrice = document.getElementById('ptcSumPrice');
  var sumDuration = document.getElementById('ptcSumDuration');
  var sumTotal = document.getElementById('ptcSumTotal');
  var sumNote = document.getElementById('ptcSumNote');
  var sumCodeRow = document.getElementById('ptcSumCodeRow');

  var typeManual = document.getElementById('ptcTypeManual');
  var typeQris = document.getElementById('ptcTypeQris');
  var typeCash = document.getElementById('ptcTypeCash');
  var methodCodeInput = document.getElementById('ptcMethodCode');

  var openAcc = null;

  function rupiah(n) { return 'Rp' + Math.round(n).toLocaleString('id-ID'); }

  function currentPlan() {
    var el = form.querySelector('input[name="pt_plan"]:checked');
    if (!el) return null;
    return {
      name: el.dataset.name,
      price: Number(el.dataset.price) || 0,
      normal: el.dataset.normal ? Number(el.dataset.normal) : 0,
      popular: el.dataset.popular === '1',
      sessions: Number(el.dataset.sessions) || 0,
      validity: Number(el.dataset.validity) || 0
    };
  }

  function currentType() {
    if (typeCash && typeCash.checked) return 'cash';
    if (typeQris && typeQris.checked) return 'qris_static';
    return 'manual';
  }

  function setType(type) {
    if (typeManual) typeManual.checked = type === 'manual';
    if (typeQris) typeQris.checked = type === 'qris_static';
    if (typeCash) typeCash.checked = type === 'cash';
  }

  function openItem(item) {
    items.forEach(function (el) {
      var on = el === item;
      el.classList.toggle('is-open', on);
      var head = el.querySelector('.ptc-acc-head');
      if (head) head.setAttribute('aria-expanded', String(on));
    });

    openAcc = item ? item.dataset.acc : null;

    if (item) {
      setType(item.dataset.type);

      // Untuk bank: pilih bank pertama yang bisa dipakai.
      if (item.dataset.acc === 'bank') {
        var firstBank = item.querySelector('input[name="method"]:not(:disabled)');
        if (firstBank && !item.querySelector('input[name="method"]:checked')) {
          firstBank.checked = true;
        }
        var checkedBank = item.querySelector('input[name="method"]:checked');
        if (methodCodeInput) {
          methodCodeInput.value = checkedBank ? checkedBank.value : (item.dataset.methodCode || '');
        }
      } else {
        if (methodCodeInput) methodCodeInput.value = item.dataset.methodCode || '';
      }
    } else {
      if (methodCodeInput) methodCodeInput.value = '';
    }

    update();
  }

  function update() {
    var plan = currentPlan();
    var type = currentType();

    // Ringkasan paket
    if (plan) {
      var html = '<span>' + plan.name + '</span>';
      if (plan.popular) html += '<span class="ptc-sum-badge">Populer</span>';
      sumPlan.innerHTML = html;

      var priceHtml = '';
      if (plan.normal && plan.normal > plan.price) {
        priceHtml += '<span class="ptc-sum-strike">' + rupiah(plan.normal) + '</span>';
      }
      priceHtml += rupiah(plan.price);
      sumPrice.innerHTML = priceHtml;

      sumDuration.textContent = plan.sessions + ' sesi · maks. ' + plan.validity + ' bulan';
    } else {
      sumPlan.textContent = '—';
      sumPrice.textContent = '—';
      sumDuration.textContent = '—';
    }

    // Total & catatan per metode
    if (type === 'cash') {
      sumCodeRow.style.display = 'none';
      sumTotal.textContent = plan ? rupiah(plan.price) : '—';
      sumNote.textContent = 'Bayar tunai di resepsionis. Tunjukkan QR code pada halaman pesanan untuk verifikasi di tempat.';
    } else if (type === 'qris_static') {
      sumCodeRow.style.display = '';
      sumTotal.textContent = (plan ? rupiah(plan.price) : '—') + ' + kode';
      sumNote.textContent = 'Scan QRIS, lalu konfirmasi pembayaran. Kode unik 1–3 digit dipakai admin untuk mencocokkan pembayaranmu.';
    } else {
      sumCodeRow.style.display = '';
      sumTotal.textContent = (plan ? rupiah(plan.price) : '—') + ' + kode';
      sumNote.textContent = 'Kode unik 1–3 digit ditambahkan ke total agar pembayaranmu mudah diverifikasi.';
    }
  }

  // Klik header accordion
  items.forEach(function (item) {
    var head = item.querySelector('.ptc-acc-head');
    if (!head) return;

    head.addEventListener('click', function () {
      if (head.disabled) return;
      openItem(openAcc === item.dataset.acc ? null : item);
    });
  });

  // Pilih bank di dalam accordion
  form.addEventListener('change', function (e) {
    if (e.target.name === 'method') {
      if (methodCodeInput) methodCodeInput.value = e.target.value;
      update();
      return;
    }

    if (e.target.name === 'pt_plan') {
      update();
    }
  });

  // Buka accordion pertama yang tersedia saat halaman dimuat.
  var firstAvailable = items.filter(function (el) { return !el.classList.contains('is-disabled'); })[0];
  if (firstAvailable) openItem(firstAvailable);
  else update();
})();
</script>

@endsection
