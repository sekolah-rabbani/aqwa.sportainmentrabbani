@extends('layouts.member')

@section('title', 'Presensi — AQWA Member')
@section('crumb', 'Aktivitas')
@section('heading', 'Presensi')

@section('content')

@php
  $access = $status['access'];
  $att = $status['attendance'];
  $sessions = $status['sessions'];
  $isVisit = $access['type'] === 'visit';
  $open = $status['checked_in'];
@endphp

<div class="mb-page-head">
  <div>
    <h2>Presensi <em>Gym</em></h2>
    <p>Check-in hanya lewat scan QR di pintu masuk atau dibantu resepsionis. Check-out bisa langsung dari sini.</p>
  </div>
</div>

<div class="mb-grid mb-grid-main">
  <div>
    {{-- CHECK-IN / OUT --}}
    <div class="mb-checkin">
      <div class="mb-checkin-top">
        <div>
          <p class="mb-label">Status hari ini</p>
          <h3>
            @if ($open)
              Sedang berlatih
            @elseif ($sessions->isNotEmpty())
              Sesi selesai
            @elseif ($access['ok'])
              Siap masuk
            @else
              Belum bisa masuk
            @endif
          </h3>
          <p class="mb-checkin-sub">
            @if ($open)
              Check-in pukul {{ $att->checked_in_at->format('H:i') }}.
              @if ($sessions->count() > 1)
                &middot; sesi ke-{{ $sessions->count() }} hari ini
              @endif
            @elseif ($sessions->isNotEmpty())
              {{ $sessions->count() }} sesi &middot; total
              {{ intdiv($sessions->sum(fn ($s) => $s->checked_in_at->diffInMinutes($s->checked_out_at)), 60) }}j
              {{ $sessions->sum(fn ($s) => $s->checked_in_at->diffInMinutes($s->checked_out_at)) % 60 }}m
            @elseif ($access['ok'])
              Akses valid ({{ $isVisit ? 'tiket visit' : 'membership' }}). Scan QR di pintu masuk untuk check-in.
              @if ($isVisit)
                Tiket visit hanya bisa dipakai sekali.
              @endif
            @else
              {{ $access['reason'] }}
            @endif
          </p>

          @if ($remaining)
            <p class="mb-checkin-hours">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
              {{ $remaining }}
            </p>
          @endif
        </div>
        <span class="mb-badge {{ $open ? 'mb-badge-ok' : ($access['ok'] ? 'mb-badge-yellow' : 'mb-badge-danger') }}">
          {{ $open ? 'Di dalam' : ($access['ok'] ? 'Siap' : 'Tidak aktif') }}
        </span>
      </div>

      <div class="mb-checkin-actions">
        @if ($open)
          <form method="POST" action="{{ route('member.attendance.checkOut') }}">
            @csrf
            <button class="mb-btn mb-btn-yellow" type="submit">Check-out sekarang</button>
          </form>
        @endif

        <button class="mb-btn {{ $open ? 'mb-btn-ghost' : 'mb-btn-yellow' }}" type="button" data-modal-open="modalScan">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8V5.5A2.5 2.5 0 0 1 5.5 3H8"/><path d="M16 3h2.5A2.5 2.5 0 0 1 21 5.5V8"/><path d="M21 16v2.5a2.5 2.5 0 0 1-2.5 2.5H16"/><path d="M8 21H5.5A2.5 2.5 0 0 1 3 18.5V16"/><rect x="8" y="8" width="8" height="8" rx="1.5"/></svg>
          Scan QR lokasi
        </button>
      </div>

      @unless ($status['documents_complete'])
        <div class="mb-alert mb-alert-warn" style="margin-top:14px">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
          <div>
            <strong>Presensi belum bisa dilakukan.</strong>
            Lengkapi dulu: {{ implode(', ', $status['missing_documents']) }}.
            <div style="margin-top:8px">
              <a class="mb-btn mb-btn-yellow mb-btn-sm" href="{{ route('member.documents') }}">Buka dokumen</a>
            </div>
          </div>
        </div>
      @endunless
    </div>

    {{-- SESI HARI INI --}}
    @if ($sessions->isNotEmpty())
      <div class="mb-card">
        <div class="mb-card-head">
          <h3>Sesi hari ini</h3>
          <small>{{ $sessions->count() }} sesi</small>
        </div>
        <div class="mb-sessions">
          @foreach ($sessions as $i => $s)
            <div class="mb-session {{ $s->is_open ? 'is-open' : '' }}">
              <span class="mb-session-no">{{ $i + 1 }}</span>
              <div class="mb-session-body">
                <strong>{{ $s->checked_in_at->format('H:i') }} – {{ $s->checked_out_at?->format('H:i') ?? 'sekarang' }}</strong>
                <small>
                  {{ $s->duration ?? 'berlangsung' }}
                  &middot; {{ ['member' => 'Mandiri', 'visit' => 'Visit', 'admin' => 'Resepsionis', 'qr' => 'Scan QR'][$s->source] ?? $s->source }}
                </small>
              </div>
              @if ($s->is_open)
                <span class="mb-badge mb-badge-ok no-dot">Aktif</span>
              @endif
            </div>
          @endforeach
        </div>
      </div>
    @endif

    {{-- RIWAYAT --}}
    <div class="mb-card">
      <div class="mb-card-head">
        <h3>Riwayat {{ $bulan->locale('id')->translatedFormat('F Y') }}</h3>
        <form method="GET" action="{{ route('member.attendance') }}" style="display:flex;gap:6px">
          <input type="month" name="bulan" value="{{ $bulan->format('Y-m') }}"
                 style="height:34px;padding:0 10px;border:1px solid var(--line-strong);border-radius:9px;font-size:12px">
          <button class="mb-btn mb-btn-ghost mb-btn-sm" type="submit">Tampilkan</button>
        </form>
      </div>

      @if ($riwayat->count())
        <div class="mb-table-wrap">
          <table class="mb-table">
            <thead>
              <tr>
                <th>Tanggal</th>
                <th>Check-in</th>
                <th>Check-out</th>
                <th>Durasi</th>
                <th>Sumber</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($riwayat as $row)
                <tr>
                  <td class="strong">{{ $row->date->translatedFormat('d M Y') }}</td>
                  <td class="num">{{ $row->checked_in_at?->format('H:i') ?? '—' }}</td>
                  <td class="num">{{ $row->checked_out_at?->format('H:i') ?? '—' }}</td>
                  <td class="num">{{ $row->duration ?? '—' }}</td>
                  <td>
                    <span class="mb-badge mb-badge-muted no-dot">
                      {{ ['member' => 'Mandiri', 'visit' => 'Visit', 'admin' => 'Resepsionis', 'qr' => 'Scan QR'][$row->source] ?? $row->source }}
                    </span>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @else
        <div class="mb-empty">
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2.5"/><path d="M8 2v4"/><path d="M16 2v4"/><path d="M3 10h18"/></svg>
          <h4>Belum ada presensi</h4>
          <p>Belum ada catatan kehadiran pada bulan ini.</p>
        </div>
      @endif
    </div>
  </div>

  <div>
    <div class="mb-card">
      <div class="mb-card-head"><h3>Ringkasan</h3></div>
      <div class="mb-rows">
        <div class="mb-row"><span>Hari ini</span><strong>{{ $statistik['hari_ini'] }} sesi</strong></div>
        <div class="mb-row"><span>Bulan ini</span><strong>{{ $statistik['bulan_ini'] }} sesi</strong></div>
        <div class="mb-row"><span>Total</span><strong>{{ $statistik['total'] }} sesi</strong></div>
        <div class="mb-row"><span>Rata-rata sesi</span><strong>{{ intdiv($statistik['rata_menit'], 60) }}j {{ $statistik['rata_menit'] % 60 }}m</strong></div>
      </div>
    </div>

    <div class="mb-card">
      <div class="mb-card-head"><h3>Cara check-in</h3></div>
      <div class="mb-timeline">
        <div class="mb-timeline-item is-ok">
          <strong>1. Scan QR di gym</strong>
          <small>Buka kamera dari halaman ini, arahkan ke QR di pintu masuk. Otomatis check-in atau check-out.</small>
        </div>
        <div class="mb-timeline-item">
          <strong>2. Tunjukkan QR ke resepsionis</strong>
          <small>Buka kartu member atau tiket visit, lalu petugas memindainya.</small>
        </div>
        <div class="mb-timeline-item">
          <strong>3. Sebutkan identitas</strong>
          <small>Nomor member, kode tiket, nomor HP, atau email ke petugas.</small>
        </div>
      </div>
    </div>

    <div class="mb-card">
      <div class="mb-card-head"><h3>Aturan</h3></div>
      <ul style="display:flex;flex-direction:column;gap:8px;font-size:12.5px;line-height:1.6;color:var(--body)">
        <li>&bull; Laki-laki: tanggal ganjil. Perempuan: tanggal genap.</li>
        <li>&bull; Check-in hanya lewat QR lokasi atau resepsionis.</li>
        <li>&bull; Check-out bisa langsung dari halaman ini.</li>
        <li>&bull; Member boleh check-in lebih dari sekali sehari (pagi &amp; malam).</li>
        <li>&bull; Tiket visit hanya sekali pakai — setelah check-in, tiket hangus.</li>
      </ul>
    </div>
  </div>
