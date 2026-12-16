@extends('layouts.member')

@section('title', 'Pesanan — AQWA Member')
@section('crumb', 'Aktivitas')
@section('heading', 'Pesanan')

@section('content')

<div class="mb-page-head">
  <div>
    <h2>Riwayat <em>Pesanan</em></h2>
    <p>Semua pembelian membership dan tiket visit kamu.</p>
  </div>
  <div class="mb-page-actions">
    <a class="mb-btn mb-btn-yellow" href="{{ route('checkout.index') }}">Beli Paket</a>
  </div>
</div>

<div class="mb-card">
  <div class="mb-card-head">
    <h3>Daftar Pesanan</h3>
    <small>{{ $hitung['semua'] }} total</small>
  </div>

  <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px">
    @foreach (['semua' => 'Semua', 'lunas' => 'Lunas', 'belum' => 'Belum bayar', 'visit' => 'Visit'] as $key => $label)
      <a class="mb-btn mb-btn-sm {{ $filter === $key ? 'mb-btn-yellow' : 'mb-btn-ghost' }}"
         href="{{ route('member.orders', ['status' => $key]) }}">
        {{ $label }} ({{ $hitung[$key] }})
      </a>
    @endforeach
  </div>

  @if ($orders->count())
    <div class="mb-table-wrap">
      <table class="mb-table">
        <thead>
          <tr>
            <th>Referensi</th>
            <th>Paket</th>
            <th>Total</th>
            <th>Status</th>
            <th>Tanggal</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($orders as $order)
            <tr>
              <td class="strong">{{ $order->reference }}</td>
              <td>
                {{ $order->plan->name ?? '—' }}
                @if ($order->plan?->is_visit && $order->visit_date)
                  <div style="font-size:11px;color:var(--mut)">{{ $order->visit_date->translatedFormat('d M Y') }}</div>
                @endif
              </td>
              <td class="num">Rp{{ number_format($order->total, 0, ',', '.') }}</td>
              <td>
                @if ($order->status === 'paid')
                  <span class="mb-badge mb-badge-ok">Lunas</span>
                @elseif ($order->status === 'unpaid')
                  <span class="mb-badge mb-badge-warn">Belum bayar</span>
                @elseif ($order->status === 'failed')
                  <span class="mb-badge mb-badge-danger">Ditolak</span>
                @else
                  <span class="mb-badge mb-badge-danger">{{ ucfirst($order->status) }}</span>
                @endif
              </td>
              <td style="font-size:12px;color:var(--mut)">{{ $order->created_at?->translatedFormat('d M Y') }}</td>
              <td>
                <a class="mb-btn mb-btn-ghost mb-btn-sm" href="{{ route('member.orders.show', $order->reference) }}">Detail</a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div style="margin-top:14px">{{ $orders->links('pagination.member') }}</div>
  @else
    <div class="mb-empty">
      <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2h9l5 5v15H6z"/><path d="M15 2v5h5"/></svg>
      <h4>Belum ada pesanan</h4>
      <p>Pilih paket membership atau tiket visit untuk mulai.</p>
      <a class="mb-btn mb-btn-yellow mb-btn-sm" style="margin-top:12px" href="{{ route('checkout.index') }}">Lihat paket</a>
    </div>
  @endif
</div>

@endsection
