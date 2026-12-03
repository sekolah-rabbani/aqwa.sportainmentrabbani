@extends('layouts.app')

@section('title', 'Checkout — AQWA Gym & Fitness Center')

@push('head')
<style>
  .co-wrap { padding: clamp(20px, 3vw, 40px) 0 clamp(40px, 6vw, 64px); }
  .co-head { max-width: 720px; margin-bottom: clamp(22px, 3vw, 32px); }
  .co-head .section-sub { margin-top: 12px; }

  .co-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.35fr) minmax(0, .85fr);
    gap: clamp(18px, 2.6vw, 28px);
    align-items: start;
  }
  @media (max-width: 900px) { .co-grid { grid-template-columns: 1fr; } }

  .co-card {
    background: #fff; border-radius: var(--r);
    box-shadow: 0 0 0 1px rgba(10,10,10,.05), 0 2px 24px rgba(10,10,10,.05);
    padding: clamp(20px, 2.6vw, 28px);
  }
  .co-card + .co-card { margin-top: var(--tight); }

  .co-step-label {
    display: flex; align-items: center; gap: 9px;
    margin-bottom: 16px;
    font-size: .74rem; font-weight: 700; letter-spacing: .1em; text-transform: uppercase;
    color: var(--mut);
  }
  .co-step-num {
    display: inline-flex; align-items: center; justify-content: center;
    width: 22px; height: 22px; border-radius: 50%;
    font-size: .7rem; letter-spacing: 0;
    background: var(--navy); color: #fff;
  }

  /* plans */
  .co-plans { display: flex; flex-direction: column; gap: 10px; }
  .co-plan { position: relative; display: block; }
  .co-plan input { position: absolute; opacity: 0; pointer-events: none; }
  .co-plan-body {
    display: flex; align-items: center; gap: 14px;
    padding: 15px 18px; border-radius: 14px;
    background: var(--paper); box-shadow: inset 0 0 0 1px rgba(10,10,10,.09);
    cursor: pointer; transition: all .25s var(--ease);
  }
  .co-plan-radio {
    flex: 0 0 auto; width: 18px; height: 18px; border-radius: 50%;
    box-shadow: inset 0 0 0 1.5px rgba(10,10,10,.25);
    transition: all .22s var(--ease);
  }
  .co-plan-main { flex: 1; display: flex; flex-direction: column; gap: 2px; }
  .co-plan-name { font-size: .95rem; font-weight: 700; }
  .co-plan-meta { font-size: .78rem; color: var(--mut); }
  .co-plan-price { font-size: 1.05rem; font-weight: 700; font-variant-numeric: tabular-nums; }
  .co-plan input:checked + .co-plan-body {
    background: #fff; box-shadow: inset 0 0 0 2px var(--navy), 0 8px 22px rgba(17,16,48,.1);
  }
  .co-plan input:checked + .co-plan-body .co-plan-radio {
    box-shadow: inset 0 0 0 5px var(--navy); background: var(--yellow);
  }

  /* payment method groups */
  .co-method-group + .co-method-group { margin-top: 18px; }
  .co-method-group-title {
    display: flex; align-items: center; gap: 8px;
    margin-bottom: 10px;
    font-size: .72rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase;
    color: var(--mut);
  }
  .co-method-group-title::after {
    content: ""; flex: 1; height: 1px; background: var(--line);
  }
  .co-method-list { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 10px; }
  @media (max-width: 620px) { .co-method-list { grid-template-columns: 1fr; } }

  .co-method { position: relative; display: block; }
  .co-method input { position: absolute; opacity: 0; pointer-events: none; }
  .co-method-body {
    display: flex; align-items: center; gap: 12px;
    height: 100%; padding: 13px 15px;
    border-radius: 14px; background: var(--paper);
    box-shadow: inset 0 0 0 1px rgba(10,10,10,.09);
    cursor: pointer; transition: all .25s var(--ease);
  }
  .co-method-logo {
    flex: 0 0 auto; width: 46px; height: 32px;
    display: flex; align-items: center; justify-content: center;
    border-radius: 7px; background: #fff;
    box-shadow: 0 0 0 1px rgba(10,10,10,.07);
    font-size: .58rem; font-weight: 800; letter-spacing: -.02em;
    color: var(--navy); text-align: center; line-height: 1.1;
    overflow: hidden;
  }
  .co-method-logo img { max-width: 100%; max-height: 100%; object-fit: contain; }
  .co-method-text { display: flex; flex-direction: column; gap: 1px; min-width: 0; }
  .co-method-name { font-size: .86rem; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .co-method-fee { font-size: .72rem; color: var(--mut); font-variant-numeric: tabular-nums; }
  .co-method input:checked + .co-method-body {
    background: #fff;
    box-shadow: inset 0 0 0 2px var(--navy), 0 8px 20px rgba(17,16,48,.1);
  }
  .co-method input:disabled + .co-method-body { opacity: .45; cursor: not-allowed; }
  .co-method-badge {
    position: absolute; top: -6px; right: 8px; z-index: 2;
    padding: 2px 8px; border-radius: 999px;
    font-size: .58rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase;
    background: var(--yellow); color: var(--navy);
  }
  .co-method-badge--off { background: #e5e5e8; color: var(--mut); }

  /* account + profile */
  .co-account { display: flex; flex-direction: column; gap: 14px; }
  .co-account-toggle {
    display: flex; align-items: flex-start; gap: 11px;
    padding: 14px 16px; border-radius: 14px;
    background: #f0f4ff; box-shadow: inset 0 0 0 1px rgba(31,42,99,.14);
    font-size: .86rem; line-height: 1.5; cursor: pointer;
  }
  .co-account-toggle input { width: 18px; height: 18px; margin-top: 2px; accent-color: var(--navy); flex: 0 0 auto; }
  .co-fields { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 12px; }
  .co-fields .span-2 { grid-column: 1 / -1; }
  @media (max-width: 560px) { .co-fields { grid-template-columns: 1fr; } }
  .co-field { display: flex; flex-direction: column; gap: 6px; }
  .co-field > span { font-size: .8rem; font-weight: 700; color: var(--body); }
  .co-field > span em { font-style: normal; font-weight: 500; color: var(--mut); }
  .co-field input, .co-field select, .co-field textarea {
    width: 100%; padding: 11px 13px;
    font: inherit; font-size: .92rem; color: var(--ink);
    background: var(--paper); border: 1px solid rgba(10,10,10,.1); border-radius: 11px;
  }
  .co-field textarea { resize: vertical; min-height: 70px; }
  .co-field input:focus, .co-field select:focus, .co-field textarea:focus {
    outline: none; background: #fff; border-color: var(--navy);
    box-shadow: 0 0 0 3px rgba(17,16,48,.1);
  }

  .co-gender { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 10px; }
  @media (max-width: 520px) { .co-gender { grid-template-columns: 1fr; } }
  .co-gender-opt { position: relative; }
  .co-gender-opt input { position: absolute; opacity: 0; pointer-events: none; }
  .co-gender-body {
    display: flex; align-items: center; gap: 11px;
    padding: 12px 14px; border-radius: 13px;
    background: var(--paper); box-shadow: inset 0 0 0 1px rgba(10,10,10,.09);
    cursor: pointer; transition: all .25s var(--ease);
  }
  .co-gender-icon {
    flex: 0 0 auto; width: 34px; height: 34px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    background: #fff; box-shadow: 0 0 0 1px rgba(10,10,10,.07); color: var(--mut);
    transition: all .25s var(--ease);
  }
  .co-gender-text { display: flex; flex-direction: column; gap: 1px; }
  .co-gender-title { font-size: .86rem; font-weight: 700; }
  .co-gender-sub { font-size: .72rem; color: var(--mut); }
  .co-gender-opt input:checked + .co-gender-body {
    background: #fff; box-shadow: inset 0 0 0 2px var(--navy), 0 8px 20px rgba(17,16,48,.1);
  }
  .co-gender-opt input:checked + .co-gender-body .co-gender-icon {
    background: var(--navy); color: var(--yellow);
  }

  .co-choices { display: flex; flex-wrap: wrap; gap: 8px; }
  .co-choice { position: relative; }
  .co-choice input { position: absolute; opacity: 0; pointer-events: none; }
  .co-choice span {
    display: inline-flex; align-items: center; gap: 7px;
    padding: 9px 14px; border-radius: 11px;
    font-size: .82rem; font-weight: 600; color: var(--body);
    background: var(--paper); box-shadow: inset 0 0 0 1px rgba(10,10,10,.1);
    cursor: pointer; transition: all .22s var(--ease);
  }
  .co-choice span::before {
    content: ""; width: 13px; height: 13px; border-radius: 4px;
    box-shadow: inset 0 0 0 1.5px rgba(10,10,10,.25);
  }
  .co-choice input:checked + span { background: var(--navy); color: #fff; box-shadow: inset 0 0 0 1px var(--navy); }
  .co-choice input:checked + span::before {
    background: var(--yellow);
    box-shadow: inset 0 0 0 1px var(--navy);
    background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'><path d='M3.5 8.5l3 3 6-6.5' fill='none' stroke='%23111030' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'/></svg>");
    background-repeat: no-repeat; background-position: center; background-size: 10px;
  }

  /* single-choice (radio): round indicator */
  .co-choices--single .co-choice span::before {
    border-radius: 50%;
    box-shadow: inset 0 0 0 1.5px rgba(10,10,10,.25);
  }
  .co-choices--single .co-choice input:checked + span::before {
    border-radius: 50%;
    background: var(--yellow);
    box-shadow: inset 0 0 0 1px var(--navy);
    background-image: none;
  }

  .co-pw { position: relative; }
  .co-pw input { padding-right: 44px !important; }
  .co-pw-toggle {
    position: absolute; right: 5px; top: 50%; transform: translateY(-50%);
    width: 32px; height: 32px; border-radius: 8px;
    display: inline-flex; align-items: center; justify-content: center;
    color: var(--mut);
  }
  .co-pw-toggle:hover { color: var(--ink); background: rgba(10,10,10,.05); }

  .co-terms {
    max-height: 220px; overflow-y: auto;
    padding: 14px 16px; border-radius: 12px;
    background: var(--paper); box-shadow: inset 0 0 0 1px rgba(10,10,10,.08);
    font-size: .78rem; line-height: 1.6; color: var(--body);
  }
  .co-terms h4 { font-size: .8rem; font-weight: 700; margin: 12px 0 6px; color: var(--ink); }
  .co-terms h4:first-child { margin-top: 0; }
  .co-terms ol, .co-terms ul { margin: 0 0 8px; padding-left: 18px; }
  .co-terms li { margin-bottom: 4px; }

  .co-terms-check {
    display: flex; align-items: flex-start; gap: 10px;
    margin-top: 12px; padding: 13px 15px; border-radius: 12px;
    background: #fff8e1; box-shadow: inset 0 0 0 1px rgba(253,207,10,.5);
    font-size: .82rem; line-height: 1.5; cursor: pointer;
  }
  .co-terms-check input { width: 17px; height: 17px; margin-top: 2px; accent-color: var(--navy); flex: 0 0 auto; }

  /* summary */
  .co-summary { position: sticky; top: 92px; }
  .co-summary-title { font-size: .74rem; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: var(--mut); margin-bottom: 14px; }
  .co-sum-row { display: flex; justify-content: space-between; gap: 14px; padding: 8px 0; font-size: .9rem; }
  .co-sum-row dt { color: var(--mut); }
  .co-sum-row dd { margin: 0; font-weight: 600; font-variant-numeric: tabular-nums; text-align: right; }
  .co-sum-row--discount dd { color: #1c6b3a; }

  .co-voucher { margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--line); }
  .co-voucher-label { font-size: .78rem; font-weight: 700; color: var(--body); margin-bottom: 8px; display: block; }
  .co-voucher-row { display: flex; gap: 8px; }
  .co-voucher-row input {
    flex: 1; min-width: 0;
    padding: 11px 13px; font: inherit; font-size: .88rem;
    text-transform: uppercase; letter-spacing: .06em;
    background: var(--paper); border: 1px solid rgba(10,10,10,.1); border-radius: 11px;
  }
  .co-voucher-row input:focus {
    outline: none; background: #fff; border-color: var(--navy);
    box-shadow: 0 0 0 3px rgba(17,16,48,.1);
  }
  .co-voucher-row button {
    flex: 0 0 auto; padding: 0 16px; border-radius: 11px;
    font-size: .82rem; font-weight: 700;
    background: var(--navy); color: #fff;
  }
  .co-voucher-row button:disabled { opacity: .55; cursor: default; }
  .co-voucher-msg { margin-top: 8px; font-size: .78rem; line-height: 1.5; }
  .co-voucher-msg.is-ok { color: #1c6b3a; }
  .co-voucher-msg.is-error { color: #8a1c1c; }
  .co-voucher-applied {
    display: flex; align-items: center; justify-content: space-between; gap: 10px;
    margin-top: 8px; padding: 10px 12px; border-radius: 11px;
    background: #e6f6ec; font-size: .82rem; color: #1c6b3a;
  }
  .co-voucher-applied[hidden] { display: none !important; }
  .co-voucher-applied button { font-size: .74rem; font-weight: 700; color: #8a1c1c; text-decoration: underline; }

  .co-sum-total {
    display: flex; justify-content: space-between; align-items: baseline; gap: 14px;
    margin-top: 10px; padding-top: 14px; border-top: 1px solid var(--line);
  }
  .co-sum-total span { font-size: .9rem; color: var(--mut); }
  .co-sum-total strong { font-size: 1.5rem; font-weight: 700; font-variant-numeric: tabular-nums; }
  .co-sum-note { margin-top: 10px; font-size: .76rem; line-height: 1.5; color: var(--mut); }
  .co-summary .btn { margin-top: 18px; }
  .co-help { margin-top: 14px; font-size: .78rem; line-height: 1.5; color: var(--mut); text-align: center; }
  .co-help a { color: var(--ink); font-weight: 700; text-decoration: underline; text-underline-offset: 3px; }

  .co-extra { display: none; }
  .co-extra.is-visible { display: block; }
</style>
@endpush

@section('content')
<section class="co-wrap">
  <div class="co-head">
    <p class="kicker">Checkout</p>
    <h1 class="section-heading">Pilih paket &amp; cara bayar</h1>
    <p class="section-sub">Bayar online lewat payment gateway, atau transfer manual dengan kode unik.</p>
  </div>

  @if (session('status'))
    <div class="alert alert-info">{{ session('status') }}</div>
  @endif
  @if ($errors->any())
    <div class="alert alert-error">
      <strong style="display:block;margin-bottom:6px;">Ada yang perlu diperbaiki:</strong>
      <ul style="margin:0;padding-left:18px;">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form method="POST" action="{{ route('checkout.store') }}" class="co-grid" id="coForm" enctype="multipart/form-data">
    @csrf

    <div>
      {{-- 1. PAKET --}}
      <div class="co-card">
        <p class="co-step-label"><span class="co-step-num">1</span> Pilih paket</p>
        <div class="co-plans">
          @foreach ($plans as $plan)
            <label class="co-plan">
              <input type="radio" name="plan" value="{{ $plan->code }}"
                     @checked($selected && $selected->id === $plan->id) required>
              <span class="co-plan-body">
                <span class="co-plan-radio" aria-hidden="true"></span>
                <span class="co-plan-main">
                  <span class="co-plan-name">{{ $plan->name }}</span>
                  <span class="co-plan-meta">{{ $plan->duration_months }} bulan &middot; Rp{{ number_format($plan->price_per_month, 0, ',', '.') }}/bulan</span>
                </span>
                <span class="co-plan-price">Rp{{ number_format($plan->price, 0, ',', '.') }}</span>
              </span>
            </label>
          @endforeach
        </div>
      </div>

      {{-- 2. AKUN + PROFIL --}}
      <div class="co-card">
        <p class="co-step-label"><span class="co-step-num">2</span> Akun member</p>

        @auth
          <div class="co-account">
            <p style="margin:0;font-size:.9rem;line-height:1.6;color:var(--body);">
              Kamu masuk sebagai <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->email }}).
              Membership akan otomatis tersimpan di akun ini.
            </p>
          </div>
        @else
          <div class="co-account">
            <label class="co-account-toggle">
              <input type="checkbox" name="create_account" value="1" id="createAccount" @checked(old('create_account'))>
              <span>
                <strong>Buat akun sekarang</strong> — supaya membership, riwayat pembayaran, dan kartu member tersimpan.
                Sudah punya akun? <a href="{{ route('login') }}" style="font-weight:700;text-decoration:underline;">Masuk dulu</a>.
              </span>
            </label>

            <div id="accountBlock" style="display:none;">
              <div class="co-fields">
                <label class="co-field span-2">
                  <span>Nama lengkap</span>
                  <input type="text" name="name" value="{{ old('name') }}" autocomplete="name">
                </label>
                <label class="co-field">
                  <span>Email</span>
                  <input type="email" name="email" value="{{ old('email') }}" autocomplete="email">
                </label>
                <label class="co-field">
                  <span>Nomor WhatsApp</span>
                  <input type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel">
                </label>
                <label class="co-field">
                  <span>Password</span>
                  <span class="co-pw">
                    <input type="password" name="password" id="coPw1" autocomplete="new-password">
                    <button type="button" class="co-pw-toggle" data-target="coPw1" aria-label="Tampilkan password">
                      <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                  </span>
                </label>
                <label class="co-field">
                  <span>Ulangi password</span>
                  <span class="co-pw">
                    <input type="password" name="password_confirmation" id="coPw2" autocomplete="new-password">
                    <button type="button" class="co-pw-toggle" data-target="coPw2" aria-label="Tampilkan password">
                      <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                  </span>
                </label>
              </div>

              <div class="co-field span-2" style="margin-top:14px;">
                <span>Jenis kelamin <em>*</em></span>
                <div class="co-gender">
                  <label class="co-gender-opt">
                    <input type="radio" name="gender" value="ikhwan" @checked(old('gender') === 'ikhwan')>
                    <span class="co-gender-body">
                      <span class="co-gender-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.5"/><path d="M5 21v-1a7 7 0 0 1 14 0v1"/></svg>
                      </span>
                      <span class="co-gender-text">
                        <span class="co-gender-title">Ikhwan</span>
                        <span class="co-gender-sub">Gym tanggal ganjil</span>
                      </span>
                    </span>
                  </label>
                  <label class="co-gender-opt">
                    <input type="radio" name="gender" value="akhwat" @checked(old('gender') === 'akhwat')>
                    <span class="co-gender-body">
                      <span class="co-gender-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8.5" r="3.5"/><path d="M12 12v9"/><path d="M8.5 17.5h7"/></svg>
                      </span>
                      <span class="co-gender-text">
                        <span class="co-gender-title">Akhwat</span>
                        <span class="co-gender-sub">Gym tanggal genap</span>
                      </span>
                    </span>
                  </label>
                </div>
                <p style="margin:6px 0 0;font-size:.76rem;line-height:1.5;color:var(--mut);">
                  Jenis kelamin menentukan jadwal gym: Ikhwan di tanggal ganjil, Akhwat di tanggal genap.
                </p>
              </div>

              <div class="co-fields" style="margin-top:14px;">
                <label class="co-field">
                  <span>Berat badan (kg)</span>
                  <input type="number" name="weight_kg" value="{{ old('weight_kg') }}" min="25" max="300" step="0.1">
                </label>
                <label class="co-field">
                  <span>Tinggi badan (cm)</span>
                  <input type="number" name="height_cm" value="{{ old('height_cm') }}" min="100" max="250" step="0.1">
                </label>
                <label class="co-field span-2">
                  <span>Alamat tinggal</span>
                  <textarea name="address" placeholder="Jalan, nomor, kelurahan, kecamatan, kota">{{ old('address') }}</textarea>
                </label>
              </div>

              {{-- KESEHATAN --}}
              <div class="co-field span-2" style="margin-top:18px;">
                <span>Kondisi kesehatan khusus <em>*</em></span>
                <div class="co-choices">
                  <label class="co-choice"><input type="checkbox" name="health_conditions[]" value="tidak_ada" @checked(in_array('tidak_ada', (array) old('health_conditions', [])))><span>Tidak ada</span></label>
                  <label class="co-choice"><input type="checkbox" name="health_conditions[]" value="riwayat_cedera" @checked(in_array('riwayat_cedera', (array) old('health_conditions', [])))><span>Riwayat cedera</span></label>
                  <label class="co-choice"><input type="checkbox" name="health_conditions[]" value="penyakit_jantung" @checked(in_array('penyakit_jantung', (array) old('health_conditions', [])))><span>Penyakit jantung</span></label>
                  <label class="co-choice"><input type="checkbox" name="health_conditions[]" value="asma" @checked(in_array('asma', (array) old('health_conditions', [])))><span>Asma</span></label>
                  <label class="co-choice"><input type="checkbox" name="health_conditions[]" value="lainnya" id="coHealthLainnya" @checked(in_array('lainnya', (array) old('health_conditions', [])))><span>Lainnya</span></label>
                </div>
              </div>

              <label class="co-field co-extra" id="coHealthNotesWrap" style="margin-top:10px;">
                <span>Jelaskan kondisi lainnya <em>*</em></span>
                <textarea name="health_notes" id="coHealthNotes">{{ old('health_notes') }}</textarea>
              </label>

              <div class="co-field" style="margin-top:14px;">
                <span>Sedang mengonsumsi obat-obatan? <em>*</em></span>
                <div class="co-choices co-choices--single">
                  <label class="co-choice"><input type="radio" name="on_medication" value="1" @checked(old('on_medication') === '1')><span>Ya</span></label>
                  <label class="co-choice"><input type="radio" name="on_medication" value="0" @checked(old('on_medication') === '0')><span>Tidak</span></label>
                </div>
              </div>

              <div class="co-field" style="margin-top:14px;">
                <span>Tingkat aktivitas saat ini <em>*</em></span>
                <div class="co-choices co-choices--single">
                  <label class="co-choice"><input type="radio" name="activity_level" value="pemula" @checked(old('activity_level') === 'pemula')><span>Pemula</span></label>
                  <label class="co-choice"><input type="radio" name="activity_level" value="menengah" @checked(old('activity_level') === 'menengah')><span>Menengah</span></label>
                  <label class="co-choice"><input type="radio" name="activity_level" value="lanjutan" @checked(old('activity_level') === 'lanjutan')><span>Lanjutan</span></label>
                </div>
              </div>

              {{-- TUJUAN --}}
              <div class="co-field" style="margin-top:18px;">
                <span>Tujuan utama bergabung <em>*</em></span>
                <div class="co-choices">
                  <label class="co-choice"><input type="checkbox" name="goals[]" value="turunkan_berat" @checked(in_array('turunkan_berat', (array) old('goals', [])))><span>Menurunkan berat badan</span></label>
                  <label class="co-choice"><input type="checkbox" name="goals[]" value="ambah_massa" @checked(in_array('ambah_massa', (array) old('goals', [])))><span>Menambah massa otot</span></label>
                  <label class="co-choice"><input type="checkbox" name="goals[]" value="kebugaran" @checked(in_array('kebugaran', (array) old('goals', [])))><span>Meningkatkan kebugaran</span></label>
                  <label class="co-choice"><input type="checkbox" name="goals[]" value="lainnya" id="coGoalsLainnya" @checked(in_array('lainnya', (array) old('goals', [])))><span>Lainnya</span></label>
                </div>
              </div>

              <label class="co-field co-extra" id="coGoalsNotesWrap" style="margin-top:10px;">
                <span>Tujuan lainnya <em>*</em></span>
                <textarea name="goals_notes" id="coGoalsNotes">{{ old('goals_notes') }}</textarea>
              </label>

              <div class="co-field" style="margin-top:14px;">
                <span>Preferensi waktu latihan <em>*</em></span>
                <div class="co-choices">
                  <label class="co-choice"><input type="checkbox" name="preferred_times[]" value="pagi" @checked(in_array('pagi', (array) old('preferred_times', [])))><span>Pagi</span></label>
                  <label class="co-choice"><input type="checkbox" name="preferred_times[]" value="siang" @checked(in_array('siang', (array) old('preferred_times', [])))><span>Siang</span></label>
                  <label class="co-choice"><input type="checkbox" name="preferred_times[]" value="sore" @checked(in_array('sore', (array) old('preferred_times', [])))><span>Sore</span></label>
                  <label class="co-choice"><input type="checkbox" name="preferred_times[]" value="malam" @checked(in_array('malam', (array) old('preferred_times', [])))><span>Malam</span></label>
                </div>
              </div>

              <label class="co-field" style="margin-top:14px;">
                <span>Tanggal mulai membership <em>*</em></span>
                <input type="date" name="preferred_start_date" value="{{ old('preferred_start_date', now()->toDateString()) }}" min="{{ now()->toDateString() }}">
              </label>

              {{-- PERSETUJUAN --}}
              <div style="margin-top:18px;">
                <span style="display:block;font-size:.8rem;font-weight:700;color:var(--body);margin-bottom:8px;">Persetujuan &amp; ketentuan <em style="font-style:normal;font-weight:500;color:var(--mut);">*</em></span>
                <div class="co-terms">
                  <h4>1. Kondisi Kesehatan &amp; Kesadaran Risiko</h4>
                  <ol>
                    <li>Saya menyatakan berada dalam kondisi fisik dan mental yang sehat serta layak untuk melakukan aktivitas olahraga fisik.</li>
                    <li>Saya menyadari bahwa aktivitas latihan beban, kardio, dan penggunaan peralatan kebugaran memiliki risiko cedera fisik yang tidak dapat dihindari sepenuhnya.</li>
                    <li>Apabila saya memiliki riwayat penyakit tertentu, saya telah berkonsultasi dengan dokter sebelum berlatih dan telah menginformasikannya kepada pihak pengelola.</li>
                  </ol>
                  <h4>2. Pembebasan Tanggung Jawab (Liability Waiver)</h4>
                  <ol>
                    <li>Saya bertanggung jawab penuh atas keselamatan diri saya sendiri selama berada di lingkungan <strong>Aqwa Gym</strong>.</li>
                    <li>Saya membebaskan pihak pengelola, pemilik, dan seluruh staf <strong>Aqwa Gym</strong> dari segala bentuk tuntutan hukum maupun ganti rugi atas cedera fisik, masalah kesehatan, atau kecelakaan yang terjadi akibat kelalaian pribadi.</li>
                  </ol>
                  <h4>3. Tata Tertib Keselamatan &amp; Penggunaan Fasilitas</h4>
                  <ul>
                    <li><strong>Pakaian &amp; Alas Kaki:</strong> Wajib pakaian olahraga layak dan sepatu olahraga tertutup yang bersih. Dilarang tanpa alas kaki, memakai sandal, atau sepatu berhak/keras.</li>
                    <li><strong>Handuk &amp; Botol Minum:</strong> Wajib membawa handuk kecil pribadi dan disarankan membawa botol minum tertutup.</li>
                    <li><strong>Cara Penggunaan Alat:</strong> Gunakan alat sesuai fungsinya. Minta bantuan staf bila ragu.</li>
                    <li><strong>Kontrol Beban:</strong> Dilarang membanting beban secara berlebihan.</li>
                    <li><strong>Pengunci Beban (Collar):</strong> Wajib memasang collar saat berlatih barbell.</li>
                    <li><strong>Bersihkan Setelah Pakai:</strong> Wajib mengelap keringat pada bantalan alat.</li>
                    <li><strong>Kembalikan Beban (Re-rack):</strong> Wajib mengembalikan seluruh beban ke rak semula.</li>
                    <li><strong>Sampah &amp; Makanan:</strong> Dilarang membawa makanan ke area latihan.</li>
                    <li><strong>Barang Bawaan:</strong> Menjaga barang berharga pribadi secara mandiri.</li>
                    <li><strong>Berbagi Alat:</strong> Hindari memonopoli alat pada jam ramai.</li>
                    <li><strong>Rekam Video:</strong> Diperbolehkan selama tidak mengganggu dan tidak merekam orang lain tanpa izin.</li>
                    <li><strong>Larangan Keras:</strong> Dilarang merokok/vape, minuman keras, dan obat terlarang.</li>
                    <li><strong>Check-in &amp; Akses:</strong> Wajib check-in sebelum berlatih. Akun bersifat pribadi.</li>
                  </ul>
                  <h4>4. Sanksi Pelanggaran</h4>
                  <p>Pelanggaran tata tertib atau perusakan fasilitas dapat dikenakan teguran, ganti rugi, hingga pencabutan keanggotaan tanpa pengembalian biaya (non-refundable).</p>
                </div>

                <label class="co-terms-check">
                  <input type="checkbox" name="terms_accepted" value="1" @checked(old('terms_accepted'))>
                  <span>
                    <strong>Dengan ini saya bersedia mengikuti semua aturan yang berlaku di Aqwa Gym.</strong><br>
                    Saya sudah membaca dan memahami aturan, informasi yang saya berikan adalah benar, dan saya menyetujui syarat keanggotaan serta mengizinkan Sportainment Rabbani menggunakan data saya untuk komunikasi layanan gym.
                  </span>
                </label>
              </div>
            </div>
          </div>
        @endauth
      </div>

      {{-- 3. PEMBAYARAN --}}
      <div class="co-card">
        <p class="co-step-label"><span class="co-step-num">3</span> Metode pembayaran</p>

        {{-- Payment Gateway --}}
        <div class="co-method-group">
          <p class="co-method-group-title">Payment Gateway</p>
          <div class="co-method-list">
            <label class="co-method">
              <input type="radio" name="payment_type" value="tripay" @checked(old('payment_type') === 'tripay') @disabled(! $tripayReady)>
              <span class="co-method-badge">Instan</span>
              <span class="co-method-body">
                <span class="co-method-logo">PG</span>
                <span class="co-method-text">
                  <span class="co-method-name">Payment Gateway</span>
                  <span class="co-method-fee">
                    @if ($tripayReady)
                      VA, E-Wallet, QRIS &middot; otomatis
                    @else
                      Belum aktif
                    @endif
                  </span>
                </span>
              </span>
            </label>

            <label class="co-method">
              <input type="radio" name="payment_type" value="manual" @checked(old('payment_type', 'manual') === 'manual')>
              <span class="co-method-body">
                <span class="co-method-logo">BANK</span>
                <span class="co-method-text">
                  <span class="co-method-name">Transfer Manual</span>
                  <span class="co-method-fee">Kode unik 3 digit</span>
                </span>
              </span>
            </label>
          </div>
        </div>

        {{-- channel Tripay dikelompokkan --}}
        <div id="tripayChannels" style="display:none;margin-top:18px;">
          @php
            $groups = [
              'va' => ['label' => 'Virtual Account', 'items' => $groupedChannels['va'] ?? []],
              'ewallet' => ['label' => 'E-Wallet', 'items' => $groupedChannels['ewallet'] ?? []],
              'qris' => ['label' => 'QRIS', 'items' => $groupedChannels['qris'] ?? []],
            ];
          @endphp

          @foreach ($groups as $key => $group)
            @if (count($group['items']))
              <div class="co-method-group">
                <p class="co-method-group-title">{{ $group['label'] }}</p>
                <div class="co-method-list">
                  @foreach ($group['items'] as $channel)
                    <label class="co-method">
                      <input type="radio" name="method" value="{{ $channel['code'] }}"
                             data-category="{{ $key }}"
                             @checked(old('method') === $channel['code'])>
                      <span class="co-method-body">
                        <span class="co-method-logo">
                          @if (! empty($channel['icon_url']))
                            <img src="{{ $channel['icon_url'] }}" alt="{{ $channel['name'] }}">
                          @else
                            {{ strtoupper(substr($channel['name'] ?? $channel['code'], 0, 6)) }}
                          @endif
                        </span>
                        <span class="co-method-text">
                          <span class="co-method-name">{{ $channel['name'] ?? $channel['code'] }}</span>
                          <span class="co-method-fee" data-fee-for="{{ $channel['code'] }}">—</span>
                        </span>
                      </span>
                    </label>
                  @endforeach
                </div>
              </div>
            @endif
          @endforeach

          @if (! count($channels))
            <p style="margin:0;font-size:.82rem;line-height:1.55;color:var(--mut);">
              Channel pembayaran belum tersedia. Isi kredensial Tripay di <code>.env</code> untuk mengaktifkan.
            </p>
          @endif
        </div>
      </div>
    </div>

    {{-- SUMMARY --}}
    <aside class="co-card co-summary">
      <p class="co-summary-title">Ringkasan</p>

      <dl style="margin:0;">
        <div class="co-sum-row"><dt>Paket</dt><dd id="sumPlan">—</dd></div>
        <div class="co-sum-row"><dt>Durasi</dt><dd id="sumDuration">—</dd></div>
        <div class="co-sum-row"><dt>Harga paket</dt><dd id="sumPrice">—</dd></div>
        <div class="co-sum-row co-sum-row--discount" id="sumDiscountRow" style="display:none;">
          <dt>Potongan voucher</dt><dd id="sumDiscount">—</dd>
        </div>
        <div class="co-sum-row" id="sumFeeRow" style="display:none;">
          <dt>Biaya admin</dt><dd id="sumFee">—</dd>
        </div>
        <div class="co-sum-row" id="sumCodeRow" style="display:none;"><dt>Kode unik</dt><dd id="sumCode">—</dd></div>
      </dl>

      <div class="co-voucher">
        <label class="co-voucher-label" for="voucherInput">Punya kode voucher?</label>
        <div class="co-voucher-row">
          <input type="text" id="voucherInput" name="voucher_code" placeholder="KODE VOUCHER"
                 autocomplete="off" spellcheck="false" maxlength="40">
          <button type="button" id="voucherApply">Pakai</button>
        </div>
        <p class="co-voucher-msg" id="voucherMsg" hidden></p>
        <div class="co-voucher-applied" id="voucherApplied" hidden style="display:none;">
          <span>Voucher <strong id="voucherAppliedCode"></strong> dipakai</span>
          <button type="button" id="voucherRemove">Hapus</button>
        </div>
      </div>

      <div class="co-sum-total">
        <span>Total bayar</span>
        <strong id="sumTotal">—</strong>
      </div>

      <p class="co-sum-note" id="sumNote">
        Kode unik 3 digit ditambahkan ke total agar pembayaranmu mudah diverifikasi.
      </p>

      <button class="btn btn-solid btn-block" type="submit">Lanjutkan</button>

      <p class="co-help">
        Ada kendala? <a href="https://wa.me/{{ config('aqwa.whatsapp') }}?text={{ urlencode('Halo AQWA, saya butuh bantuan saat checkout membership.') }}" target="_blank" rel="noopener">Chat admin</a>
      </p>
    </aside>
  </form>
</section>
@endsection

@push('scripts')
<script>
(function () {
  var form = document.getElementById('coForm');
  if (!form) return;

  var plans = @json($plansJson);
  var feeBorneByMerchant = @json($feeBorneByMerchant);
  var fees = @json(config('aqwa.tripay.fees'));

  var sumPlan = document.getElementById('sumPlan');
  var sumDuration = document.getElementById('sumDuration');
  var sumPrice = document.getElementById('sumPrice');
  var sumDiscountRow = document.getElementById('sumDiscountRow');
  var sumDiscount = document.getElementById('sumDiscount');
  var sumFeeRow = document.getElementById('sumFeeRow');
  var sumFee = document.getElementById('sumFee');
  var sumCodeRow = document.getElementById('sumCodeRow');
  var sumCode = document.getElementById('sumCode');
  var sumTotal = document.getElementById('sumTotal');
  var sumNote = document.getElementById('sumNote');
  var tripayChannels = document.getElementById('tripayChannels');
  var createAccount = document.getElementById('createAccount');
  var accountBlock = document.getElementById('accountBlock');

  var voucherInput = document.getElementById('voucherInput');
  var voucherApply = document.getElementById('voucherApply');
  var voucherMsg = document.getElementById('voucherMsg');
  var voucherApplied = document.getElementById('voucherApplied');
  var voucherAppliedCode = document.getElementById('voucherAppliedCode');
  var voucherRemove = document.getElementById('voucherRemove');

  var appliedVoucher = null;
  var csrf = document.querySelector('meta[name="csrf-token"]')?.content
    || form.querySelector('input[name="_token"]')?.value;

  function rupiah(n) { return 'Rp' + Math.round(n).toLocaleString('id-ID'); }

  function currentPlan() {
    var checked = form.querySelector('input[name="plan"]:checked');
    return plans.find(function (p) { return p.code === (checked && checked.value); }) || plans[0];
  }

  function currentType() {
    var checked = form.querySelector('input[name="payment_type"]:checked');
    return checked ? checked.value : 'manual';
  }

  function currentChannel() {
    var checked = form.querySelector('input[name="method"]:checked');
    return checked ? { code: checked.value, category: checked.dataset.category } : null;
  }

  function adminFee(amount) {
    if (!feeBorneByMerchant) return 0;
    var ch = currentChannel();
    if (!ch) return 0;

    if (ch.category === 'va') {
      return ch.code.toUpperCase().indexOf('BCA') !== -1 ? fees.va_bca : fees.va_flat;
    }
    if (ch.category === 'ewallet') {
      return Math.round(amount * fees.ewallet_percent / 100);
    }
    if (ch.category === 'qris') {
      return Math.round(amount * fees.qris_percent / 100) + fees.qris_flat;
    }
    return 0;
  }

  function update() {
    var plan = currentPlan();
    var type = currentType();
    var discount = appliedVoucher ? appliedVoucher.discount : 0;
    var afterDiscount = Math.max(0, plan.price - discount);

    sumPlan.textContent = plan.name;
    sumDuration.textContent = plan.months + ' bulan';
    sumPrice.textContent = rupiah(plan.price);

    if (discount > 0) {
      sumDiscountRow.style.display = '';
      sumDiscount.textContent = '− ' + rupiah(discount);
    } else {
      sumDiscountRow.style.display = 'none';
    }

    if (type === 'manual') {
      sumFeeRow.style.display = 'none';
      sumCodeRow.style.display = '';
      sumCode.textContent = '3 digit (acak)';
      sumTotal.textContent = rupiah(afterDiscount) + ' + kode';
      sumNote.textContent = 'Kode unik 3 digit ditambahkan ke total agar pembayaranmu mudah diverifikasi.';
      tripayChannels.style.display = 'none';
    } else {
      tripayChannels.style.display = '';
      sumCodeRow.style.display = 'none';

      var fee = adminFee(afterDiscount);
      if (fee > 0) {
        sumFeeRow.style.display = '';
        sumFee.textContent = rupiah(fee);
      } else {
        sumFeeRow.style.display = 'none';
      }

      sumTotal.textContent = rupiah(afterDiscount + fee);
      sumNote.textContent = fee > 0
        ? 'Biaya admin payment gateway ditanggung merchant dan ditambahkan ke total.'
        : 'Biaya admin mengikuti channel yang kamu pilih.';
    }

    // update fee label per channel
    Array.prototype.forEach.call(form.querySelectorAll('[data-fee-for]'), function (el) {
      var code = el.dataset.feeFor;
      var input = form.querySelector('input[name="method"][value="' + code + '"]');
      if (!input) return;
      var cat = input.dataset.category;
      var f = 0;
      if (feeBorneByMerchant) {
        if (cat === 'va') f = code.toUpperCase().indexOf('BCA') !== -1 ? fees.va_bca : fees.va_flat;
        else if (cat === 'ewallet') f = Math.round(afterDiscount * fees.ewallet_percent / 100);
        else if (cat === 'qris') f = Math.round(afterDiscount * fees.qris_percent / 100) + fees.qris_flat;
      }
      el.textContent = f > 0 ? '+ ' + rupiah(f) : 'tanpa biaya admin';
    });
  }

  function showVoucherMsg(text, ok) {
    voucherMsg.textContent = text;
    voucherMsg.hidden = false;
    voucherMsg.className = 'co-voucher-msg ' + (ok ? 'is-ok' : 'is-error');
  }
  function clearVoucherMsg() { voucherMsg.hidden = true; voucherMsg.textContent = ''; }

  function applyVoucher() {
    var code = (voucherInput.value || '').trim();
    if (!code) { showVoucherMsg('Masukkan kode voucher dulu.', false); return; }

    voucherApply.disabled = true;
    voucherApply.textContent = '...';

    fetch('{{ route('checkout.voucher') }}', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
      body: JSON.stringify({ code: code, plan: currentPlan().code })
    })
      .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
      .then(function (res) {
        if (!res.ok || !res.data.ok) {
          appliedVoucher = null;
          voucherApplied.hidden = true;
          showVoucherMsg(res.data.message || 'Voucher tidak bisa dipakai.', false);
          update();
          return;
        }
        appliedVoucher = { code: res.data.code, discount: res.data.discount };
        voucherInput.value = res.data.code;
        voucherAppliedCode.textContent = res.data.code;
        voucherApplied.hidden = false;
        showVoucherMsg('Voucher berhasil dipakai — hemat ' + res.data.discount_text + '.', true);
        update();
      })
      .catch(function () { showVoucherMsg('Gagal memeriksa voucher. Coba lagi.', false); })
      .finally(function () { voucherApply.disabled = false; voucherApply.textContent = 'Pakai'; });
  }

  function removeVoucher() {
    appliedVoucher = null;
    voucherInput.value = '';
    voucherApplied.hidden = true;
    clearVoucherMsg();
    update();
  }

  if (voucherApply) voucherApply.addEventListener('click', applyVoucher);
  if (voucherRemove) voucherRemove.addEventListener('click', removeVoucher);
  if (voucherInput) voucherInput.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); applyVoucher(); }
  });

  form.addEventListener('change', function (e) {
    if (e.target.name === 'plan') {
      if (appliedVoucher) { appliedVoucher = null; voucherApplied.hidden = true; clearVoucherMsg(); }
      update();
    }
    if (e.target.name === 'payment_type' || e.target.name === 'method') update();
    if (e.target === createAccount) {
      accountBlock.style.display = createAccount.checked ? '' : 'none';
    }
  });

  if (createAccount) {
    accountBlock.style.display = createAccount.checked ? '' : 'none';
  }

  /* conditional "Lainnya" */
  function bindConditional(cbId, wrapId, fieldId) {
    var cb = document.getElementById(cbId);
    var wrap = document.getElementById(wrapId);
    var field = document.getElementById(fieldId);
    if (!cb || !wrap || !field) return;
    function sync() {
      var on = cb.checked;
      wrap.classList.toggle('is-visible', on);
      field.required = on;
      if (!on) field.value = '';
    }
    cb.addEventListener('change', sync);
    sync();
  }
  bindConditional('coHealthLainnya', 'coHealthNotesWrap', 'coHealthNotes');
  bindConditional('coGoalsLainnya', 'coGoalsNotesWrap', 'coGoalsNotes');

  /* password toggle */
  Array.prototype.forEach.call(document.querySelectorAll('.co-pw-toggle'), function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.dataset.target);
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.style.color = show ? 'var(--navy)' : '';
    });
  });

  update();
})();
</script>
@endpush
