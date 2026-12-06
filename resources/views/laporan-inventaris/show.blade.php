@extends('layouts.app')

@section('title', 'Detail Laporan Inventaris')
@section('page_title', 'Detail Laporan Inventaris')

@section('header_actions')
  <div class="table-actions">
    <a href="{{ route('laporan-inventaris.tracking', $laporanInventaris) }}" class="btn btn-primary">Lihat Tracking</a>
    <a href="{{ route('laporan-inventaris.index') }}" class="btn btn-outline">Kembali ke daftar</a>
  </div>
@endsection

@section('content')
  <div class="stack-16">
    <section class="card">
      <div class="inventory-card-head">
        <div>
          <h2 class="card-title">{{ $laporanInventaris->nomor_dokumen }}</h2>
          <p class="meta-note">Dibuat {{ $laporanInventaris->created_at?->format('d/m/Y H:i') ?? '—' }}</p>
        </div>
        <span class="badge {{ $laporanInventaris->status_laporan === 'Disetujui Kalab' ? 'badge-ok' : (in_array($laporanInventaris->status_laporan, ['Perlu Revisi', 'Ditolak Kalab'], true) ? 'badge-danger' : 'badge-warn') }}">{{ $laporanInventaris->status_laporan }}</span>
      </div>

      <dl class="approval-meta-grid damage-detail-grid">
        <div><dt>Isi laporan</dt><dd>{{ $laporanInventaris->isi_laporan }}</dd></div>
        <div><dt>Periode</dt><dd>{{ $laporanInventaris->kategori_periode }} · {{ $laporanInventaris->periode }}</dd></div>
        <div><dt>Dibuat oleh</dt><dd>{{ $laporanInventaris->admin?->user?->name ?? 'Admin tidak tercatat' }}</dd></div>
        <div><dt>Status tinjauan Kalab</dt><dd>{{ $laporanInventaris->status_kalab ?: 'Belum ditinjau' }}</dd></div>
        <div><dt>Keputusan Kalab</dt><dd>{{ $laporanInventaris->keputusan_kalab ?: 'Belum ada keputusan' }}</dd></div>
        <div><dt>Catatan revisi</dt><dd>{{ $laporanInventaris->catatan_revisi ?: '—' }}</dd></div>
      </dl>

      @if ($laporanInventaris->catatan_pengantar)
        <div class="field-group" style="margin-top:16px;">
          <label>Catatan pengantar</label>
          <div class="input input-readonly" style="height:auto; min-height:64px; white-space:pre-wrap;">{{ $laporanInventaris->catatan_pengantar }}</div>
        </div>
      @endif
    </section>

    <section class="card">
      <div class="inventory-card-head">
        <div>
          <h2 class="card-title">Snapshot rincian inventaris</h2>
          <p class="meta-note">Nilai di bawah adalah salinan keadaan inventaris ketika laporan dibuat.</p>
        </div>
        <span class="badge badge-neutral">{{ $laporanInventaris->rincianLaporan->count() }} item</span>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>Nama item</th><th>Kategori</th><th>Spesifikasi</th><th>Lokasi saat laporan</th><th>Kondisi / stok</th><th>Status saat laporan</th></tr>
          </thead>
          <tbody>
            @forelse ($laporanInventaris->rincianLaporan as $rincian)
              <tr>
                <td><strong>{{ $rincian->nama_item_salinan }}</strong></td>
                <td>{{ $rincian->kategori_salinan }}</td>
                <td>{{ $rincian->spesifikasi_salinan ?: '—' }}</td>
                <td>{{ $rincian->lokasi_salinan ?: '—' }}</td>
                <td>{{ $rincian->kondisi_stok_salinan ?: '—' }}</td>
                <td>{{ $rincian->status_salinan ?: '—' }}</td>
              </tr>
            @empty
              <tr><td colspan="6" class="inventory-empty-cell">Belum ada rincian snapshot pada laporan ini.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </div>
@endsection
