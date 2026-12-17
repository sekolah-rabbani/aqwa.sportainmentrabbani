@php
    // Foto model jam operasional: taruh di public/assets/img/model-jam-operasional.webp
    $modelFile = 'assets/img/model-jam-operasional.webp';
    $modelSrc = file_exists(public_path($modelFile))
        ? asset($modelFile)
        : asset('assets/img/hero-gym_2.webp');
@endphp

<section class="hours reveal" id="jam-operasional" aria-label="Jam operasional">
    <div class="hours-copy">
      <p class="kicker">Jam operasional</p>
      <h2 class="section-heading">Latihan kapan pun<br>kamu sempat</h2>
      <p class="hours-sub">
        Buka setiap hari. Pagi sebelum berangkat kerja, siang, atau malam setelah pulang
        &mdash; pilih waktu yang paling pas buat kamu.
      </p>

      <ul class="hours-list">
        @foreach ($operatingHours as $row)
          <li class="hours-row">
            <span class="hours-day">{{ $row->label }}</span>
            <span class="hours-time">{!! $row->time_range_html !!}</span>
          </li>
        @endforeach
      </ul>

      @if (! empty($upcomingClosures) && $upcomingClosures->count())
        <div class="hours-closures">
          <p class="hours-closures-title">Jadwal tutup terdekat</p>
          <ul>
            @foreach ($upcomingClosures as $c)
              <li>
                <strong>{{ $c->title }}</strong>
                <span>
                  {{ $c->date_range_label }}
                  &middot;
                  {{ $c->is_all_day ? 'Tutup sepanjang hari' : 'Tutup '.$c->time_range_label }}
                </span>
              </li>
            @endforeach
          </ul>
        </div>
      @endif

      <p class="hours-status" id="hoursStatus">
        <span class="hours-dot" aria-hidden="true"></span>
        <span id="hoursStatusText">Buka setiap hari</span>
      </p>
    </div>

    <figure class="hours-media">
      <img src="{{ $modelSrc }}" alt="Member AQWA sedang latihan di area beban" loading="lazy">
      <figcaption class="hours-tag">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
        Full AC &middot; Parkir gratis
      </figcaption>
    </figure>
  </section>

@push('head')
@php
    $hoursJson = $operatingHours->map(function ($r) {
        return [
            'open' => $r->open_time,
            'close' => $r->close_time,
            'days' => $r->days,
        ];
    })->values();

    // Penutupan gym (libur / maintenance) untuk status buka/tutup di JS.
    $closuresJson = collect($upcomingClosures ?? [])->map(function ($c) {
        return [
            'title' => $c->title,
            'start' => $c->start_date?->format('Y-m-d'),
            'end' => $c->end_date?->format('Y-m-d'),
            'start_time' => $c->is_all_day ? null : $c->start_time,
            'end_time' => $c->is_all_day ? null : $c->end_time,
            'all_day' => (bool) $c->is_all_day,
        ];
    })->values();
@endphp
<script>
  window.__operatingHours = @json($hoursJson);
  window.__gymClosures = @json($closuresJson);
</script>
@endpush
