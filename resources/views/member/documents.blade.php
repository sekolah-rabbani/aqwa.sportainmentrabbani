@extends('layouts.member')

@section('title', 'Dokumen Keanggotaan — AQWA Member')
@section('crumb', 'Akun')
@section('heading', 'Dokumen')

@section('content')

<div class="mb-page-head">
  <div>
    <h2>Dokumen <em>Keanggotaan</em></h2>
    <p>Surat pernyataan dan lampiran per transaksi. Bisa diunduh berulang kapan saja.</p>
  </div>
</div>

<div class="mb-grid mb-grid-main">
  <div>
    {{-- STATUS KELENGKAPAN --}}
    <div class="mb-card">
      <div class="mb-card-head">
        <h3>Kelengkapan dokumen</h3>
        @if (count($missing) === 0)
          <span class="mb-badge mb-badge-ok">Lengkap</span>
        @else
          <span class="mb-badge mb-badge-danger">{{ count($missing) }} belum</span>
        @endif
      </div>

      <div class="doc-checklist">
        <div class="doc-check {{ $hasSignature ? 'is-done' : 'is-pending' }}">
          <span class="doc-check-icon">
            @if ($hasSignature)
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
            @else
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 8v5"/><path d="M12 16h.01"/><circle cx="12" cy="12" r="9"/></svg>
            @endif
          </span>
          <div class="doc-check-body">
            <strong>Tanda tangan surat pernyataan</strong>
            <small>
              @if ($hasSignature)
                Sudah ditandatangani {{ $user->signature_signed_at?->translatedFormat('d F Y') }}.
              @else
                Wajib. Cukup sekali untuk semua transaksi.
              @endif
            </small>
          </div>
          @unless ($hasSignature)
            <a class="mb-btn mb-btn-yellow mb-btn-sm" href="{{ route('member.signature') }}">Tanda tangan</a>
          @endunless
        </div>

        @if ($hasSignature)
          <div class="doc-preview">
            <img src="{{ route('member.image.signature') }}" alt="Tanda tangan {{ $user->name }}">
          </div>
        @endif

        <div class="doc-check {{ $hasPhoto ? 'is-done' : 'is-pending' }}">
          <span class="doc-check-icon">
            @if ($hasPhoto)
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
            @else
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 8v5"/><path d="M12 16h.01"/><circle cx="12" cy="12" r="9"/></svg>
            @endif
          </span>
          <div class="doc-check-body">
            <strong>Foto member</strong>
            <small>
              @if ($hasPhoto)
                Sudah diambil admin.
              @else
                Diambil admin saat kunjungan pertama di gym.
              @endif
            </small>
          </div>
        </div>

        @if ($hasPhoto)
          <div class="doc-preview doc-preview-photo">
            <img src="{{ route('member.image.photo') }}" alt="Foto {{ $user->name }}">
          </div>
        @endif
      </div>

      @if (count($missing) > 0)
        <div class="mb-alert mb-alert-warn" style="margin-top:14px">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
          <div>
            <strong>Presensi belum bisa dilakukan.</strong>
            Lengkapi dulu: {{ implode(', ', $missing) }}.
          </div>
        </div>
      @endif
    </div>

    {{-- DAFTAR LAMPIRAN --}}
    <div class="mb-card">
      <div class="mb-card-head">
        <h3>Lampiran per transaksi</h3>
        <small>{{ $documents->count() }} dokumen</small>
      </div>

      @if ($documents->count())
        <div class="doc-list">
          @foreach ($documents as $doc)
            <div class="doc-item">
              <div class="doc-item-head">
                <span class="doc-item-no">{{ $doc->document_number }}</span>
                <div class="doc-item-body">
                  <strong>{{ $doc->plan_name ?? 'Transaksi' }}</strong>
                  <small>
                    {{ $doc->type_label }}
                    &middot; {{ $doc->period_label }}
                  </small>
                </div>
                <span class="mb-badge {{ $doc->is_visit ? 'mb-badge-yellow' : 'mb-badge-ok' }} no-dot">
                  {{ $doc->is_visit ? 'Visit' : 'Member' }}
                </span>
              </div>

              <div class="doc-item-meta">
                <span>ID: <strong>{{ $doc->member_code_label }}</strong></span>
                <span>Dibayar: <strong>Rp {{ number_format((int) $doc->amount, 0, ',', '.') }}</strong></span>
                <span>Titimangsa: <strong>{{ $doc->issued_date?->translatedFormat('d F Y') ?? '—' }}</strong></span>
              </div>

              <div class="doc-item-actions">
                @if ($hasSignature)
                  <a class="mb-btn mb-btn-yellow mb-btn-sm" href="{{ route('member.documents.download', $doc->id) }}">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="M7 11l5 5 5-5"/><path d="M4 21h16"/></svg>
                    Unduh PDF
                  </a>
                  <a class="mb-btn mb-btn-ghost mb-btn-sm" href="{{ route('member.documents.preview', $doc->id) }}" target="_blank" rel="noopener">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                    Pratinjau
                  </a>
                @else
                  <a class="mb-btn mb-btn-yellow mb-btn-sm" href="{{ route('member.signature') }}">
                    Tanda tangan dulu
                  </a>
                @endif
              </div>
            </div>
          @endforeach
        </div>
      @else
        <div class="mb-empty">
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2h9l5 5v15H6z"/><path d="M15 2v5h5"/></svg>
          <h4>Belum ada lampiran</h4>
          <p>Lampiran dibuat otomatis setelah pembayaran diverifikasi admin.</p>
        </div>
      @endif
    </div>
  </div>

  <div>
    <div class="mb-card">
      <div class="mb-card-head"><h3>Info</h3></div>
      <div class="mb-rows">
        <div class="mb-row"><span>Nama</span><strong>{{ $user->name }}</strong></div>
        <div class="mb-row"><span>ID Member</span><strong>{{ $user->permanentMemberCode() ?? 'NON MEMBERSHIP' }}</strong></div>
        <div class="mb-row"><span>Kategori</span><strong>{{ $user->gender === 'ikhwan' ? 'Laki-laki' : ($user->gender === 'akhwat' ? 'Perempuan' : '—') }}</strong></div>
      </div>
    </div>

    <div class="mb-card">
      <div class="mb-card-head"><h3>Catatan</h3></div>
      <ul style="display:flex;flex-direction:column;gap:8px;font-size:12.5px;line-height:1.6;color:var(--body)">
        <li>&bull; Surat pernyataan ditandatangani sekali, berlaku selamanya.</li>
        <li>&bull; Lampiran dibuat per transaksi yang sudah diverifikasi.</li>
        <li>&bull; Titimangsa lampiran = tanggal pembayaran terverifikasi.</li>
        <li>&bull; PDF digenerate saat diunduh, jadi bisa diunduh berulang.</li>
        <li>&bull; ID member tetap sama walau perpanjang atau sempat kadaluwarsa.</li>
      </ul>
    </div>
  </div>
