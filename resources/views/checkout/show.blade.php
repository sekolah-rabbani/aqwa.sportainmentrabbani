@extends('layouts.app')

@section('title', 'Pesanan ' . $order->reference . ' — AQWA')

@push('head')
<style>
  .ord-wrap { padding: clamp(20px, 3vw, 40px) 0 clamp(40px, 6vw, 64px); }
  .ord-head { margin-bottom: clamp(20px, 3vw, 28px); }
  .ord-status {
    display: inline-flex; align-items: center; gap: 7px;
    margin-top: 12px; padding: 6px 14px; border-radius: 999px;
    font-size: .76rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase;
  }
  .ord-status--unpaid { background: #fff4e0; color: #8a5a00; }
  .ord-status--paid { background: #e6f6ec; color: #1c6b3a; }
  .ord-status--failed, .ord-status--expired { background: #fdecec; color: #8a1c1c; }

  .ord-grid {
    display: grid; grid-template-columns: minmax(0, 1.2fr) minmax(0, .8fr);
    gap: clamp(18px, 2.6vw, 28px); align-items: start;
  }
  @media (max-width: 900px) { .ord-grid { grid-template-columns: 1fr; } }

  .ord-card {
    background: #fff; border-radius: var(--r);
    box-shadow: 0 0 0 1px rgba(10,10,10,.05), 0 2px 24px rgba(10,10,10,.05);
    padding: clamp(20px, 2.6vw, 28px);
  }
  .ord-card + .ord-card { margin-top: var(--tight); }

  .ord-label { font-size: .74rem; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: var(--mut); margin-bottom: 14px; }

  .bank-box {
    border-radius: 16px; overflow: hidden;
    background: var(--navy); color: #fff;
    background-image: radial-gradient(120% 130% at 100% 0%, rgba(253,207,10,.18), transparent 58%);
  }
  .bank-top { padding: 20px 22px 16px; }
  .bank-name { font-size: .74rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: rgba(255,255,255,.6); }
  .bank-number {
    display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
    margin-top: 8px;
  }
  .bank-number strong {
    font-size: clamp(1.4rem, 3vw, 1.9rem); font-weight: 700;
    letter-spacing: .04em; font-variant-numeric: tabular-nums;
  }
  .bank-copy {
    padding: 6px 12px; border-radius: 999px;
    font-size: .72rem; font-weight: 700;
    background: rgba(255,255,255,.14); color: #fff;
    box-shadow: inset 0 0 0 1px rgba(255,255,255,.28);
    transition: background-color .2s ease;
  }
  .bank-copy:hover { background: rgba(255,255,255,.24); }
  .bank-holder { margin-top: 8px; font-size: .82rem; color: rgba(255,255,255,.72); }

  .bank-amount {
    display: flex; align-items: baseline; justify-content: space-between; gap: 14px;
    padding: 16px 22px; background: var(--yellow); color: var(--navy);
  }
  .bank-amount span { font-size: .78rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
  .bank-amount strong { font-size: clamp(1.3rem, 2.6vw, 1.7rem); font-weight: 700; font-variant-numeric: tabular-nums; }

  .bank-note {
    padding: 14px 22px 18px;
    font-size: .8rem; line-height: 1.6; color: rgba(255,255,255,.78);
  }
  .bank-note strong { color: var(--yellow); }

  .ord-list { display: flex; flex-direction: column; gap: 10px; margin: 0; }
  .ord-list > div { display: flex; justify-content: space-between; gap: 16px; font-size: .9rem; }
  .ord-list dt { color: var(--mut); }
  .ord-list dd { margin: 0; font-weight: 600; font-variant-numeric: tabular-nums; text-align: right; }
  .ord-total { padding-top: 12px; border-top: 1px solid var(--line); font-size: 1.02rem; }
  .ord-total dd { font-weight: 700; }

  .claim-form { display: flex; flex-direction: column; gap: 14px; }
  .claim-field { display: flex; flex-direction: column; gap: 7px; }
  .claim-field > span { font-size: .82rem; font-weight: 700; color: var(--body); }
  .claim-field > span em { font-style: normal; font-weight: 500; color: var(--mut); }
  .claim-field input[type="file"] {
    padding: 11px 13px; font-size: .86rem;
    background: var(--paper); border: 1px dashed rgba(10,10,10,.22); border-radius: 12px;
    cursor: pointer;
  }
  .claim-field textarea {
    padding: 11px 13px; font: inherit; font-size: .9rem;
    background: var(--paper); border: 1px solid rgba(10,10,10,.1); border-radius: 12px;
    resize: vertical; min-height: 70px;
  }
  .claim-hint { font-size: .76rem; line-height: 1.5; color: var(--mut); }
  .claim-hint strong { color: var(--body); }

  .ord-help {
    margin-top: 16px; padding: 14px 16px; border-radius: 14px;
    background: #fff8e1; box-shadow: inset 0 0 0 1px rgba(253,207,10,.5);
    font-size: .82rem; line-height: 1.55; color: var(--body);
  }
  .ord-help a { font-weight: 700; color: var(--ink); text-decoration: underline; text-underline-offset: 3px; }

  .proof-preview {
    display: flex; align-items: center; gap: 12px;
    padding: 12px 14px; border-radius: 12px;
    background: var(--paper); font-size: .82rem;
  }
</style>
@endpush

@section('content')
<section class="ord-wrap">
  <div class="ord-head">
    <p class="kicker">Pesanan</p>
    <h1 class="section-heading">{{ $order->reference }}</h1>
    <span class="ord-status ord-status--{{ $order->status }}">{{ strtoupper($order->status) }}</span>
  </div>

  @if (session('status'))
    <div class="alert alert-info">{{ session('status') }}</div>
  @endif
  @if ($errors->any())
    <div class="alert alert-error">{{ $errors->first() }}</div>
  @endif

  <div class="ord-grid">
    <div>
      @if ($order->payment_type === 'manual' && $order->status === 'unpaid')
        <div class="ord-card" style="padding:0;overflow:hidden;">
          <div class="bank-box">
            <div class="bank-top">
              <p class="bank-name">Transfer ke</p>
              <div class="bank-number">
                <strong id="bankNumber">{{ $manual['bank_name'] }} · {{ $manual['account_number'] }}</strong>
                <button type="button" class="bank-copy" id="copyAccount">Salin</button>
              </div>
              <p class="bank-holder">a.n. {{ $manual['account_holder'] }}</p>
            </div>
            <div class="bank-amount">
              <span>Total transfer</span>
              <strong>Rp{{ number_format($order->total, 0, ',', '.') }}</strong>
            </div>
            <p class="bank-note">
              Transfer <strong>tepat sampai 3 digit terakhir</strong> (kode unik
              <strong>{{ str_pad((string) $order->unique_code, 3, '0', STR_PAD_LEFT) }}</strong>)
              supaya pembayaranmu bisa diverifikasi otomatis.
              @if ($order->expires_at)
                <br>Batas bayar: {{ $order->expires_at->translatedFormat('d F Y, H:i') }} WIB.
              @endif
            </p>
          </div>
        </div>
      @endif

      @if ($order->payment_type === 'tripay' && $order->checkout_url && $order->status === 'unpaid')
        <div class="ord-card">
          <p class="ord-label">Pembayaran online</p>
          <p style="margin:0 0 16px;font-size:.9rem;line-height:1.6;color:var(--body);">
            Selesaikan pembayaran di halaman Tripay. Membership aktif otomatis setelah pembayaran terkonfirmasi.
          </p>
          <a class="btn btn-solid btn-block" href="{{ $order->checkout_url }}" target="_blank" rel="noopener">Buka halaman pembayaran</a>
        </div>
      @endif

      @if ($order->status === 'unpaid')
        <div class="ord-card">
          <p class="ord-label">Konfirmasi pembayaran</p>

          <form method="POST" action="{{ route('checkout.claim', $order->reference) }}" enctype="multipart/form-data" class="claim-form">
            @csrf

            <label class="claim-field">
              <span>Bukti transfer <em>(opsional)</em></span>
              <input type="file" name="proof" accept="image/*">
              <p class="claim-hint">
                <strong>Upload bukti mempercepat verifikasi.</strong> Tanpa bukti, admin akan mengecek mutasi rekening secara manual.
              </p>
            </label>

            <label class="claim-field">
              <span>Catatan untuk admin <em>(opsional)</em></span>
              <textarea name="note" placeholder="Contoh: transfer dari rekening BCA a.n. Ahmad">{{ $order->admin_note }}</textarea>
            </label>

            <button class="btn btn-solid btn-block" type="submit">Saya sudah bayar</button>
          </form>

          @if ($order->claimed_paid_at)
            <div class="proof-preview" style="margin-top:14px;">
              <span>Konfirmasi dikirim {{ $order->claimed_paid_at->diffForHumans() }}. Menunggu verifikasi admin.</span>
            </div>
          @endif

          <div class="ord-help">
            Ada kendala atau salah transfer?
            <a href="https://wa.me/{{ config('aqwa.whatsapp') }}?text={{ urlencode('Halo AQWA, saya ada kendala pembayaran untuk pesanan '.$order->reference.' sebesar Rp'.number_format($order->total, 0, ',', '.')) }}" target="_blank" rel="noopener">
              Hubungi admin via WhatsApp
            </a>
          </div>
        </div>
      @endif

      @if ($order->status === 'paid')
        <div class="ord-card">
          <p class="ord-label">Pembayaran diterima</p>
          <p style="margin:0 0 16px;font-size:.9rem;line-height:1.6;color:var(--body);">
            Membership kamu sudah aktif. Kartu member bisa dilihat di dashboard.
          </p>
          <a class="btn btn-solid btn-block" href="{{ route('dashboard') }}">Buka dashboard</a>
        </div>
      @endif
    </div>

    <aside>
      <div class="ord-card">
        <p class="ord-label">Rincian</p>
        <dl class="ord-list">
          <div><dt>Paket</dt><dd>{{ $order->plan->name }}</dd></div>
          <div><dt>Durasi</dt><dd>{{ $order->plan->duration_months }} bulan</dd></div>
          <div><dt>Harga paket</dt><dd>Rp{{ number_format($order->base_amount ?? $order->amount, 0, ',', '.') }}</dd></div>
          @if ($order->discount > 0)
            <div style="color:#1c6b3a;"><dt>Voucher {{ $order->voucher_code }}</dt><dd>− Rp{{ number_format($order->discount, 0, ',', '.') }}</dd></div>
          @endif
          @if ($order->unique_code)
            <div><dt>Kode unik</dt><dd>{{ str_pad((string) $order->unique_code, 3, '0', STR_PAD_LEFT) }}</dd></div>
          @endif
          <div class="ord-total"><dt>Total</dt><dd>Rp{{ number_format($order->total, 0, ',', '.') }}</dd></div>
        </dl>
      </div>

      <div class="ord-card">
        <p class="ord-label">Status</p>
        <dl class="ord-list">
          <div><dt>Dibuat</dt><dd>{{ $order->created_at->translatedFormat('d M Y, H:i') }}</dd></div>
          @if ($order->expires_at)
            <div><dt>Batas bayar</dt><dd>{{ $order->expires_at->translatedFormat('d M Y, H:i') }}</dd></div>
          @endif
          @if ($order->claimed_paid_at)
            <div><dt>Dikonfirmasi</dt><dd>{{ $order->claimed_paid_at->translatedFormat('d M Y, H:i') }}</dd></div>
          @endif
          @if ($order->paid_at)
            <div><dt>Lunas</dt><dd>{{ $order->paid_at->translatedFormat('d M Y, H:i') }}</dd></div>
          @endif
        </dl>
      </div>
    </aside>
  </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
  var btn = document.getElementById('copyAccount');
  var target = document.getElementById('bankNumber');
  if (!btn || !target) return;

  btn.addEventListener('click', function () {
    var text = target.textContent.split('·').pop().trim();
    navigator.clipboard.writeText(text).then(function () {
      btn.textContent = 'Tersalin';
      setTimeout(function () { btn.textContent = 'Salin'; }, 1800);
    });
  });
})();
</script>
@endpush
