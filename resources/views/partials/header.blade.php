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
  $logoutUrl = \Illuminate\Support\Facades\Route::has('logout') ? route('logout') : '#';
  $routeName = (string) (request()->route()?->getName() ?? '');
  $pageHelp = match (true) {
      str_starts_with($routeName, 'jenis-alat.') => [
          'title' => 'Panduan Katalog Alat',
          'text' => 'Katalog Alat menyimpan data induk jenis alat beserta fotonya untuk dipakai seluruh unit INV.',
          'steps' => [
              'Tambah atau ubah nama, kategori, kelompok ukur, spesifikasi, dan gambar di halaman Katalog Alat.',
              'Klik Lihat Unit untuk melihat daftar unit fisik (INV) yang terhubung ke katalog tersebut.',
              'Katalog yang masih memiliki unit tidak dapat dihapus sebelum unitnya dipindahkan atau dihapus.',
          ],
      ],
      str_starts_with($routeName, 'alat.') => [
          'title' => 'Panduan Daftar Alat (Unit)',
          'text' => 'Setiap baris adalah satu unit alat fisik dengan nomor inventaris (INV) dan lokasi penyimpanannya.',
          'steps' => [
              'Gunakan pencarian dan filter untuk menemukan unit berdasarkan kode INV, nama, merek, atau area.',
              'Saat menambah unit baru, pilih Katalog Alat yang sesuai agar foto dan spesifikasi langsung terhubung.',
              'Status unit yang sedang Dipinjam tidak dapat diubah langsung kecuali lewat proses pengembalian.',
          ],
      ],
      str_starts_with($routeName, 'bahan.') => [
          'title' => 'Panduan Barang Habis Pakai',
          'text' => 'Kelola stok barang konsumsi dan pakai ulang beserta batas minimum agar status menipis terpantau.',
          'steps' => [
              'Pilih sifat Sekali habis untuk bahan yang habis dipakai, atau Pakai ulang untuk barang yang kembali ke stok.',
              'Atur stok minimum; sistem otomatis menandai Stok menipis saat jumlah mencapai batas minimum.',
              'Gunakan tombol penyesuaian stok untuk mencatat barang masuk atau keluar harian.',
          ],
      ],
      str_starts_with($routeName, 'lokasi.') => [
          'title' => 'Panduan Lokasi Penyimpanan',
          'text' => 'Atur struktur Area, Lemari, dan Rak penyimpanan lalu tambahkan unit alat langsung ke lokasi tersebut.',
          'steps' => [
              'Buka Area terlebih dahulu untuk melihat atau menambah Lemari, Rak, serta unit di dalamnya.',
              'Penambahan unit dari dalam lokasi akan mengunci Area/Lemari/Rak secara otomatis.',
          ],
      ],
      str_starts_with($routeName, 'persetujuan.') => [
          'title' => 'Panduan Persetujuan Peminjaman',
          'text' => 'Verifikasi pengajuan peminjam, pilih unit fisik yang diserahkan, lalu periksa kelengkapan awal.',
          'steps' => [
              'Periksa ketersediaan stok alat/bahan pada kartu pengajuan sebelum menyetujui.',
              'Tentukan unit spesifik yang diserahkan jika diperlukan, centang kelengkapan/kebersihan, lalu klik Setujui.',
              'Jika stok kurang atau jadwal bentrok, pilih Tolak dan isi alasan penolakan yang jelas.',
          ],
      ],
      str_starts_with($routeName, 'pengembalian.') || str_starts_with($routeName, 'peminjaman.') => [
          'title' => 'Panduan Peminjaman Aktif & Pengembalian',
          'text' => 'Pantau peminjaman berjalan termasuk penanda Terlambat dan catat kondisi pengembalian tiap item.',
          'steps' => [
              'Gunakan filter Terlambat untuk memprioritaskan transaksi yang melewati batas waktu kembali.',
              'Saat pengembalian, periksa kondisi tiap unit (Baik, Rusak, atau Hilang), kelengkapan, dan kebersihan.',
              'Unit yang dikembalikan Rusak atau Hilang otomatis membuat laporan kerusakan dan berstatus Tidak tersedia.',
          ],
      ],
      str_starts_with($routeName, 'perawatan.') || str_starts_with($routeName, 'kerusakan.') => [
          'title' => 'Panduan Perawatan & Kerusakan',
          'text' => 'Jadwalkan perawatan rutin, catat hasil pemeriksaan, dan laporkan kerusakan untuk ditindaklanjuti.',
          'steps' => [
              'PLP membuat jadwal perawatan dan mencatat hasil pengerjaan rutin pada unit alat.',
              'Jika ada kerusakan, kirim laporan beserta foto; unit otomatis menjadi Tidak tersedia.',
              'Admin mengusulkan tindak lanjut perbaikan/penghapusan lalu Kalab memberikan keputusan akhir.',
          ],
      ],
      str_starts_with($routeName, 'laporan-inventaris.') || str_starts_with($routeName, 'kalab.') => [
          'title' => 'Panduan Laporan & Persetujuan Kalab',
          'text' => 'Laporan inventaris menyimpan snapshot kondisi aset saat dibuat untuk ditinjau dan disetujui Kalab.',
          'steps' => [
              'Admin membuat laporan inventaris periodik yang mengunci salinan data alat dan bahan.',
              'Kalab meninjau rincian item terlebih dahulu sebelum menekan tombol Setujui dokumen.',
              'Dokumen dapat diunduh dalam format PDF atau Excel dari halaman detail laporan.',
          ],
      ],
      str_starts_with($routeName, 'kajur.') => [
          'title' => 'Panduan Pemantauan Kajur',
          'text' => 'Ketua Jurusan dapat memantau daftar inventaris, membaca serta mengunduh laporan inventaris yang telah disetujui Kalab, dan memantau pengajuan perbaikan maupun penghapusan.',
          'steps' => [
              'Buka Laporan Inventaris untuk melihat dokumen resmi berstatus Disetujui Kalab beserta tombol Unduh PDF dan Excel.',
              'Buka Perbaikan & Penghapusan untuk melihat detail kerusakan, lampiran foto bukti, dan status penyelesaian.',
              'Gunakan menu Daftar Alat dan Daftar Barang untuk memantau ketersediaan aset laboratorium.',
          ],
      ],
      str_starts_with($routeName, 'pengguna.') => [
          'title' => 'Panduan Kelola Pengguna',
          'text' => 'Kelola akun Staf (Admin, PLP, Kalab, Kajur) dan akun terminal Peminjam beserta status aktifnya.',
          'steps' => [
              'Akun berstatus Nonaktif otomatis ditolak saat mencoba masuk ke sistem.',
              'Sistem menjaga minimal satu akun Admin aktif tetap tersedia dan mencegah penghapusan akun yang sedang dipakai.',
          ],
      ],
      default => [
          'title' => 'Panduan Cepat Aplikasi (' . $roleLabel . ')',
          'text' => 'Gunakan menu samping atau Cari menu (Ctrl+K) untuk berpindah halaman sesuai hak akses ' . $roleLabel . '.',
          'steps' => [
              'Admin: mengelola Katalog Alat, Daftar Alat, Barang Habis Pakai, Lokasi, Pengguna, dan membuat Laporan Inventaris.',
              'PLP / Teknisi: mengelola Paket Praktikum, menyetujui peminjaman, mencatat pengembalian, perawatan, dan lapor kerusakan.',
              'Kalab: meninjau item laporan inventaris, memutuskan laporan kerusakan, serta mengunduh laporan PDF/Excel.',
          ],
      ],
  };
@endphp

<header class="shell-header">
  <button id="sidebar-menu-toggle" type="button" class="shell-menu-btn" aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/></svg>
  </button>

  @if (!request()->routeIs('dashboard'))
    <button type="button" id="shell-back-btn" class="shell-back-btn" data-fallback-url="{{ route('dashboard') }}" aria-label="Kembali" title="Kembali">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
    </button>
  @endif

  <div class="shell-title-slot">
    <h1 id="page-title" class="page-title">@yield('page_title', 'Dashboard')</h1>
  </div>

  <div id="header-action-container" class="shell-actions-slot">
    @yield('header_actions')
  </div>

  <button type="button" id="nav-search-btn" class="nav-search-trigger" aria-label="Cari menu" aria-keyshortcuts="Control+K Meta+K">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
    <span class="nav-search-placeholder">Cari menu…</span>
    <kbd class="nav-search-kbd">Ctrl K</kbd>
  </button>

  @include('partials.help-tip', [
    'class' => 'help-tip-btn-header',
    'label' => 'Bantuan halaman ini',
    'title' => $pageHelp['title'],
    'text' => $pageHelp['text'],
    'steps' => $pageHelp['steps'],
  ])
  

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
  
</header>
