@if ($paginator->hasPages())
  @php
    $current = $paginator->currentPage();
    $last = $paginator->lastPage();
    $itemLabel = $label ?? 'data';

    if ($last <= 7) {
        $pages = range(1, $last);
    } elseif ($current <= 3) {
        $pages = [1, 2, 3, 4, '...', $last];
    } elseif ($current >= $last - 2) {
        $pages = [1, '...', $last - 3, $last - 2, $last - 1, $last];
    } else {
        $pages = [1, '...', $current - 1, $current, $current + 1, '...', $last];
    }
  @endphp

  <nav class="inv-pagination" role="navigation" aria-label="Navigasi halaman">
    <p class="inv-pagination-summary">
      Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} {{ $itemLabel }}
    </p>

    <ul class="inv-pagination-list">
      {{-- Tombol Sebelumnya --}}
      <li>
        @if ($paginator->onFirstPage())
          <span class="inv-page-btn is-disabled" aria-disabled="true" aria-label="Halaman sebelumnya">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
              <path d="M10 3.5L5.5 8L10 12.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </span>
        @else
          <a class="inv-page-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
              <path d="M10 3.5L5.5 8L10 12.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </a>
        @endif
      </li>

      {{-- Nomor Halaman --}}
      @foreach ($pages as $page)
        <li>
          @if ($page === '...')
            <span class="inv-page-ellipsis" aria-hidden="true">...</span>
          @elseif ($page === $current)
            <span class="inv-page-btn is-active" aria-current="page">{{ $page }}</span>
          @else
            <a class="inv-page-btn" href="{{ $paginator->url($page) }}">{{ $page }}</a>
          @endif
        </li>
      @endforeach

      {{-- Tombol Berikutnya --}}
      <li>
        @if ($paginator->hasMorePages())
          <a class="inv-page-btn" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
              <path d="M6 3.5L10.5 8L6 12.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </a>
        @else
          <span class="inv-page-btn is-disabled" aria-disabled="true" aria-label="Halaman berikutnya">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
              <path d="M6 3.5L10.5 8L6 12.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </span>
        @endif
      </li>
    </ul>
  </nav>
@endif
