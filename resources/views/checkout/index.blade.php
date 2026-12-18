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

  /* plans */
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
  .co-plan-main { flex: 1; display: flex; flex-direction: column; gap: 3px; min-width: 0; }
  .co-plan-name { font-size: .95rem; font-weight: 700; display: flex; align-items: center; gap: 7px; flex-wrap: wrap; }
  .co-plan-popular {
    padding: 2px 7px; border-radius: 999px;
    font-size: .56rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase;
    color: var(--navy); background: var(--yellow);
    white-space: nowrap;
  }
  .co-plan-meta { font-size: .78rem; color: var(--mut); }
  .co-plan-price {
    display: flex; flex-direction: column; align-items: flex-end; gap: 2px;
    flex: 0 0 auto;
  }
  .co-plan-now { font-size: 1.05rem; font-weight: 700; font-variant-numeric: tabular-nums; }
  .co-plan-was {
    display: flex; align-items: center; gap: 6px;
    font-size: .74rem; color: var(--mut);
  }
  .co-plan-strike {
    position: relative;
    font-weight: 600; font-variant-numeric: tabular-nums;
    color: #a1a1a6;
  }
  .co-plan-strike::after {
    content: "";
    position: absolute; left: -2px; right: -2px; top: 52%;
    height: 1.5px; border-radius: 2px;
    background: #ff3b30;
    transform: rotate(-7deg);
  }
  .co-plan-save {
    padding: 2px 7px; border-radius: 999px;
    font-size: .58rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase;
    color: #fff;
    background: linear-gradient(135deg, #ff3b30, #ff6b3d);
    white-space: nowrap;
  }
  .co-plan input:checked + .co-plan-body {
    background: #fff; box-shadow: inset 0 0 0 2px var(--navy), 0 8px 22px rgba(17,16,48,.1);
  }
  .co-plan input:checked + .co-plan-body .co-plan-radio {
    box-shadow: inset 0 0 0 5px var(--navy); background: var(--yellow);
  }
  .co-plan input:checked + .co-plan-body .co-plan-strike { color: var(--mut); }

  /* ---------- Personal Trainer ---------- */
  .co-pt-card { border-left: 3px solid var(--yellow); }
  .co-pt-question { margin: 0 0 4px; font-size: .95rem; font-weight: 700; }
  .co-pt-sub { margin: 0 0 14px; font-size: .82rem; line-height: 1.55; color: var(--mut); }
  .co-pt-actions { display: flex; gap: 9px; flex-wrap: wrap; }
  .co-pt-btn {
    padding: 11px 18px; border-radius: 11px; border: 0;
    font-family: inherit; font-size: .84rem; font-weight: 700;
    cursor: pointer; transition: all .22s var(--ease);
  }
  .co-pt-btn-yes { color: var(--navy); background: var(--yellow); }
  .co-pt-btn-yes:hover { transform: translateY(-1px); box-shadow: 0 8px 20px rgba(253,207,10,.35); }
  .co-pt-btn-no {
    color: var(--body); background: var(--paper);
    box-shadow: inset 0 0 0 1px rgba(10,10,10,.12);
  }
  .co-pt-btn-no:hover { background: #fff; }

  .co-pt-picker { margin-top: 4px; }
  .co-pt-picker-head {
    display: flex; align-items: center; justify-content: space-between;
    gap: 10px; margin-bottom: 12px;
  }
  .co-pt-picker-title { margin: 0; font-size: .86rem; font-weight: 700; }
  .co-pt-cancel {
    padding: 0; border: 0; background: none;
    font-family: inherit; font-size: .78rem; font-weight: 700;
    color: var(--mut); text-decoration: underline; cursor: pointer;
  }
  .co-pt-cancel:hover { color: var(--red); }

  .co-pt-plans { display: flex; flex-direction: column; gap: 9px; }
  .co-pt-plan { position: relative; display: block; }
  .co-pt-plan input { position: absolute; opacity: 0; pointer-events: none; }
  .co-pt-plan-body {
    display: flex; align-items: center; gap: 13px;
    padding: 13px 16px; border-radius: 13px;
    background: var(--paper); box-shadow: inset 0 0 0 1px rgba(10,10,10,.09);
    cursor: pointer; transition: all .25s var(--ease);
  }
  .co-pt-plan-radio {
    flex: 0 0 auto; width: 17px; height: 17px; border-radius: 50%;
    box-shadow: inset 0 0 0 1.5px rgba(10,10,10,.25);
    transition: all .22s var(--ease);
  }
  .co-pt-plan-main { flex: 1; display: flex; flex-direction: column; gap: 2px; min-width: 0; }
  .co-pt-plan-name { font-size: .9rem; font-weight: 700; display: flex; align-items: center; gap: 7px; flex-wrap: wrap; }
  .co-pt-plan-meta { font-size: .74rem; color: var(--mut); }
  .co-pt-plan-price {
    display: flex; flex-direction: column; align-items: flex-end; gap: 1px;
    flex: 0 0 auto;
  }
  .co-pt-plan-per { font-size: .68rem; color: var(--mut); font-variant-numeric: tabular-nums; }
  .co-pt-plan input:checked + .co-pt-plan-body {
    background: #fff; box-shadow: inset 0 0 0 2px var(--navy), 0 8px 22px rgba(17,16,48,.1);
  }
  .co-pt-plan input:checked + .co-pt-plan-body .co-pt-plan-radio {
    box-shadow: inset 0 0 0 5px var(--navy); background: var(--yellow);
  }
  .co-pt-note {
    margin: 12px 0 0; padding: 10px 12px; border-radius: 10px;
    font-size: .74rem; line-height: 1.6; color: var(--mut);
    background: rgba(253,207,10,.1);
  }

  /* KPK aktif: paket PT dikunci, tampilkan penjelasan. */
  .co-pt-kpk-notice {
    display: flex; gap: 11px; align-items: flex-start;
    padding: 12px 13px; border-radius: 12px;
    background: #f4f0fd;
    border: 1px solid rgba(91,63,168,.24);
    margin-bottom: 14px;
  }
  .co-pt-kpk-icon {
    flex: 0 0 auto; width: 30px; height: 30px; border-radius: 9px;
    display: grid; place-items: center;
    background: rgba(91,63,168,.14); color: #5b3fa8;
  }
  .co-pt-kpk-body { min-width: 0; }
  .co-pt-kpk-body strong {
    display: block; font-size: .84rem; color: #4a2f8f; margin-bottom: 3px;
  }
  .co-pt-kpk-body p {
    margin: 0; font-size: .76rem; line-height: 1.6; color: #6b5a9e;
  }
  .co-pt-kpk-link {
    display: inline-flex; align-items: center; gap: 5px;
    margin-top: 8px;
    font-size: .76rem; font-weight: 700;
    color: #4a2f8f; text-decoration: underline;
  }
  .co-pt-kpk-link:hover { color: #2f1c66; }
  .co-pt-card.is-kpk-locked .co-pt-ask,
  .co-pt-card.is-kpk-locked .co-pt-picker { display: none !important; }

  /* Paket PT aktif: tidak bisa beli lagi */
  .co-pt-active-notice {
    display: flex; gap: 11px; align-items: flex-start;
    padding: 12px 13px; border-radius: 12px;
    background: #fff6e5;
    border: 1px solid rgba(180,120,0,.22);
  }
  .co-pt-active-icon {
    flex: 0 0 auto; width: 30px; height: 30px; border-radius: 9px;
    display: grid; place-items: center;
    background: rgba(245,165,36,.22); color: #8a5a00;
  }
  .co-pt-active-body { min-width: 0; }
  .co-pt-active-body strong {
    display: block; font-size: .84rem; color: #7a5200; margin-bottom: 3px;
  }
  .co-pt-active-body p {
    margin: 0; font-size: .76rem; line-height: 1.6; color: #8a6a2a;
  }
  .co-pt-active-link {
    display: inline-flex; align-items: center; gap: 5px;
    margin-top: 8px;
    font-size: .76rem; font-weight: 700;
    color: #7a5200; text-decoration: underline;
  }
  .co-pt-active-link:hover { color: #5c3d00; }
  .co-pt-card.has-active-pt .co-pt-ask,
  .co-pt-card.has-active-pt .co-pt-picker { display: none !important; }

  @media (max-width: 480px) {
    .co-plan-body { padding: 13px 14px; gap: 11px; }
    .co-plan-name { font-size: .9rem; }
    .co-plan-meta { font-size: .72rem; }
    .co-plan-permonth { display: none; }
    .co-plan-now { font-size: .98rem; }
    .co-plan-was { font-size: .68rem; }
  }

  /* payment method groups */
  .co-method-group + .co-method-group { margin-top: 22px; }
  .co-method-group-title {
    display: flex; align-items: center; gap: 8px;
    margin-bottom: 10px;
    font-size: .72rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase;
    color: var(--mut);
  }
  .co-method-group-title::after {
    content: ""; flex: 1; height: 1px; background: var(--line);
  }
  .co-method-group-hint {
    order: 3;
    padding: 2px 8px; border-radius: 999px;
    font-size: .58rem; font-weight: 700; letter-spacing: .04em; text-transform: none;
    color: var(--mut); background: rgba(10,10,10,.06);
    white-space: nowrap;
  }
  .co-method-offline {
    margin: 0 0 10px;
    padding: 10px 14px; border-radius: 12px;
    font-size: .8rem; line-height: 1.5; color: #7a4a00;
    background: #fff8e1; box-shadow: inset 0 0 0 1px rgba(253,207,10,.5);
  }
  .co-method-list { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 10px; }
  @media (max-width: 620px) { .co-method-list { grid-template-columns: 1fr; } }
  .co-method-text { min-width: 0; }
  .co-method-name { overflow-wrap: anywhere; }

  .co-channel-panel {
    padding: 14px;
    border-radius: 14px;
    background: rgba(17,16,48,.03);
    box-shadow: inset 0 0 0 1px rgba(17,16,48,.07);
  }
  .co-channel-title {
    margin: 0 0 10px;
    font-size: .74rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase;
    color: var(--body);
  }
  .co-channel-panel .co-method-body { background: #fff; }

  /* ---------- accordion metode pembayaran ---------- */
  .co-acc-hidden { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); }

  .co-acc { display: flex; flex-direction: column; gap: 10px; }

  .co-acc-item {
    position: relative;
    border-radius: 16px;
    background: var(--paper);
    box-shadow: inset 0 0 0 1px rgba(10,10,10,.09);
    overflow: hidden;
    transition: background-color .3s var(--ease), box-shadow .3s var(--ease), transform .3s var(--ease);
  }
  .co-acc-item.is-open {
    background: #fff;
    box-shadow: inset 0 0 0 2px var(--navy), 0 12px 30px rgba(17,16,48,.12);
  }
  /* garis aksen kiri saat terbuka */
  .co-acc-item.is-open::before {
    content: "";
    position: absolute; left: 0; top: 0; bottom: 0; width: 4px;
    background: linear-gradient(180deg, var(--yellow), var(--yellow-deep));
  }
  .co-acc-item.is-disabled { opacity: .45; }

  .co-acc-head {
    display: flex; align-items: center; gap: 13px;
    width: 100%; padding: 14px 16px;
    text-align: left;
    transition: background-color .25s ease;
  }
  .co-acc-head:disabled { cursor: not-allowed; }
  @media (hover: hover) {
    .co-acc-item:not(.is-disabled):not(.is-open) .co-acc-head:hover { background: rgba(17,16,48,.04); }
  }

  /* ikon */
  .co-acc-logo {
    flex: 0 0 auto;
    display: flex; align-items: center; justify-content: center;
    width: 44px; height: 44px;
    border-radius: 13px;
    background: #fff;
    box-shadow: 0 0 0 1px rgba(10,10,10,.07), 0 2px 6px rgba(10,10,10,.05);
    color: var(--navy);
    transition: background-color .3s var(--ease), color .3s var(--ease),
                box-shadow .3s var(--ease), transform .3s var(--ease);
  }
  .co-acc-logo svg { width: 21px; height: 21px; }
  .co-acc-item.is-open .co-acc-logo {
    background: var(--navy);
    color: var(--yellow);
    box-shadow: 0 6px 16px rgba(17,16,48,.28);
    transform: scale(1.04);
  }

  /* warna khas per kategori */
  .co-acc-logo--va { color: #1f4fd8; }
  .co-acc-logo--ewallet { color: #0f9d58; }
  .co-acc-logo--qris { color: #b3261e; }
  .co-acc-logo--manual { color: #8a5a00; }
  .co-acc-logo--qris_static { color: #b3261e; }
  .co-acc-logo--cash { color: #1c6b3a; }
  .co-acc-logo--kpk { color: #5b3fa8; }
  .co-acc-item.is-open .co-acc-logo--va,
  .co-acc-item.is-open .co-acc-logo--ewallet,
  .co-acc-item.is-open .co-acc-logo--qris,
  .co-acc-item.is-open .co-acc-logo--manual,
  .co-acc-item.is-open .co-acc-logo--qris_static,
  .co-acc-item.is-open .co-acc-logo--kpk,
  .co-acc-item.is-open .co-acc-logo--cash { color: var(--yellow); }

  .co-acc-main { flex: 1; display: flex; flex-direction: column; gap: 3px; min-width: 0; }
  .co-acc-name { font-size: .93rem; font-weight: 700; color: var(--ink); letter-spacing: -.01em; }
  .co-acc-meta { font-size: .76rem; line-height: 1.4; color: var(--mut); }

  .co-acc-tag {
    display: inline-flex; align-items: center; gap: 4px;
    flex: 0 0 auto;
    padding: 4px 9px; border-radius: 999px;
    font-size: .58rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase;
    white-space: nowrap;
  }
  .co-acc-tag svg { flex: 0 0 auto; }
  .co-acc-tag--instant { background: #e6f6ec; color: #1c6b3a; }
  .co-acc-tag--manual { background: #fff4e0; color: #8a5a00; }
  .co-acc-tag--cash { background: #e6f6ec; color: #1c6b3a; }
  .co-acc-tag--kpk { background: #efe9fb; color: #5b3fa8; }

  /* Metode lain dikunci saat KPK aktif */
  .co-acc-item.is-locked { opacity: .45; pointer-events: none; }
  .co-acc-item.is-locked .co-acc-head { cursor: not-allowed; }
  .co-note {
    padding: 12px 14px;
    border-radius: 12px;
    background: #f4f6fb;
    box-shadow: inset 0 0 0 1px rgba(17,16,48,.08);
    font-size: .8rem;
    line-height: 1.6;
    color: var(--body);
  }
  .co-note strong { color: var(--navy); }

  /* Kotak info tanggal kunjungan (paket Per Visit) */
  .co-visit-box {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
  }
  @media (max-width: 560px) { .co-visit-box { grid-template-columns: 1fr; } }

  .co-visit-date,
  .co-visit-hours {
    display: flex;
    flex-direction: column;
    gap: 3px;
    padding: 13px 15px;
    border-radius: 12px;
    background: linear-gradient(150deg, #111030, #1b1a4a 70%);
    color: #fff;
  }
  .co-visit-hours {
    background: #f4f6fb;
    color: var(--navy);
    box-shadow: inset 0 0 0 1px rgba(17,16,48,.08);
  }
  .co-visit-label {
    font-size: .62rem;
    font-weight: 800;
    letter-spacing: .14em;
    text-transform: uppercase;
    color: rgba(255,255,255,.55);
  }
  .co-visit-hours .co-visit-label { color: var(--mut); }
  .co-visit-date strong,
  .co-visit-hours strong {
    font-size: .95rem;
    font-weight: 800;
    letter-spacing: -.01em;
    line-height: 1.3;
  }
  .co-visit-note {
    font-size: .72rem;
    line-height: 1.45;
    color: rgba(255,255,255,.62);
  }
  .co-visit-hours .co-visit-note { color: var(--mut); }

  .co-alert {
    display: flex;
    gap: 10px;
    padding: 12px 14px;
    border-radius: 12px;
    font-size: .78rem;
    line-height: 1.6;
  }
  .co-alert svg { flex: 0 0 auto; margin-top: 2px; }
  .co-alert strong { font-weight: 800; }
  .co-alert-warn {
    background: #fff6e5;
    color: #7a5200;
    box-shadow: inset 0 0 0 1px rgba(180,120,0,.18);
  }
  .co-alert-warn strong { color: #5c3d00; }

  .co-acc-chevron {
    position: relative; flex: 0 0 22px; height: 22px;
    border-radius: 50%;
    background: rgba(17,16,48,.07);
    transition: transform .35s var(--ease), background-color .25s ease;
  }
  .co-acc-chevron::before {
    content: ""; position: absolute; left: 7px; top: 7px;
    width: 7px; height: 7px;
    border-right: 2.2px solid var(--body); border-bottom: 2.2px solid var(--body);
    transform: rotate(45deg);
    transition: border-color .25s ease;
  }
  .co-acc-item.is-open .co-acc-chevron { transform: rotate(180deg); background: var(--navy); }
  .co-acc-item.is-open .co-acc-chevron::before { border-color: var(--yellow); }

  .co-acc-body {
    display: grid; grid-template-rows: 0fr;
    transition: grid-template-rows .4s var(--ease);
  }
  .co-acc-item.is-open .co-acc-body { grid-template-rows: 1fr; }
  .co-acc-inner { overflow: hidden; min-height: 0; }
  .co-acc-item.is-open .co-acc-inner { padding: 0 16px 16px; }

  .co-acc-note {
    margin: 0 0 12px;
    font-size: .8rem; line-height: 1.55; color: var(--body);
  }
  .co-acc-note strong { color: var(--ink); }
  .co-acc-empty {
    margin: 0; font-size: .8rem; line-height: 1.55; color: var(--mut);
  }

  .co-bank-preview {
    display: flex; flex-direction: column; gap: 9px;
    margin-bottom: 12px; padding: 15px 17px;
    border-radius: 13px;
    background: var(--navy); color: #fff;
    background-image:
      radial-gradient(120% 130% at 100% 0%, rgba(253,207,10,.18), transparent 58%),
      radial-gradient(90% 110% at 0% 100%, rgba(96,84,232,.35), transparent 62%);
    box-shadow: 0 10px 26px rgba(17,16,48,.22);
  }
  .co-bank-row { display: flex; align-items: baseline; justify-content: space-between; gap: 14px; }
  .co-bank-row span { font-size: .7rem; font-weight: 600; letter-spacing: .05em; text-transform: uppercase; color: rgba(255,255,255,.58); }
  .co-bank-row strong { font-size: .92rem; font-weight: 700; font-variant-numeric: tabular-nums; text-align: right; color: #fff; }
  .co-bank-row:first-child strong { color: var(--yellow); }

  .co-method--pick .co-method-body { background: #fff; }
  .co-method--pick .co-method-text { padding-left: 2px; }

  /* mobile: accordion lebih lega */
  @media (max-width: 560px) {
    .co-acc-head { padding: 13px 14px; gap: 11px; }
    .co-acc-logo { width: 38px; height: 38px; border-radius: 11px; }
    .co-acc-logo svg { width: 18px; height: 18px; }
    .co-acc-name { font-size: .88rem; }
    .co-acc-meta { font-size: .72rem; }
    .co-acc-tag { display: none; }
    .co-acc-item.is-open .co-acc-inner { padding: 0 14px 14px; }
    .co-bank-preview { padding: 13px 15px; }
    .co-bank-row { flex-direction: column; align-items: flex-start; gap: 2px; }
    .co-bank-row strong { text-align: left; font-size: .88rem; }
  }

  .co-method { position: relative; display: block; }
  .co-method input { position: absolute; opacity: 0; pointer-events: none; }
  .co-method-body {
    display: flex; align-items: center; gap: 12px;
    height: 100%; padding: 13px 15px;
    border-radius: 14px; background: var(--paper);
    box-shadow: inset 0 0 0 1px rgba(10,10,10,.09);
    cursor: pointer; transition: all .25s var(--ease);
  }
  .co-method-logo {
    flex: 0 0 auto; width: 64px; height: 34px;
    display: flex; align-items: center; justify-content: center;
    border-radius: 7px; background: #fff;
    box-shadow: 0 0 0 1px rgba(10,10,10,.07);
    font-size: .58rem; font-weight: 800; letter-spacing: -.02em;
    color: var(--navy); text-align: center; line-height: 1.1;
    overflow: hidden;
  }
  .co-method-logo img {
    width: 100%; height: 100%;
    object-fit: contain;
    padding: 3px;
  }
  .co-method-text { display: flex; flex-direction: column; gap: 1px; min-width: 0; }
  .co-method-name { font-size: .86rem; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .co-method-fee { font-size: .72rem; color: var(--mut); font-variant-numeric: tabular-nums; }
  .co-method input:checked + .co-method-body {
    background: #fff;
    box-shadow: inset 0 0 0 2px var(--navy), 0 8px 20px rgba(17,16,48,.1);
  }
  .co-method input:disabled + .co-method-body { opacity: .45; cursor: not-allowed; }
  .co-method.is-disabled .co-method-body { opacity: .45; cursor: not-allowed; }
  .co-method-badge {
    position: absolute; top: -6px; right: 8px; z-index: 2;
    padding: 2px 8px; border-radius: 999px;
    font-size: .58rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase;
    background: var(--yellow); color: var(--navy);
  }
  .co-method-badge--off { background: #e5e5e8; color: var(--mut); }

  /* account + profile */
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
  .co-field > span em { font-style: normal; font-weight: 500; color: var(--mut); }
  .co-field input, .co-field select, .co-field textarea {
    width: 100%; padding: 11px 13px;
    font: inherit; font-size: .92rem; color: var(--ink);
    background: var(--paper); border: 1px solid rgba(10,10,10,.1); border-radius: 11px;
  }
  .co-field textarea { resize: vertical; min-height: 70px; }
  .co-field input:focus, .co-field select:focus, .co-field textarea:focus {
    outline: none; background: #fff; border-color: var(--navy);
    box-shadow: 0 0 0 3px rgba(17,16,48,.1);
  }

  .co-gender { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 10px; }
  @media (max-width: 520px) { .co-gender { grid-template-columns: 1fr; } }
  .co-gender-opt { position: relative; }
  .co-gender-opt input { position: absolute; opacity: 0; pointer-events: none; }
  .co-gender-body {
    display: flex; align-items: center; gap: 11px;
    padding: 12px 14px; border-radius: 13px;
    background: var(--paper); box-shadow: inset 0 0 0 1px rgba(10,10,10,.09);
    cursor: pointer; transition: all .25s var(--ease);
  }
  .co-gender-icon {
    flex: 0 0 auto; width: 34px; height: 34px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    background: #fff; box-shadow: 0 0 0 1px rgba(10,10,10,.07); color: var(--mut);
    transition: all .25s var(--ease);
  }
  .co-gender-text { display: flex; flex-direction: column; gap: 1px; }
  .co-gender-title { font-size: .86rem; font-weight: 700; }
  .co-gender-sub { font-size: .72rem; color: var(--mut); }
  .co-gender-opt input:checked + .co-gender-body {
    background: #fff; box-shadow: inset 0 0 0 2px var(--navy), 0 8px 20px rgba(17,16,48,.1);
  }
  .co-gender-opt input:checked + .co-gender-body .co-gender-icon {
    background: var(--navy); color: var(--yellow);
  }

  .co-choices { display: flex; flex-wrap: wrap; gap: 8px; }
  .co-choice { position: relative; }
  .co-choice input { position: absolute; opacity: 0; pointer-events: none; }
  .co-choice span {
    display: inline-flex; align-items: center; gap: 7px;
    padding: 9px 14px; border-radius: 11px;
    font-size: .82rem; font-weight: 600; color: var(--body);
    background: var(--paper); box-shadow: inset 0 0 0 1px rgba(10,10,10,.1);
    cursor: pointer; transition: all .22s var(--ease);
  }
  .co-choice span::before {
    content: ""; width: 13px; height: 13px; border-radius: 4px;
    box-shadow: inset 0 0 0 1.5px rgba(10,10,10,.25);
  }
  .co-choice input:checked + span { background: var(--navy); color: #fff; box-shadow: inset 0 0 0 1px var(--navy); }
  .co-choice input:checked + span::before {
    background: var(--yellow);
    box-shadow: inset 0 0 0 1px var(--navy);
    background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'><path d='M3.5 8.5l3 3 6-6.5' fill='none' stroke='%23111030' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'/></svg>");
    background-repeat: no-repeat; background-position: center; background-size: 10px;
  }

  /* single-choice (radio): round indicator */
  .co-choices--single .co-choice span::before {
    border-radius: 50%;
    box-shadow: inset 0 0 0 1.5px rgba(10,10,10,.25);
  }
  .co-choices--single .co-choice input:checked + span::before {
    border-radius: 50%;
    background: var(--yellow);
    box-shadow: inset 0 0 0 1px var(--navy);
    background-image: none;
  }

  .co-pw { position: relative; }
  .co-pw input { padding-right: 44px !important; }
  .co-pw-toggle {
    position: absolute; right: 5px; top: 50%; transform: translateY(-50%);
    width: 32px; height: 32px; border-radius: 8px;
    display: inline-flex; align-items: center; justify-content: center;
    color: var(--mut);
  }
  .co-pw-toggle:hover { color: var(--ink); background: rgba(10,10,10,.05); }

  /* terms */
  .co-terms-wrap {
    position: relative;
    border-radius: 12px;
    background: var(--paper);
    box-shadow: inset 0 0 0 1px rgba(10,10,10,.08);
    overflow: hidden;
  }
  .co-terms {
    max-height: 220px; overflow-y: auto;
    padding: 14px 16px 22px;
    font-size: .78rem; line-height: 1.6; color: var(--body);
    scroll-behavior: smooth;
    overscroll-behavior: contain;
  }
  .co-terms h4 { font-size: .8rem; font-weight: 700; margin: 12px 0 6px; color: var(--ink); }
  .co-terms h4:first-child { margin-top: 0; }
  .co-terms ol, .co-terms ul { margin: 0 0 8px; padding-left: 18px; }
  .co-terms li { margin-bottom: 4px; }

  /* scrollbar jelas */
  .co-terms::-webkit-scrollbar { width: 9px; }
  .co-terms::-webkit-scrollbar-track { background: rgba(10,10,10,.04); border-radius: 999px; }
  .co-terms::-webkit-scrollbar-thumb {
    background: rgba(17,16,48,.28); border-radius: 999px;
    border: 2px solid var(--paper);
  }
  .co-terms::-webkit-scrollbar-thumb:hover { background: rgba(17,16,48,.45); }
  .co-terms { scrollbar-width: thin; scrollbar-color: rgba(17,16,48,.28) transparent; }

  /* fade + hint scroll */
  .co-terms-fade {
    position: absolute; left: 0; right: 0; bottom: 0; height: 62px;
    display: flex; align-items: flex-end; justify-content: center;
    padding-bottom: 8px;
    background: linear-gradient(0deg, var(--paper) 22%, rgba(245,245,247,.92) 55%, rgba(245,245,247,0) 100%);
    pointer-events: none;
    transition: opacity .35s ease, transform .35s ease;
  }
  .co-terms-fade.is-hidden { opacity: 0; transform: translateY(8px); }

  .co-terms-hint {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 5px 11px; border-radius: 999px;
    font-size: .68rem; font-weight: 700;
    color: var(--navy); background: var(--yellow);
    box-shadow: 0 6px 16px rgba(253,207,10,.4);
    animation: coTermsBob 1.8s ease-in-out infinite;
  }
  .co-terms-hint svg { flex: 0 0 auto; }
  @keyframes coTermsBob {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(3px); }
  }

  /* progress baca */
  .co-terms-progress {
    display: flex; align-items: center; gap: 9px;
    margin-top: 8px;
    font-size: .7rem; font-weight: 600; color: var(--mut);
  }
  .co-terms-progress-bar {
    flex: 1; height: 4px; border-radius: 999px;
    background: rgba(10,10,10,.08); overflow: hidden;
  }
  .co-terms-progress-bar span {
    display: block; height: 100%; width: 0%;
    border-radius: 999px;
    background: linear-gradient(90deg, var(--yellow), var(--yellow-deep));
    transition: width .25s ease, background .3s ease;
  }
  .co-terms-progress.is-done { color: #1c6b3a; }
  .co-terms-progress.is-done .co-terms-progress-bar span {
    background: linear-gradient(90deg, #34c759, #1c6b3a);
  }

  .co-terms-check {
    display: flex; align-items: flex-start; gap: 10px;
    margin-top: 12px; padding: 13px 15px; border-radius: 12px;
    background: #fff8e1; box-shadow: inset 0 0 0 1px rgba(253,207,10,.5);
    font-size: .82rem; line-height: 1.5; cursor: pointer;
    transition: background-color .3s ease, box-shadow .3s ease, opacity .3s ease;
  }
  .co-terms-check input { width: 17px; height: 17px; margin-top: 2px; accent-color: var(--navy); flex: 0 0 auto; }

  /* terkunci sebelum selesai baca */
  .co-terms-check.is-locked {
    background: #f2f2f4;
    box-shadow: inset 0 0 0 1px rgba(10,10,10,.1);
    cursor: not-allowed;
    opacity: .72;
  }
  .co-terms-check.is-locked input { cursor: not-allowed; }
  .co-terms-check.is-locked .co-terms-check-text { color: var(--mut); }
  .co-terms-check.is-unlocked {
    background: #e9f9ee;
    box-shadow: inset 0 0 0 1px rgba(28,107,58,.35);
  }
  .co-terms-lock-note {
    display: flex; align-items: center; gap: 5px;
    margin-top: 5px;
    font-size: .72rem; font-weight: 700; color: #8a5a00;
  }
  .co-terms-lock-note svg { flex: 0 0 auto; }
  .co-terms-check.is-unlocked .co-terms-lock-note { color: #1c6b3a; }

  /* summary */
  .co-summary { position: sticky; top: 92px; }
  .co-summary-title { font-size: .74rem; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: var(--mut); margin-bottom: 14px; }
  .co-sum-row { display: flex; justify-content: space-between; gap: 14px; padding: 8px 0; font-size: .9rem; }
  .co-sum-row dt { color: var(--mut); }
  .co-sum-row dd { margin: 0; font-weight: 600; font-variant-numeric: tabular-nums; text-align: right; }
  .co-sum-row--discount dd { color: #1c6b3a; }
  .co-sum-price { display: flex; align-items: baseline; gap: 8px; justify-content: flex-end; }
  .co-sum-strike {
    position: relative;
    font-size: .82rem; font-weight: 600;
    color: #a1a1a6;
  }
  .co-sum-strike::after {
    content: "";
    position: absolute; left: -2px; right: -2px; top: 52%;
    height: 1.5px; border-radius: 2px;
    background: #ff3b30;
    transform: rotate(-7deg);
  }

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
  }
  .co-voucher-row button:disabled { opacity: .55; cursor: default; }
  .co-voucher-msg { margin-top: 8px; font-size: .78rem; line-height: 1.5; }
  .co-voucher-msg.is-ok { color: #1c6b3a; }
  .co-voucher-msg.is-error { color: #8a1c1c; }
  .co-voucher-applied {
    display: flex; align-items: center; justify-content: space-between; gap: 10px;
    margin-top: 8px; padding: 10px 12px; border-radius: 11px;
    background: #e6f6ec; font-size: .82rem; color: #1c6b3a;
  }
  .co-voucher-applied[hidden] { display: none !important; }
  .co-voucher-applied button { font-size: .74rem; font-weight: 700; color: #8a1c1c; text-decoration: underline; }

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

  .co-extra { display: none; }
  .co-extra.is-visible { display: block; }
  [hidden] { display: none !important; }
</style>
@endpush

@section('content')
<section class="co-wrap">
  <div class="co-head">
    <p class="kicker">Checkout</p>
    <h1 class="section-heading">Pilih paket &amp; cara bayar</h1>
    <p class="section-sub">Bayar online lewat payment gateway, atau transfer manual dengan kode unik.</p>
  </div>

  @if (session('status'))
    <div class="alert alert-info">{{ session('status') }}</div>
  @endif
  @if (session('error'))
    <div class="alert alert-error">
      <strong style="display:block;margin-bottom:6px;">Gagal memproses pesanan:</strong>
      <p style="margin:0;">{{ session('error') }}</p>
    </div>
  @endif
  @if ($errors->any())
    @php
      // Kalau member masih punya paket PT aktif, kartu PT sudah menampilkan
      // notice sendiri. Error PT di banner jadi mubazir dan bikin bingung.
      $errorList = collect($errors->all());

      if ($hasActivePt ?? false) {
          $errorList = $errorList->reject(fn ($e) => str_contains(strtolower($e), 'personal trainer'));
      }
    @endphp

    @if ($errorList->isNotEmpty())
      <div class="alert alert-error" id="coErrorBanner">
        <strong style="display:block;margin-bottom:6px;">Ada yang perlu diperbaiki:</strong>
        <ul style="margin:0;padding-left:18px;">
          @foreach ($errorList as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif
  @endif

  <form method="POST" action="{{ route('checkout.store') }}" class="co-grid" id="coForm" enctype="multipart/form-data">
    @csrf

    <div>
      {{-- 1. PAKET --}}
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
                  <span class="co-plan-name">
                    {{ $plan->name }}
                    @if ($plan->is_popular)
                      <span class="co-plan-popular">Populer</span>
                    @endif
                  </span>
                  <span class="co-plan-meta">
                    {{ $plan->duration_label }}
                    <span class="co-plan-permonth"> &middot; Rp{{ number_format($plan->price_per_month, 0, ',', '.') }}/{{ $plan->price_unit }}</span>
                  </span>
                </span>
                <span class="co-plan-price">
                  @if ($plan->is_promo_active)
                    <span class="co-plan-was">
                      <span class="co-plan-strike">Rp{{ number_format($plan->normal_price, 0, ',', '.') }}</span>
                      <span class="co-plan-save">−{{ $plan->discount_percent }}%</span>
                    </span>
                  @endif
                  <span class="co-plan-now">Rp{{ number_format($plan->effective_price, 0, ',', '.') }}</span>
                </span>
              </span>
            </label>
          @endforeach
        </div>
      </div>

      {{-- 1b. PERSONAL TRAINER (opsional) --}}
      @if ($ptPlans->count())
        <div class="co-card co-pt-card {{ ($hasActivePt ?? false) ? 'has-active-pt' : '' }}" id="coPtCard">
          <p class="co-step-label"><span class="co-step-num">+</span> Personal Trainer</p>

          {{-- KPK tidak bisa digabung dengan PT: tampilkan penjelasan. --}}
          <div class="co-pt-kpk-notice" id="coPtKpkNotice" hidden>
            <div class="co-pt-kpk-icon" aria-hidden="true">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><path d="M12 16.5h.01"/>
              </svg>
            </div>
            <div class="co-pt-kpk-body">
              <strong>KPK tidak bisa digabung dengan paket PT</strong>
              <p>
                Selesaikan dulu checkout membership dengan KPK. Setelah itu
                tambahkan paket Personal Trainer di <strong>pesanan terpisah</strong>
                lewat menu Personal Trainer di area member.
              </p>
              @auth
                <a class="co-pt-kpk-link" href="{{ route('member.pt.checkout') }}">
                  Beli paket PT terpisah
                  <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14"/><path d="M13 6l6 6-6 6"/>
                  </svg>
                </a>
              @endauth
            </div>
          </div>

          <div class="co-pt-ask" id="coPtAsk">
            <p class="co-pt-question">Butuh pendampingan Personal Trainer (PT)?</p>
            <p class="co-pt-sub">Dapatkan program latihan khusus sesuai targetmu.</p>

            <div class="co-pt-actions">
              <button type="button" class="co-pt-btn co-pt-btn-yes" id="coPtYes">Ya, Pilih Paket PT</button>
              <button type="button" class="co-pt-btn co-pt-btn-no" id="coPtNo">Nanti Saja</button>
            </div>
          </div>

          {{-- Paket PT aktif: tidak bisa beli lagi, jelaskan di tempat. --}}
          @if ($hasActivePt ?? false)
            <div class="co-pt-active-notice" id="coPtActiveNotice">
              <div class="co-pt-active-icon" aria-hidden="true">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><path d="M12 16.5h.01"/>
                </svg>
              </div>
              <div class="co-pt-active-body">
                <strong>Kamu masih punya paket PT aktif</strong>
                <p>
                  Paket PT baru bisa dibeli setelah paket sebelumnya selesai atau kadaluwarsa.
                  Lanjutkan checkout membership saja di bawah ini.
                </p>
                <a class="co-pt-active-link" href="{{ route('member.pt') }}">
                  Lihat paket PT saya
                  <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14"/><path d="M13 6l6 6-6 6"/>
                  </svg>
                </a>
              </div>
            </div>
          @endif

          <div class="co-pt-picker" id="coPtPicker" hidden>
            <div class="co-pt-picker-head">
              <p class="co-pt-picker-title">Pilih paket Personal Trainer</p>
              <button type="button" class="co-pt-cancel" id="coPtCancel">Batalkan</button>
            </div>

            <div class="co-pt-plans">
              @foreach ($ptPlans as $pt)
                <label class="co-pt-plan">
                  <input type="radio" name="pt_plan" value="{{ $pt->code }}"
                         @checked(! ($hasActivePt ?? false) && old('pt_plan') === $pt->code)>
                  <span class="co-pt-plan-body">
                    <span class="co-pt-plan-radio" aria-hidden="true"></span>
                    <span class="co-pt-plan-main">
                      <span class="co-pt-plan-name">
                        {{ $pt->name }}
                        @if ($pt->is_popular)
                          <span class="co-plan-popular">Populer</span>
                        @endif
                      </span>
                      <span class="co-pt-plan-meta">
                        {{ $pt->session_count }} sesi &middot; 1 sesi = {{ $pt->session_duration_minutes }} menit
                      </span>
                      <span class="co-pt-plan-meta">
                        Maks. {{ $pt->validity_months }} bulan masa berlaku
                      </span>
                    </span>
                    <span class="co-pt-plan-price">
                      @if ($pt->is_promo_active)
                        <span class="co-plan-was">
                          <span class="co-plan-strike">Rp{{ number_format($pt->normal_price, 0, ',', '.') }}</span>
                          <span class="co-plan-save">−{{ $pt->discount_percent }}%</span>
                        </span>
                      @endif
                      <span class="co-plan-now">Rp{{ number_format($pt->effective_price, 0, ',', '.') }}</span>
                      <span class="co-pt-plan-per">Rp{{ number_format($pt->price_per_session, 0, ',', '.') }}/sesi</span>
                    </span>
                  </span>
                </label>
              @endforeach
            </div>

            <p class="co-pt-note">
              Paket PT tidak bisa digabung dengan voucher, referral, atau KPK.
              Setelah pembayaran diverifikasi, admin akan meng-assign Personal Trainer
              sesuai gender kamu. Koordinasi jadwal sesi dilakukan langsung dengan PT.
            </p>
          </div>
        </div>
      @endif

      {{-- 2. AKUN + PROFIL --}}
      <div class="co-card">
        <p class="co-step-label"><span class="co-step-num">2</span> Akun member</p>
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

            <div id="accountBlock" style="display:none;">
              <div class="co-fields">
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
                <label class="co-field">
                  <span>Password</span>
                  <span class="co-pw">
                    <input type="password" name="password" id="coPw1" autocomplete="new-password">
                    <button type="button" class="co-pw-toggle" data-target="coPw1" aria-label="Tampilkan password">
                      <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                  </span>
                </label>
                <label class="co-field">
                  <span>Ulangi password</span>
                  <span class="co-pw">
                    <input type="password" name="password_confirmation" id="coPw2" autocomplete="new-password">
                    <button type="button" class="co-pw-toggle" data-target="coPw2" aria-label="Tampilkan password">
                      <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                  </span>
                </label>
              </div>

              <div class="co-field span-2" style="margin-top:14px;">
                <span>Jenis kelamin <em>*</em></span>
                <div class="co-gender">
                  <label class="co-gender-opt">
                    <input type="radio" name="gender" value="ikhwan" @checked(old('gender') === 'ikhwan')>
                    <span class="co-gender-body">
                      <span class="co-gender-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.5"/><path d="M5 21v-1a7 7 0 0 1 14 0v1"/></svg>
                      </span>
                      <span class="co-gender-text">
                        <span class="co-gender-title">Laki-laki</span>
                        <span class="co-gender-sub">Gym tanggal ganjil</span>
                      </span>
                    </span>
                  </label>
                  <label class="co-gender-opt">
                    <input type="radio" name="gender" value="akhwat" @checked(old('gender') === 'akhwat')>
                    <span class="co-gender-body">
                      <span class="co-gender-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8.5" r="3.5"/><path d="M12 12v9"/><path d="M8.5 17.5h7"/></svg>
                      </span>
                      <span class="co-gender-text">
                        <span class="co-gender-title">Perempuan</span>
                        <span class="co-gender-sub">Gym tanggal genap</span>
                      </span>
                    </span>
                  </label>
                </div>
                <p style="margin:6px 0 0;font-size:.76rem;line-height:1.5;color:var(--mut);">
                  Jenis kelamin menentukan jadwal gym: Laki-laki di tanggal ganjil, Perempuan di tanggal genap.
                </p>
              </div>

              <div class="co-fields" style="margin-top:14px;">
                <label class="co-field">
                  <span>Berat badan (kg)</span>
                  <input type="number" name="weight_kg" value="{{ old('weight_kg') }}" min="25" max="300" step="0.1">
                </label>
                <label class="co-field">
                  <span>Tinggi badan (cm)</span>
                  <input type="number" name="height_cm" value="{{ old('height_cm') }}" min="100" max="250" step="0.1">
                </label>
                <label class="co-field span-2">
                  <span>Alamat tinggal</span>
                  <textarea name="address" placeholder="Jalan, nomor, kelurahan, kecamatan, kota">{{ old('address') }}</textarea>
                </label>
              </div>

              {{-- KONTAK DARURAT --}}
              <div class="co-field span-2" style="margin-top:18px;">
                <span>Kontak darurat <em>*</em></span>
                <p style="margin:0 0 8px;font-size:.76rem;line-height:1.5;color:var(--mut);">
                  Wajib diisi. Kami hubungi kontak ini hanya jika terjadi keadaan darurat saat latihan.
                </p>
              </div>

              <div class="co-fields">
                <label class="co-field">
                  <span>Nama kontak <em>*</em></span>
                  <input type="text" name="emergency_name" value="{{ old('emergency_name') }}" placeholder="Nama keluarga/teman" required>
                </label>
                <label class="co-field">
                  <span>Hubungan <em>*</em></span>
                  <input type="text" name="emergency_relation" value="{{ old('emergency_relation') }}" placeholder="Ayah, Ibu, Saudara" required>
                </label>
                <label class="co-field span-2">
                  <span>Nomor WhatsApp kontak darurat <em>*</em></span>
                  <input type="tel" name="emergency_phone" value="{{ old('emergency_phone') }}" placeholder="08xxxxxxxxxx" required>
                </label>
              </div>

              {{-- KESEHATAN --}}
              <div class="co-field span-2" style="margin-top:18px;">
                <span>Kondisi kesehatan khusus <em>*</em></span>
                <div class="co-choices">
                  <label class="co-choice"><input type="checkbox" name="health_conditions[]" value="tidak_ada" @checked(in_array('tidak_ada', (array) old('health_conditions', [])))><span>Tidak ada</span></label>
                  <label class="co-choice"><input type="checkbox" name="health_conditions[]" value="riwayat_cedera" @checked(in_array('riwayat_cedera', (array) old('health_conditions', [])))><span>Riwayat cedera</span></label>
                  <label class="co-choice"><input type="checkbox" name="health_conditions[]" value="penyakit_jantung" @checked(in_array('penyakit_jantung', (array) old('health_conditions', [])))><span>Penyakit jantung</span></label>
                  <label class="co-choice"><input type="checkbox" name="health_conditions[]" value="asma" @checked(in_array('asma', (array) old('health_conditions', [])))><span>Asma</span></label>
                  <label class="co-choice"><input type="checkbox" name="health_conditions[]" value="lainnya" id="coHealthLainnya" @checked(in_array('lainnya', (array) old('health_conditions', [])))><span>Lainnya</span></label>
                </div>
              </div>

              <label class="co-field co-extra" id="coHealthNotesWrap" style="margin-top:10px;">
                <span>Jelaskan kondisi lainnya <em>*</em></span>
                <textarea name="health_notes" id="coHealthNotes">{{ old('health_notes') }}</textarea>
              </label>

              <div class="co-field" style="margin-top:14px;">
                <span>Sedang mengonsumsi obat-obatan? <em>*</em></span>
                <div class="co-choices co-choices--single">
                  <label class="co-choice"><input type="radio" name="on_medication" value="1" @checked(old('on_medication') === '1')><span>Ya</span></label>
                  <label class="co-choice"><input type="radio" name="on_medication" value="0" @checked(old('on_medication') === '0')><span>Tidak</span></label>
                </div>
              </div>

              <div class="co-field" style="margin-top:14px;">
                <span>Tingkat aktivitas saat ini <em>*</em></span>
                <div class="co-choices co-choices--single">
                  <label class="co-choice"><input type="radio" name="activity_level" value="pemula" @checked(old('activity_level') === 'pemula')><span>Pemula</span></label>
                  <label class="co-choice"><input type="radio" name="activity_level" value="menengah" @checked(old('activity_level') === 'menengah')><span>Menengah</span></label>
                  <label class="co-choice"><input type="radio" name="activity_level" value="lanjutan" @checked(old('activity_level') === 'lanjutan')><span>Lanjutan</span></label>
                </div>
              </div>

              {{-- TUJUAN --}}
              <div class="co-field" style="margin-top:18px;">
                <span>Tujuan utama bergabung <em>*</em></span>
                <div class="co-choices">
                  <label class="co-choice"><input type="checkbox" name="goals[]" value="turunkan_berat" @checked(in_array('turunkan_berat', (array) old('goals', [])))><span>Menurunkan berat badan</span></label>
                  <label class="co-choice"><input type="checkbox" name="goals[]" value="ambah_massa" @checked(in_array('ambah_massa', (array) old('goals', [])))><span>Menambah massa otot</span></label>
                  <label class="co-choice"><input type="checkbox" name="goals[]" value="kebugaran" @checked(in_array('kebugaran', (array) old('goals', [])))><span>Meningkatkan kebugaran</span></label>
                  <label class="co-choice"><input type="checkbox" name="goals[]" value="lainnya" id="coGoalsLainnya" @checked(in_array('lainnya', (array) old('goals', [])))><span>Lainnya</span></label>
                </div>
              </div>

              <label class="co-field co-extra" id="coGoalsNotesWrap" style="margin-top:10px;">
                <span>Tujuan lainnya <em>*</em></span>
                <textarea name="goals_notes" id="coGoalsNotes">{{ old('goals_notes') }}</textarea>
              </label>

              <div class="co-field" style="margin-top:14px;">
                <span>Preferensi waktu latihan <em>*</em></span>
                <div class="co-choices">
                  <label class="co-choice"><input type="checkbox" name="preferred_times[]" value="pagi" @checked(in_array('pagi', (array) old('preferred_times', [])))><span>Pagi</span></label>
                  <label class="co-choice"><input type="checkbox" name="preferred_times[]" value="siang" @checked(in_array('siang', (array) old('preferred_times', [])))><span>Siang</span></label>
                  <label class="co-choice"><input type="checkbox" name="preferred_times[]" value="sore" @checked(in_array('sore', (array) old('preferred_times', [])))><span>Sore</span></label>
                  <label class="co-choice"><input type="checkbox" name="preferred_times[]" value="malam" @checked(in_array('malam', (array) old('preferred_times', [])))><span>Malam</span></label>
                </div>
              </div>

              <div class="co-note" style="margin-top:14px;">
                <strong>Tanggal mulai membership mengikuti tanggal pembayaran</strong> yang sudah dilakukan dan diverifikasi.
                Kamu tidak perlu memilih tanggal mulai. Satu bulan dihitung 30 hari.
              </div>

              {{-- PERSETUJUAN --}}
              <div style="margin-top:18px;">
                <span style="display:block;font-size:.8rem;font-weight:700;color:var(--body);margin-bottom:8px;">Persetujuan &amp; ketentuan <em style="font-style:normal;font-weight:500;color:var(--mut);">*</em></span>
                <div class="co-terms-wrap">
                  <div class="co-terms" id="coTermsBox" tabindex="0" role="region" aria-label="Syarat dan ketentuan AQWA Gym">
                    <h4>1. Kondisi Kesehatan &amp; Kesadaran Risiko</h4>
                  <ol>
                    <li>Saya menyatakan berada dalam kondisi fisik dan mental yang sehat serta layak untuk melakukan aktivitas olahraga fisik.</li>
                    <li>Saya menyadari bahwa aktivitas latihan beban, kardio, dan penggunaan peralatan kebugaran memiliki risiko cedera fisik yang tidak dapat dihindari sepenuhnya.</li>
                    <li>Apabila saya memiliki riwayat penyakit tertentu, saya telah berkonsultasi dengan dokter sebelum berlatih dan telah menginformasikannya kepada pihak pengelola.</li>
                  </ol>
                  <h4>2. Pembebasan Tanggung Jawab (Liability Waiver)</h4>
                  <ol>
                    <li>Saya bertanggung jawab penuh atas keselamatan diri saya sendiri selama berada di lingkungan <strong>Aqwa Gym</strong>.</li>
                    <li>Saya membebaskan pihak pengelola, pemilik, dan seluruh staf <strong>Aqwa Gym</strong> dari segala bentuk tuntutan hukum maupun ganti rugi atas cedera fisik, masalah kesehatan, atau kecelakaan yang terjadi akibat kelalaian pribadi.</li>
                  </ol>
                  <h4>3. Tata Tertib Keselamatan &amp; Penggunaan Fasilitas</h4>
                  <ul>
                    <li><strong>Pakaian &amp; Alas Kaki:</strong> Wajib pakaian olahraga layak dan sepatu olahraga tertutup yang bersih. Dilarang tanpa alas kaki, memakai sandal, atau sepatu berhak/keras.</li>
                    <li><strong>Handuk &amp; Botol Minum:</strong> Wajib membawa handuk kecil pribadi dan disarankan membawa botol minum tertutup.</li>
                    <li><strong>Cara Penggunaan Alat:</strong> Gunakan alat sesuai fungsinya. Minta bantuan staf bila ragu.</li>
                    <li><strong>Kontrol Beban:</strong> Dilarang membanting beban secara berlebihan.</li>
                    <li><strong>Pengunci Beban (Collar):</strong> Wajib memasang collar saat berlatih barbell.</li>
                    <li><strong>Bersihkan Setelah Pakai:</strong> Wajib mengelap keringat pada bantalan alat.</li>
                    <li><strong>Kembalikan Beban (Re-rack):</strong> Wajib mengembalikan seluruh beban ke rak semula.</li>
                    <li><strong>Sampah &amp; Makanan:</strong> Dilarang membawa makanan ke area latihan.</li>
                    <li><strong>Barang Bawaan:</strong> Menjaga barang berharga pribadi secara mandiri.</li>
                    <li><strong>Berbagi Alat:</strong> Hindari memonopoli alat pada jam ramai.</li>
                    <li><strong>Rekam Video:</strong> Diperbolehkan selama tidak mengganggu dan tidak merekam orang lain tanpa izin.</li>
                    <li><strong>Larangan Keras:</strong> Dilarang merokok/vape, minuman keras, dan obat terlarang.</li>
                    <li><strong>Check-in &amp; Akses:</strong> Wajib check-in sebelum berlatih. Akun bersifat pribadi.</li>
                  </ul>
                  <h4>4. Sanksi Pelanggaran</h4>
                  <p>Pelanggaran tata tertib atau perusakan fasilitas dapat dikenakan teguran, ganti rugi, hingga pencabutan keanggotaan tanpa pengembalian biaya (non-refundable).</p>
                  </div>

                  <div class="co-terms-fade" id="coTermsFade" aria-hidden="true">
                    <span class="co-terms-hint">
                      <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"/><path d="M6 13l6 6 6-6"/></svg>
                      Scroll untuk baca semua
                    </span>
                  </div>
                </div>

                <div class="co-terms-progress" id="coTermsProgress">
                  <div class="co-terms-progress-bar"><span id="coTermsProgressBar"></span></div>
                  <span id="coTermsProgressText">0% dibaca</span>
                </div>

                <label class="co-terms-check is-locked" id="coTermsCheck">
                  <input type="checkbox" name="terms_accepted" value="1"
                         id="coTermsAccepted" disabled @checked(old('terms_accepted'))>
                  <span class="co-terms-check-text">
                    <strong>Dengan ini saya bersedia mengikuti semua aturan yang berlaku di Aqwa Gym.</strong><br>
                    Saya sudah membaca dan memahami aturan, informasi yang saya berikan adalah benar, dan saya menyetujui syarat keanggotaan serta mengizinkan Sportainment Rabbani menggunakan data saya untuk komunikasi layanan gym.
                    <span class="co-terms-lock-note" id="coTermsLockNote">
                      <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                      <span id="coTermsLockText">Baca sampai bawah dulu untuk mengaktifkan centang ini.</span>
                    </span>
                  </span>
                </label>
              </div>
            </div>
          </div>
        @endauth
      </div>

      {{-- 2b. TANGGAL KUNJUNGAN (hanya untuk paket Per Visit) --}}
      <div class="co-card" id="coVisitCard" hidden>
        <p class="co-step-label"><span class="co-step-num">2b</span> Tanggal kunjungan</p>

        @php
          $visitInfo = app(\App\Services\OperatingHoursService::class);
          $today = now('Asia/Jakarta');
          $todayInfo = $visitInfo->forDate($today);
          $remaining = $visitInfo->remainingLabel($today);
        @endphp

        <div class="co-visit-box">
          <div class="co-visit-date">
            <span class="co-visit-label">Tiket berlaku</span>
            <strong id="coVisitDateText">{{ $today->translatedFormat('l, d F Y') }}</strong>
            <span class="co-visit-note" id="coVisitParityNote">
              Hari ini sesuai jadwal kamu.
            </span>
          </div>

          <div class="co-visit-hours">
            <span class="co-visit-label">Jam operasional</span>
            <strong id="coVisitHoursText">{{ $todayInfo['open']?->format('H:i') ?? '—' }} – {{ $todayInfo['closes_at'] ?? '—' }}</strong>
            <span class="co-visit-note" id="coVisitRemaining">{{ $remaining ?? 'Jadwal belum diatur.' }}</span>
          </div>
        </div>

        <div class="co-alert co-alert-warn" style="margin-top:14px;" id="coVisitAlert">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
          <div id="coVisitAlertText">
            <strong>Tiket visit hanya berlaku hari ini.</strong>
            Kalau tidak datang hari ini, tiket <strong>hangus</strong> dan tidak bisa
            di-reschedule maupun diuangkan kembali.
          </div>
        </div>

        <p style="margin:10px 0 0;font-size:.76rem;line-height:1.5;color:var(--mut);" id="coVisitHint">
          Tanggal kunjungan mengikuti tanggal pembelian dan jadwal ganjil/genap.
        </p>
      </div>

      {{-- 3. PEMBAYARAN --}}
      <div class="co-card">
        <p class="co-step-label"><span class="co-step-num">3</span> Metode pembayaran</p>

        @php
          $accIcons = [
            'va' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 9.5h19"/><path d="M6 14.5h4"/><path d="M6 17h7"/></svg>',
            'ewallet' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8.5A2.5 2.5 0 0 1 5.5 6H18a3 3 0 0 1 3 3v8a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3z"/><path d="M3 9h13"/><circle cx="17" cy="14" r="1.4"/></svg>',
            'qris' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><path d="M14 14h3v3h-3z"/><path d="M20 14v3"/><path d="M14 20h3"/><path d="M20 20h1"/></svg>',
            'bank' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10h18"/><path d="M5 10V6.5L12 3l7 3.5V10"/><path d="M5 10v9"/><path d="M19 10v9"/><path d="M3 19h18"/><path d="M9 14h6"/></svg>',
            'qris_static' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8V5.5A2.5 2.5 0 0 1 5.5 3H8"/><path d="M16 3h2.5A2.5 2.5 0 0 1 21 5.5V8"/><path d="M21 16v2.5a2.5 2.5 0 0 1-2.5 2.5H16"/><path d="M8 21H5.5A2.5 2.5 0 0 1 3 18.5V16"/><rect x="8" y="8" width="8" height="8" rx="1.5"/></svg>',
          ];

          // kelompokkan metode dari DB
          $bankList = $paymentMethods->filter(fn ($m) => $m->is_bank)->values();
          $qrisList = $paymentMethods->filter(fn ($m) => $m->is_qris)->values();
          $tripayList = $paymentMethods->filter(fn ($m) => $m->is_tripay)->values();

          // bank yang benar-benar bisa dipakai
          $bankUsable = $bankList->filter(fn ($m) => $m->is_available && $m->bank_detail !== null);
          $qrisUsable = $qrisList->filter(fn ($m) => $m->is_available);
          $cashUsable = ($cashMethods ?? collect())->filter(fn ($m) => $m->is_available);
        @endphp

        {{-- radio tersembunyi, diatur otomatis oleh JS --}}
        <div class="co-acc-hidden" aria-hidden="true">
          <input type="radio" name="payment_type" value="tripay" id="ptTripay"
                 @checked(old('payment_type') === 'tripay')>
          <input type="radio" name="payment_type" value="manual" id="ptManual"
                 @checked(old('payment_type', 'manual') === 'manual')>
          <input type="radio" name="payment_type" value="qris_static" id="ptQrisStatic"
                 @checked(old('payment_type') === 'qris_static')>
          <input type="radio" name="payment_type" value="cash" id="ptCash"
                 @checked(old('payment_type') === 'cash')>
          <input type="hidden" name="payment_method_code" id="paymentMethodCode" value="{{ old('payment_method_code') }}">
        </div>

        <div class="co-acc" id="coAcc">

          {{-- ============ KPK (Kredit Pembelanjaan Karyawan) ============ --}}
          {{-- Selalu dirender tapi tersembunyi. Baru muncul setelah member
               memasukkan NIK karyawan yang valid. Tidak ada petunjuk di UI
               bahwa mekanisme ini ada; penyalahgunaan dicegah oleh validasi
               server (cek NIK ke HR, kuota 2 akun, persetujuan admin). --}}
          <div class="co-acc-item" id="coAccKpk" data-acc="kpk" data-type="kpk" data-method-code="kpk" hidden>
              <button type="button" class="co-acc-head" aria-expanded="false">
                <span class="co-acc-logo co-acc-logo--kpk">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 10h19"/><path d="M6 15h5"/><circle cx="17.5" cy="15" r="1.6"/></svg>
                </span>
                <span class="co-acc-main">
                  <span class="co-acc-name">KPK &mdash; Kredit Pembelanjaan Karyawan</span>
                  <span class="co-acc-meta" id="coKpkMeta">Ditanggung Yayasan &middot; dipotong dari gaji</span>
                </span>
                <span class="co-acc-tag co-acc-tag--kpk">
                  <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                  Karyawan
                </span>
                <span class="co-acc-chevron" aria-hidden="true"></span>
              </button>

              <div class="co-acc-body">
                <div class="co-acc-inner">
                  <p class="co-acc-note" style="margin:0;">
                    Pembayaran ditanggung <strong>Yayasan Rabbani</strong> dan dipotong dari gaji karyawan
                    pada bulan berikutnya. Setelah klik <strong>Buat pesanan</strong>, kamu mendapat halaman
                    pesanan berisi <strong>QR code</strong> dan data pendaftaran untuk diverifikasi petugas.
                    Membership aktif setelah verifikasi.
                  </p>
                  <p class="co-acc-note" style="margin:8px 0 0;font-size:.74rem;">
                    KPK hanya untuk paket <strong>1 Bulan</strong> dan tidak bisa digabung dengan voucher.
                    Bulan berikutnya perlu checkout ulang, atau dibantu admin AQWA.
                  </p>
                </div>
              </div>
            </div>

          {{-- ============ BAYAR DI TEMPAT ============ --}}
          @if ($cashUsable->count())
            <div class="co-acc-item"
                 data-acc="cash"
                 data-type="cash"
                 data-method-code="{{ $cashUsable->first()->code }}">
              <button type="button" class="co-acc-head" aria-expanded="false">
                <span class="co-acc-logo co-acc-logo--cash">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="6" width="19" height="12" rx="2.5"/><circle cx="12" cy="12" r="2.6"/><path d="M6 12h.01"/><path d="M18 12h.01"/></svg>
                </span>
                <span class="co-acc-main">
                  <span class="co-acc-name">Bayar di Tempat (Cash)</span>
                  <span class="co-acc-meta">Bayar tunai di resepsionis &middot; verifikasi di tempat</span>
                </span>
                <span class="co-acc-tag co-acc-tag--cash">
                  <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                  Di tempat
                </span>
                <span class="co-acc-chevron" aria-hidden="true"></span>
              </button>

              <div class="co-acc-body">
                <div class="co-acc-inner">
                  <p class="co-acc-note" style="margin:0;">
                    Setelah klik <strong>Buat pesanan</strong>, kamu mendapat halaman pesanan berisi
                    <strong>QR code</strong> dan data pendaftaran. Tunjukkan halaman itu ke resepsionis
                    untuk verifikasi dan pembayaran tunai. Membership aktif setelah pembayaran diverifikasi.
                  </p>
                </div>
              </div>
            </div>
          @endif

          {{-- ============ TRANSFER BANK (pilih bank di dalam) ============ --}}
          @if ($bankList->count())
            <div class="co-acc-item {{ $bankUsable->count() ? '' : 'is-disabled' }}"
                 data-acc="bank"
                 data-type="bank_transfer"
                 data-method-code="{{ $bankUsable->first()->code ?? '' }}">
              <button type="button" class="co-acc-head" aria-expanded="false"
                      @disabled(! $bankUsable->count())>
                <span class="co-acc-logo co-acc-logo--bank">{!! $accIcons['bank'] !!}</span>
                <span class="co-acc-main">
                  <span class="co-acc-name">Transfer Bank</span>
                  <span class="co-acc-meta">
                    @if ($bankUsable->count())
                      {{ $bankUsable->pluck('name')->implode(', ') }} &middot; kode unik
                    @else
                      Tidak tersedia saat ini
                    @endif
                  </span>
                </span>
                <span class="co-acc-tag co-acc-tag--manual">
                  <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                  Manual
                </span>
                <span class="co-acc-chevron" aria-hidden="true"></span>
              </button>

              <div class="co-acc-body">
                <div class="co-acc-inner">
                  <p class="co-channel-title">Pilih bank</p>
                  <div class="co-method-list">
                    @foreach ($bankList as $bank)
                      @php $bankOk = $bank->is_available && $bank->bank_detail !== null; @endphp
                      <label class="co-method {{ $bankOk ? '' : 'is-disabled' }}">
                        <input type="radio" name="method" value="{{ $bank->code }}"
                               data-category="bank"
                               data-method-code="{{ $bank->code }}"
                               @checked(old('method') === $bank->code)
                               @disabled(! $bankOk)>
                        <span class="co-method-body">
                          <span class="co-method-logo">
                            @if ($bank->logo_exists)
                              <img src="{{ $bank->logo_url }}" alt="{{ $bank->name }}">
                            @else
                              {{ strtoupper(substr($bank->name, 0, 6)) }}
                            @endif
                          </span>
                          <span class="co-method-text">
                            <span class="co-method-name">{{ $bank->name }}</span>
                            <span class="co-method-fee">
                              @if ($bankOk)
                                Transfer manual
                              @else
                                Belum tersedia
                              @endif
                            </span>
                          </span>
                        </span>
                      </label>
                    @endforeach
                  </div>

                  <p class="co-acc-note" style="margin-top:12px;margin-bottom:0;">
                    Nomor rekening dan total transfer muncul di halaman pesanan setelah kamu klik
                    <strong>Buat pesanan</strong>.
                  </p>
                </div>
              </div>
            </div>
          @endif

          {{-- ============ QRIS (manual) ============ --}}
          @if ($qrisList->count())
            <div class="co-acc-item {{ $qrisUsable->count() ? '' : 'is-disabled' }}"
                 data-acc="qris"
                 data-type="qris"
                 data-method-code="{{ $qrisUsable->first()->code ?? '' }}">
              <button type="button" class="co-acc-head" aria-expanded="false"
                      @disabled(! $qrisUsable->count())>
                <span class="co-acc-logo co-acc-logo--qris_static">{!! $accIcons['qris_static'] !!}</span>
                <span class="co-acc-main">
                  <span class="co-acc-name">QRIS</span>
                  <span class="co-acc-meta">
                    @if ($qrisUsable->count())
                      Scan QR &middot; konfirmasi manual
                    @else
                      Tidak tersedia saat ini
                    @endif
                  </span>
                </span>
                <span class="co-acc-tag co-acc-tag--manual">
                  <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                  Manual
                </span>
                <span class="co-acc-chevron" aria-hidden="true"></span>
              </button>

              <div class="co-acc-body">
                <div class="co-acc-inner">
                  <p class="co-acc-note" style="margin-bottom:0;">
                    QR pembayaran muncul di halaman pesanan setelah kamu klik
                    <strong>Buat pesanan</strong>, lengkap dengan total yang harus dibayar.
                  </p>
                </div>
              </div>
            </div>
          @endif

          {{-- ============ TRIPAY (instan) ============ --}}
          @foreach ($tripayList as $method)
            @php
              $groupKey = $method->group_key;
              $channels = $groupedChannels[$groupKey] ?? [];
              $hasChannels = count($channels) > 0;
              $usable = $method->is_available && $tripayReady && $hasChannels;
              $iconKey = $groupKey ?: 'va';
            @endphp

            <div class="co-acc-item {{ $usable ? '' : 'is-disabled' }}"
                 data-acc="tripay:{{ $method->code }}"
                 data-type="tripay"
                 data-method-code="{{ $method->code }}"
                 data-group="{{ $groupKey }}">
              <button type="button" class="co-acc-head" aria-expanded="false"
                      @disabled(! $usable)>
                <span class="co-acc-logo co-acc-logo--{{ $iconKey }}">{!! $accIcons[$iconKey] ?? $accIcons['va'] !!}</span>
                <span class="co-acc-main">
                  <span class="co-acc-name">{{ $method->name }}</span>
                  <span class="co-acc-meta">
                    @if (! $usable)
                      Tidak tersedia saat ini
                    @else
                      {{ $method->description }}
                    @endif
                  </span>
                </span>
                <span class="co-acc-tag co-acc-tag--instant">
                  <svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13 2L4.5 13.5H11l-1 8.5 8.5-11.5H12z"/></svg>
                  Instan
                </span>
                <span class="co-acc-chevron" aria-hidden="true"></span>
              </button>

              <div class="co-acc-body">
                <div class="co-acc-inner">
                  @if ($hasChannels)
                    <div class="co-method-list">
                      @foreach ($channels as $channel)
                        <label class="co-method">
                          <input type="radio" name="method" value="{{ $channel['code'] }}"
                                 data-category="{{ $groupKey }}"
                                 data-method-code="{{ $method->code }}"
                                 @checked(old('method') === $channel['code'])>
                          <span class="co-method-body">
                            <span class="co-method-logo">
                              @if (! empty($channel['icon_url']))
                                <img src="{{ $channel['icon_url'] }}" alt="{{ $channel['name'] }}">
                              @else
                                {{ strtoupper(substr($channel['name'] ?? $channel['code'], 0, 6)) }}
                              @endif
                            </span>
                            <span class="co-method-text">
                              <span class="co-method-name">{{ $channel['name'] ?? $channel['code'] }}</span>
                              <span class="co-method-fee" data-fee-for="{{ $channel['code'] }}">—</span>
                            </span>
                          </span>
                        </label>
                      @endforeach
                    </div>
                  @else
                    <p class="co-acc-empty">
                      Channel {{ $method->name }} belum tersedia. Pilih metode lain.
                    </p>
                  @endif
                </div>
              </div>
            </div>
          @endforeach

          @if (! $bankList->count() && ! $qrisList->count() && ! $tripayList->count() && ! $cashUsable->count())
            <p class="co-acc-empty" style="padding:14px 16px;">
              Belum ada metode pembayaran yang tersedia. Hubungi admin via WhatsApp.
            </p>
          @endif
        </div>
      </div>
    </div>

    {{-- SUMMARY --}}
    <aside class="co-card co-summary">
      <p class="co-summary-title">Ringkasan</p>

      <dl style="margin:0;">
        <div class="co-sum-row"><dt>Paket</dt><dd id="sumPlan">—</dd></div>
        <div class="co-sum-row">
          <dt>Harga</dt>
          <dd class="co-sum-price">
            <span class="co-sum-strike" id="sumNormal" style="display:none;">—</span>
            <span id="sumPrice">—</span>
          </dd>
        </div>
        <div class="co-sum-row co-sum-row--discount" id="sumDiscountRow" style="display:none;">
          <dt>Potongan voucher</dt><dd id="sumDiscount">—</dd>
        </div>
        <div class="co-sum-row" id="sumPtRow" style="display:none;">
          <dt>Personal Trainer</dt><dd id="sumPt">—</dd>
        </div>
        <div class="co-sum-row" id="sumFeeRow" style="display:none;">
          <dt>Biaya admin</dt><dd id="sumFee">—</dd>
        </div>
        <div class="co-sum-row" id="sumCodeRow" style="display:none;"><dt>Kode unik</dt><dd id="sumCode">—</dd></div>
      </dl>

      <div class="co-voucher">
        <label class="co-voucher-label" for="voucherInput">Punya kode voucher atau referral?</label>
        <div class="co-voucher-row">
          <input type="text" id="voucherInput" name="voucher_code" placeholder="MASUKKAN DI SINI"
                 value="{{ old('voucher_code', $prefillVoucher ?? '') }}"
                 autocomplete="off" spellcheck="false" maxlength="60">
          <button type="button" id="voucherApply">Pakai</button>
        </div>
        <p class="co-voucher-msg" id="voucherMsg" hidden></p>
        <div class="co-voucher-applied" id="voucherApplied" hidden style="display:none;">
          <span><strong id="voucherAppliedCode"></strong> dipakai</span>
          <button type="button" id="voucherRemove">Hapus</button>
        </div>
        <p style="margin-top:8px;font-size:.72rem;line-height:1.5;color:var(--muted)">
          Diundang teman? Masukkan nomor HP atau kode member temanmu.
          Voucher untuknya dikirim setelah pembayaranmu lunas.
        </p>
          {{-- DEKLARASI HUBUNGAN (KPK) --}}
          {{-- Kotak ini hanya muncul kalau member memasukkan NIK karyawan yang
               valid. Sistem tidak menebak karyawan/keluarga dari urutan
               pendaftaran: member menyatakan hubungannya, admin memverifikasi. --}}
          <div id="kpkRelationBox" hidden style="margin-top:12px;padding:12px;border:1px solid var(--line);border-radius:12px;background:#faf9ff">
            <p style="margin:0 0 10px;font-size:.72rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#5b3fa8">
              Hubungan dengan pemilik NIK
            </p>

            <div class="field" style="margin-bottom:0">
              <label for="employeeRelation" style="font-size:.72rem">Siapa kamu bagi pemilik NIK?</label>
              <select id="employeeRelation" name="employee_relation"
                      style="width:100%;padding:10px 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:.85rem">
                <option value="">— Pilih hubungan —</option>
                @foreach (\App\Models\EmployeeLink::relationLabels() as $value => $label)
                  <option value="{{ $value }}" @selected(old('employee_relation') === $value)>{{ $label }}</option>
                @endforeach
              </select>
            </div>

            <p id="kpkRelationNote" style="margin:10px 0 0;font-size:.72rem;line-height:1.55;color:var(--muted)">
              Admin memverifikasi memakai nama akun kamu.
              KPK baru bisa diverifikasi setelah disetujui admin.
            </p>
          </div>
      </div>

      <div class="co-sum-total">
        <span>Total bayar</span>
        <strong id="sumTotal">—</strong>
      </div>

      <p class="co-sum-note" id="sumNote">
        Kode unik 1&ndash;3 digit ditambahkan ke total agar pembayaranmu mudah diverifikasi.
      </p>

      <button class="btn btn-solid btn-block" type="submit" data-label="Buat Pesanan">Buat Pesanan</button>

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
  var ptPlans = @json($ptPlansJson ?? []);
  var feeBorneByMerchant = @json($feeBorneByMerchant);
  var fees = @json(config('aqwa.tripay.fees'));
  var authGender = @json(auth()->user()?->gender);

  // Jam operasional per hari (0 = Senin ... 6 = Minggu), dikirim dari server.
  var operatingHours = @json($operatingHoursJson ?? []);

  // Penutupan gym (libur / maintenance) dari admin.
  var gymClosures = @json($gymClosuresJson ?? []);

  // Waktu server (Asia/Jakarta). Jangan pakai jam browser: bisa beda zona waktu
  // dan membuat tanggal kunjungan meleset ke lusa.
  var serverNow = @json($serverNowJson ?? null);

  function serverDate() {
    if (serverNow && serverNow.date) {
      var p = serverNow.date.split('-');
      return new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));
    }
    var d = new Date();
    d.setHours(0, 0, 0, 0);
    return d;
  }

  function serverMinutes() {
    if (serverNow && typeof serverNow.minutes === 'number') return serverNow.minutes;
    var n = new Date();
    return n.getHours() * 60 + n.getMinutes();
  }

  function toMinutes(hhmm) {
    if (!hhmm) return null;
    var p = String(hhmm).split(':');
    return parseInt(p[0], 10) * 60 + parseInt(p[1], 10);
  }

  /**
   * Penutupan gym yang berlaku pada tanggal tertentu.
   * Mengembalikan objek closure kalau tanggal itu tutup penuh, atau kalau
   * sekarang berada di dalam jam tutup sebagian.
   */
  function closureForDate(date, isToday) {
    if (!Array.isArray(gymClosures) || !gymClosures.length) return null;

    var pad = function (n) { return (n < 10 ? '0' : '') + n; };
    var key = date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate());
    var nowMins = serverMinutes();

    for (var i = 0; i < gymClosures.length; i++) {
      var c = gymClosures[i];
      if (!c.start || !c.end) continue;
      if (key < c.start || key > c.end) continue;

      if (c.all_day) return c;

      var cs = toMinutes(c.start_time);
      var ce = toMinutes(c.end_time);
      if (cs === null || ce === null) return c;

      // Untuk hari ini, hanya blokir kalau sekarang di dalam jam tutup.
      if (isToday && nowMins >= cs && nowMins < ce) return c;
    }

    return null;
  }

  /**
   * Hitung sisa waktu sebelum tutup untuk jam operasional hari ini.
   */
  function remainingLabelFor(hours) {
    if (!hours || !hours.open || !hours.close) return 'Jadwal belum diatur.';

    var nowMins = serverMinutes();
    var closeMins = toMinutes(hours.close);
    var openMins = toMinutes(hours.open);

    if (closeMins === null) return 'Jadwal belum diatur.';
    if (nowMins >= closeMins) return 'Jam operasional hari ini sudah tutup.';
    if (openMins !== null && nowMins < openMins) return 'Gym buka pukul ' + hours.open + '.';

    var mins = Math.max(0, closeMins - nowMins);
    var h = Math.floor(mins / 60);
    var m = mins % 60;
    var parts2 = [];

    if (h > 0) parts2.push(h + ' jam');
    if (m > 0 || h === 0) parts2.push(m + ' menit');

    return parts2.join(' ') + ' lagi sebelum tutup (' + hours.close + ').';
  }

  var sumPlan = document.getElementById('sumPlan');
  var sumNormal = document.getElementById('sumNormal');
  var sumPrice = document.getElementById('sumPrice');
  var sumDiscountRow = document.getElementById('sumDiscountRow');
  var sumDiscount = document.getElementById('sumDiscount');
  var sumPtRow = document.getElementById('sumPtRow');
  var sumPt = document.getElementById('sumPt');
  var sumFeeRow = document.getElementById('sumFeeRow');
  var sumFee = document.getElementById('sumFee');
  var sumCodeRow = document.getElementById('sumCodeRow');
  var sumCode = document.getElementById('sumCode');
  var sumTotal = document.getElementById('sumTotal');
  var sumNote = document.getElementById('sumNote');
  var createAccount = document.getElementById('createAccount');
  var accountBlock = document.getElementById('accountBlock');

  var voucherInput = document.getElementById('voucherInput');
  var voucherApply = document.getElementById('voucherApply');
  var voucherMsg = document.getElementById('voucherMsg');
  var voucherApplied = document.getElementById('voucherApplied');
  var voucherAppliedCode = document.getElementById('voucherAppliedCode');
  var voucherRemove = document.getElementById('voucherRemove');

  var appliedVoucher = null;
  /*
   * ---------- KPK (Kredit Pembelanjaan Karyawan) ----------
   *
   * Aturan: KPK hanya boleh dipakai kalau
   *   1. NIK karyawan aktif sudah diterapkan, DAN
   *   2. paket yang dipilih adalah 1 Bulan.
   *
   * Kalau dua syarat itu terpenuhi, KPK menjadi SATU-SATUNYA metode
   * pembayaran yang bisa dipilih. Selain itu KPK disembunyikan.
   */
  var KPK_ENABLED = true;

  var appliedKpk = null; // { code, employee_name, employee_email, needs_relation, ... }
  var kpkItem = KPK_ENABLED ? document.getElementById('coAccKpk') : null;
  var kpkMeta = KPK_ENABLED ? document.getElementById('coKpkMeta') : null;
  var kpkSyncing = false;
  var kpkRelationBox = KPK_ENABLED ? document.getElementById('kpkRelationBox') : null;
  var kpkRelationNote = KPK_ENABLED ? document.getElementById('kpkRelationNote') : null;
  var employeeRelation = KPK_ENABLED ? document.getElementById('employeeRelation') : null;

  function kpkAllowed() {
    if (!appliedKpk) return false;
    var plan = currentPlan();
    if (!plan || plan.is_visit || Number(plan.months) !== 1) return false;

    // KPK tidak bisa digabung dengan paket Personal Trainer.
    if (currentPtPlan()) return false;

    return true;
  }

  /**
   * Kunci kartu PT saat KPK aktif, dan jelaskan kenapa.
   *
   * KPK hanya menanggung membership 1 bulan. Paket PT harus dibeli
   * di pesanan terpisah supaya tidak tercampur dengan tagihan KPK.
   */
  function syncPtKpkLock() {
    var card = document.getElementById('coPtCard');
    var notice = document.getElementById('coPtKpkNotice');
    var ask = document.getElementById('coPtAsk');
    var picker = document.getElementById('coPtPicker');

    if (!card) return;

    // KPK "aktif" = NIK valid + paket 1 bulan (tanpa melihat pilihan PT).
    var plan = currentPlan();
    var kpkActive = !!appliedKpk && plan && !plan.is_visit && Number(plan.months) === 1;

    card.classList.toggle('is-kpk-locked', kpkActive);

    if (notice) notice.hidden = !kpkActive;

    if (kpkActive) {
      // Bersihkan pilihan PT supaya tidak ikut terkirim.
      Array.prototype.forEach.call(form.querySelectorAll('input[name="pt_plan"]'), function (el) {
        el.checked = false;
      });

      if (ask) ask.hidden = true;
      if (picker) picker.hidden = true;
    } else if (picker && picker.hidden) {
      // KPK tidak aktif dan user belum memilih PT: tampilkan pertanyaan lagi.
      if (ask) ask.hidden = false;
    }
  }

  /**
   * Tampilkan kotak deklarasi hubungan hanya kalau KPK aktif DAN akun ini
   * belum pernah terhubung ke NIK tersebut (relasi baru).
   */
  function syncKpkRelation() {
    if (!kpkRelationBox) return;

    var show = kpkAllowed() && appliedKpk && appliedKpk.needs_relation;

    kpkRelationBox.hidden = !show;

    if (show) {
      if (employeeRelation) employeeRelation.required = true;
    } else {
      if (employeeRelation) employeeRelation.required = false;
    }

    // Akun yang sudah terhubung: tampilkan statusnya, jangan minta deklarasi.
    if (kpkRelationNote && appliedKpk && !appliedKpk.needs_relation) {
      kpkRelationNote.textContent = 'Hubungan tercatat: '
        + (appliedKpk.existing_relation_label || '—')
        + ' (' + (appliedKpk.link_status_label || '—') + ').';
    }
  }

  /**
   * Tampilkan/sembunyikan KPK dan kunci metode pembayaran lain.
   *
   * Tidak memanggil update() supaya tidak terjadi rekursi
   * (update -> syncKpk -> update -> ...).
   */
  function syncKpk() {
    if (!kpkItem || kpkSyncing) return;

    kpkSyncing = true;

    try {
      var allowed = kpkAllowed();
      kpkItem.hidden = !allowed;

      if (kpkMeta && appliedKpk) {
        kpkMeta.textContent = 'NIK ' + appliedKpk.code
          + (appliedKpk.employee_name ? ' — ' + appliedKpk.employee_name : '')
          + ' · dipotong dari gaji';
      }

      // Metode lain tidak boleh dipakai selama KPK aktif.
      accItems.forEach(function (item) {
        if (item.dataset.type === 'kpk') return;
        item.classList.toggle('is-locked', allowed);
        var head = item.querySelector('.co-acc-head');
        if (head) head.disabled = allowed;
      });

      if (allowed) {
        // Paksa KPK terpilih (silent: jangan panggil update()).
        accOpen = 'kpk';
        accItems.forEach(function (item) {
          var on = item.dataset.acc === 'kpk';
          item.classList.toggle('is-open', on);
          var head = item.querySelector('.co-acc-head');
          if (head) head.setAttribute('aria-expanded', String(on));
        });
        if (methodCodeInput) methodCodeInput.value = 'kpk';
        setPaymentType('cash');
      } else if (accOpen === 'kpk') {
        // KPK tidak lagi boleh (mis. paket diganti) -> tutup tanpa update().
        accOpen = null;
        accItems.forEach(function (item) {
          item.classList.remove('is-open');
          var head = item.querySelector('.co-acc-head');
          if (head) head.setAttribute('aria-expanded', 'false');
        });
        if (methodCodeInput) methodCodeInput.value = '';
      }
    } finally {
      kpkSyncing = false;
    }

    syncKpkRelation();
    syncPtKpkLock();
  }
  var csrf = document.querySelector('meta[name="csrf-token"]')?.content
    || form.querySelector('input[name="_token"]')?.value;

  function rupiah(n) { return 'Rp' + Math.round(n).toLocaleString('id-ID'); }

  function currentPlan() {
    var checked = form.querySelector('input[name="plan"]:checked');
    return plans.find(function (p) { return p.code === (checked && checked.value); }) || plans[0];
  }

  /**
   * Paket Personal Trainer yang sedang dipilih (null kalau tidak ada).
   */
  function currentPtPlan() {
    var checked = form.querySelector('input[name="pt_plan"]:checked');
    if (!checked) return null;
    return ptPlans.find(function (p) { return p.code === checked.value; }) || null;
  }

  function currentType() {
    var checked = form.querySelector('input[name="payment_type"]:checked');
    return checked ? checked.value : 'manual';
  }

  function currentChannel() {
    var checked = form.querySelector('input[name="method"]:checked');
    return checked ? { code: checked.value, category: checked.dataset.category } : null;
  }

  /* ---------- accordion metode pembayaran ---------- */
  var accItems = Array.prototype.slice.call(document.querySelectorAll('#coAcc .co-acc-item'));
  var accOpen = null; // data-acc yang sedang terbuka
  var methodCodeInput = document.getElementById('paymentMethodCode');

  function accItemOf(key) {
    return accItems.find(function (el) { return el.dataset.acc === key; });
  }

  /**
   * Tentukan payment_type dari tipe metode:
   *  - tripay        -> 'tripay'
   *  - bank_transfer -> 'manual'
   *  - qris          -> 'qris_static'
   */
  function paymentTypeFor(item) {
    if (!item) return 'manual';
    if (item.dataset.type === 'tripay') return 'tripay';
    if (item.dataset.type === 'qris') return 'qris_static';
    if (item.dataset.type === 'cash') return 'cash';
    if (item.dataset.type === 'kpk') return 'cash';
    return 'manual';
  }

  function setPaymentType(type) {
    var map = { manual: 'ptManual', qris_static: 'ptQrisStatic', tripay: 'ptTripay', cash: 'ptCash' };
    var radio = document.getElementById(map[type] || 'ptManual');
    if (radio) radio.checked = true;
  }

  /**
   * Ambil kode metode yang harus dikirim ke server.
   * - bank: dari radio bank yang dipilih (fallback ke data-method-code accordion)
   * - qris: dari data-method-code accordion
   * - tripay: dari data-method-code accordion
   */
  function resolveMethodCode(item) {
    if (!item) return '';

    if (item.dataset.type === 'kpk') {
      return 'kpk';
    }

    // Cash selalu memakai kode 'cash', bukan kode bank yang mungkin
    // terlanjur terpilih di accordion lain.
    if (item.dataset.type === 'cash') {
      return item.dataset.methodCode || 'cash';
    }

    if (item.dataset.type === 'bank_transfer') {
      var picked = item.querySelector('input[name="method"]:checked');
      return picked ? picked.value : (item.dataset.methodCode || '');
    }

    return item.dataset.methodCode || '';
  }

  function openAcc(key, silent) {
    accOpen = key;

    accItems.forEach(function (item) {
      var on = item.dataset.acc === key;
      item.classList.toggle('is-open', on);
      var head = item.querySelector('.co-acc-head');
      if (head) head.setAttribute('aria-expanded', String(on));
    });

    var item = accItemOf(key);

    if (item) {
      setPaymentType(paymentTypeFor(item));

      // channel dari kategori lain tidak boleh tetap terpilih
      var ch = currentChannel();
      var group = item.dataset.group;
      if (ch && group && ch.category !== group) {
        var checked = form.querySelector('input[name="method"]:checked');
        if (checked) checked.checked = false;
      }

      // tripay: kalau belum ada channel terpilih, pilih yang pertama
      if (item.dataset.type === 'tripay' && group && !currentChannel()) {
        var first = form.querySelector('input[name="method"][data-category="' + group + '"]');
        if (first) first.checked = true;
      }

      // bank: kalau belum ada bank terpilih, pilih yang pertama yang aktif
      if (item.dataset.type === 'bank_transfer') {
        var pickedBank = item.querySelector('input[name="method"]:checked');
        if (!pickedBank) {
          var firstBank = item.querySelector('input[name="method"]:not(:disabled)');
          if (firstBank) firstBank.checked = true;
        }
      }

      if (methodCodeInput) methodCodeInput.value = resolveMethodCode(item);
    }

    if (!silent) update();
  }

  function closeAcc() {
    accOpen = null;
    accItems.forEach(function (item) {
      item.classList.remove('is-open');
      var head = item.querySelector('.co-acc-head');
      if (head) head.setAttribute('aria-expanded', 'false');
    });
    if (methodCodeInput) methodCodeInput.value = '';
    update();
  }

  accItems.forEach(function (item) {
    var head = item.querySelector('.co-acc-head');
    if (!head) return;
    head.addEventListener('click', function () {
      if (item.classList.contains('is-disabled')) return;
      var key = item.dataset.acc;
      if (accOpen === key) closeAcc();
      else openAcc(key);
    });
  });

  /* pilih channel/bank di dalam accordion -> pastikan accordion tetap terbuka */
  form.addEventListener('change', function (e) {
    if (e.target.name !== 'method') return;

    var cat = e.target.dataset.category;
    var target = null;

    if (cat === 'bank') {
      target = accItems.find(function (el) { return el.dataset.type === 'bank_transfer'; });
    } else if (cat) {
      target = accItems.find(function (el) {
        return el.dataset.type === 'tripay' && el.dataset.group === cat;
      });
    }

    if (target) {
      if (target.dataset.acc !== accOpen) openAcc(target.dataset.acc, true);
      if (methodCodeInput) methodCodeInput.value = resolveMethodCode(target);
    }
  });

  /* buka accordion sesuai nilai awal (old input) */
  (function initAcc() {
    var type = currentType();
    var ch = currentChannel();
    var initial = null;

    if (type === 'tripay') {
      if (ch && ch.category) {
        var t = accItems.find(function (el) {
          return el.dataset.type === 'tripay' && el.dataset.group === ch.category;
        });
        initial = t ? t.dataset.acc : null;
      }
    } else if (type === 'qris_static') {
      var q = accItems.find(function (el) { return el.dataset.type === 'qris'; });
      initial = q ? q.dataset.acc : null;
    } else if (type === 'cash') {
      var c = accItems.find(function (el) { return el.dataset.type === 'cash'; });
      initial = c ? c.dataset.acc : null;
    } else {
      var b = accItems.find(function (el) { return el.dataset.type === 'bank_transfer'; });
      initial = b ? b.dataset.acc : null;
    }

    if (initial && accItemOf(initial) && !accItemOf(initial).classList.contains('is-disabled')) {
      openAcc(initial, true);
    }

    // Pastikan accordion KPK tersembunyi dan metode lain tidak terkunci.
    syncKpk();
  })();

  function adminFee(amount) {
    if (!feeBorneByMerchant) return 0;
    var ch = currentChannel();
    if (!ch) return 0;

    if (ch.category === 'va') {
      return ch.code.toUpperCase().indexOf('BCA') !== -1 ? fees.va_bca : fees.va_flat;
    }
    if (ch.category === 'ewallet') {
      return Math.round(amount * fees.ewallet_percent / 100);
    }
    if (ch.category === 'qris') {
      return Math.round(amount * fees.qris_percent / 100) + fees.qris_flat;
    }
    return 0;
  }

  function update() {
    var plan = currentPlan();
    var type = currentType();
    var discount = appliedVoucher ? appliedVoucher.discount : 0;
    var ptPlan = currentPtPlan();
    var ptAmount = ptPlan ? ptPlan.price : 0;
    var afterDiscount = Math.max(0, plan.price - discount) + ptAmount;

    sumPlan.textContent = ptPlan ? plan.name + ' + ' + ptPlan.name : plan.name;
    sumPrice.textContent = rupiah(plan.price);

    // tanggal kunjungan hanya untuk paket visit (ditentukan sistem, tidak bisa dipilih)
    var visitCard = document.getElementById('coVisitCard');
    var visitDateText = document.getElementById('coVisitDateText');
    var visitParityNote = document.getElementById('coVisitParityNote');
    var visitHint = document.getElementById('coVisitHint');
    var visitAlertText = document.getElementById('coVisitAlertText');

    if (visitCard) {
      var isVisit = !!(plan && plan.is_visit);
      visitCard.hidden = !isVisit;

      // Reset penanda "tutup" saat bukan paket visit, kalau tidak nilainya
      // tertinggal dari pilihan sebelumnya dan tombol submit tetap terkunci.
      if (!isVisit) {
        visitCard.dataset.closed = '0';
      }

      if (isVisit) {
        var gender = document.querySelector('input[name="gender"]:checked');
        var g = gender ? gender.value : authGender;
        var parity = g === 'ikhwan' ? 'odd' : (g === 'akhwat' ? 'even' : null);

        // Tanggal visit = hari ini, atau besok kalau jadwal gender tidak cocok.
        // Maksimal bergeser satu hari — tidak pernah lusa.
        var d = serverDate();

        if (parity) {
          var todayDay = d.getDate();
          var todayOk = (parity === 'odd' && todayDay % 2 === 1)
            || (parity === 'even' && todayDay % 2 === 0);

          if (!todayOk) {
            d.setDate(todayDay + 1);
          }
        }

        var isToday = d.getTime() === serverDate().getTime();
        var dayLabel = isToday ? 'hari ini' : 'besok';

        if (visitDateText) {
          visitDateText.textContent = d.toLocaleDateString('id-ID', {
            weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'
          });
        }

        // Jam operasional mengikuti tanggal visit, bukan hari ini.
        var hoursText = document.getElementById('coVisitHoursText');
        var remainingText = document.getElementById('coVisitRemaining');
        var dayIdx = (d.getDay() + 6) % 7; // JS: 0=Minggu -> konvensi 0=Senin
        var hours = operatingHours[dayIdx] || null;

        if (hoursText) {
          hoursText.textContent = hours ? (hours.open + ' – ' + hours.close) : '—';
        }

        if (remainingText) {
          if (!hours) {
            remainingText.textContent = 'Jadwal belum diatur.';
          } else if (!isToday) {
            remainingText.textContent = 'Gym buka ' + hours.open + ' – ' + hours.close + '.';
          } else {
            remainingText.textContent = remainingLabelFor(hours);
          }
        }

        if (visitParityNote) {
          if (!parity) {
            visitParityNote.textContent = 'Kategori belum dipilih.';
          } else if (isToday) {
            visitParityNote.textContent = 'Hari ini sesuai jadwal kamu.';
          } else {
            visitParityNote.textContent = parity === 'odd'
              ? 'Hari ini tanggal genap — jadwal laki-laki tanggal ganjil, jadi tiket berlaku besok.'
              : 'Hari ini tanggal ganjil — jadwal perempuan tanggal genap, jadi tiket berlaku besok.';
          }
        }

        if (visitAlertText) {
          visitAlertText.innerHTML = '<strong>Tiket visit hanya berlaku ' + dayLabel + '.</strong> ' +
            'Kalau tidak datang ' + dayLabel + ', tiket <strong>hangus</strong> dan tidak bisa ' +
            'di-reschedule maupun diuangkan kembali.';
        }

        if (visitHint) {
          visitHint.textContent = isToday
            ? 'Tiket berlaku hari ini saja. Datang sebelum gym tutup, kalau tidak tiket hangus.'
            : 'Tiket berlaku pada tanggal di atas saja. Kalau tidak datang, tiket hangus.';
        }

        // Kalau gym sudah tutup hari ini dan tiketnya berlaku hari ini juga,
        // paket visit tidak bisa dibeli sama sekali. Kalau jadwal paritas
        // menggeser tiket ke besok, pembelian tetap boleh.
        var closedNow = isToday && hours && toMinutes(hours.close) !== null
          && serverMinutes() >= toMinutes(hours.close);

        // Penutupan gym dari admin: libur penuh atau maintenance sebagian jam.
        var closureToday = closureForDate(d, isToday);

        if (closureToday) {
          closedNow = true;

          if (visitAlertText) {
            visitAlertText.innerHTML = '<strong>Gym tutup: ' + closureToday.title + '.</strong> ' +
              'Tiket Per Visit hanya berlaku pada hari pembelian, jadi tiket yang dibeli sekarang ' +
              'langsung hangus. Pilih paket membership, atau kembali lagi setelah gym buka.';
          }

          if (visitHint) {
            visitHint.textContent = 'Paket Per Visit tidak tersedia karena gym tutup.';
          }
        }

        if (closedNow && !closureToday) {
          if (visitAlertText) {
            visitAlertText.innerHTML = '<strong>Jam operasional hari ini sudah tutup (' + hours.close + ').</strong> ' +
              'Tiket Per Visit hanya berlaku pada hari pembelian, jadi tiket yang dibeli sekarang ' +
              'langsung hangus. Pilih paket membership, atau kembali lagi besok.';
          }

          if (visitHint) {
            visitHint.textContent = 'Paket Per Visit tidak tersedia karena gym sudah tutup hari ini.';
          }
        }

        if (visitCard) {
          visitCard.dataset.closed = closedNow ? '1' : '0';
        }
      }
    }

    // Nonaktifkan tombol submit kalau paket visit dipilih saat gym tutup.
    // Harus di luar blok isVisit supaya tombol kembali normal saat pengguna
    // beralih ke paket membership.
    var submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) {
      var visitClosed = visitCard && visitCard.dataset.closed === '1';

      if (visitClosed) {
        submitBtn.disabled = true;
        submitBtn.dataset.blocked = '1';
        submitBtn.textContent = 'Gym sudah tutup — pilih paket membership';
      } else if (submitBtn.dataset.blocked === '1') {
        submitBtn.disabled = false;
        delete submitBtn.dataset.blocked;
        submitBtn.textContent = submitBtn.dataset.label || 'Buat Pesanan';
      }
    }

    // harga coret (harga normal dari database) di samping harga promo
    if (plan.compare_price && plan.compare_price > plan.price) {
      sumNormal.style.display = '';
      sumNormal.textContent = rupiah(plan.compare_price);
    } else {
      sumNormal.style.display = 'none';
    }

    if (discount > 0) {
      sumDiscountRow.style.display = '';
      sumDiscount.textContent = '− ' + rupiah(discount);
    } else {
      sumDiscountRow.style.display = 'none';
    }

    if (ptPlan) {
      sumPtRow.style.display = '';
      sumPt.textContent = rupiah(ptAmount);
    } else {
      sumPtRow.style.display = 'none';
    }

    if (type === 'manual' || type === 'qris_static') {
      sumFeeRow.style.display = 'none';
      sumCodeRow.style.display = '';
      sumCode.textContent = '1–3 digit (acak)';
      sumTotal.textContent = rupiah(afterDiscount) + ' + kode';
      sumNote.textContent = type === 'qris_static'
        ? 'Scan QRIS, lalu konfirmasi pembayaran. Kode unik 1–3 digit dipakai admin untuk mencocokkan pembayaranmu.'
        : 'Kode unik 1–3 digit ditambahkan ke total agar pembayaranmu mudah diverifikasi.';
    } else if (type === 'cash') {
      sumFeeRow.style.display = 'none';
      sumCodeRow.style.display = 'none';
      sumTotal.textContent = rupiah(afterDiscount);
      sumNote.textContent = kpkAllowed()
        ? 'Pembayaran lewat KPK — ditanggung Yayasan Rabbani dan dipotong dari gaji. Tunjukkan QR code pada halaman pesanan untuk verifikasi petugas.'
        : 'Bayar tunai di resepsionis. Tunjukkan QR code pada halaman pesanan untuk verifikasi di tempat.';
    } else {      sumCodeRow.style.display = 'none';

      var fee = adminFee(afterDiscount);
      if (fee > 0) {
        sumFeeRow.style.display = '';
        sumFee.textContent = rupiah(fee);
      } else {
        sumFeeRow.style.display = 'none';
      }

      sumTotal.textContent = rupiah(afterDiscount + fee);
      sumNote.textContent = fee > 0
        ? 'Biaya admin payment gateway ditanggung merchant dan ditambahkan ke total.'
        : 'Biaya admin mengikuti channel yang kamu pilih.';
    }

    // update fee label per channel
    Array.prototype.forEach.call(form.querySelectorAll('[data-fee-for]'), function (el) {
      var code = el.dataset.feeFor;
      var input = form.querySelector('input[name="method"][value="' + code + '"]');
      if (!input) return;
      var cat = input.dataset.category;
      var f = 0;
      if (feeBorneByMerchant) {
        if (cat === 'va') f = code.toUpperCase().indexOf('BCA') !== -1 ? fees.va_bca : fees.va_flat;
        else if (cat === 'ewallet') f = Math.round(afterDiscount * fees.ewallet_percent / 100);
        else if (cat === 'qris') f = Math.round(afterDiscount * fees.qris_percent / 100) + fees.qris_flat;
      }
      el.textContent = f > 0 ? '+ ' + rupiah(f) : 'tanpa biaya admin';
    });

    // Jaga konsistensi tampilan KPK setiap kali ringkasan dihitung ulang.
    syncKpk();
  }
  function showVoucherMsg(text, ok) {
    voucherMsg.textContent = text;
    voucherMsg.hidden = false;
    voucherMsg.className = 'co-voucher-msg ' + (ok ? 'is-ok' : 'is-error');
  }
  function clearVoucherMsg() { voucherMsg.hidden = true; voucherMsg.textContent = ''; }

  function applyVoucher() {
    var code = (voucherInput.value || '').trim();
    if (!code) { showVoucherMsg('Masukkan kode voucher dulu.', false); return; }

    voucherApply.disabled = true;
    voucherApply.textContent = '...';

    fetch('{{ route('checkout.voucher') }}', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
      body: JSON.stringify({ code: code, plan: currentPlan().code })
    })
      .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
      .then(function (res) {
        if (!res.ok || !res.data.ok) {
          appliedVoucher = null;
          voucherApplied.hidden = true;
          showVoucherMsg(res.data.message || 'Kode tidak bisa dipakai.', false);
          update();
          return;
        }
        // NIK karyawan (KPK): tidak memberi potongan, tapi mengaktifkan
        // metode pembayaran KPK dan mengunci metode lain.
        if (res.data.kind === 'kpk') {
          appliedKpk = {
            code: res.data.code,
            employee_name: res.data.employee_name || null,
            employee_email: res.data.employee_email || null,
            needs_relation: res.data.needs_relation !== false,
            existing_relation: res.data.existing_relation || null,
            existing_relation_label: res.data.existing_relation_label || null,
            link_status: res.data.link_status || null,
            link_status_label: res.data.link_status_label || null
          };
          appliedVoucher = null;
          voucherInput.value = res.data.code;
          voucherAppliedCode.textContent = res.data.label;
          voucherApplied.hidden = false;
          showVoucherMsg(res.data.message || 'NIK karyawan aktif.', true);

          // KPK tidak bisa digabung dengan paket PT: bersihkan pilihan PT.
          var ptChecked = form.querySelector('input[name="pt_plan"]:checked');
          var ptDropped = false;

          if (ptChecked) {
            Array.prototype.forEach.call(form.querySelectorAll('input[name="pt_plan"]'), function (el) {
              el.checked = false;
            });
            ptDropped = true;
          }

          // Kalau paketnya bukan 1 Bulan, pindahkan otomatis ke paket 1 Bulan
          // supaya user langsung bisa memakai KPK.
          var movedToMonthly = null;

          if (!res.data.monthly_plan) {
            var monthly = plans.find(function (p) {
              return !p.is_visit && Number(p.months) === 1;
            });

            if (monthly) {
              var radio = form.querySelector('input[name="plan"][value="' + monthly.code + '"]');
              if (radio) radio.checked = true;
              movedToMonthly = monthly;
            }
          }

          // Susun satu pesan gabungan supaya tidak saling menimpa.
          var parts = ['NIK karyawan aktif.'];

          if (movedToMonthly) {
            parts.push('Paket otomatis dipindah ke ' + movedToMonthly.name
              + ' karena KPK hanya berlaku untuk paket 1 Bulan.');
          }

          if (ptDropped) {
            parts.push('Paket Personal Trainer dibatalkan karena KPK tidak bisa digabung dengan PT. '
              + 'Selesaikan checkout KPK dulu, lalu tambahkan paket PT di pesanan terpisah.');
          }

          showVoucherMsg(parts.join(' '), true);

          syncKpk();
          update();
          return;
        }

        // Kode referral: tidak memberi potongan, tapi tetap disimpan
        // supaya voucher untuk pengajak dikirim setelah lunas.
        if (res.data.kind === 'referral') {
          appliedVoucher = { code: res.data.code, discount: 0, kind: 'referral' };
          voucherInput.value = res.data.code;
          voucherAppliedCode.textContent = res.data.label;
          voucherApplied.hidden = false;
          showVoucherMsg(res.data.message || 'Kode referral dipakai.', true);
          update();
          return;
        }

        appliedVoucher = { code: res.data.code, discount: res.data.discount, kind: 'voucher' };
        voucherInput.value = res.data.code;
        voucherAppliedCode.textContent = res.data.code;
        voucherApplied.hidden = false;
        showVoucherMsg('Voucher berhasil dipakai — hemat ' + res.data.discount_text + '.', true);
        update();
      })
      .catch(function () { showVoucherMsg('Gagal memeriksa voucher. Coba lagi.', false); })
      .finally(function () { voucherApply.disabled = false; voucherApply.textContent = 'Pakai'; });
  }

  function removeVoucher() {
    appliedVoucher = null;
    appliedKpk = null;
    voucherInput.value = '';
    voucherApplied.hidden = true;
    clearVoucherMsg();
    syncKpk();
    update();
  }

  if (voucherApply) voucherApply.addEventListener('click', applyVoucher);
  if (voucherRemove) voucherRemove.addEventListener('click', removeVoucher);
  if (voucherInput) voucherInput.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); applyVoucher(); }
  });

  // Kode voucher yang perlu diterapkan otomatis:
  //  - dari tombol "Pakai sekarang" di halaman voucher member
  //  - dari old input setelah validasi gagal (mis. password belum diisi),
  //    supaya member tidak perlu mengetik ulang kodenya
  (function () {
    var prefill = @json($prefillVoucher ?? '');
    var oldCode = @json(old('voucher_code', ''));

    var code = (oldCode || prefill || '').trim();

    if (!code || !voucherInput) return;

    voucherInput.value = code;

    // Tunggu sampai plan terpilih supaya perhitungan potongan benar.
    setTimeout(function () { applyVoucher(); }, 300);
  })();

  form.addEventListener('change', function (e) {
    if (e.target.name === 'plan') {
      if (appliedVoucher) { appliedVoucher = null; voucherApplied.hidden = true; clearVoucherMsg(); }
      syncKpk();
      update();
    }
    if (e.target.name === 'pt_plan') {
      // Pilih PT membatalkan KPK (tidak boleh digabung).
      if (appliedKpk) {
        appliedKpk = null;
        syncKpk();
      }
      update();
    }
    if (e.target.name === 'payment_type' || e.target.name === 'method') update();
    if (e.target.name === 'gender') update();
    if (e.target === createAccount) {
      accountBlock.style.display = createAccount.checked ? '' : 'none';
      // blok akun baru terlihat -> hitung ulang status baca terms
      if (createAccount.checked && typeof window.__coTermsUpdate === 'function') {
        requestAnimationFrame(function () { window.__coTermsUpdate(); });
      }
    }
  });

  /* ---------- Personal Trainer: tanya dulu, baru tampilkan paket ---------- */
  (function () {
    var ask = document.getElementById('coPtAsk');
    var picker = document.getElementById('coPtPicker');
    var btnYes = document.getElementById('coPtYes');
    var btnNo = document.getElementById('coPtNo');
    var btnCancel = document.getElementById('coPtCancel');

    if (!ask || !picker) return;

    function showPicker() {
      ask.hidden = true;
      picker.hidden = false;

      // Pilih paket pertama kalau belum ada yang dipilih.
      if (!form.querySelector('input[name="pt_plan"]:checked')) {
        var first = form.querySelector('input[name="pt_plan"]');
        if (first) first.checked = true;
      }

      update();
    }

    function hidePicker() {
      picker.hidden = true;
      ask.hidden = false;

      // Hapus pilihan PT supaya tidak ikut terkirim.
      Array.prototype.forEach.call(form.querySelectorAll('input[name="pt_plan"]'), function (el) {
        el.checked = false;
      });

      // Bersihkan pesan error yang berkaitan dengan PT, supaya user tidak
      // merasa harus reload halaman setelah membatalkan paket PT.
      clearPtErrors();

      update();
    }

    /**
     * Hapus pesan validasi yang berkaitan dengan paket PT dari banner error.
     *
     * Kalau setelah dihapus tidak ada error lain, banner ikut disembunyikan.
     */
    function clearPtErrors() {
      var banner = document.getElementById('coErrorBanner');
      if (!banner) return;

      var list = banner.querySelector('ul');
      if (!list) return;

      var keywords = ['personal trainer', 'paket pt', 'pt_plan'];

      Array.prototype.slice.call(list.querySelectorAll('li')).forEach(function (li) {
        var text = (li.textContent || '').toLowerCase();
        var isPt = keywords.some(function (k) { return text.indexOf(k) !== -1; });
        if (isPt) li.remove();
      });

      // Tidak ada error tersisa -> sembunyikan banner.
      if (!list.querySelector('li')) {
        banner.remove();
      }
    }

    if (btnYes) btnYes.addEventListener('click', showPicker);
    if (btnNo) btnNo.addEventListener('click', hidePicker);
    if (btnCancel) btnCancel.addEventListener('click', hidePicker);

    // Kalau ada error validasi dan PT sudah dipilih, buka picker lagi.
    // Tapi jangan kalau member masih punya paket PT aktif (kartu dikunci).
    var card = document.getElementById('coPtCard');
    var locked = card && (card.classList.contains('has-active-pt') || card.classList.contains('is-kpk-locked'));

    if (!locked && form.querySelector('input[name="pt_plan"]:checked')) {
      ask.hidden = true;
      picker.hidden = false;
    }
  })();
  /* validasi: metode instan wajib pilih channel */
  form.addEventListener('submit', function (e) {
    // syarat & ketentuan wajib dicentang
    var termsInput = document.getElementById('coTermsAccepted');
    if (termsInput && !termsInput.checked) {
      e.preventDefault();
      var termsBox = document.getElementById('coTermsBox');
      if (termsBox) termsBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
      alert(termsInput.disabled
        ? 'Baca dulu syarat & ketentuan sampai bawah, lalu centang persetujuan.'
        : 'Centang persetujuan syarat & ketentuan dulu sebelum melanjutkan.');
      return;
    }

    if (currentType() !== 'tripay') return;
    if (!currentChannel()) {
      e.preventDefault();
      var openItem = accOpen ? accItemOf(accOpen) : null;
      var label = openItem ? openItem.querySelector('.co-acc-name').textContent.trim() : 'channel pembayaran';
      alert('Pilih ' + label + ' yang mau kamu pakai dulu.');
    }
  });

  if (createAccount) {
    accountBlock.style.display = createAccount.checked ? '' : 'none';
    if (createAccount.checked && typeof window.__coTermsUpdate === 'function') {
      requestAnimationFrame(function () { window.__coTermsUpdate(); });
    }
  }

  /* conditional "Lainnya" */
  function bindConditional(cbId, wrapId, fieldId) {
    var cb = document.getElementById(cbId);
    var wrap = document.getElementById(wrapId);
    var field = document.getElementById(fieldId);
    if (!cb || !wrap || !field) return;
    function sync() {
      var on = cb.checked;
      wrap.classList.toggle('is-visible', on);
      field.required = on;
      if (!on) field.value = '';
    }
    cb.addEventListener('change', sync);
    sync();
  }
  bindConditional('coHealthLainnya', 'coHealthNotesWrap', 'coHealthNotes');
  bindConditional('coGoalsLainnya', 'coGoalsNotesWrap', 'coGoalsNotes');

  /* ---------- syarat & ketentuan: wajib baca sampai bawah ---------- */
  (function initTerms() {
    var box = document.getElementById('coTermsBox');
    var fade = document.getElementById('coTermsFade');
    var progress = document.getElementById('coTermsProgress');
    var bar = document.getElementById('coTermsProgressBar');
    var progressText = document.getElementById('coTermsProgressText');
    var check = document.getElementById('coTermsCheck');
    var input = document.getElementById('coTermsAccepted');
    var lockText = document.getElementById('coTermsLockText');
    if (!box || !input) return;

    var unlocked = false;

    function setUnlocked(on) {
      if (unlocked === on) return;
      unlocked = on;

      input.disabled = !on;
      check.classList.toggle('is-locked', !on);
      check.classList.toggle('is-unlocked', on);
      progress.classList.toggle('is-done', on);

      if (on) {
        progressText.textContent = 'Selesai dibaca';
        lockText.textContent = 'Kamu sudah membaca semua. Silakan centang persetujuan.';
      } else {
        lockText.textContent = 'Baca sampai bawah dulu untuk mengaktifkan centang ini.';
      }
    }

    function updateTerms() {
      // panel tersembunyi (display:none) -> ukuran 0, jangan dihitung
      if (box.clientHeight === 0) return;

      var max = box.scrollHeight - box.clientHeight;
      var pct = max <= 4 ? 100 : Math.min(100, Math.round((box.scrollTop / max) * 100));

      bar.style.width = pct + '%';
      if (!unlocked) progressText.textContent = pct + '% dibaca';

      if (fade) fade.classList.toggle('is-hidden', pct >= 92);

      if (pct >= 92) setUnlocked(true);
    }

    box.addEventListener('scroll', updateTerms, { passive: true });
    window.addEventListener('resize', updateTerms);

    if (input.checked) setUnlocked(true);

    window.__coTermsUpdate = updateTerms;
    updateTerms();
  })();

  /* password toggle */
  Array.prototype.forEach.call(document.querySelectorAll('.co-pw-toggle'), function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.dataset.target);
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.style.color = show ? 'var(--navy)' : '';
    });
  });

  update();
})();
</script>
@endpush
