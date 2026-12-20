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
      'kajur' => 'Kajur',
      'peminjam' => 'Peminjam',
      default => 'Staf Lab',
  };
  $routeHref = fn (string $name) => \Illuminate\Support\Facades\Route::has($name) ? route($name) : '#';
@endphp

<aside id="sidebar" class="sidebar" aria-label="Sidebar">
  <div class="sidebar-inner">
    <div class="sidebar-top">
      <div class="sidebar-brand-wrap">
        <img src="{{ asset('images/logo-polban.png') }}" alt="Logo POLBAN" class="brand-logo brand-logo-sm" />
        <p class="sidebar-brand">Inventaris Lab</p>
      </div>
      <button id="sidebar-collapse-btn" class="sidebar-icon-btn sidebar-collapse-btn" type="button" aria-label="Ciutkan sidebar" aria-expanded="true">
        <svg class="icon-panel-close" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/><path d="m16 15-3-3 3-3"/></svg>
        <svg class="icon-panel-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/><path d="m14 9 3 3-3 3"/></svg>
      </button>
      <button id="sidebar-close-mobile" class="sidebar-icon-btn sidebar-close-mobile" type="button" aria-label="Tutup menu">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
      </button>
    </div>

    <div class="sidebar-nav-scroll">
      <nav id="sidebar-nav" class="sidebar-nav" aria-label="Navigasi utama">
        @if (! $user || $user->hasRole('admin'))
          <div class="nav-section">
            <div class="nav-section-title">INVENTARIS LAB</div>
            <div class="nav-section-items">
              <a href="{{ $routeHref('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                  <span class="nav-item-text">Dashboard Inventaris</span>
                </span>
              </a>
              <a href="{{ \Illuminate\Support\Facades\Route::has('alat.index') ? route('alat.index') : $routeHref('jenis-alat.index') }}" class="nav-item {{ request()->routeIs('alat.*') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                  <span class="nav-item-text">Daftar Alat</span>
                </span>
              </a>
              <a href="{{ $routeHref('jenis-alat.index') }}" class="nav-item {{ request()->routeIs('jenis-alat.*') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h10"/></svg>
                  <span class="nav-item-text">Katalog Alat</span>
                </span>
              </a>
              <a href="{{ $routeHref('bahan.index') }}" class="nav-item {{ request()->routeIs('bahan.*') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                  <span class="nav-item-text">Daftar Barang</span>
                </span>
              </a>
              <a href="{{ $routeHref('lokasi.index') }}" class="nav-item {{ request()->routeIs('lokasi.*', 'area.*', 'lemari.*', 'rak.*') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/></svg>
                  <span class="nav-item-text">Lokasi Penyimpanan</span>
                </span>
              </a>
              <a href="{{ $routeHref('kerusakan.index') }}" class="nav-item {{ request()->routeIs('kerusakan.*') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                  <span class="nav-item-text">Kerusakan &amp; Perbaikan</span>
                </span>
              </a>
              <a href="{{ $routeHref('laporan-inventaris.index') }}" class="nav-item {{ request()->routeIs('laporan-inventaris.*') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M8 13h8M8 17h8"/></svg>
                  <span class="nav-item-text">Laporan Inventaris</span>
                </span>
              </a>
            </div>
          </div>

          <div class="nav-section">
            <div class="nav-section-title">PENGATURAN</div>
            <div class="nav-section-items">
              <a href="{{ $routeHref('pengguna.index') }}" class="nav-item {{ request()->routeIs('pengguna.*') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                  <span class="nav-item-text">Pengguna</span>
                </span>
              </a>
              <a href="{{ $routeHref('log-aktivitas.index') }}" class="nav-item {{ request()->routeIs('log-aktivitas.*') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/></svg>
                  <span class="nav-item-text">Log Aktivitas</span>
                </span>
              </a>
            </div>
          </div>
        @endif

        @if ($user && $user->hasRole('plp_teknisi'))
          <div class="nav-section">
            <div class="nav-section-title">PEMINJAMAN</div>
            <div class="nav-section-items">
              <a href="{{ $routeHref('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                  <span class="nav-item-text">Dashboard</span>
                </span>
              </a>
              <a href="{{ $routeHref('persetujuan.index') }}" class="nav-item {{ request()->routeIs('persetujuan.*') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect width="8" height="4" x="8" y="2" rx="1"/><path d="m9 14 2 2 4-4"/></svg>
                  <span class="nav-item-text">Persetujuan Peminjaman</span>
                </span>
              </a>
              <a href="{{ $routeHref('peminjaman.aktif') }}" class="nav-item {{ request()->routeIs('peminjaman.aktif') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                  <span class="nav-item-text">Peminjaman Aktif</span>
                </span>
              </a>
              <a href="{{ $routeHref('pengembalian.index') }}" class="nav-item {{ request()->routeIs('pengembalian.*') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 14 4 9 9 4"/><path d="M20 20v-7a4 4 0 0 0-4-4H4"/></svg>
                  <span class="nav-item-text">Pengembalian</span>
                </span>
              </a>
              <a href="{{ $routeHref('peminjaman.riwayat') }}" class="nav-item {{ request()->routeIs('peminjaman.riwayat') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/></svg>
                  <span class="nav-item-text">Riwayat Peminjaman</span>
                </span>
              </a>
              <a href="{{ $routeHref('paket.index') }}" class="nav-item {{ request()->routeIs('paket.*') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                  <span class="nav-item-text">Paket Praktikum</span>
                </span>
              </a>
            </div>
          </div>

          <div class="nav-section">
            <div class="nav-section-title">PERAWATAN &amp; KERUSAKAN</div>
            <div class="nav-section-items">
              <a
                href="{{ $routeHref('perawatan.jadwal.index') }}"
                class="nav-item {{ request()->routeIs('perawatan.jadwal.*', 'perawatan.catatan.*') ? 'active' : '' }}"
              >
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2"/><path d="M5 3 3 5"/><path d="m19 3 2 2"/><path d="M12 5V3"/></svg>
                  <span class="nav-item-text">Perawatan</span>
                </span>
              </a>
              <a href="{{ $routeHref('kerusakan.index') }}" class="nav-item {{ request()->routeIs('kerusakan.*') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                  <span class="nav-item-text">Kerusakan</span>
                </span>
              </a>
            </div>
          </div>

          <div class="nav-section">
            <div class="nav-section-title">INVENTARIS (LIHAT)</div>
            <div class="nav-section-items">
              <a href="{{ $routeHref('alat.index') }}" class="nav-item {{ request()->routeIs('alat.*') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                  <span class="nav-item-text">Daftar Alat</span>
                </span>
              </a>
              <a href="{{ $routeHref('bahan.index') }}" class="nav-item {{ request()->routeIs('bahan.*') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                  <span class="nav-item-text">Daftar Barang</span>
                </span>
              </a>
            </div>
          </div>
        @endif

        @if ($user && $user->hasRole('kalab'))
          <div class="nav-section">
            <div class="nav-section-title">KALAB</div>
            <div class="nav-section-items">
              <a href="{{ $routeHref('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                  <span class="nav-item-text">Dashboard</span>
                </span>
              </a>
              <a href="{{ $routeHref('kalab.persetujuan.index') }}" class="nav-item {{ request()->routeIs('kalab.persetujuan.*') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                  <span class="nav-item-text">Tinjau Laporan Alat</span>
                </span>
              </a>
              <a href="{{ $routeHref('kalab.kerusakan.index') }}" class="nav-item {{ request()->routeIs('kalab.kerusakan.*') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                  <span class="nav-item-text">Tinjau Kerusakan</span>
                </span>
              </a>
              <a href="{{ $routeHref('kalab.riwayat.index') }}" class="nav-item {{ request()->routeIs('kalab.riwayat.*') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/></svg>
                  <span class="nav-item-text">Riwayat Persetujuan</span>
                </span>
              </a>
            </div>
          </div>
          <div class="nav-section">
            <div class="nav-section-title">INVENTARIS LAB</div>
            <div class="nav-section-items">
              <a href="{{ $routeHref('alat.index') }}" class="nav-item {{ request()->routeIs('alat.*') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                  <span class="nav-item-text">Daftar Alat</span>
                </span>
              </a>
              <a href="{{ $routeHref('bahan.index') }}" class="nav-item {{ request()->routeIs('bahan.*') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                  <span class="nav-item-text">Daftar Barang</span>
                </span>
              </a>
            </div>
          </div>
        @endif

        @if ($user && $user->hasRole('kajur'))
          <div class="nav-section">
            <div class="nav-section-title">KAJUR</div>
            <div class="nav-section-items">
              <a href="{{ $routeHref('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                  <span class="nav-item-text">Dashboard</span>
                </span>
              </a>
              <a href="{{ $routeHref('kajur.laporan.index') }}" class="nav-item {{ request()->routeIs('kajur.laporan.*') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M8 13h8M8 17h8"/></svg>
                  <span class="nav-item-text">Laporan Inventaris</span>
                </span>
              </a>
              <a href="{{ $routeHref('kajur.kerusakan.index') }}" class="nav-item {{ request()->routeIs('kajur.kerusakan.*') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                  <span class="nav-item-text">Perbaikan &amp; Penghapusan</span>
                </span>
              </a>
            </div>
          </div>
          <div class="nav-section">
            <div class="nav-section-title">INVENTARIS LAB</div>
            <div class="nav-section-items">
              <a href="{{ $routeHref('alat.index') }}" class="nav-item {{ request()->routeIs('alat.*') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                  <span class="nav-item-text">Daftar Alat</span>
                </span>
              </a>
              <a href="{{ $routeHref('bahan.index') }}" class="nav-item {{ request()->routeIs('bahan.*') ? 'active' : '' }}">
                <span class="nav-item-main">
                  <svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                  <span class="nav-item-text">Daftar Barang</span>
                </span>
              </a>
            </div>
          </div>
        @endif
      </nav>
    </div>

    <div class="sidebar-bottom">
      <div id="sidebar-collapsed-user" class="sidebar-collapsed-user">
        <span class="avatar avatar-32 avatar-bg-green">{{ $initials }}</span>
      </div>

      <div class="sidebar-user-card">
        <div class="sidebar-avatar-float">
          <span class="avatar avatar-56 avatar-bg-green" aria-hidden="true">{{ $initials }}</span>
        </div>
        <div class="sidebar-user-meta">
          <p class="sidebar-user-name">{{ $displayName }}</p>
          <p class="sidebar-user-role">{{ $roleLabel }} · Lab Permesinan</p>
        </div>
        <form method="POST" action="{{ $routeHref('logout') }}">
          @csrf
          <button type="submit" class="sidebar-logout-btn">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
            <span>Logout</span>
          </button>
        </form>
      </div>
    </div>
  </div>
</aside>
