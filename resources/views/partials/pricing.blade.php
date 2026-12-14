@php
    $membershipPlans = $plans->where('type', 'membership')->values();
    $visitPlans = $plans->where('type', 'visit')->values();
    $promoEnd = $plans->filter(fn ($p) => $p->is_promo_active && $p->promo_ends_at)->min('promo_ends_at');
@endphp

<section class="pricing" id="harga" aria-label="Harga membership">
    <div class="section-head">
      <div>
        <p class="kicker">Harga</p>
        <h2 class="section-heading">Paket sederhana, tanpa ribet</h2>
      </div>
      <p class="section-sub">
        Semua paket membership dapat akses penuh jam operasional, akses coach langsung, dan
        seluruh fasilitas. Bedanya cuma durasi dan harga per bulan.
      </p>
    </div>

    @if ($promoEnd)
      <p class="promo-flag">
        <span class="promo-flag-dot" aria-hidden="true"></span>
        Harga promo berlaku sampai
        <strong>{{ $promoEnd->locale('id')->translatedFormat('j F Y') }}</strong>
      </p>
    @endif

    {{-- ---------- paket per visit (bukan membership) ---------- --}}
    @foreach ($visitPlans as $plan)
      <article class="visit-card reveal">
        <div class="visit-main">
          <p class="visit-tag">Tanpa membership</p>
          <h3 class="visit-name">{{ $plan->name }}</h3>
          <p class="visit-desc">{{ $plan->description }}</p>
        </div>

        <div class="visit-price">
          @if ($plan->is_promo_active)
            <p class="price-was">
              <span class="price-strike">Rp{{ number_format($plan->normal_price, 0, ',', '.') }}</span>
              <span class="price-save">Hemat {{ $plan->discount_percent }}%</span>
            </p>
          @endif
          <p class="price">
            <span class="rp">Rp</span>{{ number_format($plan->effective_price, 0, ',', '.') }}
          </p>
          <p class="price-unit">{{ $plan->price_unit_label }}</p>
        </div>

        <div class="visit-cta">
          <a class="btn btn-ghost btn-sm"
             href="{{ route('checkout.index', ['plan' => $plan->code]) }}">
            Pesan Per Visit
          </a>
          <p class="visit-note">Pilih tanggal kunjungan saat checkout.</p>
        </div>
      </article>
    @endforeach

    {{-- ---------- paket membership ---------- --}}
    <div class="price-grid">
      @foreach ($membershipPlans as $plan)
        <article class="price-card reveal {{ $plan->is_popular ? 'is-popular' : '' }}" style="--d:{{ $loop->index * 0.08 }}s">
          @if ($plan->is_popular)
            <span class="popular-badge">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l2.9 6.3 6.9.8-5.1 4.7 1.4 6.8L12 17.3 5.9 20.6l1.4-6.8L2.2 9.1l6.9-.8z"/></svg>
              Paling populer
            </span>
          @endif

          <h3>{{ $plan->name }}</h3>

          @if ($plan->is_promo_active)
            <p class="price-was">
              <span class="price-strike">Rp{{ number_format($plan->normal_price, 0, ',', '.') }}</span>
              <span class="price-save">Hemat {{ $plan->discount_percent }}%</span>
            </p>
          @else
            <p class="price-was price-was--empty" aria-hidden="true"></p>
          @endif

          <p class="price">
            <span class="rp">Rp</span>{{ number_format($plan->effective_price, 0, ',', '.') }}
          </p>
          <p class="price-unit">
            {{ $plan->duration_label }}
            <span class="price-permonth">&asymp; Rp{{ number_format($plan->price_per_month, 0, ',', '.') }}/bulan</span>
          </p>

          <p class="price-sub">{{ $plan->description }}</p>

          <ul class="price-list">
            @foreach ($plan->features ?? [] as $feature)
              <li>{{ $feature }}</li>
            @endforeach
          </ul>

          <a class="btn btn-block btn-blink"
             style="--blink-delay:{{ $loop->index * 0.45 }}s"
             href="{{ route('checkout.index', ['plan' => $plan->code]) }}">
            Gabung Sekarang
          </a>
        </article>
      @endforeach
    </div>

    <p class="price-foot">
      Harga coret adalah harga normal di luar masa promo. Belum yakin?
      <a href="https://wa.me/{{ config('aqwa.whatsapp') }}?text={{ urlencode('Halo AQWA, saya mau tanya-tanya soal membership.') }}" target="_blank" rel="noopener">Tanya admin dulu</a>
      &mdash; gratis, tanpa harus langsung daftar.
    </p>
  </section>
