@php
  $review = $dataLaporan['review'];
  $badgeClassUntukKolom = static function (string $header, string $value): ?string {
      $headerLower = mb_strtolower($header);

      if ($headerLower === 'kondisi') {
          return match ($value) {
              'Baik' => 'badge-ok',
              'Rusak' => 'badge-danger',
              default => 'badge-neutral',
          };
      }

      if ($headerLower === 'sifat') {
          return $value === 'Pakai ulang' ? 'badge-info' : 'badge-neutral';
      }

      if ($headerLower === 'status') {
          return match ($value) {
              'Tersedia', 'Disetujui Kalab', 'Selesai' => 'badge-ok',
              'Tidak tersedia', 'Habis', 'Terlambat', 'Ditolak', 'Ditolak Kalab', 'Perlu Revisi' => 'badge-danger',
              'Stok menipis', 'Ditinjau Kalab', 'Diajukan', 'Dilaporkan' => 'badge-warn',
              'Dipinjam', 'Aktif' => 'badge-info',
              default => 'badge-neutral',
          };
      }

      return null;
  };
@endphp

@foreach ($dataLaporan['sections'] as $section)
  @php
    $columns = $section['columns'];
    $rows = $section['rows'];
    $rowMetaList = $section['row_meta'];
    $isInteractiveSection = $canReview && $section['reviewable'];
    $colCount = count($columns) + ($isInteractiveSection ? 2 : 0);
  @endphp

  <section id="section-{{ $section['key'] }}" class="card">
    <div class="inventory-card-head">
      <div>
        <h2 class="card-title">{{ $section['title'] }}</h2>
        <p class="inventory-result-count">Menampilkan {{ count($rows) }} data</p>
        @if ($isInteractiveSection)
          <p class="meta-note">Periksa snapshot tiap {{ $review['label'] }}. Keputusan akhir dokumen aktif setelah seluruh {{ $review['label'] }} disetujui.</p>
        @endif
      </div>
      @if ($isInteractiveSection && $menunggu && $rows !== [])
        <form method="POST" action="{{ route('kalab.persetujuan.approve-all', $laporan->getKey()) }}">
          @csrf
          <button class="btn btn-outline btn-sm" type="submit">Setujui Semua {{ $review['label_title'] }}</button>
        </form>
      @endif
    </div>

    <div class="table-wrap inventory-scroll" style="margin-top:8px;">
      <table>
        <thead>
          <tr>
            @foreach ($columns as $column)
              <th>{{ $column[0] }}</th>
            @endforeach
            @if ($isInteractiveSection)
              <th>Hasil Tinjauan Kalab</th>
              <th>Tindakan Peninjauan</th>
            @endif
          </tr>
        </thead>
        <tbody>
          @forelse ($rows as $rowIndex => $row)
            @php
              $meta = $rowMetaList[$rowIndex] ?? ['rincian_id' => null, 'tinjauan' => null, 'lokasi' => null];
              $rincianId = $meta['rincian_id'] ?? null;
              $tinjauan = $meta['tinjauan'] ?? null;
              $lokasi = $meta['lokasi'] ?? null;
              $hasilClass = $tinjauan === 'Disetujui' ? 'badge-ok' : ($tinjauan === 'Perlu Cek' ? 'badge-danger' : 'badge-neutral');
              $hasilText = $tinjauan ?: 'Belum Ditinjau';
            @endphp
            <tr @if ($isInteractiveSection && $rincianId) id="item-{{ $rincianId }}" data-review-row @endif>
              @foreach ($columns as $colIndex => $column)
                @php
                  $header = $column[0];
                  $value = (string) ($row[$colIndex] ?? '-');
                  $isBold = ! empty($column[2]);
                  $badgeClass = $badgeClassUntukKolom($header, $value);
                  $tampilLokasi = $lokasi && in_array($header, ['Nama Alat', 'Nama Bahan / Barang Habis'], true) && $section['key'] !== 'rekap_jenis_alat' && $section['key'] !== 'rekap_stok_alat';
                @endphp
                <td>
                  @if ($badgeClass !== null)
                    <span class="badge {{ $badgeClass }}">{{ $value }}</span>
                  @elseif (in_array($header, ['No. Inventaris', 'Kode', 'ID'], true) && $value !== '-')
                    <span class="inv-tag">{{ $value }}</span>
                  @elseif ($isBold || $tampilLokasi)
                    <strong>{{ $value }}</strong>
                    @if ($tampilLokasi)
                      <div class="explorer-subtext">{{ $lokasi }}</div>
                    @endif
                  @else
                    {{ $value }}
                  @endif
                </td>
              @endforeach

              @if ($isInteractiveSection)
                <td><span data-review-badge class="badge {{ $hasilClass }}">{{ $hasilText }}</span></td>
                <td>
                  @if ($menunggu && $rincianId)
                    <div class="table-actions">
                      <form data-review-form method="POST" action="{{ route('kalab.persetujuan.item-review', ['id' => $laporan->getKey(), 'rincianId' => $rincianId]) }}">
                        @csrf
                        <input type="hidden" name="tinjauan_kalab" value="Disetujui" />
                        <button class="btn btn-sm {{ $tinjauan === 'Disetujui' ? 'btn-primary' : 'btn-outline' }}" type="submit">Setujui</button>
                      </form>
                      <form data-review-form method="POST" action="{{ route('kalab.persetujuan.item-review', ['id' => $laporan->getKey(), 'rincianId' => $rincianId]) }}">
                        @csrf
                        <input type="hidden" name="tinjauan_kalab" value="Perlu Cek" />
                        <button class="btn btn-sm {{ $tinjauan === 'Perlu Cek' ? 'btn-danger' : 'btn-outline' }}" type="submit">Perlu Cek</button>
                      </form>
                    </div>
                    <small data-review-error role="alert" hidden></small>
                  @else
                    <span class="meta-note">Tinjauan ditutup</span>
                  @endif
                </td>
              @endif
            </tr>
          @empty
            @php
              $emptyText = collect($section['empty_row'])
                  ->first(static fn (string $cell): bool => $cell !== '-' && $cell !== '0')
                  ?? 'Belum ada data untuk bagian ini.';
            @endphp
            <tr>
              <td colspan="{{ $colCount }}" class="inventory-empty-cell">{{ $emptyText }}</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
@endforeach
