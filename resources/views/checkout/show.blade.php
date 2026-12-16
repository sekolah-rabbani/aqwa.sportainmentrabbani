@extends('layouts.app')

@section('title', 'Pesanan ' . $order->reference . ' — AQWA')

@php
  $isManualBank = $order->payment_type === 'manual';
  $isQris = $order->payment_type === 'qris_static';
  $isTripay = $order->payment_type === 'tripay';
  $isCash = $order->payment_type === 'cash';
  $isKpk = (bool) $order->is_kpk;
  $isUnpaid = $order->status === 'unpaid';
  $isVisit = (bool) ($order->plan?->is_visit);

  $bankName = $paymentMethod?->bank_name ?? $manual['bank_name'];
  $bankNumber = $paymentMethod?->account_number ?? $manual['account_number'];
  $bankHolder = $paymentMethod?->account_holder ?? $manual['account_holder'];

  $qrisImage = $paymentMethod?->image;
  $qrisExists = $qrisImage && file_exists(public_path($qrisImage));
  $qrisUrl = $qrisExists ? asset($qrisImage) : null;
  $qrisMerchant = $paymentMethod?->merchant_name ?? $qrisStatic['merchant_name'] ?? 'AQWA GYM & FITNESS CENTER';

  $totalText = 'Rp' . number_format($order->total, 0, ',', '.');
  $codeText = str_pad((string) $order->unique_code, 3, '0', STR_PAD_LEFT);

  // QR code untuk verifikasi bayar di tempat / KPK
  $checkinQr = null;
  if (($isCash || $isKpk) && $order->checkin_code) {
      $checkinQr = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
          ->size(260)
          ->margin(0)
          ->errorCorrection('H')
          ->generate($order->checkin_code);
  }

  $user = $order->user;
@endphp

