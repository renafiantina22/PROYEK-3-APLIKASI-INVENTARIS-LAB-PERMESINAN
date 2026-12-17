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
        $summary = $reviewSummaries[$laporan->getKey()] ?? [
            'variant' => 'seluruh',
            'label' => 'alat',
            'total' => (int) $laporan->jumlah_alat,
            'reviewed' => 0,
            'approved' => 0,
            'can_approve_empty' => false,
        ];
        $totalItem = (int) $summary['total'];
        $ditinjau = (int) $summary['reviewed'];
        $totalAlat = (int) $laporan->jumlah_alat;
        $totalBahan = (int) $laporan->jumlah_bahan;
        $metaRingkas = match ($summary['variant']) {
            'stok_bahan' => $totalBahan . ' jenis bahan',
            'kondisi_alat' => $totalAlat . ' unit alat',
            'rusak_peminjaman' => $totalItem . ' alat bermasalah',
            default => $totalAlat . ' unit alat · ' . $totalBahan . ' jenis bahan',
        };
        $progresSelesai = ($totalItem > 0 && $ditinjau === $totalItem) || ($totalItem === 0 && ! empty($summary['can_approve_empty']));
      @endphp
      <a href="{{ route('kalab.persetujuan.show', $laporan->getKey()) }}" class="card kalab-review-row">
        <div class="kalab-review-copy">
          <strong>{{ $laporan->nomor_dokumen }} · {{ $laporan->isi_laporan }}</strong>
          <div class="meta-note kalab-review-meta">Periode: {{ $laporan->periode }} · {{ $metaRingkas }}</div>
        </div>
        <div class="table-actions kalab-review-actions">
          <span class="badge {{ $progresSelesai ? 'badge-ok' : 'badge-warn' }}">Progres: {{ $ditinjau }}/{{ $totalItem }} {{ $summary['label'] }} ditinjau</span>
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
