<section class="fac reveal" id="fasilitas" aria-label="Fasilitas">
    @php $facilityTotal = $facilities->count(); @endphp

    <div class="fac-head">
      <div class="fac-head-main">
        <p class="kicker">Fasilitas</p>
        <h2 class="section-heading">Ruang latihan yang bikin betah</h2>
      </div>

      <div class="fac-head-side">
        <p class="section-sub">
          Bukan cuma alat lengkap &mdash; suasananya juga dijaga. Geser fotonya untuk lihat
          isi AQWA dari dalam.
        </p>

        @if ($facilityTotal)
          <div class="fac-tools">
            <p class="fac-count" aria-live="polite" aria-atomic="true">
              <b id="facCurrent">01</b>
              <span class="fac-count-sep" aria-hidden="true">/</span>
              <span>{{ str_pad((string) $facilityTotal, 2, '0', STR_PAD_LEFT) }}</span>
            </p>

            <div class="fac-nav">
              <button class="fac-arrow" id="facPrev" type="button"
                      aria-label="Foto sebelumnya" aria-controls="facTrack">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
              </button>
              <button class="fac-arrow" id="facNext" type="button"
                      aria-label="Foto berikutnya" aria-controls="facTrack">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
              </button>
            </div>
          </div>
        @endif
      </div>
    </div>

    @if ($facilityTotal)
      <div class="fac-slider" id="facSlider" role="group"
           aria-roledescription="carousel" aria-label="Foto fasilitas AQWA">
        <div class="fac-viewport" id="facViewport">
          <div class="fac-track" id="facTrack">
            @foreach ($facilities as $facility)
              <figure class="fac-slide">
                <button class="fac-zoom" type="button"
                        data-full="{{ $facility->image_url }}"
                        data-cap="{{ $facility->lightbox_caption }}"
                        aria-label="Perbesar foto {{ $facility->label }}">
                  <img src="{{ $facility->image_url }}"
                       alt="{{ $facility->image_alt ?: $facility->label }}"
                       width="1600" height="1200" loading="lazy" decoding="async" draggable="false">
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

        <div class="fac-dots" id="facDots" role="group" aria-label="Pilih foto fasilitas"></div>
      </div>
    @endif

    @if ($facilityTags->count())
      <ul class="fac-chips" aria-label="Daftar fasilitas">
        @foreach ($facilityTags as $tag)
          <li>{{ $tag->name }}</li>
        @endforeach
      </ul>
    @endif
  </section>
