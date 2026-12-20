@php
  $kodeLaporan = 'DMG-' . str_pad((string) $laporanKerusakan->getKey(), 2, '0', STR_PAD_LEFT);
  $unit = $laporanKerusakan->unitAlat;
  $bahan = $laporanKerusakan->bahanHabisPakai;
  $objek = $unit ?? $bahan;
  $rincianPengembalian = $laporanKerusakan->rincianPengembalian;
  $pengembalian = $rincianPengembalian?->pengembalian;
  $peminjaman = $pengembalian?->peminjaman;
  $kodeObjek = $unit?->kode_inventaris ?? $bahan?->kode ?? '—';
  $spesifikasi = $unit?->jenisAlat?->spesifikasi ?? $bahan?->spesifikasi ?? '—';
  $lokasi = $objek
      ? implode(' › ', array_filter([$objek->area?->nama, $objek->lemari?->nama, $objek->rak?->nama]))
      : '—';
  $statusClass = match ($laporanKerusakan->status) {
      'Dilaporkan', 'Perlu Revisi', 'Ditolak Kalab' => 'badge-danger',
      'Ditinjau Kalab', 'Diperiksa' => 'badge-warn',
      'Disetujui Kalab' => 'badge-info',
      'Diperbaiki', 'Selesai' => 'badge-ok',
      'Dihapuskan' => 'badge-solid',
      default => 'badge-neutral',
  };
@endphp

