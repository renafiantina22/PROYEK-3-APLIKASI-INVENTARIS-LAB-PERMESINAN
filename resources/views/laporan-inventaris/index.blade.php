@extends('layouts.app')

@section('title', 'Laporan Inventaris')
@section('page_title', 'Laporan Inventaris')

@section('header_actions')
  <a href="{{ route('laporan-inventaris.create') }}" class="btn btn-primary">+ Buat Laporan</a>
@endsection

@section('content')
  <section class="card">
    <div class="inventory-card-head">
      <div>
        <h2 class="card-title">Daftar Laporan Inventaris</h2>
        <p class="meta-note">Laporan dan snapshot alat serta bahan yang tercatat pada saat laporan dibuat.</p>
      </div>
    </div>

    @if (session('success'))
      <div class="inline-alert inline-alert-ok" role="status">{{ session('success') }}</div>
    @endif

    <div class="table-wrap" style="margin-top:14px;">
      <table>
        <thead>
          <tr>
            <th>No. Dokumen</th>
            <th>Isi Laporan</th>
            <th>Periode</th>
            <th>Dibuat Oleh</th>
            <th>Status</th>
            <th style="width:170px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($laporans as $laporan)
            @php
              $badgeClass = match ($laporan->status_laporan) {
                  'Disetujui Kalab' => 'badge-ok',
                  'Perlu Revisi' => 'badge-danger',
                  'Ditolak Kalab' => 'badge-danger',
                  'Ditinjau Kalab' => 'badge-warn',
                  default => 'badge-neutral',
              };
            @endphp
            <tr>
              <td><strong>{{ $laporan->nomor_dokumen }}</strong></td>
              <td>{{ $laporan->isi_laporan }}</td>
              <td>{{ $laporan->kategori_periode }} · {{ $laporan->periode }}</td>
              <td>{{ $laporan->admin?->user?->name ?? 'Admin tidak tercatat' }}</td>
              <td><span class="badge {{ $badgeClass }}">{{ $laporan->status_laporan }}</span></td>
              <td>
                <div class="table-actions">
                  <a href="{{ route('laporan-inventaris.show', $laporan) }}" class="btn btn-outline btn-sm">Detail</a>
                  <a href="{{ route('laporan-inventaris.tracking', $laporan) }}" class="btn btn-outline btn-sm">Tracking</a>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="inventory-empty-cell">Belum ada laporan inventaris.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="pagination-wrap">{{ $laporans->links() }}</div>
  </section>
@endsection
