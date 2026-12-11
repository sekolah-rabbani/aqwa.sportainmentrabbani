<!-- ============ HERO (carousel) ============ -->
  <div class="hero-wrap">
  <section class="hero" id="hero" aria-label="AQWA Gym & Fitness Center">
    <div class="hero-slides" aria-live="polite">

      @foreach ($heroSlides as $slide)
        @if ($slide->is_banner)
          {{-- slide banner: seluruh slide jadi link --}}
          <a class="hero-slide hero-banner" data-type="banner"
             href="{{ $slide->link_url ?: '#' }}"
             @if ($slide->link_url) target="_blank" rel="noopener" @endif
             aria-label="{{ $slide->link_aria_label ?: $slide->image_alt }}">
            <img src="{{ $slide->image_url }}" alt="{{ $slide->image_alt }}">
          </a>
        @else
          {{-- slide foto + teks --}}
          <div class="hero-slide {{ $loop->first ? 'is-active' : '' }}" data-type="photo">
            <img class="hero-img" src="{{ $slide->image_url }}" alt="{{ $slide->image_alt }}" @if ($loop->first) fetchpriority="high" @endif>
            <div class="hero-scrim"></div>
            <div class="hero-copy">
              @if ($slide->eyebrow)
                <p class="eyebrow">{{ $slide->eyebrow }}</p>
              @endif
              <h1 class="hero-title">
                @if ($slide->heading_line_1)<span>{{ $slide->heading_line_1 }}</span>@endif
                @if ($slide->heading_line_2)<span>{{ $slide->heading_line_2 }}</span>@endif
              </h1>
              @if ($slide->blurb)
                <p class="hero-blurb">{{ $slide->blurb }}</p>
              @endif
              @if ($slide->primary_label || $slide->secondary_label)
                <div class="hero-btns">
                  @if ($slide->primary_label)
                    <a class="btn btn-solid" href="{{ $slide->primary_url ?: '#' }}">{{ $slide->primary_label }}</a>
                  @endif
                  @if ($slide->secondary_label)
                    <a class="btn btn-line" href="{{ $slide->secondary_url ?: '#' }}" target="_blank" rel="noopener">{{ $slide->secondary_label }}</a>
                  @endif
                </div>
              @endif
              <p class="hero-loc">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.1-7-11.5a7 7 0 0 1 14 0C19 14.9 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                <span>{{ config('aqwa.address') }}</span>
              </p>
            </div>
          </div>
        @endif
      @endforeach
    </div>
  </section>

  @if ($heroSlides->count() > 1)
    <div class="hero-nav">
      <button class="hero-arrow" id="heroPrev" type="button" aria-label="Slide sebelumnya">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
      </button>
      <div class="hero-dots" id="heroDots" role="tablist" aria-label="Pilih slide">
        @foreach ($heroSlides as $slide)
          <button class="hero-dot {{ $loop->first ? 'is-active' : '' }}" type="button" role="tab"
                  aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                  aria-label="Slide {{ $loop->iteration }}"></button>
        @endforeach
      </div>
      <button class="hero-arrow" id="heroNext" type="button" aria-label="Slide berikutnya">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
      </button>
    </div>
  @endif
  </div>
