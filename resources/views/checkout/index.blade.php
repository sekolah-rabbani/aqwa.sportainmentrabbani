@extends('layouts.app')

@section('title', 'Checkout — AQWA Gym & Fitness Center')

@push('head')
<style>
  .co-wrap { padding: clamp(20px, 3vw, 40px) 0 clamp(40px, 6vw, 64px); }
  .co-head { max-width: 720px; margin-bottom: clamp(22px, 3vw, 32px); }
  .co-head .section-sub { margin-top: 12px; }

  .co-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.35fr) minmax(0, .85fr);
    gap: clamp(18px, 2.6vw, 28px);
    align-items: start;
  }
  @media (max-width: 900px) { .co-grid { grid-template-columns: 1fr; } }

  .co-card {
    background: #fff; border-radius: var(--r);
    box-shadow: 0 0 0 1px rgba(10,10,10,.05), 0 2px 24px rgba(10,10,10,.05);
    padding: clamp(20px, 2.6vw, 28px);
  }
  .co-card + .co-card { margin-top: var(--tight); }

  .co-step-label {
    display: flex; align-items: center; gap: 9px;
    margin-bottom: 16px;
    font-size: .74rem; font-weight: 700; letter-spacing: .1em; text-transform: uppercase;
    color: var(--mut);
  }
  .co-step-num {
    display: inline-flex; align-items: center; justify-content: center;
    width: 22px; height: 22px; border-radius: 50%;
    font-size: .7rem; letter-spacing: 0;
    background: var(--navy); color: #fff;
  }

  .co-plans { display: flex; flex-direction: column; gap: 10px; }
  .co-plan { position: relative; display: block; }
  .co-plan input { position: absolute; opacity: 0; pointer-events: none; }
  .co-plan-body {
    display: flex; align-items: center; gap: 14px;
    padding: 15px 18px; border-radius: 14px;
    background: var(--paper); box-shadow: inset 0 0 0 1px rgba(10,10,10,.09);
    cursor: pointer; transition: all .25s var(--ease);
  }
  .co-plan-radio {
    flex: 0 0 auto; width: 18px; height: 18px; border-radius: 50%;
    box-shadow: inset 0 0 0 1.5px rgba(10,10,10,.25);
    transition: all .22s var(--ease);
  }
  .co-plan-main { flex: 1; display: flex; flex-direction: column; gap: 2px; }
  .co-plan-name { font-size: .95rem; font-weight: 700; }
  .co-plan-meta { font-size: .78rem; color: var(--mut); }
  .co-plan-price { font-size: 1.05rem; font-weight: 700; font-variant-numeric: tabular-nums; }
  .co-plan input:checked + .co-plan-body {
    background: #fff; box-shadow: inset 0 0 0 2px var(--navy), 0 8px 22px rgba(17,16,48,.1);
  }
  .co-plan input:checked + .co-plan-body .co-plan-radio {
    box-shadow: inset 0 0 0 5px var(--navy); background: var(--yellow);
  }
  .co-plan input:focus-visible + .co-plan-body { outline: 2px solid var(--navy); outline-offset: 2px; }

  .co-methods { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 12px; }
  @media (max-width: 560px) { .co-methods { grid-template-columns: 1fr; } }
  .co-method { position: relative; display: block; }
  .co-method input { position: absolute; opacity: 0; pointer-events: none; }
  .co-method-body {
    display: flex; flex-direction: column; gap: 8px;
    height: 100%; padding: 18px;
    border-radius: 16px; background: var(--paper);
    box-shadow: inset 0 0 0 1px rgba(10,10,10,.09);
    cursor: pointer; transition: all .28s var(--ease);
  }
  .co-method-icon {
    display: inline-flex; align-items: center; justify-content: center;
    width: 40px; height: 40px; border-radius: 12px;
    background: #fff; box-shadow: 0 0 0 1px rgba(10,10,10,.07);
    color: var(--navy);
  }
  .co-method-title { font-size: .95rem; font-weight: 700; }
  .co-method-desc { font-size: .78rem; line-height: 1.5; color: var(--mut); }
  .co-method input:checked + .co-method-body {
    background: #fff;
    box-shadow: inset 0 0 0 2px var(--navy), 0 10px 26px rgba(17,16,48,.12);
    transform: translateY(-2px);
  }
  .co-method input:checked + .co-method-body .co-method-icon {
    background: var(--navy); color: var(--yellow);
  }
  .co-method input:focus-visible + .co-method-body { outline: 2px solid var(--navy); outline-offset: 2px; }
  .co-method-badge {
    position: absolute; top: 12px; right: 12px;
    padding: 3px 9px; border-radius: 999px;
    font-size: .62rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase;
    background: var(--yellow); color: var(--navy);
  }

  .co-account { display: flex; flex-direction: column; gap: 14px; }
  .co-account-toggle {
    display: flex; align-items: flex-start; gap: 11px;
    padding: 14px 16px; border-radius: 14px;
    background: #f0f4ff; box-shadow: inset 0 0 0 1px rgba(31,42,99,.14);
    font-size: .86rem; line-height: 1.5; cursor: pointer;
  }
  .co-account-toggle input { width: 18px; height: 18px; margin-top: 2px; accent-color: var(--navy); flex: 0 0 auto; }
  .co-fields { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 12px; }
  .co-fields .span-2 { grid-column: 1 / -1; }
  @media (max-width: 560px) { .co-fields { grid-template-columns: 1fr; } }
  .co-field { display: flex; flex-direction: column; gap: 6px; }
  .co-field > span { font-size: .8rem; font-weight: 700; color: var(--body); }
  .co-field input, .co-field select {
    width: 100%; padding: 11px 13px;
    font: inherit; font-size: .92rem; color: var(--ink);
    background: var(--paper); border: 1px solid rgba(10,10,10,.1); border-radius: 11px;
  }
  .co-field input:focus, .co-field select:focus {
    outline: none; background: #fff; border-color: var(--navy);
    box-shadow: 0 0 0 3px rgba(17,16,48,.1);
  }

  .co-summary { position: sticky; top: 92px; }
  .co-summary-title { font-size: .74rem; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: var(--mut); margin-bottom: 14px; }
  .co-sum-row { display: flex; justify-content: space-between; gap: 14px; padding: 8px 0; font-size: .9rem; }
  .co-sum-row dt { color: var(--mut); }
  .co-sum-row dd { margin: 0; font-weight: 600; font-variant-numeric: tabular-nums; text-align: right; }
  .co-sum-row--discount dd { color: #1c6b3a; }

  /* voucher */
  .co-voucher { margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--line); }
  .co-voucher-label { font-size: .78rem; font-weight: 700; color: var(--body); margin-bottom: 8px; display: block; }
  .co-voucher-row { display: flex; gap: 8px; }
  .co-voucher-row input {
    flex: 1; min-width: 0;
    padding: 11px 13px; font: inherit; font-size: .88rem;
    text-transform: uppercase; letter-spacing: .06em;
    background: var(--paper); border: 1px solid rgba(10,10,10,.1); border-radius: 11px;
  }
  .co-voucher-row input:focus {
    outline: none; background: #fff; border-color: var(--navy);
    box-shadow: 0 0 0 3px rgba(17,16,48,.1);
  }
  .co-voucher-row button {
    flex: 0 0 auto; padding: 0 16px; border-radius: 11px;
    font-size: .82rem; font-weight: 700;
    background: var(--navy); color: #fff;
    transition: background-color .2s ease;
  }
  .co-voucher-row button:hover { background: #000; }
  .co-voucher-row button:disabled { opacity: .55; cursor: default; }
  .co-voucher-msg { margin-top: 8px; font-size: .78rem; line-height: 1.5; }
  .co-voucher-msg.is-ok { color: #1c6b3a; }
  .co-voucher-msg.is-error { color: #8a1c1c; }
  .co-voucher-applied {
    display: flex; align-items: center; justify-content: space-between; gap: 10px;
    margin-top: 8px; padding: 10px 12px; border-radius: 11px;
    background: #e6f6ec; font-size: .82rem; color: #1c6b3a;
  }
  .co-voucher-applied strong { letter-spacing: .04em; }
  .co-voucher-applied button {
    font-size: .74rem; font-weight: 700; color: #8a1c1c;
    text-decoration: underline; text-underline-offset: 2px;
  }

  .co-sum-total {
    display: flex; justify-content: space-between; align-items: baseline; gap: 14px;
    margin-top: 10px; padding-top: 14px; border-top: 1px solid var(--line);
  }
  .co-sum-total span { font-size: .9rem; color: var(--mut); }
  .co-sum-total strong { font-size: 1.5rem; font-weight: 700; font-variant-numeric: tabular-nums; }
  .co-sum-note { margin-top: 10px; font-size: .76rem; line-height: 1.5; color: var(--mut); }
  .co-summary .btn { margin-top: 18px; }
  .co-help { margin-top: 14px; font-size: .78rem; line-height: 1.5; color: var(--mut); text-align: center; }
  .co-help a { color: var(--ink); font-weight: 700; text-decoration: underline; text-underline-offset: 3px; }
</style>
@endpush

@section('content')
<section class="co-wrap">
  <div class="co-head">
    <p class="kicker">Checkout</p>
    <h1 class="section-heading">Pilih paket &amp; cara bayar</h1>
    <p class="section-sub">Bayar online lewat Tripay, atau transfer manual dengan kode unik.</p>
  </div>

  @if (session('status'))
    <div class="alert alert-info">{{ session('status') }}</div>
  @endif
  @if ($errors->any())
    <div class="alert alert-error">{{ $errors->first() }}</div>
  @endif

  <form method="POST" action="{{ route('checkout.store') }}" class="co-grid" id="coForm">
    @csrf

    <div>
      <div class="co-card">
        <p class="co-step-label"><span class="co-step-num">1</span> Pilih paket</p>
        <div class="co-plans">
          @foreach ($plans as $plan)
            <label class="co-plan">
              <input type="radio" name="plan" value="{{ $plan->code }}"
                     @checked($selected && $selected->id === $plan->id) required>
              <span class="co-plan-body">
                <span class="co-plan-radio" aria-hidden="true"></span>
                <span class="co-plan-main">
                  <span class="co-plan-name">{{ $plan->name }}</span>
                  <span class="co-plan-meta">{{ $plan->duration_months }} bulan &middot; Rp{{ number_format($plan->price_per_month, 0, ',', '.') }}/bulan</span>
                </span>
                <span class="co-plan-price">Rp{{ number_format($plan->price, 0, ',', '.') }}</span>
              </span>
            </label>
          @endforeach
        </div>
      </div>

      <div class="co-card">
        <p class="co-step-label"><span class="co-step-num">2</span> Metode pembayaran</p>
        <div class="co-methods">
          <label class="co-method">
            <input type="radio" name="payment_type" value="manual" checked required>
            <span class="co-method-body">
              <span class="co-method-badge">Instan</span>
              <span class="co-method-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
              </span>
              <span class="co-method-title">Transfer Manual</span>
              <span class="co-method-desc">Transfer ke rekening AQWA dengan kode unik. Konfirmasi lewat halaman pesanan.</span>
            </span>
          </label>

          <label class="co-method">
            <input type="radio" name="payment_type" value="tripay" @disabled(! $tripayReady)>
            <span class="co-method-body">
              <span class="co-method-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 3 14h7l-1 8 10-12h-7l1-8z"/></svg>
              </span>
              <span class="co-method-title">Tripay</span>
              <span class="co-method-desc">
                @if ($tripayReady)
                  QRIS, virtual account, e-wallet, dan gerai retail.
                @else
                  Belum aktif — isi kredensial Tripay di .env.
                @endif
              </span>
            </span>
          </label>
        </div>

        <div id="tripayChannels" style="margin-top:14px;display:none;">
          <label class="co-field">
            <span>Pilih channel Tripay</span>
            <select name="method">
              <option value="">Pilih channel</option>
              @foreach ($channels as $channel)
                <option value="{{ $channel['code'] ?? '' }}">{{ $channel['name'] ?? $channel['code'] }}</option>
              @endforeach
            </select>
          </label>
        </div>
      </div>

      <div class="co-card">
        <p class="co-step-label"><span class="co-step-num">3</span> Akun member</p>

        @auth
          <div class="co-account">
            <p style="margin:0;font-size:.9rem;line-height:1.6;color:var(--body);">
              Kamu masuk sebagai <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->email }}).
              Membership akan otomatis tersimpan di akun ini.
            </p>
          </div>
        @else
          <div class="co-account">
            <label class="co-account-toggle">
              <input type="checkbox" name="create_account" value="1" id="createAccount" @checked(old('create_account'))>
              <span>
                <strong>Buat akun sekarang</strong> — supaya membership, riwayat pembayaran, dan kartu member tersimpan.
                Sudah punya akun? <a href="{{ route('login') }}" style="font-weight:700;text-decoration:underline;">Masuk dulu</a>.
              </span>
            </label>

            <div class="co-fields" id="accountFields" style="display:none;">
              <label class="co-field span-2">
                <span>Nama lengkap</span>
                <input type="text" name="name" value="{{ old('name') }}" autocomplete="name">
              </label>
              <label class="co-field">
                <span>Email</span>
                <input type="email" name="email" value="{{ old('email') }}" autocomplete="email">
              </label>
              <label class="co-field">
                <span>Nomor WhatsApp</span>
                <input type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel">
              </label>
              <label class="co-field span-2">
                <span>Jadwal latihan</span>
                <select name="gender">
                  <option value="">Pilih nanti</option>
                  <option value="ikhwan" @selected(old('gender') === 'ikhwan')>Ikhwan — tanggal ganjil</option>
                  <option value="akhwat" @selected(old('gender') === 'akhwat')>Akhwat — tanggal genap</option>
                </select>
              </label>
              <label class="co-field">
                <span>Password</span>
                <input type="password" name="password" autocomplete="new-password">
              </label>
              <label class="co-field">
                <span>Ulangi password</span>
                <input type="password" name="password_confirmation" autocomplete="new-password">
              </label>
            </div>
          </div>
        @endauth
      </div>
    </div>

    <aside class="co-card co-summary">
      <p class="co-summary-title">Ringkasan</p>

      <dl style="margin:0;">
        <div class="co-sum-row"><dt>Paket</dt><dd id="sumPlan">—</dd></div>
        <div class="co-sum-row"><dt>Durasi</dt><dd id="sumDuration">—</dd></div>
        <div class="co-sum-row"><dt>Harga paket</dt><dd id="sumPrice">—</dd></div>
        <div class="co-sum-row co-sum-row--discount" id="sumDiscountRow" style="display:none;">
          <dt>Potongan voucher</dt><dd id="sumDiscount">—</dd>
        </div>
        <div class="co-sum-row" id="sumCodeRow" style="display:none;"><dt>Kode unik</dt><dd id="sumCode">—</dd></div>
      </dl>

      <div class="co-voucher">
        <label class="co-voucher-label" for="voucherInput">Punya kode voucher?</label>
        <div class="co-voucher-row">
          <input type="text" id="voucherInput" name="voucher_code" placeholder="KODE VOUCHER"
                 autocomplete="off" spellcheck="false" maxlength="40">
          <button type="button" id="voucherApply">Pakai</button>
        </div>
        <p class="co-voucher-msg" id="voucherMsg" hidden></p>
        <div class="co-voucher-applied" id="voucherApplied" hidden>
          <span>Voucher <strong id="voucherAppliedCode"></strong> dipakai</span>
          <button type="button" id="voucherRemove">Hapus</button>
        </div>
      </div>

      <div class="co-sum-total">
        <span>Total bayar</span>
        <strong id="sumTotal">—</strong>
      </div>

      <p class="co-sum-note" id="sumNote">
        Kode unik 3 digit ditambahkan ke total agar pembayaranmu mudah diverifikasi.
      </p>

      <button class="btn btn-solid btn-block" type="submit">Lanjutkan</button>

      <p class="co-help">
        Ada kendala? <a href="https://wa.me/{{ config('aqwa.whatsapp') }}?text={{ urlencode('Halo AQWA, saya butuh bantuan saat checkout membership.') }}" target="_blank" rel="noopener">Chat admin</a>
      </p>
    </aside>
  </form>
