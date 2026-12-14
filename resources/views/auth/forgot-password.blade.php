@extends('layouts.app')

@section('title', 'Lupa Password — AQWA Gym & Fitness Center')

@section('content')
<section class="auth-wrap">
  <div class="auth-deco" aria-hidden="true">
    <img src="{{ asset('assets/img/card/card-mockup-alpha.webp') }}" alt="" loading="lazy" decoding="async">
  </div>
  <div class="auth-card">
    <p class="kicker">Member area</p>
    <h1 class="auth-title">Lupa password?</h1>
    <p class="auth-sub">Masukkan email yang kamu pakai saat mendaftar. Kami akan mengirim tautan untuk membuat password baru.</p>

    @if (session('status'))
      <div class="alert alert-info">{{ session('status') }}</div>
    @endif
    @if (session('error'))
      <div class="alert alert-error">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
      <div class="alert alert-error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="auth-form">
      @csrf
      <label>
        <span>Email</span>
        <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="nama@email.com">
      </label>
      <button class="btn btn-solid btn-block" type="submit">Kirim tautan reset</button>
    </form>

    <p class="auth-foot">
      Sudah ingat password? <a href="{{ route('login') }}">Masuk di sini</a>
    </p>
    <p class="auth-foot">
      Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a>
    </p>
  </div>
</section>
@endsection
