@extends('layouts.app')

@section('title', 'Perbaikan & Penghapusan (Kajur)')
@section('page_title', 'Perbaikan & Penghapusan')

@section('content')
  <section class="card">
    <div class="inventory-card-head">
      <div>
        <h2 class="card-title">Pengajuan Perbaikan &amp; Penghapusan Disetujui Kalab</h2>
        <p class="meta-note">Menampilkan laporan kerusakan dengan usulan perbaikan atau penghapusan yang telah disetujui Kepala Laboratorium beserta status penyelesaiannya.</p>
      </div>
    </div>

    <form method="GET" action="{{ route('kajur.kerusakan.index') }}" class="inline-filter-bar" style="margin-top:14px;">
      <select name="usulan" class="select" aria-label="Filter usulan tindak lanjut">
        @foreach ($usulanOptions as $opsi)
          <option value="{{ $opsi }}" @selected($usulanFilter === $opsi)>{{ $opsi === 'Semua' ? 'Semua usulan' : $opsi }}</option>
        @endforeach
      </select>
      <select name="status" class="select" aria-label="Filter status">
        @foreach ($statusOptions as $opsi)
          <option value="{{ $opsi }}" @selected($statusFilter === $opsi)>{{ $opsi === 'Semua' ? 'Semua status' : $opsi }}</option>
        @endforeach
      </select>
      <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
      @if ($usulanFilter !== 'Semua' || $statusFilter !== 'Semua')
        <a href="{{ route('kajur.kerusakan.index') }}" class="btn btn-outline btn-sm">Reset</a>
      @endif
    </form>

    <div class="table-wrap" style="margin-top:14px;">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Alat / Bahan</th>
            <th>Bagian Rusak</th>
            <th>Usulan Tindak Lanjut</th>
            <th>Status</th>
            <th>Disetujui Kalab</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($laporans as $laporan)
            @php
              $statusClass = match ($laporan->status) {
                  'Disetujui Kalab' => 'badge-info',
                  'Diperbaiki', 'Selesai' => 'badge-ok',
                  'Dihapuskan' => 'badge-solid',
                  default => 'badge-neutral',
              };
              $statusLabel = $laporan->status === 'Diperbaiki' ? 'Selesai' : $laporan->status;
            @endphp
            <tr>
              <td><strong>DMG-{{ str_pad((string) $laporan->getKey(), 2, '0', STR_PAD_LEFT) }}</strong></td>
              <td><strong>{{ $laporan->nama_alat_unit }}</strong></td>
              <td>{{ $laporan->bagian_rusak ?: '—' }}</td>
              <td>{{ $laporan->tindak_lanjut ?: '—' }}</td>
              <td><span class="badge {{ $statusClass }}">{{ $statusLabel }}</span></td>
              <td>{{ $laporan->waktu_kalab?->format('d/m/Y H:i') ?? '—' }}</td>
              <td>
                <a href="{{ route('kajur.kerusakan.show', $laporan) }}" class="btn btn-outline btn-sm">Lihat Detail</a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="inventory-empty-cell">Belum ada pengajuan perbaikan atau penghapusan yang disetujui Kalab.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="pagination-wrap">{{ $laporans->links() }}</div>
  </section>
@endsection
