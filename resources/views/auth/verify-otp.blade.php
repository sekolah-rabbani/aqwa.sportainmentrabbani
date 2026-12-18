@extends('layouts.app')

@section('title', 'Verifikasi Email — AQWA Gym & Fitness Center')

@push('head')
<style>
  .otp-input {
    width: 100%;
    height: 62px;
    padding: 0 16px;
    border: 1px solid var(--line-strong);
    border-radius: 14px;
    background: #fff;
    font-size: 26px;
    font-weight: 800;
    letter-spacing: .34em;
    text-align: center;
    font-variant-numeric: tabular-nums;
    transition: border-color .2s ease, box-shadow .2s ease;
  }
  .otp-input:focus {
    outline: none;
    border-color: var(--navy);
    box-shadow: 0 0 0 3px rgba(17,16,48,.1);
  }
  .otp-meta {
    display: flex; align-items: center; justify-content: space-between;
    gap: 10px; flex-wrap: wrap;
    margin: 10px 0 0;
    font-size: .76rem; color: var(--mut);
  }
  .otp-meta strong { color: var(--ink); }
  .otp-actions { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 16px; }
  .otp-actions form { flex: 1 1 auto; }
  .otp-actions button { width: 100%; }
  .otp-hint {
    margin: 16px 0 0;
    padding: 12px 14px;
    border-radius: 12px;
    background: rgba(253,207,10,.12);
    font-size: .78rem; line-height: 1.6; color: #7a5200;
  }
</style>
@endpush

@section('content')
<section class="auth-wrap">
  <div class="auth-deco" aria-hidden="true">
    <img src="{{ asset('assets/img/card/card-mockup-alpha.webp') }}" alt="" loading="lazy" decoding="async">
  </div>
  <div class="auth-card">
    <p class="kicker">Verifikasi email</p>
    <h1 class="auth-title">Masukkan kode verifikasi</h1>
    <p class="auth-sub">
      Kami mengirim <strong>{{ $length }} digit kode</strong> ke
      <strong>{{ $user->email }}</strong>. Kode berlaku {{ $ttl }} menit.
    </p>

    @if (session('status'))
      <div class="alert alert-info">{{ session('status') }}</div>
    @endif
    @if (session('error'))
      <div class="alert alert-error">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
      <div class="alert alert-error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('verification.otp.verify') }}" class="auth-form">
      @csrf
      <label>
        <span>Kode verifikasi</span>
        <input type="text" name="code" class="otp-input" inputmode="numeric"
               pattern="[0-9]*" maxlength="{{ $length }}" autocomplete="one-time-code"
               placeholder="{{ str_repeat('0', $length) }}" required autofocus>
      </label>

      <p class="otp-meta">
        <span>Belum menerima kode?</span>
        <span>Sisa percobaan kirim: <strong>{{ $remaining }}x</strong></span>
      </p>

      <button class="btn btn-solid btn-block" type="submit">Verifikasi</button>
    </form>

    <div class="otp-actions">
      <form method="POST" action="{{ route('verification.otp.send') }}">
        @csrf
        <button class="btn btn-ghost btn-block" type="submit" @disabled($remaining <= 0)>
          Kirim ulang kode
        </button>
      </form>
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="btn btn-ghost btn-block" type="submit">Keluar</button>
      </form>
    </div>

    <p class="otp-hint">
      Email belum terverifikasi? Kamu belum bisa memakai area member sampai kode ini dimasukkan.
      Kalau email salah, hubungi admin AQWA untuk memperbaikinya.
    </p>
  </div>
</section>
@endsection
