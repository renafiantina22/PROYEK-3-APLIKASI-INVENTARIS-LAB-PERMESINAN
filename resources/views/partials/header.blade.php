@php
  $user = auth()->user();
  $displayName = $user?->name ?? 'Pengguna';
  $cleanName = trim((string) preg_replace('/^(Dr\.|Prof\.|Ir\.)\s*/i', '', explode(',', $displayName)[0]));
  $parts = preg_split('/\s+/', $cleanName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
  $initials = count($parts) >= 2
      ? strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1))
      : strtoupper(substr($cleanName, 0, 2) ?: 'IL');
  $roleLabel = $user?->peran?->nama ?? match ($user?->tipe_akun) {
      'admin' => 'Admin',
      'plp_teknisi' => 'PLP / Teknisi',
      'kalab' => 'Kalab',
      'peminjam' => 'Peminjam',
      default => 'Staf Lab',
  };
  $logoutUrl = \Illuminate\Support\Facades\Route::has('logout') ? route('logout') : '#';
@endphp

<header class="shell-header">
  <button id="sidebar-menu-toggle" type="button" class="shell-menu-btn" aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/></svg>
  </button>

  <div class="shell-title-slot">
    <h1 id="page-title" class="page-title">@yield('page_title', 'Dashboard')</h1>
  </div>

  <div id="header-action-container" class="shell-actions-slot">
    @yield('header_actions')
  </div>

  @if (!request()->routeIs('perawatan.jadwal.*'))
  <button type="button" id="nav-search-btn" class="nav-search-trigger" aria-label="Cari menu" aria-keyshortcuts="Control+K Meta+K">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
    <span class="nav-search-placeholder">Cari menu…</span>
    <kbd class="nav-search-kbd">Ctrl K</kbd>
  </button>
  @endif

@if (!request()->routeIs('perawatan.jadwal.*'))
  <div class="account-menu-wrap" id="account-menu-wrap">
    <button type="button" id="account-menu-btn" class="account-menu-btn" aria-label="Menu akun" aria-expanded="false">
      <span class="avatar avatar-32 avatar-bg-green" aria-hidden="true">{{ $initials }}</span>
    </button>
    <div id="account-menu-dropdown" class="account-menu-dropdown hidden" role="menu">
      <div class="account-menu-header">
        <span class="avatar avatar-40 avatar-bg-green" aria-hidden="true">{{ $initials }}</span>
        <div class="account-menu-identity">
          <p class="account-menu-name">{{ $displayName }}</p>
          <p class="account-menu-role">{{ $roleLabel }} · Lab Permesinan</p>
        </div>
      </div>
      <div class="account-menu-sep" role="separator"></div>
      <form method="POST" action="{{ $logoutUrl }}">
        @csrf
        <button type="submit" class="account-menu-item" role="menuitem">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
          <span>Keluar</span>
        </button>
      </form>
    </div>
  </div>
  @endif
</header>
