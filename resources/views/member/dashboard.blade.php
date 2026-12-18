@extends('layouts.member')

@section('title', 'Dashboard — AQWA Member')
@section('crumb', 'Ringkasan')
@section('heading', 'Dashboard')

@section('content')

@php
  $access = $status['access'];
  $att = $status['attendance'];
  $aktif = $membership !== null;
  $expired = ! $aktif && $latestMembership !== null;
@endphp

<div class="mb-page-head">
  <div>
    <h2>Halo, <em>{{ \Illuminate\Support\Str::limit($user->name, 22) }}</em></h2>
    <p>
      @if ($aktif)
        Membership {{ $membership->plan->name ?? '' }} aktif sampai {{ $membership->ends_at->translatedFormat('d F Y') }}.
      @elseif ($expired)
        Membership kamu sudah berakhir {{ $latestMembership->ends_at->translatedFormat('d F Y') }}.
      @else
        Belum ada membership aktif. Pilih paket untuk mulai latihan.
      @endif
    </p>
  </div>
  <div class="mb-page-actions">
    <a class="mb-btn mb-btn-ghost" href="{{ route('member.card') }}">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 10h19"/></svg>
      Kartu Saya
    </a>
    <a class="mb-btn mb-btn-yellow" href="{{ route('checkout.index') }}">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
      {{ $aktif ? 'Perpanjang' : 'Beli Paket' }}
    </a>
  </div>
</div>

@unless ($user->email_verified_at)
  <div class="mb-alert mb-alert-warn">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l9 16H3z"/><path d="M12 9v4"/><path d="M12 16h.01"/></svg>
    <div>
      <strong>Email belum diverifikasi.</strong>
      Verifikasi supaya kamu menerima pengingat pembayaran dan info membership.
      <form method="POST" action="{{ route('verification.resend') }}" style="margin-top:8px">
        @csrf
        <button class="mb-btn mb-btn-sm mb-btn-ghost" type="submit">Kirim ulang email</button>
      </form>
    </div>
  </div>
@endunless

{{-- CHECK-IN PANEL --}}
<div class="mb-checkin">
  <div class="mb-checkin-top">
    <div>
      <p class="mb-label">Presensi hari ini</p>
      <h3>
        @if ($status['checked_out'])
          Sesi selesai
        @elseif ($status['checked_in'])
          Kamu sedang di gym
        @elseif ($access['ok'])
          Siap masuk
        @else
          Belum bisa masuk
        @endif
      </h3>
      <p class="mb-checkin-sub">
        @if ($status['checked_out'])
          {{ $status['sessions']->count() }} sesi hari ini &middot; terakhir {{ $att->checked_in_at->format('H:i') }}–{{ $att->checked_out_at->format('H:i') }} &middot; {{ $att->duration }}
        @elseif ($status['checked_in'])
          Check-in pukul {{ $att->checked_in_at->format('H:i') }}@if ($status['sessions']->count() > 1) &middot; sesi ke-{{ $status['sessions']->count() }} hari ini @endif. Jangan lupa check-out sebelum pulang.
        @elseif ($access['ok'])
          Akses kamu valid hari ini ({{ $access['type'] === 'visit' ? 'tiket visit' : 'membership' }}). Scan QR di pintu masuk untuk check-in.
        @else
          {{ $access['reason'] }}
        @endif
      </p>
    </div>

    <span class="mb-badge {{ $status['checked_in'] && ! $status['checked_out'] ? 'mb-badge-ok' : ($access['ok'] ? 'mb-badge-yellow' : 'mb-badge-danger') }}">
      {{ $status['checked_in'] && ! $status['checked_out'] ? 'Di dalam' : ($access['ok'] ? 'Siap' : 'Tidak aktif') }}
    </span>
  </div>

  <div class="mb-checkin-actions">
    @if ($status['checked_in'] && ! $status['checked_out'])
      <form method="POST" action="{{ route('member.attendance.checkOut') }}">
        @csrf
        <button class="mb-btn mb-btn-yellow" type="submit">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
          Check-out sekarang
        </button>
      </form>
    @endif

    <a class="mb-btn mb-btn-ghost" href="{{ route('member.attendance') }}">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2.5"/><path d="M8 2v4"/><path d="M16 2v4"/><path d="M3 10h18"/></svg>
      {{ $status['checked_in'] ? 'Riwayat presensi' : 'Check-in di lokasi' }}
    </a>
  </div>

  @if ($att)
    <div class="mb-checkin-time">
      <div><span>Check-in</span><strong>{{ $att->checked_in_at->format('H:i') }}</strong></div>
      <div><span>Check-out</span><strong>{{ $att->checked_out_at?->format('H:i') ?? '—' }}</strong></div>
      <div><span>Durasi</span><strong>{{ $att->duration ?? '—' }}</strong></div>
      <div><span>Sesi hari ini</span><strong>{{ $status['sessions']->count() }}x</strong></div>
    </div>
  @endif
</div>

