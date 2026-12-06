<section class="card">
  <div class="inventory-card-head">
    <div>
      <h2 class="card-title">Daftar Unit Alat Terdaftar</h2>
      <p class="inventory-result-count">Total {{ $jenisAlat->unitAlat->count() }} unit masuk ke dalam jenis alat ini</p>
    </div>
    <a href="{{ route('alat.create', ['jenis_alat_id' => $jenisAlat->id]) }}" class="btn btn-primary btn-sm">+ Tambah Unit Alat</a>
  </div>

  <div class="table-wrap inventory-scroll">
    <table>
      <thead>
        <tr>
          <th>No. Inventaris</th>
          <th>Merk</th>
          <th>Lokasi Penyimpanan</th>
          <th>Kondisi</th>
          <th>Status</th>
          <th>Catatan</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($jenisAlat->unitAlat as $unit)
          <tr>
            <td><span class="inv-tag">{{ $unit->kode_inventaris }}</span></td>
            <td>{{ $unit->merek ?: '-' }}</td>
            <td>
              <a
                href="{{ route('lokasi.index', array_filter(['area_id' => $unit->area_id, 'lemari_id' => $unit->lemari_id, 'rak_id' => $unit->rak_id])) }}"
                class="explorer-crumb"
              >
                {{ $unit->lokasiLabel() ?: '-' }}
              </a>
            </td>
            <td>
              <span class="badge {{ $unit->kondisi === 'Baik' ? 'badge-ok' : 'badge-danger' }}">{{ $unit->kondisi }}</span>
            </td>
            <td>
              <span class="badge {{ $unit->status === 'Tersedia' ? 'badge-ok' : ($unit->status === 'Dipinjam' ? 'badge-info' : 'badge-danger') }}">{{ $unit->status }}</span>
            </td>
            <td>{{ $unit->catatan ?: '-' }}</td>
            <td>
              <a href="{{ route('alat.show', ['unitAlat' => $unit, 'kelola' => 1]) }}" class="btn btn-outline btn-sm">Kelola</a>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="7" class="inventory-empty-cell">
              Belum ada unit alat yang masuk ke dalam jenis alat ini.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>
