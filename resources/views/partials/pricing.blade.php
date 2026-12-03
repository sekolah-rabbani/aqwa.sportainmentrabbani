<section class="pricing" id="harga" aria-label="Harga membership">
    <div class="section-head">
      <div>
        <p class="kicker">Membership</p>
        <h2 class="section-heading">Paket sederhana, tanpa ribet</h2>
      </div>
      <p class="section-sub">Semua paket sudah termasuk akses penuh jam operasional dan akses coach langsung.</p>
    </div>

    <div class="price-grid">
      @foreach ($plans as $plan)
        <article class="price-card reveal {{ $plan->is_popular ? 'is-popular' : '' }}" style="--d:{{ $loop->index * 0.08 }}s">
          @if ($plan->is_popular)
            <span class="popular-badge">Paling populer</span>
          @endif
          <h3>{{ $plan->name }}</h3>
          <p class="price">
            <span class="rp">Rp</span>{{ number_format($plan->price, 0, ',', '.') }}
          </p>
          <p class="price-unit">per {{ $plan->duration_months }} bulan</p>
          <p class="price-sub">{{ $plan->description }}</p>
          <ul class="price-list">
            @foreach ($plan->features ?? [] as $feature)
              <li>{{ $feature }}</li>
            @endforeach
          </ul>
          <a class="btn {{ $plan->is_popular ? 'btn-solid' : 'btn-ghost' }} btn-block"
             href="{{ route('checkout.index', ['plan' => $plan->code]) }}">
            Pilih Paket
          </a>
        </article>
      @endforeach
    </div>

    <p class="price-foot">
      Belum yakin? <a href="https://wa.me/{{ config('aqwa.whatsapp') }}?text={{ urlencode('Halo AQWA, saya mau lihat-lihat dulu.') }}" target="_blank" rel="noopener">Chat dulu untuk lihat tempatnya</a> &mdash; gratis, tanpa harus langsung daftar.
    </p>
  </section>
