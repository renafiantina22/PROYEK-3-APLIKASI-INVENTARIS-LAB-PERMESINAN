<section class="card">
  <div class="inventory-card-head">
    <div>
      <h2 class="card-title">Daftar Unit Alat Terdaftar</h2>
      <p id="jenis-unit-count" class="inventory-result-count">Total {{ $jenisAlat->unitAlat->count() }} unit masuk ke dalam jenis alat ini</p>
    </div>
    @if ($jenisAlat->unitAlat->isNotEmpty())
      <div style="min-width:240px; max-width:340px; width:100%;">
        <input
          id="jenis-unit-search"
          type="search"
          class="input"
          placeholder="Cari no. inventaris, merek, atau lokasi..."
          autocomplete="off"
        />
      </div>
    @endif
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
      <tbody id="jenis-unit-tbody">
        @forelse ($jenisAlat->unitAlat as $unit)
          @php
            $searchHaystack = strtolower(implode(' ', array_filter([
                $unit->kode_inventaris,
                $unit->merek,
                $unit->lokasiLabel(),
                $unit->kondisi,
                $unit->status,
                $unit->catatan,
            ])));
          @endphp
          <tr data-unit-search="{{ $searchHaystack }}">
            <td>
              <div class="item-media-row">
                @if ($unit->gambarUrl())
                  <img src="{{ $unit->gambarUrl() }}" alt="{{ $unit->kode_inventaris }}" class="item-thumb-sm" />
                @endif
                <span class="inv-tag">{{ $unit->kode_inventaris }}</span>
              </div>
            </td>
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
              <a href="{{ route('alat.show', ['unitAlat' => $unit, 'kelola' => 1, 'from' => 'jenis-alat']) }}" class="btn btn-outline btn-sm">Kelola</a>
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

@if ($jenisAlat->unitAlat->isNotEmpty())
  @push('scripts')
    <script>
      (function () {
        const input = document.getElementById('jenis-unit-search');
        const tbody = document.getElementById('jenis-unit-tbody');
        const countEl = document.getElementById('jenis-unit-count');
        if (!input || !tbody) return;

        const rows = Array.from(tbody.querySelectorAll('tr[data-unit-search]'));
        const total = rows.length;

        input.addEventListener('input', () => {
          const q = input.value.trim().toLowerCase();
          let visible = 0;
          rows.forEach((tr) => {
            const match = !q || (tr.getAttribute('data-unit-search') || '').includes(q);
            tr.classList.toggle('hidden', !match);
            if (match) visible++;
          });
          if (countEl) {
            countEl.textContent = q
              ? `Menampilkan ${visible} dari ${total} unit pada jenis alat ini`
              : `Total ${total} unit masuk ke dalam jenis alat ini`;
          }
        });
      })();
    </script>
  @endpush
@endif
