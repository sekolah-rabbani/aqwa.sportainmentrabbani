@extends('layouts.member')

@section('title', 'Voucher & Referral — AQWA Member')
@section('crumb', 'Aktivitas')
@section('heading', 'Voucher & Referral')

@section('content')

<div class="mb-page-head">
  <div>
    <h2>Voucher <em>Kamu</em></h2>
    <p>Voucher dari mengajak teman, plus kode referral milikmu.</p>
  </div>
  <div class="mb-page-actions">
    <a class="mb-btn mb-btn-yellow" href="{{ route('checkout.index') }}">Pakai Voucher</a>
  </div>
</div>

@if (session('status'))
  <div class="alert alert-info" style="margin-bottom:16px">{{ session('status') }}</div>
@endif

{{-- KODE REFERRAL SAYA --}}
@if ($referralEnabled)
  <div class="mb-card" style="margin-bottom:16px">
    <div class="mb-card-head">
      <h3>Kode referral kamu</h3>
      <small>{{ $aktifCount }} / {{ $maxActive }} voucher aktif</small>
    </div>

    @if (! $isActiveMember)
      <div class="alert alert-warning" style="margin-bottom:12px">
        Membership kamu belum aktif. Kode referral baru bisa dipakai setelah membership aktif.
      </div>
    @endif

    <p style="font-size:.86rem;line-height:1.6;color:var(--body);margin:0 0 12px">
      Bagikan kode ini ke teman. Saat mereka mendaftar dan pembayarannya lunas,
      kamu dapat voucher <strong>{{ $percent }}%</strong>
      (maksimal Rp{{ number_format($maxDiscount, 0, ',', '.') }})
      yang berlaku {{ $validDays }} hari.
    </p>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px" class="mb-ref-grid">
      <div style="padding:12px 14px;border:1px solid var(--line);border-radius:12px;background:#fff">
        <div style="font-size:.68rem;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">
          Kode member
        </div>
        <div style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:1rem;font-weight:700;letter-spacing:.06em;word-break:break-all">
          {{ $referralCode ?: '—' }}
        </div>
      </div>

      <div style="padding:12px 14px;border:1px solid var(--line);border-radius:12px;background:#fff">
        <div style="font-size:.68rem;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">
          Nomor HP
        </div>
        <div style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:1rem;font-weight:700;letter-spacing:.06em">
          {{ $referralPhone ?: '—' }}
        </div>
      </div>
    </div>

    <p style="font-size:.76rem;line-height:1.6;color:var(--muted);margin:12px 0 0">
      Teman memasukkan salah satu kode di atas pada kolom kode saat checkout.
      Voucher hanya berlaku untuk transaksi pertama mereka.
    </p>
  </div>
@endif

{{-- DAFTAR VOUCHER --}}
<div class="mb-card">
  <div class="mb-card-head">
    <h3>Voucher milikmu</h3>
    <small>{{ $vouchers->count() }} voucher</small>
  </div>

  @if ($vouchers->count())
    <div style="display:flex;flex-direction:column;gap:10px">
      @foreach ($vouchers as $v)
        @php
          $expired = $v->ends_at && $v->ends_at->isPast();
          $used = $v->used_count > 0;
          $usable = ! $used && ! $expired && $v->is_active;
        @endphp

        <div style="padding:14px;border:1px solid {{ $usable ? 'var(--line-strong)' : 'var(--line)' }};border-radius:12px;background:{{ $usable ? '#fff' : '#fafafb' }};{{ $usable ? '' : 'opacity:.7' }}">
          <div style="display:flex;justify-content:space-between;gap:10px;align-items:flex-start;flex-wrap:wrap">
            <div style="min-width:0">
              <div style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:.92rem;font-weight:700;letter-spacing:.04em;word-break:break-all">
                {{ $v->code }}
              </div>
              <div style="font-size:.78rem;color:var(--muted);margin-top:4px">
                Potongan {{ $v->label }}
                @if ($v->max_discount)
                  &middot; maks Rp{{ number_format($v->max_discount, 0, ',', '.') }}
                @endif
              </div>
            </div>

            <span style="flex:0 0 auto;padding:4px 10px;border-radius:999px;font-size:.7rem;font-weight:800;text-transform:uppercase;letter-spacing:.06em;
                         background:{{ $used ? '#ececef' : ($expired ? '#fdecec' : '#e8f5ec') }};
                         color:{{ $used ? '#6e6e73' : ($expired ? '#a33' : '#1c6b3a') }}">
              {{ $used ? 'Sudah dipakai' : ($expired ? 'Kedaluwarsa' : 'Bisa dipakai') }}
            </span>
          </div>

          <div style="font-size:.76rem;color:var(--muted);margin-top:8px">
            Berlaku sampai {{ $v->ends_at?->translatedFormat('d F Y') ?? 'tanpa batas' }}
          </div>

          @if ($usable)
            <a href="{{ route('checkout.index', ['voucher' => $v->code]) }}"
               style="display:inline-block;margin-top:10px;padding:8px 16px;border-radius:999px;background:#111030;color:#fff;font-size:.78rem;font-weight:700;text-decoration:none">
              Pakai sekarang
            </a>
          @endif
        </div>
      @endforeach
    </div>
  @else
    <div style="padding:28px;text-align:center">
      <p style="font-size:.9rem;color:var(--muted);margin:0 0 6px">Belum ada voucher.</p>
      <p style="font-size:.8rem;color:var(--muted);margin:0">
        Ajak teman bergabung dengan kode referral di atas untuk mendapatkan voucher.
      </p>
    </div>
  @endif
</div>

@endsection

@push('styles')
<style>
  @media (max-width: 560px) {
    .mb-ref-grid { grid-template-columns: 1fr !important; }
  }
</style>
@endpush