</section>
@endsection

@push('scripts')
<script>
(function () {
  var form = document.getElementById('coForm');
  if (!form) return;

  var plans = @json($plansJson);

  var sumPlan = document.getElementById('sumPlan');
  var sumDuration = document.getElementById('sumDuration');
  var sumPrice = document.getElementById('sumPrice');
  var sumDiscountRow = document.getElementById('sumDiscountRow');
  var sumDiscount = document.getElementById('sumDiscount');
  var sumCodeRow = document.getElementById('sumCodeRow');
  var sumCode = document.getElementById('sumCode');
  var sumTotal = document.getElementById('sumTotal');
  var sumNote = document.getElementById('sumNote');
  var tripayChannels = document.getElementById('tripayChannels');
  var createAccount = document.getElementById('createAccount');
  var accountFields = document.getElementById('accountFields');

  var voucherInput = document.getElementById('voucherInput');
  var voucherApply = document.getElementById('voucherApply');
  var voucherMsg = document.getElementById('voucherMsg');
  var voucherApplied = document.getElementById('voucherApplied');
  var voucherAppliedCode = document.getElementById('voucherAppliedCode');
  var voucherRemove = document.getElementById('voucherRemove');

  var appliedVoucher = null; // { code, discount }
  var csrf = document.querySelector('meta[name="csrf-token"]')?.content
    || form.querySelector('input[name="_token"]')?.value;

  function rupiah(n) {
    return 'Rp' + n.toLocaleString('id-ID');
  }

  function currentPlan() {
    var checked = form.querySelector('input[name="plan"]:checked');
    return plans.find(function (p) { return p.code === (checked && checked.value); }) || plans[0];
  }

  function currentType() {
    var checked = form.querySelector('input[name="payment_type"]:checked');
    return checked ? checked.value : 'manual';
  }

  function update() {
    var plan = currentPlan();
    var type = currentType();
    var discount = appliedVoucher ? appliedVoucher.discount : 0;
    var afterDiscount = Math.max(0, plan.price - discount);

    sumPlan.textContent = plan.name;
    sumDuration.textContent = plan.months + ' bulan';
    sumPrice.textContent = rupiah(plan.price);

    if (discount > 0) {
      sumDiscountRow.style.display = '';
      sumDiscount.textContent = '− ' + rupiah(discount);
    } else {
      sumDiscountRow.style.display = 'none';
    }

    if (type === 'manual') {
      sumCodeRow.style.display = '';
      sumCode.textContent = '3 digit (acak)';
      sumTotal.textContent = rupiah(afterDiscount) + ' + kode';
      sumNote.textContent = 'Kode unik 3 digit ditambahkan ke total agar pembayaranmu mudah diverifikasi.';
      tripayChannels.style.display = 'none';
    } else {
      sumCodeRow.style.display = 'none';
      sumTotal.textContent = rupiah(afterDiscount);
      sumNote.textContent = 'Biaya layanan mengikuti channel yang kamu pilih di halaman Tripay.';
      tripayChannels.style.display = '';
    }
  }

  function showVoucherMsg(text, ok) {
    voucherMsg.textContent = text;
    voucherMsg.hidden = false;
    voucherMsg.className = 'co-voucher-msg ' + (ok ? 'is-ok' : 'is-error');
  }

  function clearVoucherMsg() {
    voucherMsg.hidden = true;
    voucherMsg.textContent = '';
  }

  function applyVoucher() {
    var code = (voucherInput.value || '').trim();
    if (!code) {
      showVoucherMsg('Masukkan kode voucher dulu.', false);
      return;
    }

    voucherApply.disabled = true;
    voucherApply.textContent = '...';

    fetch('{{ route('checkout.voucher') }}', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrf,
        'Accept': 'application/json'
      },
      body: JSON.stringify({ code: code, plan: currentPlan().code })
    })
      .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
      .then(function (res) {
        if (!res.ok || !res.data.ok) {
          appliedVoucher = null;
          voucherApplied.hidden = true;
          showVoucherMsg(res.data.message || 'Voucher tidak bisa dipakai.', false);
          update();
          return;
        }

        appliedVoucher = { code: res.data.code, discount: res.data.discount };
        voucherInput.value = res.data.code;
        voucherAppliedCode.textContent = res.data.code;
        voucherApplied.hidden = false;
        showVoucherMsg('Voucher berhasil dipakai — hemat ' + res.data.discount_text + '.', true);
        update();
      })
      .catch(function () {
        showVoucherMsg('Gagal memeriksa voucher. Coba lagi.', false);
      })
      .finally(function () {
        voucherApply.disabled = false;
        voucherApply.textContent = 'Pakai';
      });
  }

  function removeVoucher() {
    appliedVoucher = null;
    voucherInput.value = '';
    voucherApplied.hidden = true;
    clearVoucherMsg();
    update();
  }

  if (voucherApply) voucherApply.addEventListener('click', applyVoucher);
  if (voucherRemove) voucherRemove.addEventListener('click', removeVoucher);
  if (voucherInput) {
    voucherInput.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { e.preventDefault(); applyVoucher(); }
    });
  }

  form.addEventListener('change', function (e) {
    if (e.target.name === 'plan') {
      // harga berubah -> voucher perlu dicek ulang
      if (appliedVoucher) {
        appliedVoucher = null;
        voucherApplied.hidden = true;
        clearVoucherMsg();
      }
      update();
    }
    if (e.target.name === 'payment_type') update();
    if (e.target === createAccount) {
      accountFields.style.display = createAccount.checked ? '' : 'none';
    }
  });

  if (createAccount) {
    accountFields.style.display = createAccount.checked ? '' : 'none';
  }

  update();
})();
</script>
@endpush
