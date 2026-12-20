<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <title>@yield('title', 'Dashboard') · Inventaris Lab</title>
  <link rel="icon" type="image/png" href="{{ asset('images/favicon-polban.png') }}" />
  <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" />
  <link rel="preload" href="{{ asset('fonts/inter-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin />
  <link rel="stylesheet" href="{{ asset('css/inventaris.css') }}" />
</head>
<body>
  <a href="#main-content" class="skip-link">Lewati ke konten</a>

  <div id="app-shell" class="app-shell">
    <div id="sidebar-backdrop" class="sidebar-backdrop hidden" aria-hidden="true"></div>

    @include('partials.sidebar')

    <div class="shell-body">
      @include('partials.header')

      <main class="shell-main">
        <div id="main-content" class="shell-frame" tabindex="-1">
          @yield('content')
        </div>
      </main>
    </div>
  </div>

  @include('partials.nav-search')

  <div id="toast-container" class="toast-container" aria-live="polite" aria-atomic="false">
    @if (session('success'))
      <div class="toast toast-success" role="status" data-auto-dismiss="3800">
        <svg class="toast-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
        <span class="toast-msg">{{ session('success') }}</span>
        <span class="toast-timer" style="animation-duration:3800ms;"></span>
      </div>
    @endif
    @if (session('error'))
      <div class="toast toast-error" role="status" data-auto-dismiss="4200">
        <svg class="toast-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
        <span class="toast-msg">{{ session('error') }}</span>
        <span class="toast-timer" style="animation-duration:4200ms;"></span>
      </div>
    @endif
  </div>

  <script src="{{ asset('js/shell.js') }}"></script>
  @stack('scripts')
</body>
</html>