</div>

{{-- MODAL SCAN --}}
<div class="mb-modal" id="modalScan">
  <div class="mb-modal-backdrop" data-modal-close></div>
  <div class="mb-modal-panel">
    <button class="mb-modal-close" type="button" data-modal-close aria-label="Tutup">&times;</button>
    <h3>Scan QR Lokasi</h3>
    <p style="font-size:12.5px;color:var(--mut);margin-bottom:14px">
      Arahkan kamera ke QR di pintu masuk gym. Sistem otomatis mencatat
      <strong>check-in</strong> kalau kamu belum masuk, atau <strong>check-out</strong>
      kalau sedang di dalam. Kalau kamera tidak bisa dipakai, masukkan kode di bawah QR secara manual.
    </p>

    <div class="mb-scanner" data-scanner hidden>
      <video data-scanner-video playsinline muted></video>
      <div class="mb-scanner-frame"></div>
      <p class="mb-scanner-hint" data-scanner-hint>Mengarahkan kamera…</p>
    </div>

    <div class="mb-scanner-error" data-scanner-error hidden></div>

    <form method="POST" action="{{ route('member.attendance.scan') }}" data-scan-form>
      @csrf
      <input type="hidden" name="scan_key" value="" data-scan-key>
      <div class="mb-field">
        <label for="token">Kode QR lokasi</label>
        <input type="text" id="token" name="token" placeholder="Tempel kode QR di sini" autocomplete="off" required>
      </div>
      <div class="mb-form-actions">
        <button class="mb-btn mb-btn-yellow" type="submit">Kirim</button>
        <button class="mb-btn mb-btn-ghost" type="button" data-scanner-start>Buka kamera</button>
        <button class="mb-btn mb-btn-ghost" type="button" data-modal-close>Batal</button>
      </div>
    </form>
  </div>
</div>

@endsection

@push('scripts')
<script src="{{ asset('assets/js/jsQR.js') }}" defer></script>
<script src="{{ asset('assets/js/qr-scanner.js') }}" defer></script>
@endpush
