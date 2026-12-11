<section class="programs" id="program" aria-label="Program latihan">
    <div class="section-head">
      <div>
        <p class="kicker">Program</p>
        <h2 class="section-heading">Pilih sesuai tujuanmu</h2>
      </div>
      <p class="section-sub">Setiap member dapat arahan program dengan akses coach langsung. Pemula tetap dapat pendampingan dari nol.</p>
    </div>

    <div class="program-grid">
      @foreach ($programs as $program)
        <article class="program-card reveal" style="--d:{{ $loop->index * 0.08 }}s">
          <span class="program-tag">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
          <h3>{{ $program->name }}</h3>
          @if ($program->description)
            <p class="program-desc">{{ $program->description }}</p>
          @endif
          @if ($program->items->count())
            <ul class="program-list">
              @foreach ($program->items as $item)
                <li>
                  {{ $item->activity }}@if ($item->reps) &middot; {{ $item->reps }}@endif
                </li>
              @endforeach
            </ul>
          @endif
        </article>
      @endforeach
    </div>
  </section>
