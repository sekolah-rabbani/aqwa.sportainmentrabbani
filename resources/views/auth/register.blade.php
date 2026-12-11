@extends('layouts.app')

@section('title', 'Daftar — AQWA Gym & Fitness Center')

@section('content')
<section class="auth-wrap">
  <div class="auth-deco" aria-hidden="true">
    <img src="{{ asset('assets/img/card/card-mockup-alpha.webp') }}" alt="" loading="lazy" decoding="async">
  </div>
  <div class="auth-card">
    <p class="kicker">Member baru</p>
    <h1 class="auth-title">Buat akun AQWA</h1>
    <p class="auth-sub">Daftar sekali, lalu pilih paket membership dan bayar online.</p>

    @if ($errors->any())
      <div class="alert alert-error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('register.store') }}" class="auth-form">
      @csrf
      <label>
        <span>Nama lengkap</span>
        <input type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
      </label>
      <label>
        <span>Email</span>
        <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
      </label>
      <label>
        <span>Nomor WhatsApp <em>(opsional)</em></span>
        <input type="tel" name="phone" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx" autocomplete="tel">
      </label>
      <label>
        <span>Jadwal latihan</span>
        <select name="gender">
          <option value="">Pilih nanti</option>
          <option value="ikhwan" @selected(old('gender') === 'ikhwan')>Laki-laki (tanggal ganjil)</option>
          <option value="akhwat" @selected(old('gender') === 'akhwat')>Perempuan (tanggal genap)</option>
        </select>
      </label>
      <label>
        <span>Password</span>
        <input type="password" name="password" required autocomplete="new-password">
      </label>
      <label>
        <span>Ulangi password</span>
        <input type="password" name="password_confirmation" required autocomplete="new-password">
      </label>
      <button class="btn btn-solid btn-block" type="submit">Daftar</button>
    </form>

    <p class="auth-foot">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
  </div>
</section>
@endsection
