@extends('layouts.app')

@section('title', 'Detail Laporan Inventaris')
@section('page_title', 'Detail Laporan Inventaris')

@section('header_actions')
  <div class="table-actions">
    @if ($laporanInventaris->status_laporan === 'Perlu Revisi')
      <a href="{{ route('laporan-inventaris.edit', $laporanInventaris) }}" class="btn btn-primary btn-sm">Revisi &amp; Ajukan Ulang</a>
    @endif
    <a href="{{ route('laporan-inventaris.pdf', $laporanInventaris) }}" class="btn btn-outline btn-sm">Unduh PDF</a>
    <a href="{{ route('laporan-inventaris.excel', $laporanInventaris) }}" class="btn btn-outline btn-sm">Unduh Excel</a>
    <a href="{{ route('laporan-inventaris.tracking', $laporanInventaris) }}" class="btn btn-outline btn-sm">Lihat Tracking</a>
    <a href="{{ route('laporan-inventaris.index') }}" class="btn btn-outline btn-sm">Kembali ke daftar</a>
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
        <div><dt>{{ $dataLaporan['meta'][2][2] }}</dt><dd>{{ $dataLaporan['meta'][2][3] }}</dd></div>
        <div><dt>{{ $dataLaporan['meta'][3][2] }}</dt><dd>{{ $dataLaporan['meta'][3][3] }}</dd></div>
      </dl>

      @if ($laporanInventaris->catatan_pengantar)
        <div class="field-group" style="margin-top:16px;">
          <label>Catatan pengantar</label>
          <div class="input input-readonly" style="height:auto; min-height:64px; white-space:pre-wrap;">{{ $laporanInventaris->catatan_pengantar }}</div>
        </div>
      @endif
    </section>

    @include('partials.laporan-inventaris-sections', [
      'dataLaporan' => $dataLaporan,
      'laporan' => $laporanInventaris,
      'canReview' => false,
      'menunggu' => false,
    ])
  </div>
@endsection