<div class="mb-stats" style="margin-top:16px">
  <div class="mb-stat is-dark">
    <span class="mb-label">Sisa hari</span>
    <div class="mb-stat-value">{{ $aktif ? $membership->days_left : 0 }}</div>
    <div class="mb-stat-hint">{{ $aktif ? 'dari '.$membership->total_days.' hari' : 'membership tidak aktif' }}</div>
  </div>
  <div class="mb-stat">
    <span class="mb-label">Kunjungan bulan ini</span>
    <div class="mb-stat-value">{{ $bulanIni }}</div>
    <div class="mb-stat-hint">{{ $now->locale('id')->translatedFormat('F Y') }}</div>
  </div>
  <div class="mb-stat">
    <span class="mb-label">Total kunjungan</span>
    <div class="mb-stat-value">{{ $totalKunjungan }}</div>
    <div class="mb-stat-hint">sejak bergabung</div>
  </div>
  <div class="mb-stat {{ $visitPass ? 'is-yellow' : '' }}">
    <span class="mb-label">Tiket visit</span>
    <div class="mb-stat-value">{{ $visitPass ? '1' : '0' }}</div>
    <div class="mb-stat-hint">{{ $visitPass ? 'berlaku hari ini' : 'tidak ada untuk hari ini' }}</div>
  </div>
</div>

