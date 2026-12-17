@php
  $kodeLaporan = 'DMG-' . str_pad((string) $laporanKerusakan->getKey(), 2, '0', STR_PAD_LEFT);
  $tahapAktif = match ($laporanKerusakan->status) {
      'Ditinjau Kalab', 'Diperiksa' => 2,
      'Perlu Revisi', 'Ditolak Kalab' => 3,
      'Disetujui Kalab' => 3,
      'Diperbaiki', 'Dihapuskan', 'Selesai' => 4,
      default => 1,
  };
  $statusKalabClass = match ($laporanKerusakan->status_kalab) {
      'Disetujui' => 'badge-info',
      'Ditolak' => 'badge-danger',
      'Perlu Revisi' => 'badge-warn',
      default => 'badge-neutral',
  };
  $pengembalianSumber = $laporanKerusakan->rincianPengembalian?->pengembalian;
  $peminjamanSumber = $pengembalianSumber?->peminjaman;
  $pesanTahap = match ($laporanKerusakan->status) {
      'Ditinjau Kalab' => 'Hasil pemeriksaan Admin sudah dikirim dan menunggu keputusan Kalab.',
      'Disetujui Kalab' => 'Kalab telah menyetujui tindak lanjut. Admin dapat menyelesaikan prosesnya.',
      'Perlu Revisi' => 'Laporan memerlukan revisi sebelum dapat diproses lebih lanjut.',
      'Ditolak Kalab' => 'Kalab menolak laporan ini. Proses persetujuan tidak dilanjutkan.',
      'Dihapuskan' => 'Proses selesai dengan penghapusan unit dari inventaris.',
      'Diperbaiki', 'Selesai' => 'Tindak lanjut perbaikan telah selesai.',
      default => 'Laporan telah dikirim dan menunggu pemeriksaan Admin.',
  };
@endphp

<div class="modal-overlay damage-modal-overlay" role="presentation">
  <section class="modal-box modal-lg damage-tracking-modal" role="dialog" aria-modal="true" aria-labelledby="damage-tracking-title">
    <header class="modal-header">
      <h2 id="damage-tracking-title" class="modal-title">Tracking Kerusakan: {{ $kodeLaporan }}</h2>
      <a class="modal-close" href="{{ route('kerusakan.index', ['status' => $statusFilter]) }}" aria-label="Tutup tracking">×</a>
    </header>

    <div class="modal-body">
      <div class="stepper-box">
        <h3 class="section-subhead">Alur Progres Persetujuan Kerusakan</h3>
        <div class="stepper" aria-label="Tahapan laporan kerusakan">
          @foreach (['Dilaporkan', 'Ditinjau Kalab', 'Disetujui Kalab', 'Selesai'] as $index => $tahap)
            <div class="step-item {{ $tahapAktif >= $index + 1 ? 'step-active' : '' }}">
              <div class="step-circle">{{ $index + 1 }}</div>
              <div class="step-label">{{ $tahap }}</div>
            </div>
          @endforeach
        </div>
      </div>

      <p class="inline-alert {{ in_array($laporanKerusakan->status, ['Perlu Revisi', 'Ditolak Kalab'], true) ? 'inline-alert-danger' : ($tahapAktif === 4 ? 'inline-alert-ok' : 'inline-alert-info') }}">
        <strong>{{ $laporanKerusakan->status }}:</strong> {{ $pesanTahap }}
      </p>

      <dl class="approval-meta-grid damage-tracking-grid">
        <div><dt>Alat</dt><dd>{{ $laporanKerusakan->nama_alat_unit }}</dd></div>
        <div><dt>Bagian Rusak</dt><dd>{{ $laporanKerusakan->bagian_rusak ?: '—' }}</dd></div>
        <div><dt>Tindak Lanjut</dt><dd>{{ $laporanKerusakan->tindak_lanjut ?: '—' }}</dd></div>
        <div><dt>Tinjauan Kalab</dt><dd><span class="badge {{ $statusKalabClass }}">{{ $laporanKerusakan->status_kalab ?: 'Belum Ditinjau' }}</span></dd></div>
        <div><dt>Tanggal Dilaporkan</dt><dd>{{ $laporanKerusakan->created_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
        <div><dt>Tanggal Tinjauan Kalab</dt><dd>{{ $laporanKerusakan->waktu_kalab ? \Illuminate\Support\Carbon::parse($laporanKerusakan->waktu_kalab)->format('d/m/Y H:i') : 'Belum ditinjau' }}</dd></div>
        @if ($laporanKerusakan->waktu_selesai)
          <div><dt>Tanggal Selesai</dt><dd>{{ $laporanKerusakan->waktu_selesai->format('d/m/Y H:i') }}</dd></div>
        @endif
        @if ($peminjamanSumber)
          <div><dt>No. Peminjaman Sumber</dt><dd>{{ $peminjamanSumber->kode_peminjaman }}</dd></div>
          <div><dt>Peminjam</dt><dd>{{ $peminjamanSumber->nama_peminjam }}</dd></div>
          <div><dt>Kondisi Pengembalian</dt><dd>{{ $laporanKerusakan->rincianPengembalian->kondisi_kembali }}</dd></div>
        @endif
        <div class="damage-detail-wide"><dt>Catatan Laporan</dt><dd>{{ $laporanKerusakan->deskripsi_kerusakan ?: '—' }}</dd></div>
        @if ($laporanKerusakan->catatan_pemeriksaan)
          <div class="damage-detail-wide"><dt>Catatan Pemeriksaan Admin</dt><dd>{{ $laporanKerusakan->catatan_pemeriksaan }}</dd></div>
        @endif
        @if ($laporanKerusakan->catatan_revisi)
          <div class="damage-detail-wide"><dt>Catatan Revisi</dt><dd>{{ $laporanKerusakan->catatan_revisi }}</dd></div>
        @endif
        @if ($laporanKerusakan->catatan_penyelesaian)
          <div class="damage-detail-wide"><dt>Catatan Penyelesaian</dt><dd>{{ $laporanKerusakan->catatan_penyelesaian }}</dd></div>
        @endif
      </dl>
    </div>

    <footer class="modal-footer">
      @if (auth()->user()?->hasRole('admin') && $laporanKerusakan->status === 'Disetujui Kalab')
        <a href="{{ route('kerusakan.selesaikan.edit', $laporanKerusakan) }}" class="btn btn-primary">Selesaikan</a>
        <a href="{{ route('kerusakan.index', ['status' => $statusFilter]) }}" class="btn btn-outline">Tutup</a>
      @else
        <a href="{{ route('kerusakan.index', ['status' => $statusFilter]) }}" class="btn btn-primary">Tutup</a>
      @endif
    </footer>
  </section>
</div>
