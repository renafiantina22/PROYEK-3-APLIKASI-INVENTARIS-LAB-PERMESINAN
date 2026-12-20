@extends('layouts.app')

@section('title', 'Tracking Laporan Inventaris')
@section('page_title', 'Tracking Laporan Inventaris')

@section('header_actions')
  @php
    $trackingUser = auth()->user();
    $backDetailRoute = $trackingUser?->hasRole('kalab')
        ? route('kalab.persetujuan.show', $laporanInventaris->getKey())
        : ($trackingUser?->hasRole('kajur')
            ? route('kajur.laporan.show', $laporanInventaris)
            : route('laporan-inventaris.show', $laporanInventaris));
    $backListRoute = $trackingUser?->hasRole('kalab')
        ? route('kalab.riwayat.index')
        : ($trackingUser?->hasRole('kajur')
            ? route('kajur.laporan.index')
            : route('laporan-inventaris.index'));
    $backListLabel = $trackingUser?->hasRole('kalab') ? 'Riwayat persetujuan' : 'Daftar laporan';
  @endphp
  <div class="table-actions">
    <a href="{{ $backDetailRoute }}" class="btn btn-outline">Kembali ke detail</a>
    <a href="{{ $backListRoute }}" class="btn btn-outline">{{ $backListLabel }}</a>
  </div>
@endsection

@section('content')
  @php
    $tahapAktif = match ($laporanInventaris->status_laporan) {
        'Disetujui Kalab' => 3,
        'Perlu Revisi', 'Ditolak Kalab' => 3,
        default => 2,
    };
  @endphp

  <div class="stack-16">
    <section class="card">
      <div class="inventory-card-head">
        <div>
          <h2 class="card-title">Alur laporan {{ $laporanInventaris->nomor_dokumen }}</h2>
          <p class="meta-note">{{ $laporanInventaris->kategori_periode }} · {{ $laporanInventaris->periode }}</p>
        </div>
        <span class="badge {{ $laporanInventaris->status_laporan === 'Disetujui Kalab' ? 'badge-ok' : (in_array($laporanInventaris->status_laporan, ['Perlu Revisi', 'Ditolak Kalab'], true) ? 'badge-danger' : 'badge-warn') }}">{{ $laporanInventaris->status_laporan }}</span>
      </div>

      <div class="stepper-box">
        <h3 class="card-title">Tahapan persetujuan laporan</h3>
        <div class="stepper report-approval-stepper" aria-label="Tahapan laporan inventaris">
          @foreach (['Dibuat Admin', 'Ditinjau Kalab', 'Keputusan Kalab'] as $index => $tahap)
            <div class="step-item {{ $tahapAktif >= $index + 1 ? 'step-active' : '' }}">
              <div class="step-circle">{{ $index + 1 }}</div>
              <div class="step-label">{{ $tahap }}</div>
            </div>
          @endforeach
        </div>
      </div>

      <dl class="approval-meta-grid damage-tracking-grid" style="margin-top:16px;">
        <div><dt>Pengaju</dt><dd>{{ $laporanInventaris->admin?->user?->name ?? 'Admin tidak tercatat' }}</dd></div>
        <div><dt>Waktu dibuat</dt><dd>{{ $laporanInventaris->created_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
        <div><dt>Status tinjauan Kalab</dt><dd>{{ $laporanInventaris->status_kalab ?: 'Belum ditinjau' }}</dd></div>
        <div><dt>Keputusan Kalab</dt><dd>{{ $laporanInventaris->keputusan_kalab ?: 'Belum ada keputusan' }}</dd></div>
      </dl>

      @if ($laporanInventaris->catatan_revisi)
        <div class="inline-alert" role="status" style="margin-top:16px;">
          <strong>Catatan Kalab</strong>
          <p style="margin-top:6px;">{{ $laporanInventaris->catatan_revisi }}</p>
        </div>
      @endif
    </section>

    <section class="card">
      <div class="inventory-card-head">
        <div>
          <h2 class="card-title">Rincian yang diajukan</h2>
          <p class="meta-note">Ringkasan snapshot yang dilampirkan pada laporan.</p>
        </div>
      </div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Nama item</th><th>Kategori</th><th>Snapshot kondisi / stok</th><th>Tinjauan Kalab</th></tr></thead>
          <tbody>
            @forelse ($laporanInventaris->rincianLaporan as $rincian)
              <tr>
                <td><strong>{{ $rincian->nama_item_salinan }}</strong></td>
                <td>{{ $rincian->kategori_salinan }}</td>
                <td>{{ $rincian->kondisi_stok_salinan ?: '—' }} · {{ $rincian->status_salinan ?: '—' }}</td>
                <td>{{ $rincian->tinjauan_kalab ?: 'Belum ditinjau' }}</td>
              </tr>
            @empty
              <tr><td colspan="4" class="inventory-empty-cell">Tidak ada rincian snapshot pada laporan ini.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </div>
@endsection
