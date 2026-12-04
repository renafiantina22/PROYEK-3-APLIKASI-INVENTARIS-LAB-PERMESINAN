@extends('layouts.app')

@section('title', 'Jadwal Perawatan')
@section('page_title', 'Jadwal Perawatan')

@section('content')
  <section class="card">
    <div class="inventory-card-head">
      <div>
        <h2 class="card-title">Daftar Jadwal Perawatan</h2>
        <p class="meta-note">Jadwal perawatan unit alat laboratorium.</p>
      </div>
    </div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Unit Alat</th>
            <th>Jenis Perawatan</th>
            <th>Periode</th>
            <th>Terakhir Dirawat</th>
            <th>Jadwal Berikutnya</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>

        <tbody>
          @forelse ($jadwals as $jadwal)
            <tr>
              <td>
                <strong>{{ $jadwal->unitAlat?->kode_inventaris ?? 'Unit tidak tersedia' }}</strong>
                @if ($jadwal->unitAlat?->jenisAlat)
                  <div class="meta-note">{{ $jadwal->unitAlat->jenisAlat->nama }}</div>
                @endif
              </td>
              <td>{{ $jadwal->jenis_perawatan }}</td>
              <td>{{ $jadwal->periode }}</td>
              <td>{{ $jadwal->tanggal_terakhir?->format('d/m/Y') ?? 'Belum ada' }}</td>
              <td>{{ $jadwal->jadwal_berikutnya->format('d/m/Y') }}</td>
              <td>
                <span class="badge badge-neutral">{{ $jadwal->status_jadwal }}</span>
              </td>
              <td>
                <div class="table-actions">
                  <a
                    href="{{ route('perawatan.jadwal.edit', $jadwal) }}"
                    class="btn btn-outline btn-sm"
                  >Edit</a>

                  <form
                    method="POST"
                    action="{{ route('perawatan.jadwal.destroy', $jadwal) }}"
                    onsubmit="return confirm('Hapus jadwal perawatan ini?');"
                  >
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger-outline btn-sm">
                      Hapus
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="inventory-empty-cell">
                Belum ada jadwal perawatan.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="pagination-wrap">
      {{ $jadwals->links() }}
    </div>
  </section>
@endsection