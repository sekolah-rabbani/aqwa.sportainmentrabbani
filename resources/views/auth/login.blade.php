@extends('layouts.app')

@section('title', 'Masuk — AQWA Gym & Fitness Center')

@section('content')
<section class="auth-wrap">
  <div class="auth-deco" aria-hidden="true">
    <img src="{{ asset('assets/img/card/card-mockup-alpha.webp') }}" alt="" loading="lazy" decoding="async">
  </div>
  <div class="auth-card">
    <p class="kicker">Member area</p>
    <h1 class="auth-title">Masuk ke akunmu</h1>
    <p class="auth-sub">Kelola membership, lihat riwayat pembayaran, dan cek sisa hari aktif.</p>

    @if (session('status'))
      <div class="alert alert-info">{{ session('status') }}</div>
    @endif
    @if (session('error'))
      <div class="alert alert-error">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
      <div class="alert alert-error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="auth-form">
      @csrf
      <label>
        <span>Email</span>
        <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
      </label>
      <label>
        <span>Password</span>
        <input type="password" name="password" required autocomplete="current-password">
      </label>
      <label class="auth-check">
        <input type="checkbox" name="remember" value="1"> Ingat saya
      </label>
      <button class="btn btn-solid btn-block" type="submit">Masuk</button>
    </form>

    <p class="auth-foot">
      <a href="{{ route('password.request') }}">Lupa password?</a>
    </p>
    <p class="auth-foot">Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a></p>
  </div>
</section>
@endsection
