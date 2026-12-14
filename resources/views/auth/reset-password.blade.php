@extends('layouts.app')

@section('title', 'Atur Ulang Password — AQWA Gym & Fitness Center')

@section('content')
<section class="auth-wrap">
  <div class="auth-deco" aria-hidden="true">
    <img src="{{ asset('assets/img/card/card-mockup-alpha.webp') }}" alt="" loading="lazy" decoding="async">
  </div>
  <div class="auth-card">
    <p class="kicker">Member area</p>
    <h1 class="auth-title">Buat password baru</h1>
    <p class="auth-sub">Password minimal 8 karakter. Setelah tersimpan, kamu bisa langsung masuk dengan password baru.</p>

    @if (session('error'))
      <div class="alert alert-error">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
      <div class="alert alert-error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="auth-form">
      @csrf
      <input type="hidden" name="token" value="{{ $token }}">

      <label>
        <span>Email</span>
        <input type="email" name="email" value="{{ old('email', $email) }}" required readonly autocomplete="email">
      </label>
      <label>
        <span>Password baru</span>
        <input type="password" name="password" required autofocus autocomplete="new-password" minlength="8">
      </label>
      <label>
        <span>Ulangi password baru</span>
        <input type="password" name="password_confirmation" required autocomplete="new-password" minlength="8">
      </label>

      <button class="btn btn-solid btn-block" type="submit">Simpan password baru</button>
    </form>

    <p class="auth-foot">
      Tautan sudah kedaluwarsa? <a href="{{ route('password.request') }}">Minta tautan baru</a>
    </p>
  </div>
</section>
@endsection
