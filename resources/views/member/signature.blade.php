@extends('layouts.member')

@section('title', 'Tanda Tangan Surat Pernyataan — AQWA Member')
@section('crumb', 'Akun')
@section('heading', 'Surat Pernyataan')

@section('content')

<div class="mb-page-head">
  <div>
    <h2>Tanda Tangan <em>Surat Pernyataan</em></h2>
    <p>Cukup sekali. Tanda tangan ini dipakai untuk semua transaksi berikutnya.</p>
  </div>
</div>

<div class="mb-grid mb-grid-main">
  <div>
    @if ($hasSignature)
      <div class="mb-card">
        <div class="mb-card-head">
          <h3>Sudah ditandatangani</h3>
          <span class="mb-badge mb-badge-ok">Selesai</span>
        </div>

        <div class="mb-alert mb-alert-ok" style="margin:0">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
          <div>
            <strong>Tanda tangan tersimpan.</strong>
            Ditandatangani {{ $signedAt?->translatedFormat('d F Y H:i') ?? '—' }}.
            Kamu tidak perlu tanda tangan ulang untuk transaksi berikutnya.
          </div>
        </div>

        <div style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap">
          <a class="mb-btn mb-btn-yellow mb-btn-sm" href="{{ route('member.documents') }}">
            Lihat dokumen &amp; lampiran
          </a>
        </div>
      </div>
    @else
      <div class="mb-card">
        <div class="mb-card-head">
          <h3>Coret tanda tangan di bawah</h3>
          <span class="mb-badge mb-badge-warn">Wajib</span>
        </div>

        <p style="font-size:12.5px;line-height:1.6;color:var(--body);margin-bottom:12px">
          Tanda tangan ini akan ditempelkan otomatis pada
          <strong>Surat Pernyataan Keanggotaan, Tata Tertib, dan Kesadaran Risiko</strong>.
          Kamu hanya perlu melakukannya sekali.
        </p>

        <form method="POST" action="{{ route('member.signature.store') }}" id="signForm">
          @csrf
          <input type="hidden" name="signature" id="signatureInput">

          <div class="sig-wrap">
            <canvas id="sigCanvas" class="sig-canvas"></canvas>
            <div class="sig-placeholder" id="sigPlaceholder">Coret tanda tangan di sini</div>
          </div>

          <div class="sig-tools">
            <button type="button" class="mb-btn mb-btn-ghost mb-btn-sm" id="sigClear">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/></svg>
              Hapus
            </button>
            <button type="submit" class="mb-btn mb-btn-yellow mb-btn-sm" id="sigSubmit" disabled>
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
              Simpan tanda tangan
            </button>
          </div>
        </form>
      </div>
    @endif
  </div>

  <div>
    <div class="mb-card">
      <div class="mb-card-head"><h3>Isi surat pernyataan</h3></div>
      <ul style="display:flex;flex-direction:column;gap:8px;font-size:12.5px;line-height:1.6;color:var(--body)">
        <li>&bull; Kondisi kesehatan &amp; kesadaran risiko</li>
        <li>&bull; Pembebasan tanggung jawab (liability waiver)</li>
        <li>&bull; Tata tertib keselamatan &amp; penggunaan fasilitas</li>
        <li>&bull; Sanksi pelanggaran</li>
      </ul>
      <p style="font-size:11.5px;color:var(--mut);margin-top:12px;line-height:1.6">
        Dokumen lengkap bisa diunduh sebagai PDF setelah tanda tangan tersimpan.
      </p>
    </div>

    <div class="mb-card">
      <div class="mb-card-head"><h3>Catatan</h3></div>
      <ul style="display:flex;flex-direction:column;gap:8px;font-size:12.5px;line-height:1.6;color:var(--body)">
        <li>&bull; Tanda tangan hanya sekali, berlaku selamanya.</li>
        <li>&bull; Lampiran per transaksi dibuat otomatis setelah pembayaran diverifikasi admin.</li>
        <li>&bull; Foto member diambil admin saat kunjungan pertama.</li>
        <li>&bull; Presensi baru bisa dilakukan setelah tanda tangan &amp; foto lengkap.</li>
      </ul>
    </div>
  </div>
