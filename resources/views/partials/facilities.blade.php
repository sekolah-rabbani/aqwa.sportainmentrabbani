<section class="fac reveal" id="fasilitas" aria-label="Fasilitas">
    <div class="fac-head">
      <div>
        <p class="kicker">Fasilitas</p>
        <h2 class="section-heading">Ruang latihan yang bikin betah</h2>
      </div>
      <p class="section-sub">
        Bukan cuma alat lengkap &mdash; suasananya juga dijaga. Geser fotonya untuk lihat
        isi AQWA dari dalam.
      </p>
    </div>

    <div class="fac-slider" id="facSlider">
      <div class="fac-viewport">
        <div class="fac-track" id="facTrack">
          @foreach ($facilities as $facility)
            <figure class="fac-slide">
              <button class="fac-zoom" type="button"
                      data-full="{{ $facility->image_url }}"
                      data-cap="{{ $facility->lightbox_caption }}"
                      aria-label="Perbesar foto {{ $facility->label }}">
                <img src="{{ $facility->image_url }}" alt="{{ $facility->image_alt ?: $facility->label }}" loading="lazy">
                <span class="fac-zoom-icon" aria-hidden="true">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/><path d="M11 8v6"/><path d="M8 11h6"/></svg>
                </span>
              </button>
              <figcaption class="fac-cap">
                <span class="fac-cap-tag">{{ $facility->label }}</span>
                @if ($facility->caption)
                  <span class="fac-cap-text">{{ $facility->caption }}</span>
                @endif
              </figcaption>
            </figure>
          @endforeach
        </div>
      </div>

      <button class="fac-arrow fac-prev" id="facPrev" type="button" aria-label="Foto sebelumnya">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
      </button>
      <button class="fac-arrow fac-next" id="facNext" type="button" aria-label="Foto berikutnya">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
      </button>

      <div class="fac-dots" id="facDots" role="tablist" aria-label="Pilih foto fasilitas"></div>
    </div>

    @if ($facilityTags->count())
      <ul class="fac-chips" aria-label="Daftar fasilitas">
        @foreach ($facilityTags as $tag)
          <li>{{ $tag->name }}</li>
        @endforeach
      </ul>
    @endif
  </section>
