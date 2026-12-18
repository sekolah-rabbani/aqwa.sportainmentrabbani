@extends('layouts.member')

@section('title', 'Beli Paket Personal Trainer — AQWA Member')
@section('crumb', 'Personal Trainer')
@section('heading', 'Beli Paket PT')

@push('head')
<style>
  .ptc-grid {
    display: grid; grid-template-columns: minmax(0, 1fr) 320px;
    gap: 16px; align-items: start;
  }
  @media (max-width: 900px) { .ptc-grid { grid-template-columns: 1fr; } }

  .ptc-card {
    padding: 18px 20px; border-radius: var(--r);
    border: 1px solid var(--line); background: #fff;
    margin-bottom: 14px;
  }
  .ptc-step {
    display: flex; align-items: center; gap: 9px;
    margin: 0 0 14px;
    font-size: .68rem; font-weight: 800;
    letter-spacing: .1em; text-transform: uppercase; color: var(--mut);
  }
  .ptc-step-num {
    display: grid; place-items: center;
    width: 20px; height: 20px; border-radius: 50%;
    background: var(--navy); color: var(--yellow);
    font-size: .62rem; font-weight: 800;
  }

  .ptc-plans { display: flex; flex-direction: column; gap: 10px; }
  .ptc-plan { position: relative; display: block; }
  .ptc-plan input { position: absolute; opacity: 0; pointer-events: none; }
  .ptc-plan-body {
    display: flex; align-items: center; gap: 13px;
    padding: 14px 16px; border-radius: 13px;
    background: var(--paper); box-shadow: inset 0 0 0 1px rgba(10,10,10,.09);
    cursor: pointer; transition: all .25s var(--ease);
  }
  .ptc-plan-radio {
    flex: 0 0 auto; width: 18px; height: 18px; border-radius: 50%;
    box-shadow: inset 0 0 0 1.5px rgba(10,10,10,.25);
    transition: all .22s var(--ease);
  }
  .ptc-plan-main { flex: 1; display: flex; flex-direction: column; gap: 3px; min-width: 0; }
  .ptc-plan-name { font-size: .92rem; font-weight: 700; display: flex; align-items: center; gap: 7px; flex-wrap: wrap; }
  .ptc-plan-meta { font-size: .76rem; color: var(--mut); }
  .ptc-plan-price { display: flex; flex-direction: column; align-items: flex-end; gap: 2px; flex: 0 0 auto; }
  .ptc-plan-now { font-size: 1rem; font-weight: 700; font-variant-numeric: tabular-nums; }
  .ptc-plan-was { display: flex; align-items: center; gap: 6px; font-size: .72rem; color: var(--mut); }
  .ptc-plan-strike { position: relative; font-weight: 600; font-variant-numeric: tabular-nums; color: #a1a1a6; }
  .ptc-plan-strike::after {
    content: ""; position: absolute; left: -2px; right: -2px; top: 52%;
    height: 1.5px; border-radius: 2px; background: #ff3b30; transform: rotate(-7deg);
  }
  .ptc-plan-save {
    padding: 2px 7px; border-radius: 999px;
    font-size: .56rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase;
    color: #fff; background: linear-gradient(135deg, #ff3b30, #ff6b3d); white-space: nowrap;
  }
  .ptc-plan-per { font-size: .68rem; color: var(--mut); font-variant-numeric: tabular-nums; }
  .ptc-plan input:checked + .ptc-plan-body {
    background: #fff; box-shadow: inset 0 0 0 2px var(--navy), 0 8px 22px rgba(17,16,48,.1);
  }
  .ptc-plan input:checked + .ptc-plan-body .ptc-plan-radio {
    box-shadow: inset 0 0 0 5px var(--navy); background: var(--yellow);
  }

  .ptc-methods { display: flex; flex-direction: column; gap: 9px; }
  .ptc-method { position: relative; display: block; }
  .ptc-method input { position: absolute; opacity: 0; pointer-events: none; }
  .ptc-method-body {
    display: flex; align-items: center; gap: 12px;
    padding: 12px 14px; border-radius: 12px;
    background: var(--paper); box-shadow: inset 0 0 0 1px rgba(10,10,10,.09);
    cursor: pointer; transition: all .22s var(--ease);
  }
  .ptc-method-radio {
    flex: 0 0 auto; width: 17px; height: 17px; border-radius: 50%;
    box-shadow: inset 0 0 0 1.5px rgba(10,10,10,.25);
  }
  .ptc-method-main { flex: 1; min-width: 0; }
  .ptc-method-name { display: block; font-size: .86rem; font-weight: 700; }
  .ptc-method-meta { display: block; font-size: .72rem; color: var(--mut); }
  .ptc-method input:checked + .ptc-method-body {
    background: #fff; box-shadow: inset 0 0 0 2px var(--navy);
  }
  .ptc-method input:checked + .ptc-method-body .ptc-method-radio {
    box-shadow: inset 0 0 0 5px var(--navy); background: var(--yellow);
  }

  .ptc-summary {
    padding: 18px 20px; border-radius: var(--r);
    border: 1px solid var(--line); background: #fff;
    position: sticky; top: 16px;
  }
  .ptc-summary-title {
    margin: 0 0 14px;
    font-size: .68rem; font-weight: 800;
    letter-spacing: .1em; text-transform: uppercase; color: var(--mut);
  }
  .ptc-sum-row {
    display: flex; align-items: baseline; justify-content: space-between;
    gap: 12px; padding: 7px 0; font-size: .84rem;
  }
  .ptc-sum-row dt { color: var(--mut); }
  .ptc-sum-row dd { margin: 0; font-weight: 700; font-variant-numeric: tabular-nums; text-align: right; }
  .ptc-sum-total {
    display: flex; align-items: baseline; justify-content: space-between;
    gap: 12px; margin-top: 10px; padding-top: 12px;
    border-top: 1px solid var(--line);
  }
  .ptc-sum-total dt { font-size: .8rem; font-weight: 700; color: var(--mut); }
  .ptc-sum-total dd { margin: 0; font-size: 1.25rem; font-weight: 800; font-variant-numeric: tabular-nums; }
  .ptc-note { margin: 12px 0 0; font-size: .74rem; line-height: 1.6; color: var(--mut); }

  .ptc-alert {
    padding: 12px 14px; border-radius: 12px; margin-bottom: 14px;
    font-size: .8rem; line-height: 1.6;
  }
  .ptc-alert--info { background: rgba(91,104,232,.1); color: #3a44a8; }
  .ptc-alert--warn { background: rgba(245,165,36,.14); color: #8a5a00; }
  .ptc-alert--error { background: rgba(138,28,28,.1); color: var(--red); }
</style>
@endpush

@section('content')

<div class="mb-page-head">
  <div>
    <h2>Beli Paket <em>Personal Trainer</em></h2>
    <p>Pesanan terpisah dari membership. Tanpa voucher, referral, atau KPK.</p>
  </div>
  <div class="mb-page-actions">
    <a class="mb-btn mb-btn-ghost" href="{{ route('member.pt') }}">Kembali</a>
  </div>
</div>

@if (session('error'))
  <div class="ptc-alert ptc-alert--error">{{ session('error') }}</div>
@endif

@if ($errors->any())
  <div class="ptc-alert ptc-alert--error">
    <strong style="display:block;margin-bottom:4px">Ada yang perlu diperbaiki:</strong>
    <ul style="margin:0;padding-left:18px">
      @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
  </div>
@endif

<form method="POST" action="{{ route('member.pt.checkout.store') }}" class="ptc-grid" id="ptcForm">
  @csrf

  <div>
    <div class="ptc-card">
      <p class="ptc-step"><span class="ptc-step-num">1</span> Pilih paket PT</p>

      <div class="ptc-plans">
        @foreach ($plans as $plan)
          <label class="ptc-plan">
            <input type="radio" name="pt_plan" value="{{ $plan->code }}"
                   data-price="{{ $plan->effective_price }}"
                   data-name="{{ $plan->name }}"
                   @checked(old('pt_plan', $selected?->code) === $plan->code) required>
            <span class="ptc-plan-body">
              <span class="ptc-plan-radio" aria-hidden="true"></span>
              <span class="ptc-plan-main">
                <span class="ptc-plan-name">
                  {{ $plan->name }}
                  @if ($plan->is_popular)
                    <span class="co-plan-popular">Populer</span>
                  @endif
                </span>
                <span class="ptc-plan-meta">
                  {{ $plan->session_count }} sesi &middot; 1 sesi = {{ $plan->session_duration_minutes }} menit
                </span>
                <span class="ptc-plan-meta">Maks. {{ $plan->validity_months }} bulan masa berlaku</span>
              </span>
              <span class="ptc-plan-price">
                @if ($plan->is_promo_active)
                  <span class="ptc-plan-was">
                    <span class="ptc-plan-strike">Rp{{ number_format($plan->normal_price, 0, ',', '.') }}</span>
                    <span class="ptc-plan-save">−{{ $plan->discount_percent }}%</span>
                  </span>
                @endif
                <span class="ptc-plan-now">Rp{{ number_format($plan->effective_price, 0, ',', '.') }}</span>
                <span class="ptc-plan-per">Rp{{ number_format($plan->price_per_session, 0, ',', '.') }}/sesi</span>
              </span>
            </span>
          </label>
        @endforeach
      </div>
    </div>

    <div class="ptc-card">
      <p class="ptc-step"><span class="ptc-step-num">2</span> Metode pembayaran</p>

      <div class="ptc-methods">
        @foreach ($methods as $method)
          @php
            $type = match (true) {
                $method->is_cash => 'cash',
                $method->is_qris => 'qris_static',
                default => 'manual',
            };
          @endphp
          <label class="ptc-method">
            <input type="radio" name="payment_method_code" value="{{ $method->code }}"
                   data-type="{{ $type }}"
                   @checked(old('payment_method_code') === $method->code) required>
            <span class="ptc-method-body">
              <span class="ptc-method-radio" aria-hidden="true"></span>
              <span class="ptc-method-main">
                <span class="ptc-method-name">{{ $method->name }}</span>
                <span class="ptc-method-meta">
                  @if ($method->is_cash)
                    Bayar tunai di resepsionis
                  @elseif ($method->is_qris)
                    Scan QRIS, konfirmasi pembayaran
                  @else
                    Transfer manual dengan kode unik
                  @endif
                </span>
              </span>
            </span>
          </label>
        @endforeach
      </div>

      <input type="hidden" name="payment_type" id="ptcPaymentType" value="manual">
    </div>
  </div>

  <div>
    <div class="ptc-summary">
      <p class="ptc-summary-title">Ringkasan</p>

      <dl style="margin:0">
        <div class="ptc-sum-row"><dt>Paket</dt><dd id="ptcSumPlan">—</dd></div>
        <div class="ptc-sum-row"><dt>Harga</dt><dd id="ptcSumPrice">—</dd></div>
        <div class="ptc-sum-row" id="ptcSumCodeRow" style="display:none">
          <dt>Kode unik</dt><dd>1–3 digit (acak)</dd>
        </div>
      </dl>

      <div class="ptc-sum-total">
        <dt>Total bayar</dt>
        <dd id="ptcSumTotal">—</dd>
      </div>

      <p class="ptc-note" id="ptcSumNote">
        Kode unik 1–3 digit ditambahkan ke total agar pembayaranmu mudah diverifikasi.
      </p>

      <div style="margin-top:16px">
        <button type="submit" class="mb-btn mb-btn-yellow" style="width:100%">Buat Pesanan</button>
      </div>

      <p class="ptc-note">
        Setelah pembayaran diverifikasi, admin akan meng-assign Personal Trainer
        sesuai gender kamu. Koordinasi jadwal sesi dilakukan langsung dengan PT.
      </p>
    </div>
  </div>
</form>

<script>
(function () {
  var form = document.getElementById('ptcForm');
  if (!form) return;

  var sumPlan = document.getElementById('ptcSumPlan');
  var sumPrice = document.getElementById('ptcSumPrice');
  var sumTotal = document.getElementById('ptcSumTotal');
  var sumNote = document.getElementById('ptcSumNote');
  var sumCodeRow = document.getElementById('ptcSumCodeRow');
  var typeInput = document.getElementById('ptcPaymentType');

  function rupiah(n) { return 'Rp' + Math.round(n).toLocaleString('id-ID'); }

  function currentPlan() {
    var el = form.querySelector('input[name="pt_plan"]:checked');
    if (!el) return null;
    return { name: el.dataset.name, price: Number(el.dataset.price) || 0 };
  }

  function currentMethod() {
    var el = form.querySelector('input[name="payment_method_code"]:checked');
    return el ? { code: el.value, type: el.dataset.type } : null;
  }

  function update() {
    var plan = currentPlan();
    var method = currentMethod();
    var type = method ? method.type : 'manual';

    if (typeInput) typeInput.value = type;

    sumPlan.textContent = plan ? plan.name : '—';
    sumPrice.textContent = plan ? rupiah(plan.price) : '—';

    if (type === 'cash') {
      sumCodeRow.style.display = 'none';
      sumTotal.textContent = plan ? rupiah(plan.price) : '—';
      sumNote.textContent = 'Bayar tunai di resepsionis. Tunjukkan QR code pada halaman pesanan untuk verifikasi di tempat.';
    } else if (type === 'qris_static') {
      sumCodeRow.style.display = '';
      sumTotal.textContent = (plan ? rupiah(plan.price) : '—') + ' + kode';
      sumNote.textContent = 'Scan QRIS, lalu konfirmasi pembayaran. Kode unik 1–3 digit dipakai admin untuk mencocokkan pembayaranmu.';
    } else {
      sumCodeRow.style.display = '';
      sumTotal.textContent = (plan ? rupiah(plan.price) : '—') + ' + kode';
      sumNote.textContent = 'Kode unik 1–3 digit ditambahkan ke total agar pembayaranmu mudah diverifikasi.';
    }
  }

  form.addEventListener('change', update);
  update();
})();
</script>

@endsection
