@extends('layouts.app')

@section('title', 'Pesanan ' . $order->reference . ' — AQWA')

@section('content')
<section class="checkout-wrap">
  <div class="checkout-head">
    <p class="kicker">Pesanan</p>
    <h1 class="section-heading">{{ $order->reference }}</h1>
    <p class="section-sub">Status: <strong>{{ strtoupper($order->status) }}</strong></p>
  </div>

  <div class="order-card">
    <dl class="order-list">
      <div><dt>Paket</dt><dd>{{ $order->plan->name }}</dd></div>
      <div><dt>Durasi</dt><dd>{{ $order->plan->duration_months }} bulan</dd></div>
      <div><dt>Subtotal</dt><dd>Rp{{ number_format($order->amount, 0, ',', '.') }}</dd></div>
      <div><dt>Biaya</dt><dd>Rp{{ number_format($order->fee, 0, ',', '.') }}</dd></div>
      <div class="order-total"><dt>Total</dt><dd>Rp{{ number_format($order->total, 0, ',', '.') }}</dd></div>
    </dl>

    @if ($order->checkout_url)
      <a class="btn btn-solid btn-block" href="{{ $order->checkout_url }}" target="_blank" rel="noopener">Buka halaman pembayaran</a>
    @else
      <p class="checkout-note">Instruksi pembayaran akan dikirim admin lewat WhatsApp.</p>
      <a class="btn btn-solid btn-block" href="https://wa.me/{{ config('aqwa.whatsapp') }}?text={{ urlencode('Halo AQWA, saya sudah buat pesanan '.$order->reference) }}" target="_blank" rel="noopener">Konfirmasi ke admin</a>
    @endif

    <a class="btn btn-ghost btn-block" href="{{ route('dashboard') }}">Ke dashboard</a>
  </div>
</section>
@endsection