</div>

@endsection

@push('styles')
<style>
  .sig-wrap {
    position: relative;
    border: 2px dashed var(--line-strong);
    border-radius: 14px;
    background: #fff;
    overflow: hidden;
    touch-action: none;
  }
  .sig-canvas {
    display: block;
    width: 100%;
    height: 220px;
    cursor: crosshair;
    touch-action: none;
  }
  .sig-placeholder {
    position: absolute;
    inset: 0;
    display: grid;
    place-items: center;
    font-size: 12.5px;
    color: var(--mut);
    pointer-events: none;
    transition: opacity .2s ease;
  }
  .sig-placeholder[hidden] { display: none !important; }
  .sig-tools {
    margin-top: 12px;
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
  }
  .mb-alert-ok {
    background: rgba(28, 107, 58, .08);
    border: 1px solid rgba(28, 107, 58, .25);
    color: #14532d;
  }
</style>
@endpush

@push('scripts')
<script>
(function () {
  var canvas = document.getElementById('sigCanvas');
  if (!canvas) return;

  var form = document.getElementById('signForm');
  var input = document.getElementById('signatureInput');
  var placeholder = document.getElementById('sigPlaceholder');
  var clearBtn = document.getElementById('sigClear');
  var submitBtn = document.getElementById('sigSubmit');

  var ctx = canvas.getContext('2d');
  var drawing = false;
  var hasInk = false;
  var last = null;

  function resize() {
    var ratio = window.devicePixelRatio || 1;
    var rect = canvas.getBoundingClientRect();

    canvas.width = Math.round(rect.width * ratio);
    canvas.height = Math.round(rect.height * ratio);

    ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
    ctx.lineWidth = 4.2;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.strokeStyle = '#111030';
  }

  function pos(e) {
    var rect = canvas.getBoundingClientRect();
    var t = e.touches ? e.touches[0] : e;
    return { x: t.clientX - rect.left, y: t.clientY - rect.top };
  }

  function start(e) {
    e.preventDefault();
    drawing = true;
    last = pos(e);
  }

  function move(e) {
    if (!drawing) return;
    e.preventDefault();

    var p = pos(e);
    ctx.beginPath();
    ctx.moveTo(last.x, last.y);
    ctx.lineTo(p.x, p.y);
    ctx.stroke();
    last = p;

    if (!hasInk) {
      hasInk = true;
      if (placeholder) placeholder.hidden = true;
      if (submitBtn) submitBtn.disabled = false;
    }
  }

  function end(e) {
    if (!drawing) return;
    drawing = false;
    last = null;
  }

  canvas.addEventListener('mousedown', start);
  canvas.addEventListener('mousemove', move);
  window.addEventListener('mouseup', end);

  canvas.addEventListener('touchstart', start, { passive: false });
  canvas.addEventListener('touchmove', move, { passive: false });
  canvas.addEventListener('touchend', end);

  if (clearBtn) {
    clearBtn.addEventListener('click', function () {
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      hasInk = false;
      if (placeholder) placeholder.hidden = false;
      if (submitBtn) submitBtn.disabled = true;
    });
  }

  if (form) {
    form.addEventListener('submit', function (e) {
      if (!hasInk) {
        e.preventDefault();
        return;
      }
      input.value = canvas.toDataURL('image/png');
    });
  }

  window.addEventListener('resize', function () {
    // Jangan hapus goresan saat resize: simpan dulu.
    var snapshot = hasInk ? canvas.toDataURL('image/png') : null;
    resize();
    if (snapshot) {
      var img = new Image();
      img.onload = function () { ctx.drawImage(img, 0, 0, canvas.width / (window.devicePixelRatio || 1), canvas.height / (window.devicePixelRatio || 1)); };
      img.src = snapshot;
    }
  });

  resize();
})();
</script>
@endpush
