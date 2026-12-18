@extends('layouts.member')

@section('title', 'Lengkapi Data — AQWA Member')
@section('crumb', 'Akun')
@section('heading', 'Lengkapi Data')

@push('head')
<style>
  .cp-hero {
    position: relative;
    padding: 20px 22px;
    border-radius: var(--r);
    overflow: hidden;
    margin-bottom: 16px;
    color: #fff;
    background: linear-gradient(150deg, var(--navy) 0%, var(--navy-2) 58%, #221f52 100%);
    box-shadow: var(--shadow-sm);
  }
  .cp-hero::before {
    content: '';
    position: absolute; inset: 0;
    background:
      radial-gradient(120% 130% at 100% 0%, rgba(253,207,10,.18), transparent 58%),
      radial-gradient(90% 110% at 0% 100%, rgba(91,104,232,.3), transparent 62%);
    pointer-events: none;
  }
  .cp-hero-body { position: relative; }
  .cp-hero-eyebrow {
    margin: 0 0 6px;
    font-size: .6rem; font-weight: 800;
    letter-spacing: .14em; text-transform: uppercase;
    color: var(--yellow);
  }
  .cp-hero-title {
    margin: 0 0 8px;
    font-family: var(--font-display, 'Archivo Black', sans-serif);
    font-size: clamp(1rem, 3.2vw, 1.3rem);
    line-height: 1.15; letter-spacing: -.02em; text-transform: uppercase;
  }
  .cp-hero-sub { margin: 0; font-size: .8rem; line-height: 1.6; color: rgba(255,255,255,.72); }

  .cp-steps { display: flex; flex-direction: column; gap: 12px; }
  .cp-step {
    display: flex; gap: 13px; align-items: flex-start;
    padding: 15px 17px; border-radius: 14px;
    border: 1px solid var(--line); background: #fff;
  }
  .cp-step.is-done { border-color: rgba(28,107,58,.28); background: rgba(28,107,58,.04); }
  .cp-step-num {
    flex: 0 0 auto;
    width: 30px; height: 30px; border-radius: 50%;
    display: grid; place-items: center;
    font-size: .78rem; font-weight: 800;
    background: rgba(10,10,20,.07); color: var(--mut);
  }
  .cp-step.is-done .cp-step-num { background: var(--green); color: #fff; }
  .cp-step-body { flex: 1; min-width: 0; }
  .cp-step-title {
    margin: 0 0 3px; font-size: .9rem; font-weight: 700;
    display: flex; align-items: center; gap: 8px; flex-wrap: wrap;
  }
  .cp-step-desc { margin: 0; font-size: .78rem; line-height: 1.6; color: var(--mut); }
  .cp-step-badge {
    padding: 2px 8px; border-radius: 999px;
    font-size: .56rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase;
  }
  .cp-step-badge--done { background: rgba(28,107,58,.14); color: var(--green); }
  .cp-step-badge--todo { background: rgba(245,165,36,.18); color: #8a5a00; }

  .cp-otp-input {
    width: 100%; height: 56px; padding: 0 14px;
    border: 1px solid var(--line-strong); border-radius: 12px; background: #fff;
    font-size: 22px; font-weight: 800; letter-spacing: .3em; text-align: center;
    font-variant-numeric: tabular-nums;
  }
  .cp-otp-input:focus {
    outline: none; border-color: var(--navy);
    box-shadow: 0 0 0 3px rgba(17,16,48,.1);
  }
  .cp-otp-meta {
    display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap;
    margin: 8px 0 0; font-size: .74rem; color: var(--mut);
  }

  .cp-form-grid {
    display: grid; grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px; margin-top: 14px;
  }
  @media (max-width: 620px) { .cp-form-grid { grid-template-columns: 1fr; } }
  .cp-field { display: flex; flex-direction: column; gap: 5px; }
  .cp-field--full { grid-column: 1 / -1; }
  .cp-field label {
    font-size: .62rem; font-weight: 800;
    letter-spacing: .1em; text-transform: uppercase; color: var(--mut);
  }
  .cp-field input, .cp-field select, .cp-field textarea {
    width: 100%; padding: 10px 12px;
    border: 1px solid var(--line-strong); border-radius: 10px;
    background: #fff; font-size: .86rem; font-family: inherit;
  }
  .cp-field textarea { resize: vertical; }
  .cp-checks { display: flex; flex-wrap: wrap; gap: 8px; }
  .cp-checks label {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 7px 11px; border-radius: 9px;
    background: var(--paper); font-size: .78rem;
    letter-spacing: 0; text-transform: none; font-weight: 600; color: var(--body);
    cursor: pointer;
  }
  .cp-checks input { width: auto; }
</style>
@endpush

@section('content')

<div class="cp-hero">
  <div class="cp-hero-body">
    <p class="cp-hero-eyebrow">Satu langkah lagi</p>
    <h3 class="cp-hero-title">Lengkapi data untuk mulai latihan</h3>
    <p class="cp-hero-sub">
      Area member baru bisa dipakai setelah email terverifikasi, tanda tangan dibuat,
      dan profil terisi. Ini demi keamanan dan keselamatan latihan kamu.
    </p>
  </div>
</div>

@if (session('status'))
  <div class="alert alert-info" style="margin-bottom:16px">{{ session('status') }}</div>
@endif
@if (session('error'))
  <div class="alert alert-error" style="margin-bottom:16px">{{ session('error') }}</div>
@endif
@if ($errors->any())
  <div class="alert alert-error" style="margin-bottom:16px">{{ $errors->first() }}</div>
@endif

<div class="cp-steps">

  {{-- 1. VERIFIKASI EMAIL (OTP) --}}
  <div class="cp-step {{ $emailVerified ? 'is-done' : '' }}">
    <div class="cp-step-num">{{ $emailVerified ? '✓' : '1' }}</div>
    <div class="cp-step-body">
      <p class="cp-step-title">
        Verifikasi email
        <span class="cp-step-badge {{ $emailVerified ? 'cp-step-badge--done' : 'cp-step-badge--todo' }}">
          {{ $emailVerified ? 'Selesai' : 'Belum' }}
        </span>
      </p>

      @if ($emailVerified)
        <p class="cp-step-desc">Email <strong>{{ $user->email }}</strong> sudah terverifikasi.</p>
      @else
        <p class="cp-step-desc">
          Masukkan {{ $otpLength }} digit kode yang dikirim ke <strong>{{ $user->email }}</strong>.
          Kode berlaku {{ $otpTtl }} menit.
        </p>

        <form method="POST" action="{{ route('verification.otp.verify') }}" style="margin-top:12px">
          @csrf
          <input type="text" name="code" class="cp-otp-input" inputmode="numeric"
                 pattern="[0-9]*" maxlength="{{ $otpLength }}" autocomplete="one-time-code"
                 placeholder="{{ str_repeat('0', $otpLength) }}" required>
          <p class="cp-otp-meta">
            <span>Sisa percobaan kirim: <strong>{{ $otpRemaining }}x</strong></span>
          </p>
          <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px">
            <button type="submit" class="mb-btn mb-btn-yellow mb-btn-sm">Verifikasi</button>
          </div>
        </form>

        <form method="POST" action="{{ route('verification.otp.send') }}" style="margin-top:8px">
          @csrf
          <button type="submit" class="mb-btn mb-btn-ghost mb-btn-sm" @disabled($otpRemaining <= 0)>
            Kirim kode ke email
          </button>
        </form>
      @endif
    </div>
  </div>

  {{-- 2. TANDA TANGAN --}}
  <div class="cp-step {{ $hasSignature ? 'is-done' : '' }}">
    <div class="cp-step-num">{{ $hasSignature ? '✓' : '2' }}</div>
    <div class="cp-step-body">
      <p class="cp-step-title">
        Tanda tangan surat pernyataan
        <span class="cp-step-badge {{ $hasSignature ? 'cp-step-badge--done' : 'cp-step-badge--todo' }}">
          {{ $hasSignature ? 'Selesai' : 'Belum' }}
        </span>
      </p>

      @if ($hasSignature)
        <p class="cp-step-desc">Tanda tangan kamu sudah tersimpan.</p>
      @else
        <p class="cp-step-desc">
          Tanda tangan diperlukan sebagai persetujuan aturan keselamatan dan keanggotaan AQWA.
        </p>
        <div style="margin-top:12px">
          <a class="mb-btn mb-btn-yellow mb-btn-sm" href="{{ route('member.signature') }}">
            Buat tanda tangan
          </a>
        </div>
      @endif
    </div>
  </div>

  {{-- 3. PROFIL --}}
  <div class="cp-step {{ $profileMissing === [] ? 'is-done' : '' }}">
    <div class="cp-step-num">{{ $profileMissing === [] ? '✓' : '3' }}</div>
    <div class="cp-step-body">
      <p class="cp-step-title">
        Data profil
        <span class="cp-step-badge {{ $profileMissing === [] ? 'cp-step-badge--done' : 'cp-step-badge--todo' }}">
          {{ $profileMissing === [] ? 'Selesai' : count($profileMissing).' belum diisi' }}
        </span>
      </p>

      @if ($profileMissing !== [])
        <p class="cp-step-desc">
          Belum diisi: <strong>{{ implode(', ', $profileMissing) }}</strong>
        </p>
      @endif

      <form method="POST" action="{{ route('member.complete.save') }}">
        @csrf

        <div class="cp-form-grid">
          <div class="cp-field">
            <label>Berat badan (kg)</label>
            <input type="number" name="weight_kg" step="0.1" min="25" max="300"
                   value="{{ old('weight_kg', $user->weight_kg) }}" placeholder="65">
          </div>

          <div class="cp-field">
            <label>Tinggi badan (cm)</label>
            <input type="number" name="height_cm" step="0.1" min="100" max="250"
                   value="{{ old('height_cm', $user->height_cm) }}" placeholder="170">
          </div>

          <div class="cp-field cp-field--full">
            <label>Alamat</label>
            <textarea name="address" rows="2" placeholder="Alamat lengkap">{{ old('address', $user->address) }}</textarea>
          </div>

          <div class="cp-field">
            <label>Nama kontak darurat</label>
            <input type="text" name="emergency_name" value="{{ old('emergency_name', $user->emergency_name) }}">
          </div>

          <div class="cp-field">
            <label>Hubungan</label>
            <input type="text" name="emergency_relation" value="{{ old('emergency_relation', $user->emergency_relation) }}"
                   placeholder="Mis. Istri, Kakak">
          </div>

          <div class="cp-field cp-field--full">
            <label>Nomor WhatsApp kontak darurat</label>
            <input type="text" name="emergency_phone" value="{{ old('emergency_phone', $user->emergency_phone) }}"
                   placeholder="08xxxxxxxxxx">
          </div>

          <div class="cp-field cp-field--full">
            <label>Kondisi kesehatan</label>
            <div class="cp-checks">
              @foreach (['tidak_ada' => 'Tidak ada', 'riwayat_cedera' => 'Riwayat cedera', 'penyakit_jantung' => 'Penyakit jantung', 'asma' => 'Asma', 'lainnya' => 'Lainnya'] as $val => $label)
                <label>
                  <input type="checkbox" name="health_conditions[]" value="{{ $val }}"
                         @checked(in_array($val, old('health_conditions', $user->health_conditions ?? []), true))>
                  {{ $label }}
                </label>
              @endforeach
            </div>
          </div>

          <div class="cp-field cp-field--full">
            <label>Catatan kesehatan (opsional)</label>
            <input type="text" name="health_notes" value="{{ old('health_notes', $user->health_notes) }}">
          </div>

          <div class="cp-field">
            <label>Tingkat aktivitas</label>
            <select name="activity_level">
              <option value="">— Pilih —</option>
              @foreach (['pemula' => 'Pemula', 'menengah' => 'Menengah', 'lanjutan' => 'Lanjutan'] as $val => $label)
                <option value="{{ $val }}" @selected(old('activity_level', $user->activity_level) === $val)>{{ $label }}</option>
              @endforeach
            </select>
          </div>

          <div class="cp-field">
            <label>Sedang konsumsi obat?</label>
            <select name="on_medication">
              <option value="0" @selected(! old('on_medication', $user->on_medication))>Tidak</option>
              <option value="1" @selected(old('on_medication', $user->on_medication))>Ya</option>
            </select>
          </div>

          <div class="cp-field cp-field--full">
            <label>Tujuan latihan</label>
            <div class="cp-checks">
              @foreach (['turunkan_berat' => 'Turunkan berat', 'ambah_massa' => 'Tambah massa otot', 'kebugaran' => 'Kebugaran', 'lainnya' => 'Lainnya'] as $val => $label)
                <label>
                  <input type="checkbox" name="goals[]" value="{{ $val }}"
                         @checked(in_array($val, old('goals', $user->goals ?? []), true))>
                  {{ $label }}
                </label>
              @endforeach
            </div>
          </div>

          <div class="cp-field cp-field--full">
            <label>Waktu latihan favorit</label>
            <div class="cp-checks">
              @foreach (['pagi' => 'Pagi', 'siang' => 'Siang', 'sore' => 'Sore', 'malam' => 'Malam'] as $val => $label)
                <label>
                  <input type="checkbox" name="preferred_times[]" value="{{ $val }}"
                         @checked(in_array($val, old('preferred_times', $user->preferred_times ?? []), true))>
                  {{ $label }}
                </label>
              @endforeach
            </div>
          </div>
        </div>

        <div style="margin-top:16px">
          <button type="submit" class="mb-btn mb-btn-yellow">Simpan data</button>
        </div>
      </form>
    </div>
  </div>

</div>

@endsection