</div>

@endsection

@push('styles')
<style>
  .doc-checklist { display: flex; flex-direction: column; gap: 10px; }
  .doc-check {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: var(--paper);
  }
  .doc-check.is-done { border-color: rgba(28,107,58,.3); background: rgba(28,107,58,.05); }
  .doc-check.is-pending { border-color: rgba(180,120,0,.3); background: rgba(255,246,229,.6); }
  .doc-check-icon {
    flex: 0 0 auto;
    width: 28px; height: 28px;
    display: grid; place-items: center;
    border-radius: 50%;
    background: var(--line);
    color: var(--mut);
  }
  .doc-check.is-done .doc-check-icon { background: rgba(28,107,58,.15); color: #14532d; }
  .doc-check.is-pending .doc-check-icon { background: rgba(180,120,0,.15); color: #7a5200; }
  .doc-check-body { flex: 1 1 auto; min-width: 0; }
  .doc-check-body strong { display: block; font-size: 13px; font-weight: 800; color: var(--navy); }
  .doc-check-body small { font-size: 11.5px; color: var(--mut); }

  .doc-preview {
    margin: -4px 0 6px;
    padding: 10px;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: #fff;
    text-align: center;
  }
  .doc-preview img {
    max-width: 100%;
    max-height: 110px;
    height: auto;
    display: inline-block;
  }
  .doc-preview-photo img {
    max-height: 160px;
    border-radius: 10px;
  }

  .doc-list { display: flex; flex-direction: column; gap: 10px; }
  .doc-item {
    padding: 14px;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: var(--paper);
  }
  .doc-item-head { display: flex; align-items: center; gap: 10px; }
  .doc-item-no {
    flex: 0 0 auto;
    width: 34px; height: 34px;
    display: grid; place-items: center;
    border-radius: 9px;
    background: var(--navy);
    color: #fff;
    font-size: 11.5px;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
  }
  .doc-item-body { flex: 1 1 auto; min-width: 0; }
  .doc-item-body strong { display: block; font-size: 13.5px; font-weight: 800; color: var(--navy); }
  .doc-item-body small { font-size: 11.5px; color: var(--mut); }
  .doc-item-meta {
    margin-top: 10px;
    display: flex;
    flex-wrap: wrap;
    gap: 6px 16px;
    font-size: 11.5px;
    color: var(--mut);
  }
  .doc-item-meta strong { color: var(--navy); font-weight: 700; }
  .doc-item-actions { margin-top: 12px; display: flex; gap: 8px; flex-wrap: wrap; }
</style>
@endpush
