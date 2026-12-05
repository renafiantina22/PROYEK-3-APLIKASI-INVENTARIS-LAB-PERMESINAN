@extends('layouts.app')

@section('title', 'Tinjau Laporan Alat')
@section('page_title', 'Tinjau Laporan Alat')

@section('content')
  <section class="stack-16 kalab-review-list">
    @if (session('success'))
      <div class="inline-alert inline-alert-ok" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
      <div class="inline-alert inline-alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <p class="page-subtitle">{{ $laporanInventaris->count() }} laporan menunggu tinjauan.</p>
    @forelse ($laporanInventaris as $laporan)
      @php
        $totalAlat = (int) $laporan->jumlah_alat;
        $ditinjau = (int) $laporan->alat_ditinjau;
        $totalBahan = (int) $laporan->jumlah_bahan;
      @endphp
      <a href="{{ route('kalab.persetujuan.show', $laporan->getKey()) }}" class="card kalab-review-row">
        <div class="kalab-review-copy">
          <strong>{{ $laporan->nomor_dokumen }} · {{ $laporan->isi_laporan }}</strong>
          <div class="meta-note kalab-review-meta">Periode: {{ $laporan->periode }} · {{ $totalAlat }} unit alat · {{ $totalBahan }} jenis bahan</div>
        </div>
        <div class="table-actions kalab-review-actions">
          <span class="badge {{ $ditinjau === $totalAlat && $totalAlat > 0 ? 'badge-ok' : 'badge-warn' }}">Progres: {{ $ditinjau }}/{{ $totalAlat }} alat ditinjau</span>
          <span class="badge badge-warn">Ditinjau Kalab</span>
          <span class="kalab-review-link">Lihat Detail</span>
        </div>
      </a>
    @empty
      <div class="card">
        <h2 class="card-title">Semua laporan sudah ditinjau</h2>
        <p class="meta-note">Tidak ada laporan dengan status Ditinjau Kalab saat ini.</p>
      </div>
    @endforelse
  </section>
@endsection
