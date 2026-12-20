@extends('layouts.app')

@section('title', 'Detail Perbaikan & Penghapusan')
@section('page_title', 'Detail Perbaikan & Penghapusan')

@section('header_actions')
  <a href="{{ route('kajur.kerusakan.index') }}" class="btn btn-outline btn-sm">Kembali ke daftar</a>
@endsection

@section('content')
  @php
    $kodeLaporan = 'DMG-' . str_pad((string) $laporanKerusakan->getKey(), 2, '0', STR_PAD_LEFT);
    $damageBadgeClass = match ($laporanKerusakan->status) {
        'Disetujui Kalab' => 'badge-info',
        'Diperbaiki', 'Selesai' => 'badge-ok',
        'Dihapuskan' => 'badge-solid',
        default => 'badge-neutral',
    };
    $statusLabel = $laporanKerusakan->status === 'Diperbaiki' ? 'Selesai (Diperbaiki)' : $laporanKerusakan->status;
    $fotoPengembalian = $laporanKerusakan->rincianPengembalian?->pengembalian?->gambar;
    $objek = $laporanKerusakan->unitAlat ?? $laporanKerusakan->bahanHabisPakai;
    $lokasi = $objek
        ? implode(' › ', array_filter([$objek->area?->nama, $objek->lemari?->nama, $objek->rak?->nama]))
        : '—';
  @endphp

  <div class="stack-16">
    <section class="card">
      <div class="inventory-card-head">
        <div>
          <p class="meta-note">ID {{ $kodeLaporan }}</p>
          <h2 class="card-title">{{ $laporanKerusakan->nama_alat_unit }}</h2>
        </div>
        <span class="badge {{ $damageBadgeClass }}">{{ $statusLabel }}</span>
      </div>

      <dl class="approval-meta-grid damage-detail-grid" style="margin-top:12px;">
        <div><dt>Bagian rusak</dt><dd>{{ $laporanKerusakan->bagian_rusak ?: '—' }}</dd></div>
        <div><dt>Usulan tindak lanjut</dt><dd>{{ $laporanKerusakan->tindak_lanjut ?: '—' }}</dd></div>
        <div><dt>Pelapor PLP/Teknisi</dt><dd>{{ $laporanKerusakan->plpTeknisi?->user?->name ?? 'Tidak tercatat' }}</dd></div>
        <div><dt>Ditemukan saat</dt><dd>{{ $laporanKerusakan->ditemukan_saat ?: '—' }}</dd></div>
        <div><dt>Penyebab</dt><dd>{{ $laporanKerusakan->penyebab ?: '—' }}</dd></div>
        <div><dt>Lokasi penyimpanan</dt><dd>{{ $lokasi !== '' ? $lokasi : '—' }}</dd></div>
        <div><dt>Waktu disetujui Kalab</dt><dd>{{ $laporanKerusakan->waktu_kalab?->format('d/m/Y H:i') ?? '—' }}</dd></div>
        @if ($laporanKerusakan->waktu_selesai)
          <div><dt>Waktu selesai</dt><dd>{{ $laporanKerusakan->waktu_selesai->format('d/m/Y H:i') }}</dd></div>
        @endif
        @if ($laporanKerusakan->rincianPengembalian?->pengembalian?->peminjaman)
          <div><dt>Peminjaman sumber</dt><dd>{{ $laporanKerusakan->rincianPengembalian->pengembalian->peminjaman->kode_peminjaman }}</dd></div>
        @endif
        <div class="damage-detail-wide"><dt>Deskripsi kerusakan</dt><dd>{{ $laporanKerusakan->deskripsi_kerusakan }}</dd></div>
        @if ($laporanKerusakan->catatan_pemeriksaan)
          <div class="damage-detail-wide"><dt>Catatan pemeriksaan Admin</dt><dd>{{ $laporanKerusakan->catatan_pemeriksaan }}</dd></div>
        @endif
        @if ($laporanKerusakan->catatan_penyelesaian)
          <div class="damage-detail-wide"><dt>Catatan penyelesaian Admin</dt><dd>{{ $laporanKerusakan->catatan_penyelesaian }}</dd></div>
        @endif
      </dl>

      <div class="damage-photo-section">
        <h3 class="damage-photo-section-title">Lampiran Foto Kondisi Alat</h3>
        <div class="damage-photo-grid">
          <div class="damage-photo-card">
            <span class="damage-photo-label">Foto kerusakan (PLP/Teknisi)</span>
            @if ($laporanKerusakan->foto_kerusakan)
              <a class="damage-photo-link" href="{{ asset($laporanKerusakan->foto_kerusakan) }}" target="_blank" rel="noopener">
                <img src="{{ asset($laporanKerusakan->foto_kerusakan) }}" alt="Foto kerusakan {{ $laporanKerusakan->nama_alat_unit }}" class="damage-detail-photo" />
              </a>
              <span class="meta-note">Klik foto untuk melihat ukuran penuh.</span>
            @else
              <div class="damage-photo-empty">Belum ada foto kerusakan dari PLP/Teknisi.</div>
            @endif
          </div>

          <div class="damage-photo-card">
            <span class="damage-photo-label">Foto pemeriksaan / tindak lanjut (Admin)</span>
            @if ($laporanKerusakan->foto_tindak_lanjut)
              <a class="damage-photo-link" href="{{ asset($laporanKerusakan->foto_tindak_lanjut) }}" target="_blank" rel="noopener">
                <img src="{{ asset($laporanKerusakan->foto_tindak_lanjut) }}" alt="Foto pemeriksaan Admin {{ $laporanKerusakan->nama_alat_unit }}" class="damage-detail-photo" />
              </a>
              <span class="meta-note">Klik foto untuk melihat ukuran penuh.</span>
            @else
              <div class="damage-photo-empty">Belum ada foto pemeriksaan dari Admin.</div>
            @endif
          </div>

          @if ($fotoPengembalian)
            <div class="damage-photo-card">
              <span class="damage-photo-label">Foto bukti pengembalian</span>
              <a class="damage-photo-link" href="{{ asset($fotoPengembalian) }}" target="_blank" rel="noopener">
                <img src="{{ asset($fotoPengembalian) }}" alt="Foto pengembalian {{ $laporanKerusakan->nama_alat_unit }}" class="damage-detail-photo" />
              </a>
              <span class="meta-note">Klik foto untuk melihat ukuran penuh.</span>
            </div>
          @endif

          @if ($laporanKerusakan->foto_penyelesaian)
            <div class="damage-photo-card">
              <span class="damage-photo-label">Foto bukti penyelesaian (Admin)</span>
              <a class="damage-photo-link" href="{{ asset($laporanKerusakan->foto_penyelesaian) }}" target="_blank" rel="noopener">
                <img src="{{ asset($laporanKerusakan->foto_penyelesaian) }}" alt="Foto penyelesaian {{ $laporanKerusakan->nama_alat_unit }}" class="damage-detail-photo" />
              </a>
              <span class="meta-note">Klik foto untuk melihat ukuran penuh.</span>
            </div>
          @endif
        </div>
      </div>
    </section>

    <section class="card">
      <h2 class="card-title">Riwayat keputusan Kalab</h2>
      <div class="table-wrap" style="margin-top:12px;">
        <table>
          <thead><tr><th>Waktu</th><th>Kalab</th><th>Keputusan</th><th>Catatan</th></tr></thead>
          <tbody>
            @forelse ($riwayat as $keputusan)
              <tr>
                <td>{{ $keputusan->waktu?->format('d/m/Y H:i') ?? '—' }}</td>
                <td>{{ $keputusan->kalab?->user?->name ?? 'Kalab' }}</td>
                <td>{{ $keputusan->keputusan }}</td>
                <td>{{ $keputusan->catatan_revisi ?: '—' }}</td>
              </tr>
            @empty
              <tr><td colspan="4" class="inventory-empty-cell">Belum ada riwayat keputusan untuk laporan ini.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </div>
@endsection
