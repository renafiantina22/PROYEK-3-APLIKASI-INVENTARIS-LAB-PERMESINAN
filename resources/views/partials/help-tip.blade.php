@php
  $helpLabel = $label ?? 'Bantuan penggunaan';
  $helpTitle = $title ?? 'Panduan Penggunaan';
  $helpSteps = is_array($steps ?? null) ? array_values($steps) : [];
@endphp
<button
  type="button"
  class="help-tip-btn {{ $class ?? '' }}"
  aria-label="{{ $helpLabel }}"
  aria-expanded="false"
  data-help-trigger
  data-help-title="{{ $helpTitle }}"
  data-help-text="{{ $text }}"
  data-help-steps="{{ json_encode($helpSteps) }}"
>
  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
</button>
