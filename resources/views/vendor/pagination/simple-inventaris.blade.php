@if ($paginator->hasPages())
  <nav class="inv-pagination inv-pagination-simple" role="navigation" aria-label="Navigasi halaman">
    <ul class="inv-pagination-list">
      <li>
        @if ($paginator->onFirstPage())
          <span class="inv-page-btn inv-page-btn-text is-disabled" aria-disabled="true">Sebelumnya</span>
        @else
          <a class="inv-page-btn inv-page-btn-text" href="{{ $paginator->previousPageUrl() }}" rel="prev">Sebelumnya</a>
        @endif
      </li>
      <li>
        @if ($paginator->hasMorePages())
          <a class="inv-page-btn inv-page-btn-text" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya</a>
        @else
          <span class="inv-page-btn inv-page-btn-text is-disabled" aria-disabled="true">Berikutnya</span>
        @endif
      </li>
    </ul>
  </nav>
@endif
