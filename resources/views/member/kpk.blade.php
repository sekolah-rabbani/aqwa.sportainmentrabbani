@extends('layouts.member')

@section('title', 'KPK Karyawan — AQWA Member')
@section('crumb', 'Akun')
@section('heading', 'KPK Karyawan')

@section('content')

<div class="mb-page-head">
  <div>
    <h2>Pembayaran <em>KPK</em></h2>
    <p>Status relasi NIK karyawan dan riwayat pembayaran KPK kamu.</p>
  </div>
  <div class="mb-page-actions">
    <a class="mb-btn mb-btn-yellow" href="{{ route('checkout.index') }}">Perpanjang / Beli Paket</a>
  </div>
</div>

@if (! $link)
  {{-- BELUM TERHUBUNG --}}
  <div class="mb-card">
    <div class="mb-card-head">
      <h3>Belum terhubung ke NIK karyawan</h3>
      <span class="aq-badge aq-badge-muted">Belum ada</span>
    </div>

    <p style="font-size:.88rem;line-height:1.7;color:var(--body);margin:0 0 14px">
      Akun ini belum terhubung ke NIK karyawan Yayasan Rabbani, jadi belum bisa
      memakai <strong>KPK (Kredit Pembelanjaan Karyawan)</strong>.
    </p>

    <div style="padding:14px;border:1px solid var(--line);border-radius:12px;background:#faf9ff;margin-bottom:16px">
      <p style="margin:0 0 8px;font-size:.8rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#5b3fa8">
        Cara mengaktifkan
      </p>
      <ol style="margin:0;padding-left:18px;font-size:.85rem;line-height:1.8;color:var(--body)">
        <li>Klik <strong>Perpanjang / Beli Paket</strong> di atas.</li>
        <li>Pilih paket <strong>1 Bulan</strong> (KPK hanya untuk paket ini).</li>
        <li>Masukkan <strong>NIK</strong> kamu (diawali <strong>Y</strong>, mis. Y20140310004) di kolom kode voucher.</li>
        <li>Pilih hubungan kamu dengan pemilik NIK (diri sendiri atau keluarga).</li>
        <li>Tunggu admin menyetujui relasi. Setelah disetujui, pembayaran KPK bisa diverifikasi.</li>
      </ol>
    </div>

    <a class="mb-btn mb-btn-yellow" href="{{ route('checkout.index') }}">Mulai di halaman checkout</a>
  </div>
@else
  {{-- SUDAH TERHUBUNG --}}
  <div class="mb-card" style="margin-bottom:16px">
    <div class="mb-card-head">
      <h3>Relasi NIK kamu</h3>
      <span class="aq-badge {{ $link->isApproved() ? 'aq-badge-ok' : ($link->isRejected() ? 'aq-badge-danger' : 'aq-badge-warn') }}">
        {{ $link->statusLabel() }}
      </span>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;margin-bottom:14px">
      <div style="padding:12px 14px;border:1px solid var(--line);border-radius:12px;background:#fff">
        <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">NIK</small>
        <strong style="font-size:.9rem">{{ $link->nik }}</strong>
      </div>
      <div style="padding:12px 14px;border:1px solid var(--line);border-radius:12px;background:#fff">
        <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Nama karyawan</small>
        <strong style="font-size:.9rem">{{ $link->employee_name ?? '—' }}</strong>
      </div>
      <div style="padding:12px 14px;border:1px solid var(--line);border-radius:12px;background:#fff">
        <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Hubungan</small>
        <strong style="font-size:.9rem">{{ $link->relationLabel() }}</strong>
      </div>
      <div style="padding:12px 14px;border:1px solid var(--line);border-radius:12px;background:#fff">
        <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Nama akun</small>
        <strong style="font-size:.9rem">{{ auth()->user()->name }}</strong>
      </div>
    </div>

    @if ($link->isPending())
      <div class="alert alert-warning" style="margin-bottom:12px">
        <strong>Menunggu verifikasi admin.</strong>
        Relasi kamu sudah tercatat, tapi pembayaran KPK baru bisa diverifikasi
        setelah admin menyetujui. Kamu tetap bisa checkout sekarang — pesanan
        akan menunggu sampai relasinya disetujui.
      </div>
    @elseif ($link->isRejected())
      <div class="alert alert-danger" style="margin-bottom:12px">
        <strong>Relasi ditolak admin.</strong>
        @if ($link->review_note)
          Alasan: {{ $link->review_note }}
        @endif
        <br>
        Admin bisa memperbaiki relasi ini langsung — kamu
        <strong>tidak perlu checkout ulang</strong>. Hubungi admin AQWA lewat
        <a href="https://wa.me/{{ config('aqwa.whatsapp') }}" target="_blank" rel="noopener"
           style="font-weight:700;text-decoration:underline">WhatsApp</a>
        supaya diperbaiki.
      </div>
    @else
      <div class="alert alert-success" style="margin-bottom:12px">
        <strong>Relasi disetujui.</strong>
        Kamu bisa memakai KPK untuk paket 1 Bulan. Bulan berikutnya cukup
        checkout ulang dengan NIK yang sama.
      </div>
    @endif

    @if ($link->reviewed_at)
      <p style="font-size:.78rem;color:var(--muted);margin:0">
        Ditinjau {{ $link->reviewed_at->translatedFormat('d F Y, H:i') }} WIB
        @if ($link->reviewed_by) oleh {{ $link->reviewed_by }} @endif
      </p>
    @endif
  </div>

  {{-- RIWAYAT KPK --}}
  <div class="mb-card">
    <div class="mb-card-head">
      <h3>Riwayat pembayaran KPK</h3>
      <small>{{ $orders->count() }} pesanan</small>
    </div>

    @if ($orders->count())
      <div style="display:flex;flex-direction:column;gap:8px">
        @foreach ($orders as $order)
          <a href="{{ route('member.orders.show', $order->reference) }}"
             style="display:flex;align-items:center;gap:12px;padding:12px 14px;border:1px solid var(--line);border-radius:12px;background:#fff;text-decoration:none;color:inherit">
            <div style="flex:1 1 auto;min-width:0">
              <strong style="display:block;font-size:.86rem">{{ $order->plan?->name ?? 'Paket' }}</strong>
              <small style="color:var(--muted);font-size:.76rem">
                {{ $order->reference }} &middot; periode {{ $order->kpk_period ?? '—' }}
              </small>
            </div>
            <div style="text-align:right;flex:0 0 auto">
              <strong style="display:block;font-size:.86rem">Rp{{ number_format($order->total, 0, ',', '.') }}</strong>
              <span class="aq-badge {{ $order->status === 'paid' ? 'aq-badge-ok' : 'aq-badge-warn' }}" style="font-size:9.5px">
                {{ $order->status_label }}
              </span>
            </div>
          </a>
        @endforeach
      </div>
    @else
      <p style="font-size:.86rem;color:var(--muted);margin:0">
        Belum ada pesanan KPK. Mulai dari halaman checkout dengan paket 1 Bulan.
      </p>
    @endif
  </div>
@endif

@endsection
