<header class="site-header" id="header">
  <div class="header-inner">
    <a class="brand" href="{{ url('/') }}" aria-label="AQWA Gym & Fitness Center — beranda">
      <img src="{{ asset('assets/img/logo.png') }}" alt="AQWA Gym & Fitness Center" width="760" height="391">
    </a>

    <nav class="nav" id="nav" aria-label="Navigasi utama">
      <a href="{{ url('/') }}#jam-operasional">Jam Buka</a>
      <a href="{{ url('/') }}#fasilitas">Fasilitas</a>
      <a href="{{ url('/') }}#jadwal">Jadwal</a>
      <a href="{{ url('/') }}#harga">Harga</a>
      <a href="{{ url('/') }}#program">Program</a>
      <a href="{{ url('/') }}#faq">FAQ</a>
    </nav>

    <div class="header-actions">
      @auth
        <a class="btn btn-ghost btn-sm" href="{{ route('dashboard') }}">Dashboard</a>
      @else
        <a class="btn btn-ghost btn-sm" href="{{ route('login') }}">Masuk</a>
      @endauth
      <a class="btn btn-solid btn-sm" href="{{ route('checkout.index') }}">Gabung</a>
      <button class="menu-toggle" id="menuToggle" aria-expanded="false" aria-controls="nav" aria-label="Buka menu">
        <span></span><span></span>
      </button>
    </div>
  </div>
</header>
