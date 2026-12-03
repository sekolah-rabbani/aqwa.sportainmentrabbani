<!-- ============ HERO (carousel) ============ -->
  <div class="hero-wrap">
  <section class="hero" id="hero" aria-label="AQWA Gym & Fitness Center">
    <div class="hero-slides" aria-live="polite">

      <!-- slide 1: foto + teks -->
      <div class="hero-slide is-active" data-type="photo">
        <img class="hero-img" src="{{ asset('assets/img/hero-gym.webp') }}" alt="Area latihan AQWA Gym dengan mesin beban lengkap" fetchpriority="high">
        <div class="hero-scrim"></div>
        <div class="hero-copy">
          <p class="eyebrow">AQWA GYM &amp; FITNESS CENTER · UJUNG BERUNG, BANDUNG</p>
          <h1 class="hero-title">
            <span>Gym nyaman dengan</span>
            <span>akses coach langsung</span>
          </h1>
          <p class="hero-blurb">
            Laki &amp; perempuan dipisah, jadwal Ikhwan dan Akhwat. Full AC, alat lengkap,
            parkir gratis di Jl. AH. Nasution No. 285.
            <span class="hero-exp">Soft opening mulai Rp110.000/bulan.</span>
          </p>
          <div class="hero-btns">
            <a class="btn btn-solid" href="#harga">Lihat Harga</a>
            <a class="btn btn-line" href="https://wa.me/6285175375475?text=Halo%20AQWA%2C%20saya%20mau%20jadwalkan%20kunjungan." target="_blank" rel="noopener">Chat WhatsApp</a>
          </div>
          <p class="hero-loc">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.1-7-11.5a7 7 0 0 1 14 0C19 14.9 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
            <span>Jl. AH. Nasution No. 285, Pasanggrahan, Ujung Berung, Bandung</span>
          </p>
        </div>
      </div>

      <!-- slide 2: banner resmi UBER -->
      <a class="hero-slide hero-banner" data-type="banner" href="https://wa.me/6285175375475?text=Halo%20AQWA%2C%20saya%20mau%20tanya%20soal%20membership." target="_blank" rel="noopener" aria-label="Banner resmi AQWA — Now Open, laki dan perempuan dipisah">
        <img src="{{ asset('assets/img/banner-now-open.webp') }}" alt="Banner resmi AQWA Now Open: gym & fitness center, laki & perempuan dipisah">
      </a>

      <!-- slide 3: banner resmi Soft Launching -->
      <a class="hero-slide hero-banner" data-type="banner" href="https://wa.me/6285175375475?text=Halo%20AQWA%2C%20saya%20mau%20ikut%20soft%20launching." target="_blank" rel="noopener" aria-label="Banner resmi AQWA — Soft Launching">
        <img src="{{ asset('assets/img/banner-softlaunch.webp') }}" alt="Banner resmi AQWA Soft Launching: here we go, you are the first of squad">
      </a>
    </div>
  </section>

  <div class="hero-nav">
    <button class="hero-arrow" id="heroPrev" type="button" aria-label="Slide sebelumnya">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
    </button>
    <div class="hero-dots" id="heroDots" role="tablist" aria-label="Pilih slide">
      <button class="hero-dot is-active" type="button" role="tab" aria-selected="true" aria-label="Slide 1"></button>
      <button class="hero-dot" type="button" role="tab" aria-selected="false" aria-label="Slide 2"></button>
      <button class="hero-dot" type="button" role="tab" aria-selected="false" aria-label="Slide 3"></button>
    </div>
    <button class="hero-arrow" id="heroNext" type="button" aria-label="Slide berikutnya">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
    </button>
  </div>
  </div>
