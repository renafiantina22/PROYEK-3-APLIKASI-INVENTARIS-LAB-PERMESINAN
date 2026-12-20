<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <title>@yield('title', 'Portal Peminjaman') · Inventaris Lab</title>
  <link rel="icon" type="image/png" href="{{ asset('images/favicon-polban.png') }}" />
  <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" />
  <link rel="preload" href="{{ asset('fonts/inter-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin />
  <link rel="stylesheet" href="{{ asset('css/inventaris.css') }}" />
</head>
<body>
  <div class="pm-portal">
    @yield('content')
  </div>

  <div id="toast-container" class="toast-container" aria-live="polite" aria-atomic="false">
    @if (session('success'))
      <div class="toast toast-success" role="status" data-auto-dismiss="3800">
        <span class="toast-msg">{{ session('success') }}</span>
        <span class="toast-timer" style="animation-duration:3800ms;"></span>
      </div>
    @endif
    @if (session('error'))
      <div class="toast toast-error" role="status" data-auto-dismiss="4200">
        <span class="toast-msg">{{ session('error') }}</span>
        <span class="toast-timer" style="animation-duration:4200ms;"></span>
      </div>
    @endif
  </div>

  <script src="{{ asset('js/shell.js') }}"></script>
  @stack('scripts')
</body>
</html>
