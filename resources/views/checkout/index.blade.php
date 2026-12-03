@extends('layouts.app')

@section('title', 'Checkout — AQWA Gym & Fitness Center')

@section('content')
<section class="checkout-wrap">
  <div class="checkout-head">
    <p class="kicker">Checkout</p>
    <h1 class="section-heading">Pilih paket membership</h1>
    <p class="section-sub">Bayar online lewat Tripay, atau chat admin kalau mau bayar di tempat.</p>
  </div>

  @if (session('status'))
    <div class="alert alert-info">{{ session('status') }}</div>
  @endif

  @guest
    <div class="alert alert-info">
      Sudah punya akun? <a href="{{ route('login') }}">Masuk</a> dulu supaya membership tersimpan di dashboard.
      Belum punya? <a href="{{ route('register') }}">Daftar gratis</a>.
    </div>
  @endguest

  <form method="POST" action="{{ route('checkout.store') }}" class="checkout-grid">
    @csrf

    <div class="checkout-plans">
      @foreach ($plans as $plan)
        <label class="checkout-plan {{ $selected && $selected->id === $plan->id ? 'is-selected' : '' }}">
          <input type="radio" name="plan" value="{{ $plan->code }}"
                 @checked($selected && $selected->id === $plan->id) required>
          <span class="checkout-plan-body">
            <span class="checkout-plan-name">{{ $plan->name }}</span>
            <span class="checkout-plan-price">Rp{{ number_format($plan->price, 0, ',', '.') }}</span>
            <span class="checkout-plan-meta">{{ $plan->duration_months }} bulan &middot; Rp{{ number_format($plan->price_per_month, 0, ',', '.') }}/bulan</span>
          </span>
        </label>
      @endforeach
    </div>

    <aside class="checkout-side">
      <h2 class="checkout-side-title">Metode pembayaran</h2>

      @if ($tripayReady && count($channels))
        <select name="method" class="checkout-select">
          <option value="">Pilih channel Tripay</option>
          @foreach ($channels as $channel)
            <option value="{{ $channel['code'] ?? '' }}">{{ $channel['name'] ?? $channel['code'] }}</option>
          @endforeach
        </select>
      @else
        <p class="checkout-note">
          Pembayaran online belum aktif. Isi <code>TRIPAY_API_KEY</code>, <code>TRIPAY_PRIVATE_KEY</code>,
          dan <code>TRIPAY_MERCHANT_CODE</code> di <code>.env</code> untuk mengaktifkan.
        </p>
      @endif

      <button class="btn btn-solid btn-block" type="submit">Lanjut ke pembayaran</button>

      <p class="checkout-note">
        Butuh bantuan? <a href="https://wa.me/{{ config('aqwa.whatsapp') }}" target="_blank" rel="noopener">Chat admin</a>.
      </p>
    </aside>
  </form>
</section>
@endsection
