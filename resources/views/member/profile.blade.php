@extends('layouts.member')

@section('title', 'Profil — AQWA Member')
@section('crumb', 'Akun')
@section('heading', 'Profil')

@section('content')

<div class="mb-page-head">
  <div>
    <h2>Profil <em>Saya</em></h2>
    <p>Kelola data diri, kontak darurat, dan keamanan akun.</p>
  </div>
</div>

<div class="mb-grid mb-grid-main">
  <div>
    <form method="POST" action="{{ route('member.profile.update') }}">
      @csrf @method('PUT')

      <div class="mb-card">
        <div class="mb-card-head"><h3>Data diri</h3></div>

        <div class="mb-form-grid">
          <div class="mb-field">
            <label for="name">Nama lengkap</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required>
          </div>
          <div class="mb-field">
            <label for="phone">No HP / WhatsApp</label>
            <input type="text" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" required>
          </div>
          <div class="mb-field">
            <label for="gender">Kategori</label>
            <select id="gender" name="gender" required>
              <option value="ikhwan" @selected(old('gender', $user->gender) === 'ikhwan')>Laki-laki (tanggal ganjil)</option>
              <option value="akhwat" @selected(old('gender', $user->gender) === 'akhwat')>Perempuan (tanggal genap)</option>
            </select>
          </div>
          <div class="mb-field">
            <label for="activity_level">Tingkat aktivitas</label>
            <select id="activity_level" name="activity_level">
              <option value="">—</option>
              <option value="pemula" @selected(old('activity_level', $user->activity_level) === 'pemula')>Pemula</option>
              <option value="menengah" @selected(old('activity_level', $user->activity_level) === 'menengah')>Menengah</option>
              <option value="lanjutan" @selected(old('activity_level', $user->activity_level) === 'lanjutan')>Lanjutan</option>
            </select>
          </div>
          <div class="mb-field">
            <label for="weight_kg">Berat badan (kg)</label>
            <input type="number" id="weight_kg" name="weight_kg" min="25" max="300" step="0.1" value="{{ old('weight_kg', $user->weight_kg) }}">
          </div>
          <div class="mb-field">
            <label for="height_cm">Tinggi badan (cm)</label>
            <input type="number" id="height_cm" name="height_cm" min="100" max="250" step="0.1" value="{{ old('height_cm', $user->height_cm) }}">
          </div>
          <div class="mb-field span-2">
            <label for="address">Alamat</label>
            <textarea id="address" name="address">{{ old('address', $user->address) }}</textarea>
          </div>
        </div>
      </div>

      <div class="mb-card">
        <div class="mb-card-head">
          <h3>Kontak darurat</h3>
          <small>Wajib diisi</small>
        </div>

        <div class="mb-form-grid">
          <div class="mb-field">
            <label for="emergency_name">Nama kontak</label>
            <input type="text" id="emergency_name" name="emergency_name" value="{{ old('emergency_name', $user->emergency_name) }}" required>
          </div>
          <div class="mb-field">
            <label for="emergency_relation">Hubungan</label>
            <input type="text" id="emergency_relation" name="emergency_relation" value="{{ old('emergency_relation', $user->emergency_relation) }}" required>
          </div>
          <div class="mb-field span-2">
            <label for="emergency_phone">No WhatsApp kontak darurat</label>
            <input type="text" id="emergency_phone" name="emergency_phone" value="{{ old('emergency_phone', $user->emergency_phone) }}" required>
          </div>
        </div>

        <div class="mb-form-actions">
          <button class="mb-btn mb-btn-yellow" type="submit">Simpan Perubahan</button>
        </div>
      </div>
    </form>
  </div>

  <div>
    <div class="mb-card">
      <div class="mb-card-head"><h3>Akun</h3></div>
      <div class="mb-rows">
        <div class="mb-row"><span>Email</span><strong>{{ $user->email }}</strong></div>
        <div class="mb-row">
          <span>Verifikasi</span>
          <strong>
            @if ($user->email_verified_at)
              <span class="mb-badge mb-badge-ok">Terverifikasi</span>
            @else
              <span class="mb-badge mb-badge-warn">Belum</span>
            @endif
          </strong>
        </div>
        <div class="mb-row"><span>Bergabung</span><strong>{{ $user->created_at?->translatedFormat('d M Y') }}</strong></div>
        @if ($membership)
          <div class="mb-row"><span>Membership</span><strong>{{ $membership->plan->name }}</strong></div>
        @endif
      </div>
    </div>

    <div class="mb-card">
      <div class="mb-card-head"><h3>Ubah password</h3></div>

      <form method="POST" action="{{ route('member.profile.password') }}">
        @csrf @method('PUT')

        <div class="mb-field">
          <label for="current_password">Password saat ini</label>
          <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
        </div>
        <div class="mb-field" style="margin-top:12px">
          <label for="password">Password baru</label>
          <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>
        </div>
        <div class="mb-field" style="margin-top:12px">
          <label for="password_confirmation">Ulangi password baru</label>
          <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
        </div>

        <div class="mb-form-actions">
          <button class="mb-btn" type="submit">Ubah Password</button>
        </div>
      </form>
    </div>

    <div class="mb-card">
      <div class="mb-card-head"><h3>Keluar</h3></div>
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="mb-btn mb-btn-danger mb-btn-block" type="submit">Keluar dari akun</button>
      </form>
    </div>
  </div>
</div>

@endsection
