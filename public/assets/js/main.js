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

  /* ---------- count-up stat numbers ---------- */
  var counters = Array.prototype.slice.call(document.querySelectorAll('[data-count]'));
  if ('IntersectionObserver' in window && counters.length && !reduceMotion) {
    var countObserver = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var el = entry.target;
        var target = parseInt(el.getAttribute('data-count'), 10);
        var suffix = el.getAttribute('data-suffix') || '';
        var start = null;
        var duration = 1100;

        function step(ts) {
          if (start === null) start = ts;
          var progress = Math.min((ts - start) / duration, 1);
          var eased = 1 - Math.pow(1 - progress, 3);
          el.textContent = Math.round(target * eased) + suffix;
          if (progress < 1) requestAnimationFrame(step);
        }

        requestAnimationFrame(step);
        countObserver.unobserve(el);
      });
    }, { threshold: 0.6 });
    counters.forEach(function (el) { countObserver.observe(el); });
  }

  /* ---------- fasilitas: accordion + slideshow ---------- */
  var accItems = Array.prototype.slice.call(document.querySelectorAll('.acc-item'));
  var slides = Array.prototype.slice.call(document.querySelectorAll('.slide'));

  function activateAcc(item, index) {
    accItems.forEach(function (el) {
      var on = el === item;
      el.classList.toggle('active', on);
      el.setAttribute('aria-selected', String(on));
    });
    slides.forEach(function (slide, i) {
      slide.classList.toggle('active', i === index);
    });
  }

  accItems.forEach(function (item) {
    var index = parseInt(item.getAttribute('data-slide'), 10) || 0;
    var activate = function () { activateAcc(item, index); };
    item.addEventListener('click', activate);
    item.addEventListener('mouseenter', activate);
    item.addEventListener('focus', activate);
  });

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

  /* ---------- testimonials dots (mobile) ---------- */
  var testiGrid = document.getElementById('testiGrid');
  var testiDots = document.getElementById('testiDots');
  if (testiGrid && testiDots) {
    var cards = Array.prototype.slice.call(testiGrid.querySelectorAll('.testi-card'));
    var dots = Array.prototype.slice.call(testiDots.querySelectorAll('.testi-dot'));

    dots.forEach(function (dot, i) {
      dot.addEventListener('click', function () {
        if (!cards[i]) return;
        testiGrid.scrollTo({
          left: cards[i].offsetLeft - testiGrid.offsetLeft,
          behavior: reduceMotion ? 'auto' : 'smooth'
        });
      });
    });

    if ('IntersectionObserver' in window) {
      var dotObserver = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          var idx = cards.indexOf(entry.target);
          dots.forEach(function (d, i) { d.classList.toggle('active', i === idx); });
        });
      }, { root: testiGrid, threshold: 0.6 });
      cards.forEach(function (c) { dotObserver.observe(c); });
    }
  }

  /* ---------- gallery lightbox ---------- */
  var lightbox = document.getElementById('lightbox');
  var lightboxImg = document.getElementById('lightboxImg');
  var lightboxClose = document.getElementById('lightboxClose');
  var galleryItems = Array.prototype.slice.call(document.querySelectorAll('.gallery-item, .promo-zoom, .banner-zoom'));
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
