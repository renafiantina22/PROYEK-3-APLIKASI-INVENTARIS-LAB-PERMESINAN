<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <title>@yield('title', 'Masuk') · Inventaris Lab</title>
  <link rel="icon" type="image/png" href="{{ asset('images/favicon-polban.png') }}" />
  <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" />
  <link rel="preload" href="{{ asset('fonts/inter-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin />
  <link rel="stylesheet" href="{{ asset('css/inventaris.css') }}" />
</head>
<body>
  <a href="#login-main" class="skip-link">Lewati ke konten</a>

  <main class="auth-layout">
    <div aria-hidden="true" class="auth-glow"></div>

    <div id="login-main" class="auth-container">
      <div class="auth-brand-row">
        <img src="{{ asset('images/logo-polban.png') }}" alt="Logo POLBAN" class="brand-logo" />
        <div class="auth-brand-text">
          <p class="auth-brand-title">Inventaris Lab</p>
          <p class="auth-brand-sub">Jurusan Teknik Mesin</p>
        </div>
      </div>

      @yield('content')
    </div>
  </main>

  <div id="toast-container" class="toast-container" aria-live="polite" aria-atomic="false">
    @if (session('status'))
      <div class="toast toast-success" role="status" data-auto-dismiss="4000">
        <span class="toast-msg">{{ session('status') }}</span>
        <span class="toast-timer" style="animation-duration:4000ms;"></span>
      </div>
    @endif
  </div>

  <script src="{{ asset('js/shell.js') }}"></script>
  @stack('scripts')
</body>
</html>
