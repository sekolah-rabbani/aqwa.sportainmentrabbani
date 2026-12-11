@if ($paginator->hasPages())
  <nav style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap" aria-label="Navigasi halaman">
    <div style="font-size:11.5px;color:var(--mut)">
      Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}
    </div>

    <div style="display:flex;gap:5px;flex-wrap:wrap">
      @if ($paginator->onFirstPage())
        <span class="mb-btn mb-btn-ghost mb-btn-sm" style="opacity:.45;cursor:not-allowed">&lsaquo;</span>
      @else
        <a class="mb-btn mb-btn-ghost mb-btn-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">&lsaquo;</a>
      @endif

      @foreach ($elements as $element)
        @if (is_string($element))
          <span class="mb-btn mb-btn-ghost mb-btn-sm" style="opacity:.45;cursor:not-allowed">{{ $element }}</span>
        @endif

        @if (is_array($element))
          @foreach ($element as $page => $url)
            @if ($page == $paginator->currentPage())
              <span class="mb-btn mb-btn-yellow mb-btn-sm">{{ $page }}</span>
            @else
              <a class="mb-btn mb-btn-ghost mb-btn-sm" href="{{ $url }}">{{ $page }}</a>
            @endif
          @endforeach
        @endif
      @endforeach

      @if ($paginator->hasMorePages())
        <a class="mb-btn mb-btn-ghost mb-btn-sm" href="{{ $paginator->nextPageUrl() }}" rel="next">&rsaquo;</a>
      @else
        <span class="mb-btn mb-btn-ghost mb-btn-sm" style="opacity:.45;cursor:not-allowed">&rsaquo;</span>
      @endif
    </div>
  </nav>
@endif