@push('head')
<style>
  .ord-wrap { padding: clamp(20px, 3vw, 40px) 0 clamp(40px, 6vw, 64px); }

  /* ---------- header ---------- */
  .ord-head {
    display: flex; align-items: flex-start; justify-content: space-between;
    gap: 16px 24px; flex-wrap: wrap;
    margin-bottom: clamp(20px, 3vw, 28px);
  }
  .ord-head-main { min-width: 0; }
  .ord-ref {
    font-size: clamp(1.3rem, 2.6vw, 1.8rem); font-weight: 700;
    letter-spacing: -.01em; line-height: 1.15;
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
  }
  .ord-status {
    display: inline-flex; align-items: center; gap: 7px;
    margin-top: 10px; padding: 6px 14px; border-radius: 999px;
    font-size: .74rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase;
  }
  .ord-status::before {
    content: ""; width: 7px; height: 7px; border-radius: 50%;
    background: currentColor;
  }
  .ord-status--unpaid { background: #fff4e0; color: #8a5a00; }
  .ord-status--paid { background: #e6f6ec; color: #1c6b3a; }
  .ord-status--failed, .ord-status--expired { background: #fdecec; color: #8a1c1c; }

  .ord-countdown {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 10px 16px; border-radius: 14px;
    background: #fff8e1; box-shadow: inset 0 0 0 1px rgba(253,207,10,.55);
    font-size: .82rem; font-weight: 600; color: #7a4a00;
    white-space: nowrap;
  }
  .ord-countdown strong { font-variant-numeric: tabular-nums; color: #5c3800; }

  /* ---------- layout ---------- */
  .ord-grid {
    display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(0, .85fr);
    gap: clamp(18px, 2.6vw, 28px); align-items: start;
  }
  @media (max-width: 900px) { .ord-grid { grid-template-columns: 1fr; } }

  .ord-card {
    background: #fff; border-radius: var(--r);
    box-shadow: 0 0 0 1px rgba(10,10,10,.05), 0 2px 24px rgba(10,10,10,.05);
    padding: clamp(20px, 2.6vw, 28px);
  }
  .ord-card + .ord-card { margin-top: var(--tight); }
  .ord-card--flush { padding: 0; overflow: hidden; }

  .ord-label {
    font-size: .72rem; font-weight: 700; letter-spacing: .1em; text-transform: uppercase;
    color: var(--mut); margin-bottom: 14px;
  }

  /* ---------- panel pembayaran ---------- */
  .pay-panel {
    position: relative;
    border-radius: var(--r);
    overflow: hidden;
    background: var(--navy); color: #fff;
    background-image:
      radial-gradient(120% 130% at 100% 0%, rgba(253,207,10,.2), transparent 58%),
      radial-gradient(90% 110% at 0% 100%, rgba(96,84,232,.35), transparent 62%);
    box-shadow: 0 18px 44px rgba(17,16,48,.22);
  }
  .pay-panel-top { padding: clamp(20px, 2.6vw, 26px); }

  .pay-kicker {
    display: flex; align-items: center; gap: 8px;
    font-size: .7rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase;
    color: rgba(255,255,255,.6);
  }
  .pay-kicker svg { flex: 0 0 auto; color: var(--yellow); }

  .pay-method {
    display: flex; align-items: center; gap: 12px;
    margin-top: 14px;
  }
  .pay-method-logo {
    flex: 0 0 auto;
    display: flex; align-items: center; justify-content: center;
    width: 64px; height: 40px;
    border-radius: 10px; background: #fff;
    box-shadow: 0 4px 14px rgba(0,0,0,.2);
    overflow: hidden;
  }
  .pay-method-logo img { width: 100%; height: 100%; object-fit: contain; padding: 4px; }
  .pay-method-name { font-size: 1.05rem; font-weight: 700; line-height: 1.2; }
  .pay-method-sub { margin-top: 2px; font-size: .78rem; color: rgba(255,255,255,.62); }

  /* baris data yang bisa disalin */
  .pay-rows { margin-top: 18px; display: flex; flex-direction: column; gap: 10px; }
  .pay-row {
    display: flex; align-items: center; justify-content: space-between; gap: 12px;
    padding: 12px 14px;
    border-radius: 12px;
    background: rgba(255,255,255,.08);
    box-shadow: inset 0 0 0 1px rgba(255,255,255,.12);
  }
  .pay-row-main { min-width: 0; }
  .pay-row-label {
    font-size: .66rem; font-weight: 700; letter-spacing: .1em; text-transform: uppercase;
    color: rgba(255,255,255,.55);
  }
  .pay-row-value {
    margin-top: 3px;
    font-size: 1.02rem; font-weight: 700;
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
  }
  .pay-row-value--big { font-size: clamp(1.15rem, 2.4vw, 1.4rem); color: var(--yellow); }

  .copy-btn {
    flex: 0 0 auto;
    display: inline-flex; align-items: center; gap: 6px;
    padding: 8px 14px; border-radius: 999px;
    font-size: .74rem; font-weight: 700;
    color: #fff;
    background: rgba(255,255,255,.14);
    box-shadow: inset 0 0 0 1px rgba(255,255,255,.28);
    transition: background-color .2s ease, color .2s ease, transform .2s var(--ease);
  }
  .copy-btn svg { flex: 0 0 auto; }
  .copy-btn:hover { background: rgba(255,255,255,.26); }
  .copy-btn:active { transform: scale(.96); }
  .copy-btn.is-done {
    background: #34c759; color: #fff;
    box-shadow: inset 0 0 0 1px rgba(255,255,255,.4);
  }

  /* nominal besar */
  .pay-amount {
    display: flex; align-items: center; justify-content: space-between; gap: 14px;
    padding: 16px clamp(20px, 2.6vw, 26px);
    background: var(--yellow); color: var(--navy);
  }
  .pay-amount-label {
    font-size: .72rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase;
  }
  .pay-amount-value {
    font-size: clamp(1.3rem, 2.8vw, 1.7rem); font-weight: 800;
    font-variant-numeric: tabular-nums; letter-spacing: -.01em;
  }
  .pay-amount .copy-btn {
    color: var(--navy);
    background: rgba(17,16,48,.1);
    box-shadow: inset 0 0 0 1px rgba(17,16,48,.2);
  }
  .pay-amount .copy-btn:hover { background: rgba(17,16,48,.18); }
  .pay-amount .copy-btn.is-done { background: #1c6b3a; color: #fff; }

  .pay-note {
    padding: 14px clamp(20px, 2.6vw, 26px) 18px;
    font-size: .8rem; line-height: 1.6; color: rgba(255,255,255,.78);
  }
  .pay-note strong { color: var(--yellow); }

  /* ---------- QRIS ---------- */
  .qris-frame {
    display: flex; align-items: center; justify-content: center;
    margin: 0 clamp(20px, 2.6vw, 26px) 16px;
    padding: 16px;
    border-radius: 14px;
    background: #fff;
  }
  .qris-frame img {
    width: 100%; max-width: 260px; height: auto;
    border-radius: 8px;
  }
  .qris-placeholder {
    display: flex; flex-direction: column; gap: 6px;
    padding: 22px 16px; text-align: center;
    color: var(--body);
  }
  .qris-placeholder strong { font-size: .92rem; color: var(--ink); }
  .qris-placeholder span { font-size: .8rem; line-height: 1.5; color: var(--mut); }

  /* ---------- bayar di tempat ---------- */
  .pay-panel--cash {
    background-image:
      radial-gradient(120% 130% at 100% 0%, rgba(41,185,140,.22), transparent 58%),
      radial-gradient(90% 110% at 0% 100%, rgba(96,84,232,.3), transparent 62%);
  }

  /* ---------- KPK ---------- */
  .pay-panel--kpk {
    background-image:
      radial-gradient(120% 130% at 100% 0%, rgba(139,92,246,.3), transparent 58%),
      radial-gradient(90% 110% at 0% 100%, rgba(96,84,232,.34), transparent 62%);
  }
  .cash-qr {
    display: flex; flex-direction: column; align-items: center; gap: 10px;
    padding: clamp(18px, 2.4vw, 24px);
    background: rgba(255,255,255,.06);
    border-top: 1px solid rgba(255,255,255,.12);
  }
  .cash-qr-box {
    width: min(240px, 62vw);
    aspect-ratio: 1;
    display: grid; place-items: center;
    padding: 12px;
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 12px 30px rgba(0,0,0,.24);
  }
  .cash-qr-box svg { width: 100%; height: 100%; display: block; }
  .cash-qr-code {
    margin: 0;
    font-size: 1rem; font-weight: 800; letter-spacing: .08em;
    font-variant-numeric: tabular-nums;
    color: var(--yellow);
  }
  .cash-qr-hint {
    margin: 0; max-width: 320px; text-align: center;
    font-size: .78rem; line-height: 1.55; color: rgba(255,255,255,.62);
  }

  .qris-actions {
    display: flex; gap: 10px; flex-wrap: wrap;
    padding: 0 clamp(20px, 2.6vw, 26px) 18px;
  }
  .qris-actions .btn { flex: 1 1 auto; min-width: 0; }

  /* ---------- rincian ---------- */
  .ord-list { display: flex; flex-direction: column; gap: 10px; margin: 0; }
  .ord-list > div { display: flex; justify-content: space-between; gap: 16px; font-size: .9rem; min-width: 0; }
  .ord-list dt { flex: 0 0 auto; color: var(--mut); }
  .ord-list dd {
    margin: 0; font-weight: 600; font-variant-numeric: tabular-nums; text-align: right;
    min-width: 0; overflow-wrap: anywhere;
  }
  .ord-list .is-discount dd { color: #1c6b3a; }
  .ord-total { padding-top: 12px; border-top: 1px solid var(--line); font-size: 1.02rem; }
  .ord-total dd { font-weight: 700; }

  @media (max-width: 480px) {
    .ord-list > div { flex-direction: column; align-items: flex-start; gap: 2px; }
    .ord-list dd { text-align: left; }
    .pay-row { flex-wrap: wrap; }
    .copy-btn { width: 100%; justify-content: center; }
    .pay-amount { flex-wrap: wrap; }
  }

  /* ---------- konfirmasi ---------- */
  .claim-form { display: flex; flex-direction: column; gap: 14px; }
  .claim-field { display: flex; flex-direction: column; gap: 7px; }
  .claim-field > span { font-size: .82rem; font-weight: 700; color: var(--body); }
  .claim-field > span em { font-style: normal; font-weight: 500; color: var(--mut); }
  .claim-field input[type="file"] {
    padding: 11px 13px; font-size: .86rem;
    background: var(--paper); border: 1px dashed rgba(10,10,10,.22); border-radius: 12px;
    cursor: pointer;
  }
  .claim-field textarea {
    padding: 11px 13px; font: inherit; font-size: .9rem;
    background: var(--paper); border: 1px solid rgba(10,10,10,.1); border-radius: 12px;
    resize: vertical; min-height: 70px;
  }
  .claim-hint { font-size: .76rem; line-height: 1.5; color: var(--mut); }
  .claim-hint strong { color: var(--body); }

  .ord-help {
    margin-top: 16px; padding: 14px 16px; border-radius: 14px;
    background: #fff8e1; box-shadow: inset 0 0 0 1px rgba(253,207,10,.5);
    font-size: .82rem; line-height: 1.55; color: var(--body);
  }
  .ord-help a { font-weight: 700; color: var(--ink); text-decoration: underline; text-underline-offset: 3px; }

  .proof-preview {
    display: flex; align-items: center; gap: 12px;
    padding: 12px 14px; border-radius: 12px;
    background: var(--paper); font-size: .82rem;
  }

  /* Konfirmasi pembayaran sudah dikirim */
  .claim-done {
    display: flex; align-items: flex-start; gap: 12px;
    padding: 14px 16px; border-radius: 14px;
    background: #eaf7ee; box-shadow: inset 0 0 0 1px rgba(28,107,58,.22);
  }
  .claim-done-icon {
    flex: 0 0 auto; display: inline-flex; align-items: center; justify-content: center;
    width: 34px; height: 34px; border-radius: 50%;
    background: #1c6b3a; color: #fff;
  }
  .claim-done strong { display: block; font-size: .88rem; color: #14512c; }
  .claim-done p { margin: 4px 0 0; font-size: .8rem; line-height: 1.55; color: #2c6b45; }

  .claim-again { margin-top: 14px; }
  .claim-again > summary {
    cursor: pointer; font-size: .8rem; font-weight: 700;
    color: var(--body); padding: 8px 0; list-style: none;
  }
  .claim-again > summary::-webkit-details-marker { display: none; }
  .claim-again > summary::before { content: "+ "; font-weight: 800; }
  .claim-again[open] > summary::before { content: "\2212 "; }

  /* toast */
  .ord-toast {
    position: fixed; left: 50%; bottom: 28px; z-index: 300;
    transform: translate(-50%, 20px);
    padding: 12px 22px; border-radius: 999px;
    font-size: .84rem; font-weight: 700;
    color: #fff; background: #1c6b3a;
    box-shadow: 0 12px 30px rgba(0,0,0,.24);
    opacity: 0; pointer-events: none;
    transition: opacity .25s ease, transform .3s var(--ease);
  }
  .ord-toast.is-visible { opacity: 1; transform: translate(-50%, 0); }
</style>
@endpush

@section('content')
<section class="ord-wrap">
  <div class="ord-head">
    <div class="ord-head-main">
      <p class="kicker">Pesanan</p>
      <h1 class="ord-ref">{{ $order->reference }}</h1>
      <span class="ord-status ord-status--{{ $order->status }}">{{ strtoupper($order->status) }}</span>
    </div>

    @if ($isUnpaid && $order->expires_at)
      <div class="ord-countdown">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        <span>Bayar sebelum <strong>{{ $order->expires_at->translatedFormat('d M Y, H:i') }}</strong> WIB</span>
      </div>
    @endif
  </div>

  @if (session('status'))
    <div class="alert alert-info">{{ session('status') }}</div>
  @endif
  @if ($errors->any())
    <div class="alert alert-error">{{ $errors->first() }}</div>
  @endif

  <div class="ord-grid">
    <div>
      {{-- ============ KPK (Kredit Pembelanjaan Karyawan) ============ --}}
      @if ($isKpk && $isUnpaid)
        <div class="pay-panel pay-panel--kpk">
          <div class="pay-panel-top">
            <p class="pay-kicker">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 10h19"/><path d="M6 15h5"/></svg>
              KPK &mdash; Kredit Pembelanjaan Karyawan
            </p>

            <div class="pay-method">
              <div>
                <p class="pay-method-name">Ditanggung Yayasan Rabbani</p>
                <p class="pay-method-sub">Dipotong dari gaji karyawan bulan berikutnya</p>
              </div>
            </div>
          </div>

          <div class="cash-qr">
            @if ($checkinQr)
              <div class="cash-qr-box">{!! $checkinQr !!}</div>
            @endif
            <p class="cash-qr-code">{{ $order->checkin_code }}</p>
            <p class="cash-qr-hint">Tunjukkan QR ini ke petugas AQWA untuk verifikasi pendaftaran KPK.</p>
          </div>

          <div class="pay-amount">
            <div>
              <p class="pay-amount-label">Nilai dibebankan ke KPK</p>
              <p class="pay-amount-value">{{ $totalText }}</p>
            </div>
          </div>

          <p class="pay-note">
            Membership aktif setelah petugas memverifikasi. Nilai ini akan disetorkan
            ke HCD untuk dipotong dari gaji. Bulan berikutnya perlu checkout ulang
            atau dibantu admin AQWA.
          </p>
        </div>

        {{-- Data pendaftaran + data karyawan untuk verifikasi KPK --}}
        <div class="ord-card" style="margin-top:var(--tight);">
          <p class="ord-label">Data pendaftaran</p>
          <dl class="ord-list">
            <div><dt>Nama</dt><dd>{{ $user->name ?? '—' }}</dd></div>
            <div><dt>Email</dt><dd>{{ $user->email ?? '—' }}</dd></div>
            <div><dt>WhatsApp</dt><dd>{{ $user->phone ?? '—' }}</dd></div>
            <div><dt>Jenis kelamin</dt><dd>{{ $user->gender === 'ikhwan' ? 'Laki-laki' : ($user->gender === 'akhwat' ? 'Perempuan' : '—') }}</dd></div>
            <div><dt>Kontak darurat</dt><dd>{{ $user->emergency_name ?? '—' }} ({{ $user->emergency_relation ?? '—' }}) &middot; {{ $user->emergency_phone ?? '—' }}</dd></div>
            <div><dt>Paket</dt><dd>{{ $order->plan->name }}</dd></div>
            <div><dt>Kode check-in</dt><dd>{{ $order->checkin_code }}</dd></div>
          </dl>

          <p class="ord-label" style="margin-top:18px;">Data karyawan (KPK)</p>
          <dl class="ord-list">
            <div><dt>NIK</dt><dd><strong>{{ $order->employee_nik }}</strong></dd></div>
            <div><dt>Nama karyawan</dt><dd>{{ $order->employee_name ?? '—' }}</dd></div>
            <div><dt>Email karyawan</dt><dd>{{ $order->employee_email ?? 'Belum terdaftar di HR' }}</dd></div>
            <div><dt>Periode tagihan</dt><dd>{{ $order->kpk_period ?? '—' }}</dd></div>
          </dl>

          <p class="ord-help" style="margin-top:14px;">
            Tunjukkan halaman ini (atau QR di atas) ke petugas AQWA Gym untuk verifikasi pendaftaran KPK.
          </p>

          @if (auth()->user()?->is_admin)
            <form method="POST" action="{{ route('checkout.verifyCash', $order->reference) }}" style="margin-top:14px;">
              @csrf
              <label class="claim-field">
                <span>Nama petugas verifikasi</span>
                <input type="text" name="verified_by_name" value="{{ auth()->user()->name }}" required>
              </label>
              <label class="claim-field">
                <span>Catatan <em>(opsional)</em></span>
                <textarea name="note" placeholder="Contoh: diverifikasi untuk KPK">{{ $order->admin_note }}</textarea>
              </label>
              <button class="btn btn-solid btn-block" type="submit">Verifikasi Pembayaran KPK</button>
            </form>
          @endif
        </div>
      @endif

      {{-- ============ BAYAR DI TEMPAT (CASH) ============ --}}
      @if ($isCash && ! $isKpk && $isUnpaid)
        <div class="pay-panel pay-panel--cash">
          <div class="pay-panel-top">
            <p class="pay-kicker">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="6" width="19" height="12" rx="2.5"/><circle cx="12" cy="12" r="2.6"/></svg>
              Bayar di tempat
            </p>

            <div class="pay-method">
              <div>
                <p class="pay-method-name">Tunai di Resepsionis</p>
                <p class="pay-method-sub">Tunjukkan QR code ini ke petugas</p>
              </div>
            </div>
          </div>

          <div class="cash-qr">
            @if ($checkinQr)
              <div class="cash-qr-box">{!! $checkinQr !!}</div>
            @endif
            <p class="cash-qr-code">{{ $order->checkin_code }}</p>
            <p class="cash-qr-hint">Petugas memindai QR ini untuk membuka data pendaftaran dan memverifikasi pembayaran.</p>
          </div>

          <div class="pay-amount">
            <div>
              <p class="pay-amount-label">Total bayar tunai</p>
              <p class="pay-amount-value">{{ $totalText }}</p>
            </div>
          </div>

          <p class="pay-note">
            Membership aktif setelah petugas memverifikasi pembayaran.
            Tanggal mulai mengikuti tanggal verifikasi.
          </p>
        </div>

        {{-- Data pendaftaran untuk verifikasi di tempat --}}
        <div class="ord-card" style="margin-top:var(--tight);">
          <p class="ord-label">Data pendaftaran</p>
          <dl class="ord-list">
            <div><dt>Nama</dt><dd>{{ $user->name ?? '—' }}</dd></div>
            <div><dt>Email</dt><dd>{{ $user->email ?? '—' }}</dd></div>
            <div><dt>WhatsApp</dt><dd>{{ $user->phone ?? '—' }}</dd></div>
            <div><dt>Jenis kelamin</dt><dd>{{ $user->gender === 'ikhwan' ? 'Laki-laki' : ($user->gender === 'akhwat' ? 'Perempuan' : '—') }}</dd></div>
            <div><dt>Kontak darurat</dt><dd>{{ $user->emergency_name ?? '—' }} ({{ $user->emergency_relation ?? '—' }}) &middot; {{ $user->emergency_phone ?? '—' }}</dd></div>
            <div><dt>Paket</dt><dd>{{ $order->plan->name }}</dd></div>
            @if ($isVisit && $order->visit_date)
              <div><dt>Tanggal kunjungan</dt><dd>{{ $order->visit_date->translatedFormat('d F Y') }}</dd></div>
            @endif
            <div><dt>Kode check-in</dt><dd>{{ $order->checkin_code }}</dd></div>
          </dl>

          @if ($isVisit && $isUnpaid)
            <div class="co-alert co-alert-warn" style="margin-top:16px;">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
              <div>
                <strong>Tiket visit tidak bisa diubah tanggalnya.</strong>
                Berlaku hanya pada {{ $order->visit_date?->translatedFormat('d F Y') ?? 'tanggal pembelian' }}.
                Kalau tidak datang, tiket hangus.
              </div>
            </div>
          @endif

          <p class="ord-help" style="margin-top:14px;">
            Tunjukkan halaman ini (atau QR di atas) ke resepsionis AQWA Gym untuk verifikasi dan pembayaran tunai.
          </p>

          @if (auth()->user()?->is_admin)
            <form method="POST" action="{{ route('checkout.verifyCash', $order->reference) }}" style="margin-top:14px;">
              @csrf
              <label class="claim-field">
                <span>Nama petugas verifikasi</span>
                <input type="text" name="verified_by_name" value="{{ auth()->user()->name }}" required>
              </label>
              <label class="claim-field">
                <span>Catatan <em>(opsional)</em></span>
                <textarea name="note" placeholder="Contoh: dibayar tunai di resepsionis">{{ $order->admin_note }}</textarea>
              </label>
              <button class="btn btn-solid btn-block" type="submit">Verifikasi Pembayaran Tunai</button>
            </form>
          @endif
        </div>
      @endif

      {{-- ============ TRANSFER BANK ============ --}}
      @if ($isManualBank && $isUnpaid)
        <div class="pay-panel">
          <div class="pay-panel-top">
            <p class="pay-kicker">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10h18"/><path d="M5 10V6.5L12 3l7 3.5V10"/><path d="M5 10v9"/><path d="M19 10v9"/><path d="M3 19h18"/></svg>
              Transfer bank
            </p>

            <div class="pay-method">
              @if ($paymentMethod?->logo_exists)
                <span class="pay-method-logo">
                  <img src="{{ $paymentMethod->logo_url }}" alt="{{ $bankName }}">
                </span>
              @endif
              <div>
                <p class="pay-method-name">{{ $bankName }}</p>
                <p class="pay-method-sub">a.n. {{ $bankHolder }}</p>
              </div>
            </div>

            <div class="pay-rows">
              <div class="pay-row">
                <div class="pay-row-main">
                  <p class="pay-row-label">Nomor rekening</p>
                  <p class="pay-row-value" id="valAccount">{{ $bankNumber }}</p>
                </div>
                <button type="button" class="copy-btn" data-copy="{{ $bankNumber }}" data-label="Nomor rekening">
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></svg>
                  Salin
                </button>
              </div>

              <div class="pay-row">
                <div class="pay-row-main">
                  <p class="pay-row-label">Kode unik</p>
                  <p class="pay-row-value">{{ $codeText }}</p>
                </div>
                <button type="button" class="copy-btn" data-copy="{{ $codeText }}" data-label="Kode unik">
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></svg>
                  Salin
                </button>
              </div>
            </div>
          </div>

          <div class="pay-amount">
            <div>
              <p class="pay-amount-label">Total transfer</p>
              <p class="pay-amount-value">{{ $totalText }}</p>
            </div>
            <button type="button" class="copy-btn" data-copy="{{ $order->total }}" data-label="Nominal">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></svg>
              Salin nominal
            </button>
          </div>

          <p class="pay-note">
            Transfer <strong>tepat sampai 3 digit terakhir</strong> (kode unik
            <strong>{{ $codeText }}</strong>) supaya pembayaranmu bisa diverifikasi otomatis.
          </p>
        </div>
      @endif

      {{-- ============ QRIS ============ --}}
      @if ($isQris && $isUnpaid)
        <div class="pay-panel">
          <div class="pay-panel-top">
            <p class="pay-kicker">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><path d="M14 14h3v3h-3z"/><path d="M20 14v3"/><path d="M14 20h3"/><path d="M20 20h1"/></svg>
              Scan QRIS
            </p>

            <div class="pay-method">
              @if ($paymentMethod?->logo_exists)
                <span class="pay-method-logo">
                  <img src="{{ $paymentMethod->logo_url }}" alt="QRIS">
                </span>
              @endif
              <div>
                <p class="pay-method-name">{{ $qrisMerchant }}</p>
                <p class="pay-method-sub">Satu QRIS untuk semua aplikasi</p>
              </div>
            </div>
          </div>

          <div class="qris-frame">
            @if ($qrisUrl)
              <img id="qrisImage" src="{{ $qrisUrl }}" alt="QRIS {{ $qrisMerchant }}">
            @else
              <div class="qris-placeholder">
                <strong>QR belum tersedia</strong>
                <span>Hubungi admin via WhatsApp untuk mendapatkan QR pembayaran.</span>
              </div>
            @endif
          </div>

          <div class="pay-amount">
            <div>
              <p class="pay-amount-label">Total bayar</p>
              <p class="pay-amount-value">{{ $totalText }}</p>
            </div>
            <button type="button" class="copy-btn" data-copy="{{ $order->total }}" data-label="Nominal">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></svg>
              Salin nominal
            </button>
          </div>

          @if ($qrisUrl)
            <div class="qris-actions">
              <a class="btn btn-line btn-sm" href="{{ $qrisUrl }}" download="QRIS-{{ $order->reference }}.png" target="_blank" rel="noopener">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="M7 11l5 5 5-5"/><path d="M4 21h16"/></svg>
                Download QR
              </a>
            </div>
          @endif

          <p class="pay-note">
            {{ $paymentMethod?->instructions ?? $qrisStatic['note'] ?? 'Scan dengan aplikasi bank atau e-wallet apa pun yang mendukung QRIS.' }}
            <br>Nominal sudah termasuk kode unik <strong>{{ $codeText }}</strong> agar pembayaranmu mudah dicocokkan.
          </p>
        </div>
      @endif

      {{-- ============ TRIPAY ============ --}}
      @if ($isTripay && $order->checkout_url && $isUnpaid)
        <div class="pay-panel">
          <div class="pay-panel-top">
            <p class="pay-kicker">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13 2L4.5 13.5H11l-1 8.5 8.5-11.5H12z"/></svg>
              Pembayaran instan
            </p>
            <div class="pay-method">
              <div>
                <p class="pay-method-name">{{ $paymentMethod?->name ?? 'Payment Gateway' }}</p>
                <p class="pay-method-sub">Terverifikasi otomatis</p>
              </div>
            </div>
          </div>

          <div class="pay-amount">
            <div>
              <p class="pay-amount-label">Total bayar</p>
              <p class="pay-amount-value">{{ $totalText }}</p>
            </div>
          </div>

          <p class="pay-note">
            Selesaikan pembayaran di halaman payment gateway. Membership aktif otomatis
            setelah pembayaran terkonfirmasi.
          </p>
        </div>

        <div class="ord-card" style="margin-top:var(--tight);">
          <a class="btn btn-solid btn-block" href="{{ $order->checkout_url }}" target="_blank" rel="noopener">
            Buka halaman pembayaran
          </a>
        </div>
      @endif

      {{-- ============ KONFIRMASI ============ --}}
      @if ($isUnpaid && ! $isTripay && ! $isCash && ! $isKpk)
        <div class="ord-card">
          <p class="ord-label">Konfirmasi pembayaran</p>

          @if ($order->claimed_paid_at)
            <div class="claim-done">
              <span class="claim-done-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
              </span>
              <div>
                <strong>Konfirmasi sudah dikirim</strong>
                <p>
                  Dikirim {{ $order->claimed_paid_at->diffForHumans() }}.
                  Admin akan memverifikasi pembayaranmu, lalu membership aktif otomatis.
                </p>
              </div>
            </div>

            <details class="claim-again">
              <summary>Kirim ulang / ganti bukti transfer</summary>

              <form method="POST" action="{{ route('checkout.claim', $order->reference) }}" enctype="multipart/form-data" class="claim-form" style="margin-top:12px">
                @csrf

                <label class="claim-field">
                  <span>Bukti transfer <em>(opsional)</em></span>
                  <input type="file" name="proof" accept="image/*">
                </label>

                <label class="claim-field">
                  <span>Catatan untuk admin <em>(opsional)</em></span>
                  <textarea name="note" placeholder="Contoh: transfer dari rekening BCA a.n. Ahmad">{{ $order->admin_note }}</textarea>
                </label>

                <button class="btn btn-solid btn-block" type="submit" data-label="Kirim ulang konfirmasi">Kirim ulang konfirmasi</button>
              </form>
            </details>
          @else
            <form method="POST" action="{{ route('checkout.claim', $order->reference) }}" enctype="multipart/form-data" class="claim-form">
              @csrf

              <label class="claim-field">
                <span>Bukti transfer <em>(opsional)</em></span>
                <input type="file" name="proof" accept="image/*">
                <p class="claim-hint">
                  <strong>Upload bukti mempercepat verifikasi.</strong> Tanpa bukti, admin akan mengecek mutasi secara manual.
                </p>
              </label>

              <label class="claim-field">
                <span>Catatan untuk admin <em>(opsional)</em></span>
                <textarea name="note" placeholder="Contoh: transfer dari rekening BCA a.n. Ahmad">{{ $order->admin_note }}</textarea>
              </label>

              <button class="btn btn-solid btn-block" type="submit" data-label="Saya sudah bayar">Saya sudah bayar</button>
            </form>
          @endif

          <div class="ord-help">
            Ada kendala atau salah transfer?
            <a href="https://wa.me/{{ config('aqwa.whatsapp') }}?text={{ urlencode('Halo AQWA, saya ada kendala pembayaran untuk pesanan '.$order->reference.' sebesar Rp'.number_format($order->total, 0, ',', '.')) }}" target="_blank" rel="noopener">
              Hubungi admin via WhatsApp
            </a>
          </div>
        </div>
      @endif

      @if ($order->status === 'failed')
        <div class="ord-card" style="border-color:#e5b4b4;background:#fff8f8">
          <p class="ord-label" style="color:#8a1c1c">Pesanan ditolak</p>
          <p style="margin:0 0 12px;font-size:.9rem;line-height:1.6;color:var(--body);">
            Pesanan ini tidak bisa diproses. Silakan buat pesanan baru.
          </p>

          @if ($order->admin_note)
            <div style="padding:12px 14px;border-radius:10px;background:#fff;border:1px solid #e5b4b4;margin-bottom:14px">
              <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#8a1c1c;margin-bottom:4px">
                Alasan dari admin
              </small>
              <span style="font-size:.86rem;line-height:1.6;color:var(--body)">{{ $order->admin_note }}</span>
            </div>
          @endif

          @if ($isKpk)
            <p style="margin:0 0 14px;font-size:.82rem;line-height:1.6;color:var(--muted)">
              Kalau masalahnya NIK atau hubungan keluarga, admin AQWA bisa
              memperbaikinya langsung — kamu <strong>tidak perlu checkout ulang</strong>.
              Hubungi admin lewat
              <a href="https://wa.me/{{ config('aqwa.whatsapp') }}" target="_blank" rel="noopener"
                 style="color:var(--violet);font-weight:700">WhatsApp</a>,
              atau lihat status relasi di halaman
              <a href="{{ route('member.kpk') }}" style="color:var(--violet);font-weight:700">KPK Karyawan</a>.
            </p>
          @endif

          <a class="btn btn-solid btn-block" href="{{ route('checkout.index') }}">Buat pesanan baru</a>
        </div>
      @endif

      @if ($order->status === 'paid')
        <div class="ord-card">
          <p class="ord-label">Pembayaran diterima</p>
          <p style="margin:0 0 16px;font-size:.9rem;line-height:1.6;color:var(--body);">
            @if ($isVisit)
              Kunjungan kamu sudah terverifikasi. Tunjukkan kode check-in di resepsionis saat datang.
            @elseif ($isKpk)
              Membership kamu sudah aktif. Nilai membership ini dibebankan ke
              <strong>KPK</strong> dan akan dipotong dari gaji karyawan pada bulan berikutnya.
            @else
              Membership kamu sudah aktif. Kartu member bisa dilihat di dashboard.
            @endif
          </p>

          @if ($isKpk)
            <dl class="ord-list" style="margin-bottom:16px">
              <div><dt>Metode</dt><dd>KPK (Kredit Pembelanjaan Karyawan)</dd></div>
              <div><dt>NIK</dt><dd><strong>{{ $order->employee_nik }}</strong></dd></div>
              <div><dt>Nama karyawan</dt><dd>{{ $order->employee_name ?? '—' }}</dd></div>
              <div><dt>Periode tagihan</dt><dd>{{ $order->kpk_period ?? '—' }}</dd></div>
              <div><dt>Nilai dibebankan</dt><dd>{{ $totalText }}</dd></div>
            </dl>
          @endif

          <a class="btn btn-solid btn-block" href="{{ route('dashboard') }}">Buka dashboard</a>
        </div>
      @endif
    </div>

    <aside>
      <div class="ord-card">
        <p class="ord-label">Rincian</p>
        <dl class="ord-list">
          <div><dt>Paket</dt><dd>{{ $order->plan->name }}</dd></div>
          <div><dt>Durasi</dt><dd>{{ $order->plan->duration_label }}</dd></div>
          @if ($isVisit && $order->visit_date)
            <div><dt>Tanggal kunjungan</dt><dd>{{ $order->visit_date->translatedFormat('d F Y') }}</dd></div>
          @endif
          <div><dt>Harga paket</dt><dd>Rp{{ number_format($order->base_amount ?? $order->amount, 0, ',', '.') }}</dd></div>
          @if ($order->discount > 0)
            <div class="is-discount"><dt>Voucher {{ $order->voucher_code }}</dt><dd>− Rp{{ number_format($order->discount, 0, ',', '.') }}</dd></div>
          @endif
          @if ($order->fee > 0)
            <div><dt>Biaya admin</dt><dd>Rp{{ number_format($order->fee, 0, ',', '.') }}</dd></div>
          @endif
          @if ($order->unique_code)
            <div><dt>Kode unik</dt><dd>{{ $codeText }}</dd></div>
          @endif
          <div class="ord-total"><dt>Total</dt><dd>{{ $totalText }}</dd></div>
        </dl>
      </div>

      @php $paidRows = $order->orderPayments->where('status', 'paid'); @endphp
      @if ($paidRows->count())
        <div class="ord-card">
          <p class="ord-label">Pembayaran</p>
          <dl class="ord-list">
            @foreach ($paidRows as $pay)
              <div>
                <dt>
                  {{ $pay->method_label }}
                  @if ($pay->paid_at)
                    <br><small style="color:var(--muted);font-size:.78rem">{{ $pay->paid_at->translatedFormat('d M Y') }}</small>
                  @endif
                </dt>
                <dd>Rp{{ number_format($pay->amount, 0, ',', '.') }}</dd>
              </div>
            @endforeach

            <div class="ord-total"><dt>Sudah dibayar</dt><dd>Rp{{ number_format($order->paid_total, 0, ',', '.') }}</dd></div>

            @if ($order->outstanding > 0)
              <div style="color:#a33"><dt>Sisa tagihan</dt><dd>Rp{{ number_format($order->outstanding, 0, ',', '.') }}</dd></div>
            @elseif ($order->overpaid > 0)
              <div><dt>Kelebihan bayar</dt><dd>Rp{{ number_format($order->overpaid, 0, ',', '.') }}</dd></div>
            @endif
          </dl>
        </div>
      @endif

      <div class="ord-card">
        <p class="ord-label">Status</p>
        <dl class="ord-list">
          <div><dt>Dibuat</dt><dd>{{ $order->created_at->translatedFormat('d M Y, H:i') }}</dd></div>
          @if ($order->expires_at)
            <div><dt>Batas bayar</dt><dd>{{ $order->expires_at->translatedFormat('d M Y, H:i') }}</dd></div>
          @endif
          @if ($order->claimed_paid_at)
            <div><dt>Dikonfirmasi</dt><dd>{{ $order->claimed_paid_at->translatedFormat('d M Y, H:i') }}</dd></div>
          @endif
          @if ($order->paid_at)
            <div><dt>Lunas</dt><dd>{{ $order->paid_at->translatedFormat('d M Y, H:i') }}</dd></div>
          @endif
        </dl>
      </div>
    </aside>
  </div>
</section>

<div class="ord-toast" id="ordToast" role="status" aria-live="polite"></div>
@endsection

@push('scripts')
<script>
(function () {
  var toast = document.getElementById('ordToast');
  var toastTimer = null;

  function showToast(text) {
    if (!toast) return;
    toast.textContent = text;
    toast.classList.add('is-visible');
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(function () {
      toast.classList.remove('is-visible');
    }, 2000);
  }

  function fallbackCopy(text) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.top = '-1000px';
    document.body.appendChild(ta);
    ta.select();
    var ok = false;
    try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
    document.body.removeChild(ta);
    return ok;
  }

  Array.prototype.forEach.call(document.querySelectorAll('.copy-btn'), function (btn) {
    btn.addEventListener('click', function () {
      var raw = btn.dataset.copy || '';
      var label = btn.dataset.label || 'Data';
      var text = String(raw);

      function done(ok) {
        if (!ok) { showToast('Gagal menyalin. Salin manual: ' + text); return; }
        var original = btn.innerHTML;
        btn.classList.add('is-done');
        btn.innerHTML = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg> Tersalin';
        showToast(label + ' disalin');
        window.setTimeout(function () {
          btn.classList.remove('is-done');
          btn.innerHTML = original;
        }, 1800);
      }

      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(function () { done(true); })
          .catch(function () { done(fallbackCopy(text)); });
      } else {
        done(fallbackCopy(text));
      }
    });
  });
})();
</script>
@endpush
