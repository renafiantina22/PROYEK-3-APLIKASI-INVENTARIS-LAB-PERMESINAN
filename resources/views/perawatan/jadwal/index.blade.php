@extends('layouts.app')

@section('title', 'Perawatan')
@section('page_title', 'Perawatan')

@section('header_actions')
  <a href="{{ route('perawatan.jadwal.create') }}" class="btn btn-outline">+ Buat jadwal</a>
  <a href="{{ route('perawatan.catatan.create') }}" class="btn btn-primary">+ Catat Perawatan</a>
@endsection

@section('content')
  <section class="card care-card">
    <div class="inventory-card-head">
      <h2 class="card-title">Jadwal</h2>
    </div>

    <nav class="care-filters" aria-label="Filter jadwal perawatan">
      <a href="{{ route('perawatan.jadwal.index') }}" class="care-filter {{ !$filter ? 'is-active' : '' }}">Semua</a>
      <a href="{{ route('perawatan.jadwal.index', ['filter' => 'jatuh-tempo']) }}" class="care-filter {{ $filter === 'jatuh-tempo' ? 'is-active' : '' }}">
        Jatuh tempo
        @if ($dueCount > 0)
          <span class="care-filter-count">{{ $dueCount }}</span>
        @endif
      </a>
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
              $isDue = in_array($status, ['jatuh tempo', 'segera'], true);
              $statusClass = $isDue ? 'badge-danger' : 'badge-info';
              $statusLabel = $status === 'segera' ? 'Jatuh tempo' : $jadwal->status_jadwal;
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
              <td><span class="badge {{ $statusClass }}">{{ $statusLabel }}</span></td>
              <td>
                <div class="table-actions">
                  <a href="{{ route('perawatan.catatan.create', ['jadwal' => $jadwal->getKey()]) }}" class="btn {{ $isDue ? 'btn-primary' : 'btn-outline' }} btn-sm">Catat</a>
                  <a href="{{ route('perawatan.jadwal.edit', $jadwal) }}" class="btn btn-outline btn-sm">Edit</a>
                  <form
                    method="POST"
                    action="{{ route('perawatan.jadwal.destroy', $jadwal) }}"
                    onsubmit="return confirm('Yakin ingin menghapus jadwal perawatan untuk {{ addslashes($jadwal->unitAlat?->jenisAlat?->nama ?? 'alat ini') }}?');"
                  >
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
        <tbody>
          @forelse ($catatanTerakhir as $catatan)
            <tr>
              <td>{{ $catatan->tanggal_jam->format('d/m/Y') }}</td>
              <td>
                <strong>{{ $catatan->unitAlat?->jenisAlat?->nama ?? 'Alat tidak tersedia' }}</strong>
                <div class="meta-note">{{ $catatan->unitAlat?->kode_inventaris ?? 'Unit tidak tersedia' }}</div>
              </td>
              <td>{{ $catatan->jenis_perawatan }}</td>
              <td>
                @if ($catatan->kondisi_setelah === 'Baik')
                  <span class="badge badge-ok">Baik</span>
                @else
                  <span class="badge badge-danger">Rusak</span>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="4" class="inventory-empty-cell">Belum ada catatan perawatan.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
@endsection
