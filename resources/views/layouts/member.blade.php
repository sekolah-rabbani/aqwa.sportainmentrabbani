<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>@yield('title', 'Member Area — AQWA Gym & Fitness Center')</title>
<meta name="description" content="@yield('description', 'Area member AQWA Gym & Fitness Center.')">
<meta name="theme-color" content="#111030">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="icon" href="{{ asset('assets/img/favicon.png') }}" type="image/png">
<link rel="stylesheet" href="{{ asset('assets/css/member.css') }}?v={{ filemtime(public_path('assets/css/member.css')) }}">
@stack('head')
@stack('styles')
</head>
<body class="mb-body">

<a class="skip-link" href="#mb-main" style="position:absolute;left:-9999px">Lewati ke konten</a>

<div class="mb-shell">

  <div class="mb-sidebar-backdrop" id="mbSidebarBackdrop" hidden></div>

  <aside class="mb-sidebar" id="mbSidebar">
    <a class="mb-brand" href="{{ route('dashboard') }}">
      <img src="{{ asset('assets/img/logo-white.png') }}" alt="AQWA Gym & Fitness Center">
      <small>Member</small>
    </a>

    <nav class="mb-nav" aria-label="Navigasi member">
      <span class="mb-nav-label">Ringkasan</span>
      <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
        Dashboard
      </a>

      <span class="mb-nav-label">Aktivitas</span>
      <a href="{{ route('member.schedule') }}" class="{{ request()->routeIs('member.schedule*') ? 'is-active' : '' }}">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4.5" width="18" height="16" rx="2.5"/><path d="M3 9.5h18"/><path d="M8 2.5v4"/><path d="M16 2.5v4"/><path d="M7.5 13.5h3"/><path d="M13.5 13.5h3"/><path d="M7.5 17h3"/></svg>
        Jadwal Latihan
      </a>
      <a href="{{ route('member.attendance') }}" class="{{ request()->routeIs('member.attendance*') ? 'is-active' : '' }}">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h9"/></svg>
        Presensi
        @if (($navOpenAttendance ?? false))
          <span class="mb-nav-badge">!</span>
        @endif
      </a>
      <a href="{{ route('member.pt') }}" class="{{ request()->routeIs('member.pt*') ? 'is-active' : '' }}">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 21v-1a7 7 0 0 1 14 0v1"/><path d="M18.5 4.5l1.5 1.5-1.5 1.5"/></svg>
        Personal Trainer
        @if (($navPtPending ?? false))
          <span class="mb-nav-badge">!</span>
        @endif
      </a>
      <a href="{{ route('member.card') }}" class="{{ request()->routeIs('member.card*') ? 'is-active' : '' }}">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 10h19"/><path d="M6 15h4"/></svg>
        Kartu &amp; Tiket
      </a>
      <a href="{{ route('member.orders') }}" class="{{ request()->routeIs('member.orders*') ? 'is-active' : '' }}">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2h9l5 5v15H6z"/><path d="M15 2v5h5"/><path d="M9 13h6"/><path d="M9 17h6"/></svg>
        Pesanan
      </a>
      <a href="{{ route('member.vouchers') }}" class="{{ request()->routeIs('member.vouchers*') ? 'is-active' : '' }}">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9V6.5A1.5 1.5 0 0 1 4.5 5h15A1.5 1.5 0 0 1 21 6.5V9a3 3 0 0 0 0 6v2.5a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 17.5V15a3 3 0 0 0 0-6z"/><path d="M12 8v8" stroke-dasharray="2 2"/></svg>
        Voucher
      </a>
      {{-- Menu KPK hanya untuk member yang memang pernah terhubung ke NIK
           karyawan. Member biasa tidak perlu tahu mekanisme ini ada. --}}
      @if (($navHasKpk ?? false))
        <a href="{{ route('member.kpk') }}" class="{{ request()->routeIs('member.kpk*') ? 'is-active' : '' }}">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 10h19"/><path d="M6 15h5"/></svg>
          KPK Karyawan
        </a>
      @endif

      <span class="mb-nav-label">Akun</span>
      <a href="{{ route('member.profile') }}" class="{{ request()->routeIs('member.profile*') ? 'is-active' : '' }}">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3.6"/><path d="M5 21v-1a7 7 0 0 1 14 0v1"/></svg>
        Profil
      </a>
      <a href="{{ route('member.documents') }}" class="{{ request()->routeIs('member.documents*') || request()->routeIs('member.signature*') ? 'is-active' : '' }}">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2h9l5 5v15H6z"/><path d="M15 2v5h5"/><path d="M9 13h6"/><path d="M9 17h4"/></svg>
        Dokumen
        @if (($navDocsPending ?? false))
          <span class="mb-nav-badge">!</span>
        @endif
      </a>
      <a href="{{ route('checkout.index') }}">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
        Beli Paket
      </a>
    </nav>

    <div class="mb-sidebar-foot">
      <div>AQWA Gym &amp; Fitness Center</div>
      <div>Ujung Berung, Bandung</div>
    </div>
  </aside>

  <div class="mb-main">
    <header class="mb-topbar">
      <button type="button" class="mb-burger" id="mbBurger" aria-label="Buka menu" aria-expanded="false" aria-controls="mbSidebar">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/></svg>
      </button>

      <div class="mb-topbar-title">
        <div class="mb-crumb">@yield('crumb', 'Member area')</div>
        <h1>@yield('heading', 'Dashboard')</h1>
      </div>

      <div class="mb-topbar-actions">
        <a class="mb-btn mb-btn-ghost mb-btn-sm" href="{{ route('home') }}">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5L12 3l9 7.5"/><path d="M5 10v10h14V10"/></svg>
          Situs
        </a>

        <div class="mb-user">
          <span class="mb-avatar">{{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}</span>
          <span>{{ \Illuminate\Support\Str::limit(auth()->user()->name ?? 'Member', 14) }}</span>
        </div>

        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit" class="mb-btn mb-btn-ghost mb-btn-sm" title="Keluar" aria-label="Keluar">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 17l5-5-5-5"/><path d="M20 12H9"/><path d="M12 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h6"/></svg>
          </button>
        </form>
      </div>
    </header>

    <main class="mb-content" id="mb-main">
      @if (auth()->user()?->is_demo)
        <div class="mb-demo-banner">
          <span class="mb-demo-badge">Mode Demo</span>
          <span>
            Kamu sedang memakai <strong>akun demo</strong>. Data di sini hanya contoh
            dan tidak masuk ke rekap atau laporan resmi.
          </span>
        </div>
      @endif

      @if (session('status'))
        <div class="mb-alert mb-alert-ok">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
          <span>{{ session('status') }}</span>
        </div>
      @endif
      @if (session('error'))
        <div class="mb-alert mb-alert-danger">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><path d="M12 16h.01"/></svg>
          <span>{{ session('error') }}</span>
        </div>
      @endif
      @if (session('warning'))
        <div class="mb-alert mb-alert-warn">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l9 16H3z"/><path d="M12 9v4"/><path d="M12 16h.01"/></svg>
          <span>{{ session('warning') }}</span>
        </div>
      @endif
      @if ($errors->any())
        <div class="mb-alert mb-alert-danger">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><path d="M12 16h.01"/></svg>
          <div>
            <span>Periksa kembali isian berikut:</span>
            <ul>
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        </div>
      @endif

      @yield('content')
    </main>
  </div>
</div>

<nav class="mb-bottomnav" aria-label="Navigasi cepat">
  <ul>
    <li>
      <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
        Home
      </a>
    </li>
    <li>
      <a href="{{ route('member.attendance') }}" class="{{ request()->routeIs('member.attendance*') ? 'is-active' : '' }}">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h9"/></svg>
        Presensi
      </a>
    </li>
    <li>
      <a href="{{ route('member.card') }}" class="{{ request()->routeIs('member.card*') ? 'is-active' : '' }}">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 10h19"/></svg>
        Kartu
      </a>
    </li>
    <li>
      <a href="{{ route('member.orders') }}" class="{{ request()->routeIs('member.orders*') ? 'is-active' : '' }}">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2h9l5 5v15H6z"/><path d="M15 2v5h5"/></svg>
        Pesanan
      </a>
    </li>
    <li>
      <a href="{{ route('member.profile') }}" class="{{ request()->routeIs('member.profile*') ? 'is-active' : '' }}">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3.6"/><path d="M5 21v-1a7 7 0 0 1 14 0v1"/></svg>
        Profil
      </a>
    </li>
  </ul>
</nav>

<script>
(function () {
  var burger = document.getElementById('mbBurger');
  var sidebar = document.getElementById('mbSidebar');
  var backdrop = document.getElementById('mbSidebarBackdrop');

  function setSidebar(open) {
    if (!sidebar) return;
    sidebar.classList.toggle('is-open', open);
    if (backdrop) backdrop.hidden = !open;
    if (burger) burger.setAttribute('aria-expanded', open ? 'true' : 'false');
  }

  if (burger) burger.addEventListener('click', function () {
    setSidebar(!sidebar.classList.contains('is-open'));
  });
  if (backdrop) backdrop.addEventListener('click', function () { setSidebar(false); });
  document.querySelectorAll('.mb-nav a').forEach(function (a) {
    a.addEventListener('click', function () { setSidebar(false); });
  });

  document.querySelectorAll('[data-modal-open]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var el = document.getElementById(btn.dataset.modalOpen);
      if (el) el.classList.add('is-open');
    });
  });
  document.querySelectorAll('[data-modal-close]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var m = btn.closest('.mb-modal');
      if (m) m.classList.remove('is-open');
    });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('.mb-modal.is-open').forEach(function (m) { m.classList.remove('is-open'); });
    }
  });
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (!window.confirm(f.dataset.confirm)) e.preventDefault();
    });
  });
})();
</script>

@stack('scripts')
</body>
</html>
