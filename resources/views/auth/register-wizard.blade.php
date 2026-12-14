@extends('layouts.app')

@section('title', 'Daftar Member — AQWA Gym & Fitness Center')

@push('head')
<style>
  .wiz-wrap { position: relative; padding: clamp(20px, 3vw, 40px) 0 clamp(40px, 6vw, 72px); isolation: isolate; }
  .wiz-deco {
    position: absolute; inset: 0; z-index: -1;
    overflow: hidden; pointer-events: none;
    display: flex; align-items: flex-start; justify-content: center;
  }
  .wiz-deco img {
    width: min(1240px, 138%); max-width: none;
    opacity: .075; filter: saturate(.9);
    transform: translateY(-6%) rotate(-2deg);
  }
  .wiz-deco::after {
    content: ""; position: absolute; inset: 0;
    background: radial-gradient(ellipse 72% 58% at 50% 40%, rgba(245,245,247,0) 0%, var(--paper) 76%);
  }
  @media (max-width: 720px) { .wiz-deco img { width: 200%; opacity: .06; } }
  .wiz-head { position: relative; max-width: 720px; margin: 0 auto clamp(22px, 3vw, 32px); text-align: center; }
  .wiz-head .section-heading { margin-bottom: 10px; }
  .wiz-head .section-sub { margin: 0 auto; }

  .wiz-shell {
    max-width: 880px; margin: 0 auto;
    background: #fff; border-radius: var(--r);
    box-shadow: 0 0 0 1px rgba(10,10,10,.05), 0 18px 44px rgba(10,10,10,.07);
    overflow: hidden;
  }

  /* progress */
  .wiz-progress { padding: clamp(20px, 2.6vw, 28px) clamp(20px, 3vw, 36px) 0; }
  .wiz-steps { display: flex; align-items: center; gap: 6px; }
  .wiz-step { flex: 1; display: flex; flex-direction: column; gap: 8px; }
  .wiz-step-bar { height: 4px; border-radius: 999px; background: rgba(10,10,10,.09); overflow: hidden; }
  .wiz-step-bar span { display: block; height: 100%; width: 0; background: var(--navy); border-radius: 999px; transition: width .45s var(--ease); }
  .wiz-step.is-done .wiz-step-bar span,
  .wiz-step.is-active .wiz-step-bar span { width: 100%; }
  .wiz-step-label { font-size: .68rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--mut); }
  .wiz-step.is-active .wiz-step-label { color: var(--ink); }
  .wiz-step.is-done .wiz-step-label { color: var(--navy); }

  /* body */
  .wiz-body { padding: clamp(22px, 3vw, 36px); }
  .wiz-panel { display: none; }
  .wiz-panel.is-active { display: block; animation: wizIn .45s var(--ease); }
  @keyframes wizIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: none; } }

  .wiz-panel-title { font-size: clamp(1.15rem, 2vw, 1.4rem); font-weight: 700; margin-bottom: 6px; }
  .wiz-panel-sub { font-size: .9rem; line-height: 1.55; color: var(--mut); margin-bottom: 22px; }

  .wiz-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
  .wiz-grid .span-2 { grid-column: 1 / -1; }
  @media (max-width: 640px) { .wiz-grid { grid-template-columns: 1fr; } }

  .wiz-field { display: flex; flex-direction: column; gap: 7px; }
  .wiz-field > span { font-size: .82rem; font-weight: 700; color: var(--body); }
  .wiz-field > span em { font-style: normal; font-weight: 500; color: var(--mut); }
  .wiz-field input[type="text"],
  .wiz-field input[type="email"],
  .wiz-field input[type="tel"],
  .wiz-field input[type="number"],
  .wiz-field input[type="date"],
  .wiz-field input[type="password"],
  .wiz-field select,
  .wiz-field textarea {
    width: 100%; padding: 12px 14px;
    font: inherit; font-size: .95rem; color: var(--ink);
    background: var(--paper); border: 1px solid rgba(10,10,10,.1); border-radius: 12px;
    transition: border-color .2s ease, background-color .2s ease, box-shadow .2s ease;
  }
  .wiz-field textarea { resize: vertical; min-height: 84px; }
  .wiz-field input:focus, .wiz-field select:focus, .wiz-field textarea:focus {
    outline: none; background: #fff; border-color: var(--navy);
    box-shadow: 0 0 0 3px rgba(17,16,48,.1);
  }
  .wiz-hint { font-size: .76rem; line-height: 1.5; color: var(--mut); }

  /* choice chips */
  .wiz-choices { display: flex; flex-wrap: wrap; gap: 8px; }
  .wiz-choice { position: relative; }
  .wiz-choice input { position: absolute; opacity: 0; pointer-events: none; }
  .wiz-choice span {
    display: inline-flex; align-items: center; gap: 7px;
    padding: 9px 15px; border-radius: 999px;
    font-size: .85rem; font-weight: 600; color: var(--body);
    background: var(--paper); box-shadow: inset 0 0 0 1px rgba(10,10,10,.1);
    cursor: pointer; transition: all .22s var(--ease);
  }
  .wiz-choice span::before {
    content: ""; width: 14px; height: 14px; border-radius: 50%;
    box-shadow: inset 0 0 0 1.5px rgba(10,10,10,.25);
    transition: all .22s var(--ease);
  }
  .wiz-choice input:checked + span {
    background: var(--navy); color: #fff; box-shadow: inset 0 0 0 1px var(--navy);
  }
  .wiz-choice input:checked + span::before {
    box-shadow: inset 0 0 0 4px var(--yellow), inset 0 0 0 6px var(--navy);
    background: var(--yellow);
  }
  .wiz-choice input:focus-visible + span { outline: 2px solid var(--navy); outline-offset: 2px; }

  /* multiple choice: square checkbox style so users know they can pick many */
  .wiz-choices--multi .wiz-choice span {
    border-radius: 12px;
    padding: 11px 16px;
  }
  .wiz-choices--multi .wiz-choice span::before {
    border-radius: 4px;
    box-shadow: inset 0 0 0 1.5px rgba(10,10,10,.25);
  }
  .wiz-choices--multi .wiz-choice input:checked + span::before {
    border-radius: 4px;
    background: var(--yellow);
    box-shadow: inset 0 0 0 1px var(--navy);
    background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'><path d='M3.5 8.5l3 3 6-6.5' fill='none' stroke='%23111030' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'/></svg>");
    background-repeat: no-repeat;
    background-position: center;
    background-size: 11px;
  }

  /* gender picker: two big cards */
  .gender-pick { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 12px; }
  @media (max-width: 520px) { .gender-pick { grid-template-columns: 1fr; } }
  .gender-opt { position: relative; }
  .gender-opt input { position: absolute; opacity: 0; pointer-events: none; }
  .gender-opt-body {
    display: flex; align-items: center; gap: 14px;
    padding: 16px 18px; border-radius: 16px;
    background: var(--paper); box-shadow: inset 0 0 0 1px rgba(10,10,10,.09);
    cursor: pointer; transition: all .28s var(--ease);
  }
  .gender-opt-icon {
    display: inline-flex; align-items: center; justify-content: center;
    flex: 0 0 auto; width: 44px; height: 44px; border-radius: 50%;
    background: #fff; box-shadow: 0 0 0 1px rgba(10,10,10,.07);
    color: var(--mut); transition: all .28s var(--ease);
  }
  .gender-opt-text { display: flex; flex-direction: column; gap: 2px; }
  .gender-opt-title { font-size: .95rem; font-weight: 700; }
  .gender-opt-sub { font-size: .76rem; color: var(--mut); }
  .gender-opt input:checked + .gender-opt-body {
    background: #fff;
    box-shadow: inset 0 0 0 2px var(--navy), 0 10px 26px rgba(17,16,48,.12);
    transform: translateY(-2px);
  }
  .gender-opt input:checked + .gender-opt-body .gender-opt-icon {
    background: var(--navy); color: var(--yellow);
  }
  .gender-opt input:focus-visible + .gender-opt-body { outline: 2px solid var(--navy); outline-offset: 2px; }

  /* password with eye toggle */
  .pw-wrap { position: relative; }
  .pw-wrap input { padding-right: 46px !important; }
  .pw-toggle {
    position: absolute; right: 6px; top: 50%; transform: translateY(-50%);
    display: inline-flex; align-items: center; justify-content: center;
    width: 34px; height: 34px; border-radius: 9px;
    color: var(--mut); transition: color .2s ease, background-color .2s ease;
  }
  .pw-toggle:hover { color: var(--ink); background: rgba(10,10,10,.05); }
  .pw-toggle svg { pointer-events: none; }

  /* conditional "lainnya" field */
  .wiz-extra { display: none; margin-top: 10px; }
  .wiz-extra.is-visible { display: block; }

  /* plan cards */
  .wiz-plans { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
  @media (max-width: 900px) { .wiz-plans { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  @media (max-width: 560px) { .wiz-plans { grid-template-columns: 1fr; } }
  .wiz-plan { position: relative; }
  .wiz-plan input { position: absolute; opacity: 0; pointer-events: none; }
  .wiz-plan-body {
    display: flex; flex-direction: column; gap: 5px;
    padding: 16px 18px; border-radius: 14px;
    background: var(--paper); box-shadow: inset 0 0 0 1px rgba(10,10,10,.09);
    cursor: pointer; transition: all .25s var(--ease); height: 100%;
  }
  .wiz-plan-head { display: flex; align-items: center; gap: 7px; flex-wrap: wrap; }
  .wiz-plan-body strong { font-size: .95rem; font-weight: 700; }
  .wiz-plan-popular {
    padding: 2px 7px; border-radius: 999px;
    font-size: .56rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase;
    color: var(--navy); background: var(--yellow);
    white-space: nowrap;
  }
  .wiz-plan-was {
    display: flex; align-items: center; gap: 6px;
    font-size: .74rem; color: var(--mut);
  }
  .wiz-plan-strike {
    position: relative;
    font-weight: 600; font-variant-numeric: tabular-nums;
    color: #a1a1a6;
  }
  .wiz-plan-strike::after {
    content: "";
    position: absolute; left: -2px; right: -2px; top: 52%;
    height: 1.5px; border-radius: 2px;
    background: #ff3b30;
    transform: rotate(-7deg);
  }
  .wiz-plan-save {
    padding: 2px 7px; border-radius: 999px;
    font-size: .56rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase;
    color: #fff;
    background: linear-gradient(135deg, #ff3b30, #ff6b3d);
    white-space: nowrap;
  }
  .wiz-plan-body b { font-size: 1.15rem; font-variant-numeric: tabular-nums; }
  .wiz-plan-body small { font-size: .76rem; color: var(--mut); }
  .wiz-plan input:checked + .wiz-plan-body {
    background: #fff; box-shadow: inset 0 0 0 2px var(--navy), 0 8px 22px rgba(17,16,48,.1);
  }
  .wiz-plan input:checked + .wiz-plan-body::after {
    content: "✓"; position: absolute; top: 10px; right: 12px;
    width: 20px; height: 20px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: .7rem; font-weight: 700;
    background: var(--yellow); color: var(--navy);
  }
  .wiz-plan--free .wiz-plan-body { background: #f0f4ff; }
  .wiz-plan--free .wiz-plan-body b { color: var(--navy); }

  /* terms */
  .terms-wrap {
    position: relative;
    border-radius: 14px;
    background: var(--paper);
    box-shadow: inset 0 0 0 1px rgba(10,10,10,.08);
    overflow: hidden;
  }
  .terms-box {
    max-height: 340px; overflow-y: auto;
    padding: 20px 22px 26px;
    font-size: .84rem; line-height: 1.65; color: var(--body);
    scroll-behavior: smooth;
    overscroll-behavior: contain;
  }
  .terms-box h4 { font-size: .88rem; font-weight: 700; margin: 18px 0 8px; color: var(--ink); }
  .terms-box h4:first-child { margin-top: 0; }
  .terms-box ol { margin: 0 0 10px; padding-left: 20px; }
  .terms-box li { margin-bottom: 6px; }
  .terms-box ul { margin: 6px 0 10px; padding-left: 20px; }
  .terms-box strong { color: var(--ink); }

  /* scrollbar yang kelihatan jelas */
  .terms-box::-webkit-scrollbar { width: 10px; }
  .terms-box::-webkit-scrollbar-track { background: rgba(10,10,10,.04); border-radius: 999px; }
  .terms-box::-webkit-scrollbar-thumb {
    background: rgba(17,16,48,.28); border-radius: 999px;
    border: 2px solid var(--paper);
  }
  .terms-box::-webkit-scrollbar-thumb:hover { background: rgba(17,16,48,.45); }
  .terms-box { scrollbar-width: thin; scrollbar-color: rgba(17,16,48,.28) transparent; }

  /* fade di bawah: tanda masih ada isi */
  .terms-fade {
    position: absolute; left: 0; right: 0; bottom: 0; height: 76px;
    display: flex; align-items: flex-end; justify-content: center;
    padding-bottom: 10px;
    background: linear-gradient(0deg, var(--paper) 22%, rgba(245,245,247,.92) 55%, rgba(245,245,247,0) 100%);
    pointer-events: none;
    transition: opacity .35s ease, transform .35s ease;
  }
  .terms-fade.is-hidden { opacity: 0; transform: translateY(8px); }

  .terms-scroll-hint {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 6px 13px; border-radius: 999px;
    font-size: .72rem; font-weight: 700; letter-spacing: .02em;
    color: var(--navy); background: var(--yellow);
    box-shadow: 0 6px 16px rgba(253,207,10,.4);
    animation: termsBob 1.8s ease-in-out infinite;
  }
  .terms-scroll-hint svg { flex: 0 0 auto; }
  @keyframes termsBob {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(3px); }
  }

  /* progress baca */
  .terms-progress {
    display: flex; align-items: center; gap: 10px;
    margin-top: 10px;
    font-size: .74rem; font-weight: 600; color: var(--mut);
  }
  .terms-progress-bar {
    flex: 1; height: 5px; border-radius: 999px;
    background: rgba(10,10,10,.08); overflow: hidden;
  }
  .terms-progress-bar span {
    display: block; height: 100%; width: 0%;
    border-radius: 999px;
    background: linear-gradient(90deg, var(--yellow), var(--yellow-deep));
    transition: width .25s ease, background .3s ease;
  }
  .terms-progress.is-done { color: #1c6b3a; }
  .terms-progress.is-done .terms-progress-bar span {
    background: linear-gradient(90deg, #34c759, #1c6b3a);
  }

  /* checkbox persetujuan */
  .terms-check {
    display: flex; align-items: flex-start; gap: 11px;
    margin-top: 18px; padding: 16px 18px;
    border-radius: 14px; background: #fff8e1;
    box-shadow: inset 0 0 0 1px rgba(253,207,10,.5);
    font-size: .86rem; line-height: 1.55; color: var(--body);
    cursor: pointer;
    transition: background-color .3s ease, box-shadow .3s ease, opacity .3s ease;
  }
  .terms-check input { width: 18px; height: 18px; margin-top: 2px; accent-color: var(--navy); flex: 0 0 auto; }

  /* terkunci sebelum selesai baca */
  .terms-check.is-locked {
    background: #f2f2f4;
    box-shadow: inset 0 0 0 1px rgba(10,10,10,.1);
    cursor: not-allowed;
    opacity: .72;
  }
  .terms-check.is-locked input { cursor: not-allowed; }
  .terms-check.is-locked .terms-check-text { color: var(--mut); }
  .terms-check.is-unlocked {
    background: #e9f9ee;
    box-shadow: inset 0 0 0 1px rgba(28,107,58,.35);
  }
  .terms-lock-note {
    display: flex; align-items: center; gap: 6px;
    margin-top: 6px;
    font-size: .76rem; font-weight: 700; color: #8a5a00;
  }
  .terms-lock-note svg { flex: 0 0 auto; }
  .terms-check.is-unlocked .terms-lock-note { color: #1c6b3a; }

  /* footer nav */
  .wiz-foot {
    display: flex; align-items: center; justify-content: space-between; gap: 12px;
    padding: clamp(16px, 2vw, 22px) clamp(22px, 3vw, 36px);
    border-top: 1px solid var(--line); background: #fafafb;
  }
  .wiz-foot-info { font-size: .78rem; color: var(--mut); }
  .wiz-foot-btns { display: flex; gap: 10px; }
  @media (max-width: 560px) {
    .wiz-foot { flex-direction: column-reverse; align-items: stretch; }
    .wiz-foot-btns { flex-direction: column-reverse; }
    .wiz-foot-btns .btn { width: 100%; }
    .wiz-foot-info { text-align: center; }
  }

  .wiz-error {
    display: none; margin-bottom: 18px; padding: 13px 16px;
    border-radius: 12px; background: #fdecec; color: #8a1c1c;
    font-size: .86rem; line-height: 1.5;
    box-shadow: inset 0 0 0 1px rgba(138,28,28,.16);
  }
  .wiz-error.is-visible { display: block; }

  .wiz-summary {
    display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 10px 24px;
    margin-top: 18px; padding: 16px 18px; border-radius: 14px;
    background: var(--paper); font-size: .84rem;
  }
  .wiz-summary div {
    display: flex; justify-content: space-between; gap: 12px;
    min-width: 0;
  }
  .wiz-summary dt { flex: 0 0 auto; color: var(--mut); }
  .wiz-summary dd {
    margin: 0; font-weight: 700; text-align: right;
    min-width: 0;
    overflow-wrap: anywhere;
    word-break: break-word;
  }

  /* mobile: satu kolom, label di atas nilai supaya tidak ada teks keluar */
  @media (max-width: 560px) {
    .wiz-summary {
      grid-template-columns: 1fr;
      gap: 0;
      padding: 4px 16px;
    }
    .wiz-summary div {
      flex-direction: column;
      align-items: flex-start;
      gap: 2px;
      padding: 10px 0;
      border-bottom: 1px solid var(--line);
    }
    .wiz-summary div:last-child { border-bottom: 0; }
    .wiz-summary dt { font-size: .72rem; letter-spacing: .02em; }
    .wiz-summary dd { text-align: left; font-size: .88rem; }
  }
</style>
@endpush

@section('content')
<section class="wiz-wrap">
  <div class="wiz-deco" aria-hidden="true">
    <img src="{{ asset('assets/img/card/card-mockup-alpha.webp') }}" alt="" loading="lazy" decoding="async">
  </div>
  <div class="wiz-head">
    <p class="kicker">Pendaftaran member</p>
    <h1 class="section-heading">Gabung AQWA Gym</h1>
    <p class="section-sub">Isi data dengan benar. Kamu bisa daftar akun dulu tanpa bayar, dan memilih paket nanti.</p>
  </div>

  <form method="POST" action="{{ route('register.store') }}" class="wiz-shell" id="wizForm" novalidate>
    @csrf

    <div class="wiz-progress">
      <div class="wiz-steps" id="wizSteps">
        <div class="wiz-step is-active" data-step="1">
          <div class="wiz-step-bar"><span></span></div>
          <div class="wiz-step-label">Data diri</div>
        </div>
        <div class="wiz-step" data-step="2">
          <div class="wiz-step-bar"><span></span></div>
          <div class="wiz-step-label">Kesehatan</div>
        </div>
        <div class="wiz-step" data-step="3">
          <div class="wiz-step-bar"><span></span></div>
          <div class="wiz-step-label">Tujuan</div>
        </div>
        <div class="wiz-step" data-step="4">
          <div class="wiz-step-bar"><span></span></div>
          <div class="wiz-step-label">Persetujuan</div>
        </div>
      </div>
    </div>

    <div class="wiz-body">
      <div class="wiz-error" id="wizError"></div>

      @if (session('error'))
        <div class="wiz-error is-visible">
          <strong style="display:block;margin-bottom:6px;">Gagal memproses pendaftaran:</strong>
          <p style="margin:0;">{{ session('error') }}</p>
        </div>
      @endif

      @if ($errors->any())
        <div class="wiz-error is-visible">
          <strong style="display:block;margin-bottom:6px;">Ada yang perlu diperbaiki:</strong>
          <ul style="margin:0;padding-left:18px;">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      {{-- STEP 1: DATA DIRI --}}
      <div class="wiz-panel is-active" data-panel="1">
        <h2 class="wiz-panel-title">Data diri</h2>
        <p class="wiz-panel-sub">Data ini dipakai untuk keperluan membership dan kontak darurat.</p>

        <div class="wiz-grid">
          <label class="wiz-field span-2">
            <span>Email <em>*</em></span>
            <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="nama@email.com">
          </label>

          <label class="wiz-field span-2">
            <span>Nama lengkap <em>*</em></span>
            <input type="text" name="name" value="{{ old('name') }}" required autocomplete="name" placeholder="Sesuai KTP">
          </label>

          <div class="wiz-field span-2">
            <span>Jenis kelamin <em>*</em></span>
            <div class="gender-pick">
              <label class="gender-opt">
                <input type="radio" name="gender" value="ikhwan" @checked(old('gender') === 'ikhwan') required>
                <span class="gender-opt-body">
                  <span class="gender-opt-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.5"/><path d="M5 21v-1a7 7 0 0 1 14 0v1"/></svg>
                  </span>
                  <span class="gender-opt-text">
                    <span class="gender-opt-title">Laki-laki</span>
                    <span class="gender-opt-sub">Latihan tanggal ganjil</span>
                  </span>
                </span>
              </label>
              <label class="gender-opt">
                <input type="radio" name="gender" value="akhwat" @checked(old('gender') === 'akhwat') required>
                <span class="gender-opt-body">
                  <span class="gender-opt-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8.5" r="3.5"/><path d="M12 12v9"/><path d="M8.5 17.5h7"/></svg>
                  </span>
                  <span class="gender-opt-text">
                    <span class="gender-opt-title">Perempuan</span>
                    <span class="gender-opt-sub">Latihan tanggal genap</span>
                  </span>
                </span>
              </label>
            </div>
            <p class="wiz-hint">Jenis kelamin menentukan jadwal latihan: Laki-laki di tanggal ganjil, Perempuan di tanggal genap.</p>
          </div>

          <label class="wiz-field">
            <span>Nomor WhatsApp <em>*</em></span>
            <input type="tel" name="phone" value="{{ old('phone') }}" required autocomplete="tel" placeholder="08xxxxxxxxxx">
          </label>

          <label class="wiz-field">
            <span>Berat badan (kg) <em>*</em></span>
            <input type="number" name="weight_kg" value="{{ old('weight_kg') }}" required min="25" max="300" step="0.1" placeholder="65">
          </label>

          <label class="wiz-field">
            <span>Tinggi badan (cm) <em>*</em></span>
            <input type="number" name="height_cm" value="{{ old('height_cm') }}" required min="100" max="250" step="0.1" placeholder="170">
          </label>

          <label class="wiz-field span-2">
            <span>Alamat tinggal <em>*</em></span>
            <textarea name="address" required placeholder="Jalan, nomor, kelurahan, kecamatan, kota">{{ old('address') }}</textarea>
          </label>
        </div>

        <h3 class="wiz-panel-title" style="margin-top:28px;font-size:1rem;">Kontak darurat <em style="font-style:normal;color:var(--mut);font-weight:500;">*</em></h3>
        <p class="wiz-panel-sub">Wajib diisi. Kami hubungi kontak ini hanya jika terjadi keadaan darurat saat latihan.</p>

        <div class="wiz-grid">
          <label class="wiz-field">
            <span>Nama kontak <em>*</em></span>
            <input type="text" name="emergency_name" value="{{ old('emergency_name') }}" placeholder="Nama keluarga/teman" required>
          </label>
          <label class="wiz-field">
            <span>Hubungan <em>*</em></span>
            <input type="text" name="emergency_relation" value="{{ old('emergency_relation') }}" placeholder="Ayah, Ibu, Saudara" required>
          </label>
          <label class="wiz-field span-2">
            <span>Nomor WhatsApp kontak darurat <em>*</em></span>
            <input type="tel" name="emergency_phone" value="{{ old('emergency_phone') }}" placeholder="08xxxxxxxxxx" required>
          </label>
        </div>
      </div>

      {{-- STEP 2: KESEHATAN --}}
      <div class="wiz-panel" data-panel="2">
        <h2 class="wiz-panel-title">Informasi kesehatan &amp; keselamatan</h2>
        <p class="wiz-panel-sub">Jujur mengisi data ini membantu coach menyusun program yang aman untukmu.</p>

        <div class="wiz-field" style="margin-bottom:20px;">
          <span>Kondisi kesehatan khusus <em>*</em></span>
          <div class="wiz-choices wiz-choices--multi">
            <label class="wiz-choice">
              <input type="checkbox" name="health_conditions[]" value="tidak_ada" required @checked(in_array('tidak_ada', (array) old('health_conditions', [])))>
              <span>Tidak ada</span>
            </label>
            <label class="wiz-choice">
              <input type="checkbox" name="health_conditions[]" value="riwayat_cedera" @checked(in_array('riwayat_cedera', (array) old('health_conditions', [])))>
              <span>Riwayat cedera</span>
            </label>
            <label class="wiz-choice">
              <input type="checkbox" name="health_conditions[]" value="penyakit_jantung" @checked(in_array('penyakit_jantung', (array) old('health_conditions', [])))>
              <span>Penyakit jantung</span>
            </label>
            <label class="wiz-choice">
              <input type="checkbox" name="health_conditions[]" value="asma" @checked(in_array('asma', (array) old('health_conditions', [])))>
              <span>Asma</span>
            </label>
            <label class="wiz-choice">
              <input type="checkbox" name="health_conditions[]" value="lainnya" id="healthLainnya" @checked(in_array('lainnya', (array) old('health_conditions', [])))>
              <span>Lainnya</span>
            </label>
          </div>
          <p class="wiz-hint">Boleh pilih lebih dari satu. Kalau memilih "Lainnya", jelaskan di kolom bawah.</p>
        </div>

        <label class="wiz-field wiz-extra" id="healthNotesWrap" style="margin-bottom:20px;">
          <span>Jelaskan kondisi lainnya <em>*</em></span>
          <textarea name="health_notes" id="healthNotes" placeholder="Jelaskan riwayat kesehatan atau kondisi khusus lainnya">{{ old('health_notes') }}</textarea>
        </label>

        <div class="wiz-field" style="margin-bottom:20px;">
          <span>Apakah Anda sedang mengonsumsi obat-obatan tertentu? <em>*</em></span>
          <div class="wiz-choices">
            <label class="wiz-choice">
              <input type="radio" name="on_medication" value="1" @checked(old('on_medication') === '1') required>
              <span>Ya</span>
            </label>
            <label class="wiz-choice">
              <input type="radio" name="on_medication" value="0" @checked(old('on_medication') === '0') required>
              <span>Tidak</span>
            </label>
          </div>
        </div>

        <div class="wiz-field">
          <span>Tingkat aktivitas saat ini <em>*</em></span>
          <div class="wiz-choices">
            <label class="wiz-choice">
              <input type="radio" name="activity_level" value="pemula" @checked(old('activity_level') === 'pemula') required>
              <span>Pemula</span>
            </label>
            <label class="wiz-choice">
              <input type="radio" name="activity_level" value="menengah" @checked(old('activity_level') === 'menengah') required>
              <span>Menengah</span>
            </label>
            <label class="wiz-choice">
              <input type="radio" name="activity_level" value="lanjutan" @checked(old('activity_level') === 'lanjutan') required>
              <span>Lanjutan</span>
            </label>
          </div>
        </div>
      </div>

      {{-- STEP 3: TUJUAN --}}
      <div class="wiz-panel" data-panel="3">
        <h2 class="wiz-panel-title">Tujuan &amp; preferensi latihan</h2>
        <p class="wiz-panel-sub">Supaya coach bisa menyiapkan program yang paling cocok.</p>

        <div class="wiz-field" style="margin-bottom:20px;">
          <span>Tujuan utama bergabung <em>*</em></span>
          <div class="wiz-choices wiz-choices--multi">
            <label class="wiz-choice">
              <input type="checkbox" name="goals[]" value="turunkan_berat" required @checked(in_array('turunkan_berat', (array) old('goals', [])))>
              <span>Menurunkan berat badan</span>
            </label>
            <label class="wiz-choice">
              <input type="checkbox" name="goals[]" value="ambah_massa" @checked(in_array('ambah_massa', (array) old('goals', [])))>
              <span>Menambah massa otot</span>
            </label>
            <label class="wiz-choice">
              <input type="checkbox" name="goals[]" value="kebugaran" @checked(in_array('kebugaran', (array) old('goals', [])))>
              <span>Meningkatkan kebugaran</span>
            </label>
            <label class="wiz-choice">
              <input type="checkbox" name="goals[]" value="lainnya" id="goalsLainnya" @checked(in_array('lainnya', (array) old('goals', [])))>
              <span>Lainnya</span>
            </label>
          </div>
          <p class="wiz-hint">Boleh pilih lebih dari satu.</p>
        </div>

        <label class="wiz-field wiz-extra" id="goalsNotesWrap" style="margin-bottom:20px;">
          <span>Tujuan lainnya <em>*</em></span>
          <textarea name="goals_notes" id="goalsNotes" placeholder="Ceritakan target atau tujuan lainmu">{{ old('goals_notes') }}</textarea>
        </label>

        <div class="wiz-field" style="margin-bottom:24px;">
          <span>Preferensi waktu latihan <em>*</em></span>
          <div class="wiz-choices wiz-choices--multi">
            <label class="wiz-choice">
              <input type="checkbox" name="preferred_times[]" value="pagi" required @checked(in_array('pagi', (array) old('preferred_times', [])))>
              <span>Pagi</span>
            </label>
            <label class="wiz-choice">
              <input type="checkbox" name="preferred_times[]" value="siang" @checked(in_array('siang', (array) old('preferred_times', [])))>
              <span>Siang</span>
            </label>
            <label class="wiz-choice">
              <input type="checkbox" name="preferred_times[]" value="sore" @checked(in_array('sore', (array) old('preferred_times', [])))>
              <span>Sore</span>
            </label>
            <label class="wiz-choice">
              <input type="checkbox" name="preferred_times[]" value="malam" @checked(in_array('malam', (array) old('preferred_times', [])))>
              <span>Malam</span>
            </label>
          </div>
        </div>

        <div class="wiz-field" style="margin-bottom:20px;">
          <span>Jenis keanggotaan yang diminati <em>*</em></span>
          <div class="wiz-plans">
            <label class="wiz-plan wiz-plan--free">
              <input type="radio" name="interested_plan_code" value="" @checked(old('interested_plan_code', $preselectedPlan) === null || old('interested_plan_code', $preselectedPlan) === '')>
              <span class="wiz-plan-body">
                <strong>Daftar akun dulu</strong>
                <b>Gratis</b>
                <small>Belum bayar, akses terbatas</small>
              </span>
            </label>
            @foreach ($plans as $plan)
              <label class="wiz-plan">
                <input type="radio" name="interested_plan_code" value="{{ $plan->code }}"
                       @checked(old('interested_plan_code', $preselectedPlan) === $plan->code)>
                <span class="wiz-plan-body">
                  <span class="wiz-plan-head">
                    <strong>{{ $plan->name }}</strong>
                    @if ($plan->is_popular)
                      <span class="wiz-plan-popular">Populer</span>
                    @endif
                  </span>
                  @if ($plan->is_promo_active)
                    <span class="wiz-plan-was">
                      <span class="wiz-plan-strike">Rp{{ number_format($plan->normal_price, 0, ',', '.') }}</span>
                      <span class="wiz-plan-save">−{{ $plan->discount_percent }}%</span>
                    </span>
                  @endif
                  <b>Rp{{ number_format($plan->effective_price, 0, ',', '.') }}</b>
                  <small>{{ $plan->duration_label }} &middot; Rp{{ number_format($plan->price_per_month, 0, ',', '.') }}/{{ $plan->price_unit }}</small>
                </span>
              </label>
            @endforeach
          </div>
          <p class="wiz-hint">Pilih "Daftar akun dulu" kalau ingin melihat-lihat. Kamu bisa memilih paket kapan saja setelah akun dibuat.</p>
        </div>

        <div class="wiz-note" style="margin-bottom:8px;">
          <strong>Tanggal mulai membership mengikuti tanggal pembayaran</strong> yang sudah dilakukan dan diverifikasi.
          Kamu tidak perlu memilih tanggal lagi. Untuk paket <em>Per Visit</em>, tanggal kunjungan dipilih saat checkout.
        </div>
      </div>

      {{-- STEP 4: PERSETUJUAN --}}
      <div class="wiz-panel" data-panel="4">
        <h2 class="wiz-panel-title">Persetujuan &amp; ketentuan</h2>
        <p class="wiz-panel-sub">Baca dengan teliti sebelum menyetujui.</p>

        <div class="terms-wrap">
          <div class="terms-box" id="termsBox" tabindex="0" role="region" aria-label="Syarat dan ketentuan AQWA Gym">
            <h4>1. Kondisi Kesehatan &amp; Kesadaran Risiko</h4>
          <ol>
            <li>Saya menyatakan berada dalam kondisi fisik dan mental yang sehat serta layak untuk melakukan aktivitas olahraga fisik.</li>
            <li>Saya menyadari bahwa aktivitas latihan beban, kardio, dan penggunaan peralatan kebugaran memiliki risiko cedera fisik yang tidak dapat dihindari sepenuhnya.</li>
            <li>Apabila saya memiliki riwayat penyakit tertentu (seperti gangguan jantung, tekanan darah tinggi, asma, atau cedera tulang/otot), saya telah berkonsultasi dengan dokter sebelum berlatih dan telah menginformasikannya kepada pihak pengelola.</li>
          </ol>

          <h4>2. Pembebasan Tanggung Jawab (Liability Waiver)</h4>
          <ol>
            <li>Saya bertanggung jawab penuh atas keselamatan diri saya sendiri selama berada di lingkungan <strong>Aqwa Gym</strong>.</li>
            <li>Saya membebaskan pihak pengelola, pemilik, dan seluruh staf <strong>Aqwa Gym</strong> dari segala bentuk tuntutan hukum maupun ganti rugi atas cedera fisik, masalah kesehatan, atau kecelakaan yang terjadi akibat kelalaian pribadi, ketidaksesuaian teknik latihan, maupun kondisi medis bawaan saya.</li>
          </ol>

          <h4>3. Tata Tertib Keselamatan &amp; Penggunaan Fasilitas</h4>
          <p>Saya bersedia mematuhi seluruh peraturan operasional yang berlaku, antara lain:</p>
          <ul>
            <li><strong>Pakaian &amp; Alas Kaki:</strong> Wajib mengenakan pakaian olahraga yang layak dan sepatu olahraga tertutup yang bersih. Dilarang berlatih tanpa alas kaki, memakai sandal, atau memakai sepatu berhak/keras yang dapat merusak lantai.</li>
            <li><strong>Handuk &amp; Botol Minum:</strong> Wajib membawa handuk kecil pribadi untuk menjaga kebersihan dan disarankan membawa botol minum tertutup (tumbler) agar tidak mudah tumpah di area latihan.</li>
            <li><strong>Cara Penggunaan Alat:</strong> Gunakan seluruh alat sesuai fungsinya. Apabila ragu atau belum memahami cara kerja suatu alat, silakan meminta bantuan staf atau pelatih yang bertugas.</li>
            <li><strong>Kontrol Beban:</strong> Dilarang membanting beban (dropping weights) secara berlebihan yang dapat merusak alat, lantai, maupun membahayakan pengunjung lain.</li>
            <li><strong>Pengunci Beban (Collar):</strong> Wajib memasang pengunci beban (barbell collar) saat berlatih menggunakan barbell untuk keamanan bersama.</li>
            <li><strong>Bersihkan Setelah Pakai:</strong> Wajib mengelap keringat pada bantalan kursi/alat menggunakan handuk atau cairan pembersih yang disediakan setelah selesai digunakan.</li>
            <li><strong>Kembalikan Beban (Re-rack):</strong> Wajib mengembalikan seluruh beban (weight plate, dumbbell, barbell, kettlebell, dan aksesori lainnya) ke rak semula sesuai urutan beratnya setelah selesai digunakan.</li>
            <li><strong>Sampah &amp; Makanan:</strong> Dilarang membawa makanan ke area latihan. Buang sampah dan tisu bekas pakai pada tempat sampah yang tersedia.</li>
            <li><strong>Barang Bawaan:</strong> Menjaga barang berharga pribadi secara mandiri. Pihak gym tidak bertanggung jawab atas kehilangan atau kerusakan barang pribadi di area latihan maupun loker.</li>
            <li><strong>Berbagi Alat (Sharing Equipment):</strong> Pada jam ramai, hindari memonopoli alat terlalu lama. Berikan kesempatan bergantian (work-in) kepada member lain yang ingin menggunakan alat yang sama.</li>
            <li><strong>Rekam Video &amp; Tripod:</strong> Diperbolehkan merekam latihan untuk evaluasi pribadi atau konten selama tidak menghalangi jalur jalan, tidak mengganggu kenyamanan pengunjung lain, dan tidak merekam orang lain tanpa izin.</li>
            <li><strong>Ketertiban &amp; Larangan Keras:</strong> Menjaga volume suara, menghormati sesama pengunjung dan staf, serta dilarang keras merokok/vape, membawa minuman keras, atau menggunakan obat-obatan terlarang di seluruh area gym.</li>
            <li><strong>Check-in &amp; Akses:</strong> Wajib melakukan check-in sebelum mulai berlatih. Kartu atau akun membership bersifat pribadi dan tidak dapat dipindahtangankan kepada orang lain.</li>
          </ul>

          <h4>4. Sanksi Pelanggaran</h4>
          <p>Saya memahami bahwa pelanggaran terhadap tata tertib keselamatan atau perusakan fasilitas secara disengaja dapat dikenakan teguran, kewajiban ganti rugi, hingga pencabutan hak keanggotaan tanpa pengembalian biaya (non-refundable).</p>
          </div>

          <div class="terms-fade" id="termsFade" aria-hidden="true">
            <span class="terms-scroll-hint">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="M6 13l6 6 6-6"/></svg>
              Scroll untuk baca semua
            </span>
          </div>
        </div>

        <div class="terms-progress" id="termsProgress">
          <div class="terms-progress-bar"><span id="termsProgressBar"></span></div>
          <span id="termsProgressText">0% dibaca</span>
        </div>

        <label class="terms-check is-locked" id="termsCheck">
          <input type="checkbox" name="terms_accepted" value="1" required
                 id="termsAccepted" disabled @checked(old('terms_accepted'))>
          <span class="terms-check-text">
            <strong>Dengan ini saya bersedia mengikuti semua aturan yang berlaku di Aqwa Gym.</strong><br>
            Saya sudah membaca dan memahami aturan. Saya menyatakan bahwa informasi yang saya berikan adalah benar dan saya menyetujui syarat serta ketentuan keanggotaan yang berlaku. Saya mengizinkan Sportainment Rabbani untuk menggunakan data saya untuk keperluan komunikasi terkait layanan gym.
            <span class="terms-lock-note" id="termsLockNote">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
              <span id="termsLockText">Baca sampai bawah dulu untuk mengaktifkan centang ini.</span>
            </span>
          </span>
        </label>

        <div class="wiz-grid" style="margin-top:22px;">
          <label class="wiz-field">
            <span>Password <em>*</em></span>
            <span class="pw-wrap">
              <input type="password" name="password" id="pw1" required autocomplete="new-password" minlength="8">
              <button type="button" class="pw-toggle" data-target="pw1" aria-label="Tampilkan password">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </span>
          </label>
          <label class="wiz-field">
            <span>Ulangi password <em>*</em></span>
            <span class="pw-wrap">
              <input type="password" name="password_confirmation" id="pw2" required autocomplete="new-password" minlength="8">
              <button type="button" class="pw-toggle" data-target="pw2" aria-label="Tampilkan password">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </span>
          </label>
        </div>

        <dl class="wiz-summary" id="wizSummary"></dl>
      </div>
    </div>

    <div class="wiz-foot">
      <p class="wiz-foot-info" id="wizFootInfo">Langkah 1 dari 4</p>
      <div class="wiz-foot-btns">
        <button type="button" class="btn btn-ghost" id="wizPrev" hidden>Kembali</button>
        <button type="button" class="btn btn-solid" id="wizNext">Lanjut</button>
        <button type="submit" class="btn btn-solid" id="wizSubmit" hidden>Buat akun</button>
      </div>
    </div>
  </form>

  <p class="auth-foot" style="margin-top:22px;">Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a></p>
</section>
@endsection

@push('scripts')
<script>
(function () {
  var form = document.getElementById('wizForm');
  if (!form) return;

  var panels = Array.prototype.slice.call(form.querySelectorAll('.wiz-panel'));
  var steps = Array.prototype.slice.call(document.querySelectorAll('.wiz-step'));
  var prevBtn = document.getElementById('wizPrev');
  var nextBtn = document.getElementById('wizNext');
  var submitBtn = document.getElementById('wizSubmit');
  var footInfo = document.getElementById('wizFootInfo');
  var errorBox = document.getElementById('wizError');
  var summary = document.getElementById('wizSummary');
  var current = 1;
  var total = panels.length;

  function showError(msg) {
    errorBox.textContent = msg;
    errorBox.classList.add('is-visible');
    errorBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  function clearError() {
    errorBox.classList.remove('is-visible');
    errorBox.textContent = '';
  }

  function validateStep(step) {
    var panel = panels[step - 1];
    var fields = Array.prototype.slice.call(panel.querySelectorAll('input, select, textarea'));
    var groups = {};

    for (var i = 0; i < fields.length; i++) {
      var el = fields[i];
      if (el.type === 'radio' || el.type === 'checkbox') {
        var key = el.name;
        if (!groups[key]) groups[key] = { required: el.required, items: [] };
        groups[key].items.push(el);
        if (el.required) groups[key].required = true;
      } else if (el.required && !el.value.trim()) {
        el.focus();
        return 'Lengkapi kolom "' + (el.closest('.wiz-field')?.querySelector('span')?.textContent.replace('*', '').trim() || el.name) + '".';
      } else if (el.type === 'email' && el.value && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(el.value)) {
        el.focus();
        return 'Format email belum benar.';
      } else if (el.type === 'password' && el.value && el.value.length < 8) {
        el.focus();
        return 'Password minimal 8 karakter.';
      }
    }

    for (var name in groups) {
      var g = groups[name];
      if (!g.required) continue;
      var checked = g.items.some(function (x) { return x.checked; });
      if (!checked) {
        if (name === 'terms_accepted') {
          var termsBox = document.getElementById('termsBox');
          if (termsBox) termsBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
          return 'Baca dulu syarat & ketentuan sampai bawah, lalu centang persetujuan.';
        }
        var label = g.items[0].closest('.wiz-field')?.querySelector('span')?.textContent.replace('*', '').trim() || name;
        return 'Pilih minimal satu untuk "' + label + '".';
      }
    }

    var pw = panel.querySelector('input[name="password"]');
    var pwc = panel.querySelector('input[name="password_confirmation"]');
    if (pw && pwc && pw.value !== pwc.value) {
      pwc.focus();
      return 'Konfirmasi password tidak sama.';
    }

    return null;
  }

  function buildSummary() {
    if (!summary) return;
    var data = new FormData(form);
    var plan = data.get('interested_plan_code');
    var planLabel = plan ? (form.querySelector('input[name="interested_plan_code"][value="' + plan + '"]')?.closest('.wiz-plan')?.querySelector('strong')?.textContent || plan) : 'Daftar akun dulu';
    var gender = data.get('gender') === 'ikhwan' ? 'Laki-laki (ganjil)' : data.get('gender') === 'akhwat' ? 'Perempuan (genap)' : '—';

    summary.innerHTML =
      '<div><dt>Nama</dt><dd>' + (data.get('name') || '—') + '</dd></div>' +
      '<div><dt>Email</dt><dd>' + (data.get('email') || '—') + '</dd></div>' +
      '<div><dt>Jadwal</dt><dd>' + gender + '</dd></div>' +
      '<div><dt>Keanggotaan</dt><dd>' + planLabel + '</dd></div>' +
      '<div><dt>Mulai</dt><dd>Mengikuti tanggal pembayaran</dd></div>' +
      '<div><dt>WhatsApp</dt><dd>' + (data.get('phone') || '—') + '</dd></div>';
  }

  function goTo(step) {
    current = Math.min(Math.max(step, 1), total);

    panels.forEach(function (p, i) {
      p.classList.toggle('is-active', i === current - 1);
    });

    steps.forEach(function (s, i) {
      var n = i + 1;
      s.classList.toggle('is-active', n === current);
      s.classList.toggle('is-done', n < current);
    });

    // Kembali hanya muncul kalau bukan step 1
    prevBtn.hidden = current === 1;
    prevBtn.style.display = current === 1 ? 'none' : '';

    // Lanjut berubah jadi "Buat akun" di step terakhir
    nextBtn.hidden = current === total;
    nextBtn.style.display = current === total ? 'none' : '';
    submitBtn.hidden = current !== total;
    submitBtn.style.display = current === total ? '' : 'none';

    footInfo.textContent = 'Langkah ' + current + ' dari ' + total;

    if (current === total) buildSummary();

    // panel 4 baru terlihat sekarang -> hitung ulang status baca
    if (current === total && typeof window.__termsUpdate === 'function') {
      requestAnimationFrame(function () { window.__termsUpdate(); });
    }

    window.scrollTo({ top: form.getBoundingClientRect().top + window.scrollY - 90, behavior: 'smooth' });
  }

  nextBtn.addEventListener('click', function () {
    clearError();
    var err = validateStep(current);
    if (err) { showError(err); return; }
    goTo(current + 1);
  });

  prevBtn.addEventListener('click', function () {
    clearError();
    goTo(current - 1);
  });

  steps.forEach(function (s, i) {
    s.addEventListener('click', function () {
      var target = i + 1;
      if (target <= current) { clearError(); goTo(target); }
    });
  });

  form.addEventListener('submit', function (e) {
    clearError();
    for (var s = 1; s <= total; s++) {
      var err = validateStep(s);
      if (err) {
        e.preventDefault();
        goTo(s);
        setTimeout(function () { showError(err); }, 320);
        return;
      }
    }
  });

  // auto-fill plan from query string
  var params = new URLSearchParams(window.location.search);
  var planParam = params.get('plan');
  if (planParam) {
    var input = form.querySelector('input[name="interested_plan_code"][value="' + planParam + '"]');
    if (input) input.checked = true;
  }

  /* ---------- conditional "Lainnya" fields ---------- */
  function bindConditional(checkboxId, wrapId, fieldId) {
    var cb = document.getElementById(checkboxId);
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

  bindConditional('healthLainnya', 'healthNotesWrap', 'healthNotes');
  bindConditional('goalsLainnya', 'goalsNotesWrap', 'goalsNotes');

  /* ---------- syarat & ketentuan: wajib baca sampai bawah ---------- */
  (function initTerms() {
    var box = document.getElementById('termsBox');
    var fade = document.getElementById('termsFade');
    var progress = document.getElementById('termsProgress');
    var bar = document.getElementById('termsProgressBar');
    var progressText = document.getElementById('termsProgressText');
    var check = document.getElementById('termsCheck');
    var input = document.getElementById('termsAccepted');
    var lockText = document.getElementById('termsLockText');
    if (!box || !input) return;

    var unlocked = false;

    function setUnlocked(on) {
      if (unlocked === on) return;
      unlocked = on;

      input.disabled = !on;
      check.classList.toggle('is-locked', !on);
      check.classList.toggle('is-unlocked', on);
      progress.classList.toggle('is-done', on);

      if (on) {
        progressText.textContent = 'Selesai dibaca';
        lockText.textContent = 'Kamu sudah membaca semua. Silakan centang persetujuan.';
      } else {
        lockText.textContent = 'Baca sampai bawah dulu untuk mengaktifkan centang ini.';
      }
    }

    function update() {
      // panel tersembunyi (display:none) -> ukuran 0, jangan dihitung
      if (box.clientHeight === 0) return;

      var max = box.scrollHeight - box.clientHeight;
      var pct = max <= 4 ? 100 : Math.min(100, Math.round((box.scrollTop / max) * 100));

      bar.style.width = pct + '%';
      if (!unlocked) progressText.textContent = pct + '% dibaca';

      // fade hilang saat sudah mendekati bawah
      if (fade) fade.classList.toggle('is-hidden', pct >= 92);

      if (pct >= 92) setUnlocked(true);
    }

    box.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);

    // kalau user sudah pernah centang (old input), buka juga
    if (input.checked) setUnlocked(true);

    // simpan supaya bisa dipanggil ulang saat panel dibuka
    window.__termsUpdate = update;
    update();
  })();

  /* ---------- password visibility toggle ---------- */
  Array.prototype.forEach.call(document.querySelectorAll('.pw-toggle'), function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.dataset.target);
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
      btn.style.color = show ? 'var(--navy)' : '';
    });
  });

  // pastikan tombol benar sejak awal
  goTo(1);
})();
</script>
@endpush