<div class="mb-grid mb-grid-main">
  <div>
    {{-- MEMBERSHIP --}}
    <div class="mb-card">
      <div class="mb-card-head">
        <h3>Membership</h3>
        @if ($aktif)
          <span class="mb-badge mb-badge-ok">Aktif</span>
        @elseif ($expired)
          <span class="mb-badge mb-badge-danger">Kadaluwarsa</span>
        @else
          <span class="mb-badge mb-badge-muted">Belum ada</span>
        @endif
      </div>

      @if ($latestMembership)
        @php
          $total = $latestMembership->total_days;
          $used = min($total, max(0, (int) $latestMembership->starts_at->diffInDays($now->copy()->startOfDay())));
          $pct = $total > 0 ? (int) round($used / $total * 100) : 0;
        @endphp

        <div class="mb-rows">
          <div class="mb-row"><span>Paket</span><strong>{{ $latestMembership->plan->name ?? '—' }}</strong></div>
          <div class="mb-row"><span>Mulai</span><strong>{{ $latestMembership->starts_at->translatedFormat('d M Y') }}</strong></div>
          <div class="mb-row"><span>Berakhir</span><strong>{{ $latestMembership->ends_at->translatedFormat('d M Y') }}</strong></div>
          <div class="mb-row"><span>Kode member</span><strong>{{ $latestMembership->member_code }}</strong></div>
        </div>

        <div style="margin-top:14px">
          <div style="display:flex;justify-content:space-between;font-size:11px;font-weight:700;color:var(--mut);margin-bottom:6px">
            <span>Masa aktif terpakai</span>
            <span>{{ $pct }}%</span>
          </div>
          <div style="height:8px;border-radius:99px;background:#ececef;overflow:hidden">
            <span style="display:block;height:100%;width:{{ $pct }}%;border-radius:99px;background:{{ $aktif ? 'var(--yellow)' : 'var(--mut)' }}"></span>
          </div>
        </div>

        @unless ($aktif)
          <div class="mb-alert mb-alert-warn" style="margin:14px 0 0">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><path d="M12 16h.01"/></svg>
            <span>Membership berakhir {{ $latestMembership->ends_at->translatedFormat('d F Y') }}. Perpanjang untuk lanjut latihan.</span>
          </div>
        @endunless
      @else
        <div class="mb-empty">
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 10h19"/></svg>
          <h4>Belum ada membership</h4>
          <p>Pilih paket untuk mulai latihan di AQWA Gym.</p>
        </div>
      @endif
    </div>

    {{-- RIWAYAT PRESENSI --}}
    <div class="mb-card">
      <div class="mb-card-head">
        <h3>Presensi terakhir</h3>
        <a class="mb-btn mb-btn-ghost mb-btn-sm" href="{{ route('member.attendance') }}">Lihat semua</a>
      </div>

      @if ($riwayat->count())
        <div class="mb-rows">
          @foreach ($riwayat as $row)
            <div class="mb-row">
              <span>{{ $row->date->translatedFormat('d M Y') }}</span>
              <span>
                {{ $row->checked_in_at?->format('H:i') ?? '—' }}
                @if ($row->checked_out_at)
                  – {{ $row->checked_out_at->format('H:i') }}
                @endif
                @if ($row->duration)
                  <em style="font-style:normal;color:var(--mut)">· {{ $row->duration }}</em>
                @endif
              </span>
            </div>
          @endforeach
        </div>
      @else
        <div class="mb-empty">
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2.5"/><path d="M8 2v4"/><path d="M16 2v4"/><path d="M3 10h18"/></svg>
          <h4>Belum ada presensi</h4>
          <p>Scan QR di pintu masuk gym untuk check-in.</p>
        </div>
      @endif
    </div>
  </div>

  <div>
    {{-- PERSONAL TRAINER --}}
    @if ($pt)
      <div class="mb-card">
        <div class="mb-card-head">
          <h3>Personal Trainer</h3>
          <a href="{{ route('member.pt') }}" style="font-size:.72rem;font-weight:700;color:var(--navy);text-decoration:underline">Detail</a>
        </div>

        <div class="mb-rows">
          <div class="mb-row">
            <span>PT kamu</span>
            <strong>{{ $pt['trainer']?->name ?? 'Menunggu penugasan' }}</strong>
          </div>
          <div class="mb-row">
            <span>Sisa sesi</span>
            <strong style="color:var(--green)">{{ $pt['remaining'] }} / {{ $pt['total'] }}</strong>
          </div>
          <div class="mb-row">
            <span>Berlaku sampai</span>
            <strong>{{ $pt['expires_at']?->translatedFormat('d M Y') }}</strong>
          </div>
          @if ($pt['next_session'])
            <div class="mb-row">
              <span>Sesi berikutnya</span>
              <strong>
                {{ $pt['next_session']->session_date?->translatedFormat('d M') }}
                &middot; {{ $pt['next_session']->time_range_label }}
              </strong>
            </div>
          @else
            <div class="mb-row">
              <span>Sesi berikutnya</span>
              <strong style="color:var(--mut)">Belum dijadwalkan</strong>
            </div>
          @endif
        </div>

        @if ($pt['trainer']?->whatsapp)
          <div style="margin-top:12px">
            <a class="mb-btn mb-btn-yellow mb-btn-sm" href="{{ $pt['trainer']->whatsapp_url }}" target="_blank" rel="noopener">
              Chat PT
            </a>
          </div>
        @endif
      </div>
    @endif

    {{-- JADWAL --}}
    <div class="mb-card">
      <div class="mb-card-head"><h3>Jadwal kamu</h3></div>
      <div class="mb-rows">
        <div class="mb-row">
          <span>Kategori</span>
          <strong>{{ $user->gender === 'ikhwan' ? 'Laki-laki' : ($user->gender === 'akhwat' ? 'Perempuan' : 'Belum diisi') }}</strong>
        </div>
        <div class="mb-row">
          <span>Hari latihan</span>
          <strong>{{ $user->gender === 'ikhwan' ? 'Tanggal ganjil' : ($user->gender === 'akhwat' ? 'Tanggal genap' : '—') }}</strong>
        </div>
        <div class="mb-row">
          <span>Jam operasional</span>
          <strong>{{ config('aqwa.open_time') }}–{{ config('aqwa.close_time') }}</strong>
        </div>
        <div class="mb-row">
          <span>Hari ini</span>
          <strong>{{ $now->locale('id')->translatedFormat('l, d F') }}</strong>
        </div>
      </div>
    </div>

    {{-- PROFIL FISIK --}}
    <div class="mb-card">
      <div class="mb-card-head"><h3>Profil fisik</h3></div>
      @if ($user->weight_kg && $user->height_cm)
        <div class="mb-rows">
          <div class="mb-row"><span>Berat</span><strong>{{ rtrim(rtrim((string) $user->weight_kg, '0'), '.') }} kg</strong></div>
          <div class="mb-row"><span>Tinggi</span><strong>{{ rtrim(rtrim((string) $user->height_cm, '0'), '.') }} cm</strong></div>
          <div class="mb-row"><span>BMI</span><strong>{{ $user->bmi }} <em style="font-style:normal;color:var(--mut)">{{ $user->bmi_category }}</em></strong></div>
          <div class="mb-row"><span>Aktivitas</span><strong>{{ $user->activity_level ? ucfirst($user->activity_level) : '—' }}</strong></div>
        </div>
      @else
        <p style="font-size:12.5px;color:var(--mut)">Data fisik belum lengkap.</p>
      @endif
      <a class="mb-btn mb-btn-ghost mb-btn-sm" style="margin-top:12px" href="{{ route('member.profile') }}">Lengkapi profil</a>
    </div>

    {{-- PESANAN AKTIF --}}
    <div class="mb-card">
      <div class="mb-card-head">
        <h3>Perlu diselesaikan</h3>
        <a class="mb-btn mb-btn-ghost mb-btn-sm" href="{{ route('member.orders') }}">Semua</a>
      </div>

      @if ($pesananAktif->count())
        <div class="mb-rows">
          @foreach ($pesananAktif as $order)
            <div class="mb-row">
              <span>
                {{ $order->reference }}
                <em style="font-style:normal;color:var(--mut)">· {{ $order->plan->name ?? '' }}</em>
              </span>
              <a class="mb-btn mb-btn-sm mb-btn-yellow" href="{{ route('checkout.show', $order->reference) }}">Bayar</a>
            </div>
          @endforeach
        </div>
      @else
        <p style="font-size:12.5px;color:var(--mut)">Tidak ada pembayaran tertunda.</p>
      @endif
    </div>
  </div>
</div>

@endsection
