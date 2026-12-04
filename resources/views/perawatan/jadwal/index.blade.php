@extends('layouts.app')

@section('title', 'Perawatan')
@section('page_title', 'Perawatan')

@section('header_actions')
  <span class="meta-note">PLP / Teknisi · Lab Permesinan</span>
  <a href="{{ route('perawatan.jadwal.create') }}" class="btn btn-outline">+ Buat jadwal</a>
  <button type="button" class="btn btn-primary" disabled title="Fitur Catatan Perawatan dikerjakan pada aktivitas berikutnya">+ Catat Perawatan</button>
@endsection

@section('content')
  <section class="card care-card">
    <div class="inventory-card-head">
      <h2 class="card-title">Jadwal</h2>
    </div>

    <nav class="care-filters" aria-label="Filter jadwal perawatan">
      <a href="{{ route('perawatan.jadwal.index') }}" class="care-filter {{ !$filter ? 'is-active' : '' }}">Semua</a>
      <a href="{{ route('perawatan.jadwal.index', ['filter' => 'jatuh-tempo']) }}" class="care-filter {{ $filter === 'jatuh-tempo' ? 'is-active' : '' }}">Jatuh tempo</a>
      <a href="{{ route('perawatan.jadwal.index', ['filter' => 'terjadwal']) }}" class="care-filter {{ $filter === 'terjadwal' ? 'is-active' : '' }}">Terjadwal</a>
    </nav>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Alat</th>
            <th>Jenis perawatan</th>
            <th>Periode</th>
            <th>Terakhir</th>
            <th>Berikutnya</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($jadwals as $jadwal)
            @php
              $status = strtolower($jadwal->status_jadwal);
              $statusClass = str_contains($status, 'tempo') ? 'badge-danger' : 'badge-info';
            @endphp
            <tr>
              <td>
                <strong>{{ $jadwal->unitAlat?->jenisAlat?->nama ?? 'Alat tidak tersedia' }}</strong>
                <div class="meta-note">{{ $jadwal->unitAlat?->kode_inventaris ?? 'Unit tidak tersedia' }}</div>
              </td>
              <td>{{ $jadwal->jenis_perawatan }}</td>
              <td>{{ $jadwal->periode }}</td>
              <td>{{ $jadwal->tanggal_terakhir?->format('d/m/Y') ?? '—' }}</td>
              <td>{{ $jadwal->jadwal_berikutnya->format('d/m/Y') }}</td>
              <td><span class="badge {{ $statusClass }}">{{ $jadwal->status_jadwal }}</span></td>
              <td>
                <div class="table-actions">
                  <a href="{{ route('perawatan.jadwal.edit', $jadwal) }}" class="btn btn-outline btn-sm">Edit</a>
                  <form method="POST" action="{{ route('perawatan.jadwal.destroy', $jadwal) }}" onsubmit="return confirm('Hapus jadwal perawatan ini?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="inventory-empty-cell">Belum ada jadwal pada filter ini.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="pagination-wrap">{{ $jadwals->links() }}</div>
  </section>

  <section class="card care-card">
    <div class="inventory-card-head"><h2 class="card-title">Riwayat terakhir</h2></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Tanggal</th><th>Alat</th><th>Jenis</th><th>Hasil</th></tr></thead>
        <tbody><tr><td colspan="4" class="inventory-empty-cell">Belum ada catatan perawatan.</td></tr></tbody>
      </table>
    </div>
  </section>
@endsection