<div class="modal-overlay damage-modal-overlay" role="presentation">
  <section class="modal-box damage-detail-modal" role="dialog" aria-modal="true" aria-labelledby="damage-detail-title">
    <header class="modal-header">
      <h2 id="damage-detail-title" class="modal-title">Detail Laporan Kerusakan: {{ $kodeLaporan }}</h2>
      <a class="modal-close" href="{{ route('kerusakan.index', ['status' => $statusFilter]) }}" aria-label="Tutup detail">×</a>
    </header>

    <div class="modal-body">
      <dl class="approval-meta-grid damage-detail-grid">
        <div><dt>ID Laporan</dt><dd>{{ $kodeLaporan }}</dd></div>
        <div><dt>No. Inventaris</dt><dd>{{ $kodeObjek }}</dd></div>
        <div><dt>Nama Alat</dt><dd>{{ $laporanKerusakan->nama_alat_unit }}</dd></div>
        <div><dt>Spesifikasi</dt><dd>{{ $spesifikasi }}</dd></div>
        <div><dt>Lokasi Penyimpanan</dt><dd>{{ $lokasi !== '' ? $lokasi : '—' }}</dd></div>
        <div><dt>Pelapor</dt><dd>{{ $laporanKerusakan->plpTeknisi?->user?->name ?? 'Tidak tercatat' }}</dd></div>
        <div><dt>Bagian Rusak</dt><dd>{{ $laporanKerusakan->bagian_rusak ?: '—' }}</dd></div>
        <div><dt>Ditemukan Saat</dt><dd>{{ $laporanKerusakan->ditemukan_saat ?: '—' }}</dd></div>
        <div><dt>Tindak Lanjut</dt><dd>{{ $laporanKerusakan->tindak_lanjut ?: '—' }}</dd></div>
        <div><dt>Status Saat Ini</dt><dd><span class="badge {{ $statusClass }}">{{ $laporanKerusakan->status }}</span></dd></div>
        <div><dt>Penyebab</dt><dd>{{ $laporanKerusakan->penyebab ?: '—' }}</dd></div>
        <div><dt>Tingkat Kerusakan</dt><dd>{{ $laporanKerusakan->tingkat_kerusakan ?: '—' }}</dd></div>
        @if ($peminjaman)
          <div class="damage-detail-wide"><dt>No. Peminjaman</dt><dd>{{ $peminjaman->kode_peminjaman }}</dd></div>
          <div><dt>Peminjam</dt><dd>{{ $peminjaman->nama_peminjam }}</dd></div>
          <div><dt>Tanggal Peminjaman</dt><dd>{{ $peminjaman->tanggal_pinjam?->format('d/m/Y') ?? '—' }}</dd></div>
          <div><dt>Tanggal Pengembalian</dt><dd>{{ $pengembalian->waktu_kembali?->format('d/m/Y H:i') ?? '—' }}</dd></div>
          <div><dt>Kondisi Saat Pengembalian</dt><dd>{{ $rincianPengembalian->kondisi_kembali }}</dd></div>
        @endif
        <div class="damage-detail-wide"><dt>Catatan Pemeriksaan</dt><dd>{{ $laporanKerusakan->catatan_pemeriksaan ?: 'Belum ada catatan pemeriksaan.' }}</dd></div>
        @if ($laporanKerusakan->catatan_revisi)
          <div class="damage-detail-wide"><dt>Catatan Revisi</dt><dd>{{ $laporanKerusakan->catatan_revisi }}</dd></div>
        @endif
        <div class="damage-detail-wide"><dt>Deskripsi Laporan</dt><dd>{{ $laporanKerusakan->deskripsi_kerusakan }}</dd></div>
        @if ($laporanKerusakan->waktu_selesai)
          <div><dt>Waktu Selesai</dt><dd>{{ $laporanKerusakan->waktu_selesai->format('d/m/Y H:i') }}</dd></div>
        @endif
        @if ($laporanKerusakan->catatan_penyelesaian)
          <div class="damage-detail-wide"><dt>Catatan Penyelesaian</dt><dd>{{ $laporanKerusakan->catatan_penyelesaian }}</dd></div>
        @endif
        @if ($laporanKerusakan->foto_kerusakan)
          <div class="damage-detail-wide">
            <dt>Foto Kerusakan (PLP/Teknisi)</dt>
            <dd>
              <a class="damage-photo-link" href="{{ asset($laporanKerusakan->foto_kerusakan) }}" target="_blank" rel="noopener">
                <img class="damage-detail-photo" src="{{ asset($laporanKerusakan->foto_kerusakan) }}" alt="Foto kerusakan {{ $laporanKerusakan->nama_alat_unit }}" />
              </a>
            </dd>
          </div>
        @endif
        @if ($laporanKerusakan->foto_tindak_lanjut)
          <div class="damage-detail-wide">
            <dt>Foto Bukti Pemeriksaan (Admin)</dt>
            <dd>
              <a class="damage-photo-link" href="{{ asset($laporanKerusakan->foto_tindak_lanjut) }}" target="_blank" rel="noopener">
                <img class="damage-detail-photo" src="{{ asset($laporanKerusakan->foto_tindak_lanjut) }}" alt="Bukti tindak lanjut {{ $laporanKerusakan->nama_alat_unit }}" />
              </a>
            </dd>
          </div>
        @endif
        @if ($pengembalian?->gambar)
          <div class="damage-detail-wide">
            <dt>Foto Bukti Pengembalian</dt>
            <dd>
              <a class="damage-photo-link" href="{{ asset($pengembalian->gambar) }}" target="_blank" rel="noopener">
                <img class="damage-detail-photo" src="{{ asset($pengembalian->gambar) }}" alt="Foto pengembalian {{ $laporanKerusakan->nama_alat_unit }}" />
              </a>
            </dd>
          </div>
        @endif
        @if ($laporanKerusakan->foto_penyelesaian)
          <div class="damage-detail-wide">
            <dt>Foto Bukti Penyelesaian</dt>
            <dd>
              <a class="damage-photo-link" href="{{ asset($laporanKerusakan->foto_penyelesaian) }}" target="_blank" rel="noopener">
                <img class="damage-detail-photo" src="{{ asset($laporanKerusakan->foto_penyelesaian) }}" alt="Foto penyelesaian {{ $laporanKerusakan->nama_alat_unit }}" />
              </a>
            </dd>
          </div>
        @endif
      </dl>
    </div>

    <footer class="modal-footer">
      <a href="{{ route('kerusakan.index', ['status' => $statusFilter]) }}" class="btn btn-primary">Tutup</a>
    </footer>
  </section>
</div>
