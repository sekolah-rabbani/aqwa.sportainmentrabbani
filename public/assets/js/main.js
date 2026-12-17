(function () {
  'use strict';

  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.documentElement.classList.add('js');

  /* ---------- sticky header ---------- */
  var header = document.getElementById('header');
  var onScroll = function () {
    if (header) header.classList.toggle('is-stuck', window.scrollY > 8);
  };
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });

  /* ---------- hero carousel ---------- */
  var heroSlides = Array.prototype.slice.call(document.querySelectorAll('.hero-slide'));
  var heroBanners = Array.prototype.slice.call(document.querySelectorAll('.hero-banner'));
  var heroDots = Array.prototype.slice.call(document.querySelectorAll('.hero-dot'));
  var heroPrev = document.getElementById('heroPrev');
  var heroNext = document.getElementById('heroNext');
  var heroNav = document.querySelector('.hero-nav');
  var heroIndex = 0;
  var heroTimer = null;
  var heroDelay = 6500;
  var heroMobileQuery = window.matchMedia('(max-width: 767px)');

  /* On phones only the main (photo) hero is shown, so banners never break the layout */
  function heroIsMobile() { return heroMobileQuery.matches; }

  function applyHeroMode() {
    var mobile = heroIsMobile();
    heroBanners.forEach(function (el) {
      el.classList.toggle('is-mobile-hidden', mobile);
      el.setAttribute('aria-hidden', mobile ? 'true' : 'false');
    });
    if (heroNav) heroNav.style.display = mobile ? 'none' : '';
    if (mobile) {
      stopHeroTimer();
      showHeroSlide(0);
    } else {
      showHeroSlide(heroIndex);
      startHeroTimer();
    }
  }

  function showHeroSlide(index) {
    if (!heroSlides.length) return;
    heroIndex = (index + heroSlides.length) % heroSlides.length;

    heroSlides.forEach(function (slide, i) {
      var hiddenOnMobile = heroIsMobile() && slide.classList.contains('hero-banner');
      slide.classList.toggle('is-active', i === heroIndex && !hiddenOnMobile);
      slide.setAttribute('aria-hidden', String(i !== heroIndex || hiddenOnMobile));
      var focusable = slide.querySelectorAll('a, button');
      focusable.forEach(function (el) {
        if (i === heroIndex && !hiddenOnMobile) el.removeAttribute('tabindex');
        else el.setAttribute('tabindex', '-1');
      });
    });

    heroDots.forEach(function (dot, i) {
      dot.classList.toggle('is-active', i === heroIndex);
      dot.setAttribute('aria-selected', String(i === heroIndex));
    });
  }

  function startHeroTimer() {
    if (reduceMotion || heroIsMobile()) return;
    stopHeroTimer();
    heroTimer = window.setInterval(function () {
      showHeroSlide(heroIndex + 1);
    }, heroDelay);
  }

  function stopHeroTimer() {
    if (heroTimer) { window.clearInterval(heroTimer); heroTimer = null; }
  }

  if (heroSlides.length > 1) {
    showHeroSlide(0);
    startHeroTimer();
    applyHeroMode();

    if (heroNext) heroNext.addEventListener('click', function () { showHeroSlide(heroIndex + 1); startHeroTimer(); });
    if (heroPrev) heroPrev.addEventListener('click', function () { showHeroSlide(heroIndex - 1); startHeroTimer(); });

    heroDots.forEach(function (dot, i) {
      dot.addEventListener('click', function () { showHeroSlide(i); startHeroTimer(); });
    });

    var heroEl = document.getElementById('hero');
    if (heroEl) {
      heroEl.addEventListener('mouseenter', stopHeroTimer);
      heroEl.addEventListener('mouseleave', startHeroTimer);
      heroEl.addEventListener('focusin', stopHeroTimer);
    }

    document.addEventListener('visibilitychange', function () {
      if (document.hidden) stopHeroTimer();
      else startHeroTimer();
    });

    var onHeroBreakpoint = function () { applyHeroMode(); };
    if (heroMobileQuery.addEventListener) heroMobileQuery.addEventListener('change', onHeroBreakpoint);
    else if (heroMobileQuery.addListener) heroMobileQuery.addListener(onHeroBreakpoint);
  }

  /* ---------- mobile menu ---------- */
  var toggle = document.getElementById('menuToggle');
  var nav = document.getElementById('nav');

  function closeMenu() {
    if (!nav || !toggle) return;
    nav.classList.remove('open');
    toggle.setAttribute('aria-expanded', 'false');
    toggle.setAttribute('aria-label', 'Buka menu');
  }

  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', String(open));
      toggle.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
    });

    nav.addEventListener('click', function (e) {
      if (e.target.closest('a')) closeMenu();
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeMenu();
    });
  }

  /* ---------- active nav link on scroll ---------- */
  var navLinks = Array.prototype.slice.call(document.querySelectorAll('.nav a[href^="#"]'));
  var sections = navLinks
    .map(function (link) { return document.querySelector(link.getAttribute('href')); })
    .filter(Boolean);

  if ('IntersectionObserver' in window && sections.length) {
    var navObserver = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        navLinks.forEach(function (link) {
          link.classList.toggle('active', link.getAttribute('href') === '#' + entry.target.id);
        });
      });
    }, { rootMargin: '-45% 0px -50% 0px', threshold: 0 });
    sections.forEach(function (s) { navObserver.observe(s); });
  }

  /* ---------- scroll reveal ---------- */
  var revealEls = Array.prototype.slice.call(document.querySelectorAll('.reveal'));
  if ('IntersectionObserver' in window && !reduceMotion) {
    var revealObserver = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-in');
          revealObserver.unobserve(entry.target);
        }
      });
    }, { rootMargin: '0px 0px -10% 0px', threshold: 0.12 });
    revealEls.forEach(function (el) { revealObserver.observe(el); });
  } else {
    revealEls.forEach(function (el) { el.classList.add('is-in'); });
  }

  /* ---------- jam operasional: status buka/tutup ---------- */
  var hoursStatus = document.getElementById('hoursStatus');
  var hoursStatusText = document.getElementById('hoursStatusText');
  if (hoursStatus && hoursStatusText) {
    var now = new Date();
    var day = now.getDay(); // 0 = Minggu
    var minutes = now.getHours() * 60 + now.getMinutes();

    // jadwal dari database (di-inject oleh partial hours)
    var schedule = Array.isArray(window.__operatingHours) ? window.__operatingHours : [];

    function toMinutes(t) {
      var parts = String(t || '00:00').split(':');
      return (parseInt(parts[0], 10) || 0) * 60 + (parseInt(parts[1], 10) || 0);
    }

    // cari baris yang berlaku hari ini
    var today = null;
    for (var i = 0; i < schedule.length; i++) {
      var row = schedule[i];
      var days = Array.isArray(row.days) ? row.days.map(Number) : [];
      if (!days.length || days.indexOf(day) !== -1) { today = row; break; }
    }

    var isOpen = false;
    var label = 'Buka setiap hari';

    // Penutupan dari admin (libur / maintenance).
    var closures = Array.isArray(window.__gymClosures) ? window.__gymClosures : [];
    var pad = function (n) { return (n < 10 ? '0' : '') + n; };
    var todayKey = now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate());

    var activeClosure = null;
    for (var c = 0; c < closures.length; c++) {
      var cl = closures[c];
      if (!cl.start || !cl.end) continue;
      if (todayKey < cl.start || todayKey > cl.end) continue;

      if (cl.all_day) { activeClosure = cl; break; }

      var cs = toMinutes(cl.start_time);
      var ce = toMinutes(cl.end_time);
      if (minutes >= cs && minutes < ce) { activeClosure = cl; break; }
    }

    if (activeClosure) {
      hoursStatus.classList.add('is-closed');
      hoursStatusText.textContent = 'Tutup — ' + activeClosure.title;
      return;
    }

    if (today) {
      var openAt = toMinutes(today.open);
      var closeAt = toMinutes(today.close);
      isOpen = minutes >= openAt && minutes < closeAt;

      if (isOpen) {
        label = 'Sedang buka sekarang';
      } else if (minutes < openAt) {
        label = 'Sedang tutup — buka hari ini ' + String(today.open).replace(':', '.');
      } else {
        label = 'Sedang tutup — buka besok ' + String(today.open).replace(':', '.');
      }
    }

    hoursStatus.classList.toggle('is-closed', !isOpen);
    hoursStatusText.textContent = label;
  }

  /* ---------- fasilitas: slider ---------- */
  var facTrack = document.getElementById('facTrack');
  var facDots = document.getElementById('facDots');
  var facPrev = document.getElementById('facPrev');
  var facNext = document.getElementById('facNext');
  var facSlider = document.getElementById('facSlider');
  var facCurrent = document.getElementById('facCurrent');

  if (facTrack && facDots) {
    var facSlides = Array.prototype.slice.call(facTrack.querySelectorAll('.fac-slide'));
    var facIndex = 0;
    var facDotEls = [];

    // Coverflow hanya dipakai kalau layar cukup lebar untuk menampung
    // slide besar + kartu bertumpuk di kiri/kanan.
    var FAC_COVERFLOW_MIN = 1200;

    function facIsCoverflow() {
      return window.innerWidth >= FAC_COVERFLOW_MIN;
    }

    // Jumlah slide per layar dibaca dari CSS (--fac-per) supaya breakpoint
    // hanya didefinisikan sekali di stylesheet.
    function facPerView() {
      var raw = window.getComputedStyle(facSlider).getPropertyValue('--fac-per');
      var n = parseInt(raw, 10);
      return isNaN(n) || n < 1 ? 1 : n;
    }

    function facMaxIndex() {
      // Coverflow menampilkan kartu melingkar, jadi semua slide bisa jadi aktif.
      if (facIsCoverflow()) return Math.max(0, facSlides.length - 1);
      return Math.max(0, facSlides.length - facPerView());
    }

    function facPad(n) {
      return n < 10 ? '0' + n : String(n);
    }

    function facBuildDots() {
      facDots.innerHTML = '';
      facDotEls = [];

      var total = facMaxIndex() + 1;

      for (var i = 0; i < total; i++) {
        var dot = document.createElement('button');
        dot.type = 'button';
        dot.className = 'fac-dot';
        dot.setAttribute('aria-label', 'Ke foto ' + (i + 1));
        dot.dataset.index = String(i);
        dot.addEventListener('click', function () {
          facGo(parseInt(this.dataset.index, 10));
        });
        facDots.appendChild(dot);
        facDotEls.push(dot);
      }
    }

    // Posisi kartu pada mode coverflow: kartu aktif digeser sedikit ke kiri,
    // kartu lain mengecil dan blur di belakangnya. Jarak dihitung melingkar
    // supaya kartu selalu ada di kedua sisi (termasuk di slide pertama/akhir).
    function facLayoutCoverflow() {
      var n = facSlides.length;
      var step = 0.54;      // jarak antar kartu (fraksi lebar slide)
      var shrink = 0.30;    // pengurangan skala per langkah
      var baseShift = -18;  // kartu aktif tidak pas di tengah, agak ke kiri (%)
      var maxDist = 2;

      facSlides.forEach(function (slide, i) {
        var d = i - facIndex;

        if (n > 1) {
          if (d > n / 2) d -= n;
          if (d < -n / 2) d += n;
        }

        var dist = Math.abs(d);
        var scale = Math.max(0.5, 1 - dist * shrink);
        var x = baseShift + d * step * 100;

        slide.style.setProperty('--fac-x', x + '%');
        slide.style.setProperty('--fac-scale', String(scale));
        slide.style.zIndex = String(100 - dist);
        slide.classList.toggle('is-active', d === 0);
        slide.classList.toggle('is-far', dist > maxDist);
        slide.setAttribute('aria-hidden', d === 0 ? 'false' : 'true');
        slide.dataset.facIndex = String(i);
      });
    }

    function facLayoutTrack() {
      var slide = facSlides[0];
      if (!slide) return;

      var gap = parseFloat(window.getComputedStyle(facTrack).columnGap || 14) || 14;
      var step = slide.getBoundingClientRect().width + gap;

      facTrack.style.transform = 'translate3d(' + (-facIndex * step) + 'px, 0, 0)';

      facSlides.forEach(function (s, i) {
        // Bersihkan sisa gaya coverflow supaya kartu kembali ke ukuran penuh.
        s.style.removeProperty('--fac-x');
        s.style.removeProperty('--fac-scale');
        s.style.opacity = '';
        s.style.zIndex = '';
        s.classList.toggle('is-active', i === facIndex);
        s.classList.remove('is-far');
        s.removeAttribute('aria-hidden');
      });
    }

    function facGo(index) {
      var max = facMaxIndex();
      facIndex = Math.min(Math.max(index, 0), max);

      var coverflow = facIsCoverflow();
      facSlider.classList.toggle('is-coverflow', coverflow);

      if (coverflow) {
        facLayoutCoverflow();
      } else {
        facLayoutTrack();
      }

      facDotEls.forEach(function (dot, i) {
        var on = i === facIndex;
        dot.classList.toggle('is-active', on);
        if (on) {
          dot.setAttribute('aria-current', 'true');
        } else {
          dot.removeAttribute('aria-current');
        }
      });

      if (facCurrent) facCurrent.textContent = facPad(facIndex + 1);
      if (facPrev) facPrev.disabled = facIndex <= 0;
      if (facNext) facNext.disabled = facIndex >= max;
    }

    facBuildDots();

    if (facPrev) facPrev.addEventListener('click', function () { facGo(facIndex - 1); });
    if (facNext) facNext.addEventListener('click', function () { facGo(facIndex + 1); });

    // Geser dengan pointer (mouse & sentuh) — satu implementasi untuk keduanya.
    var dragStartX = null;
    var dragDelta = 0;
    var dragging = false;
    var suppressClick = false;

    facTrack.addEventListener('pointerdown', function (e) {
      if (e.pointerType === 'mouse' && e.button !== 0) return;
      dragStartX = e.clientX;
      dragDelta = 0;
      dragging = true;
      if (!facIsCoverflow()) facTrack.style.transition = 'none';
    });

    facTrack.addEventListener('pointermove', function (e) {
      if (!dragging || dragStartX === null) return;
      dragDelta = e.clientX - dragStartX;
      if (Math.abs(dragDelta) > 6) facTrack.style.cursor = 'grabbing';
    });

    function facEndDrag() {
      if (!dragging) return;
      dragging = false;
      facTrack.style.transition = '';
      facTrack.style.cursor = '';

      var threshold = Math.max(40, facTrack.clientWidth * 0.08);
      var moved = Math.abs(dragDelta) > 6;
      suppressClick = moved;

      if (Math.abs(dragDelta) > threshold) {
        facGo(facIndex + (dragDelta < 0 ? 1 : -1));
      } else {
        facGo(facIndex);
      }

      dragStartX = null;
      dragDelta = 0;
    }

    facTrack.addEventListener('pointerup', facEndDrag);
    facTrack.addEventListener('pointercancel', facEndDrag);
    facTrack.addEventListener('pointerleave', facEndDrag);

    // Coverflow: klik kartu di belakang untuk menjadikannya aktif.
    facTrack.addEventListener('click', function (e) {
      if (suppressClick) {
        suppressClick = false;
        e.preventDefault();
        e.stopPropagation();
        return;
      }

      if (!facIsCoverflow()) return;

      var slide = e.target.closest ? e.target.closest('.fac-slide') : null;
      if (!slide || slide.classList.contains('is-active')) return;

      var idx = parseInt(slide.dataset.facIndex, 10);
      if (isNaN(idx)) return;

      e.preventDefault();
      e.stopPropagation();
      facGo(idx);
    }, true);

    // Keyboard: panah kiri/kanan saat fokus ada di dalam slider.
    if (facSlider) {
      facSlider.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowRight') { e.preventDefault(); facGo(facIndex + 1); }
        if (e.key === 'ArrowLeft') { e.preventDefault(); facGo(facIndex - 1); }
        if (e.key === 'Home') { e.preventDefault(); facGo(0); }
        if (e.key === 'End') { e.preventDefault(); facGo(facMaxIndex()); }
      });
    }

    var facResizeTimer = null;
    var facLastPer = facPerView();
    var facLastCoverflow = facIsCoverflow();

    window.addEventListener('resize', function () {
      window.clearTimeout(facResizeTimer);
      facResizeTimer = window.setTimeout(function () {
        var per = facPerView();
        var coverflow = facIsCoverflow();

        // Jumlah titik berubah saat breakpoint berganti.
        if (per !== facLastPer || coverflow !== facLastCoverflow) {
          facLastPer = per;
          facLastCoverflow = coverflow;
          facBuildDots();
        }

        facGo(facIndex);
      }, 120);
    });

    facGo(0);
  }

  /* ---------- FAQ ---------- */
  var faqItems = Array.prototype.slice.call(document.querySelectorAll('.faq-item'));
  faqItems.forEach(function (item) {
    var btn = item.querySelector('.faq-q');
    if (!btn) return;
    btn.addEventListener('click', function () {
      var willOpen = !item.classList.contains('open');
      faqItems.forEach(function (other) {
        other.classList.remove('open');
        var otherBtn = other.querySelector('.faq-q');
        if (otherBtn) otherBtn.setAttribute('aria-expanded', 'false');
      });
      if (willOpen) {
        item.classList.add('open');
        btn.setAttribute('aria-expanded', 'true');
      }
    });
  });

  /* ---------- gallery lightbox ---------- */
  var lightbox = document.getElementById('lightbox');
  var lightboxImg = document.getElementById('lightboxImg');
  var lightboxClose = document.getElementById('lightboxClose');
  var galleryItems = Array.prototype.slice.call(document.querySelectorAll('[data-full]'));
  var lastFocused = null;

  function openLightbox(src, alt, cap) {
    if (!lightbox || !lightboxImg) return;
    lastFocused = document.activeElement;
    lightboxImg.src = src;
    lightboxImg.alt = alt || 'Pratinjau foto';
    var capEl = document.getElementById('lightboxCap');
    if (capEl) capEl.textContent = cap || 'Gambar Referensi';
    lightbox.classList.add('open');
    lightbox.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    if (lightboxClose) lightboxClose.focus();
  }

  function closeLightbox() {
    if (!lightbox) return;
    lightbox.classList.remove('open');
    lightbox.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
    if (lastFocused && lastFocused.focus) lastFocused.focus();
  }

  galleryItems.forEach(function (item) {
    item.addEventListener('click', function () {
      var img = item.querySelector('img');
      openLightbox(
        item.getAttribute('data-full'),
        img ? img.alt : '',
        item.getAttribute('data-cap')
      );
    });
  });

  if (lightboxClose) lightboxClose.addEventListener('click', closeLightbox);
  if (lightbox) {
    lightbox.addEventListener('click', function (e) {
      if (e.target === lightbox) closeLightbox();
    });
  }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && lightbox && lightbox.classList.contains('open')) closeLightbox();
  });

  /* ---------- footer year ---------- */
  var year = document.getElementById('year');
  if (year) year.textContent = String(new Date().getFullYear());
})();
