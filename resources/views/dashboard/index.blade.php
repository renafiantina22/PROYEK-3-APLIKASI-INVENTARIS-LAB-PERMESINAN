@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard')

@section('content')
  @php
    $isAdmin = $user->hasRole('admin');
    $isPlp = $user->hasRole('plp_teknisi');
    $isKalab = $user->hasRole('kalab');
    $isKajur = $user->hasRole('kajur');

    $roleLabel = $user->peran?->nama ?? match ($user->tipe_akun) {
        'admin' => 'Admin',
        'plp_teknisi' => 'PLP / Teknisi',
        'kalab' => 'Kalab',
        'kajur' => 'Kajur',
        default => 'Staf Lab',
    };

    $stokPerluPengadaan = $bahanStats['menipis'] + $bahanStats['habis'];
    $alatBermasalahCount = $unitStats['rusak'] + $unitStats['tidakTersedia'];

    if ($isPlp) {
        $statCards = [
            [
                'label' => 'Menunggu Persetujuan',
                'value' => $peminjamanStats['diajukan'],
                'hint' => 'Permintaan peminjaman baru',
                'accent' => 'stat-accent-blue',
                'icon' => '<svg class="stat-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect width="8" height="4" x="8" y="2" rx="1"/><path d="m9 14 2 2 4-4"/></svg>',
                'href' => \Illuminate\Support\Facades\Route::has('persetujuan.index') ? route('persetujuan.index') : null,
            ],
            [
                'label' => 'Sedang Dipinjam',
                'value' => $peminjamanStats['aktif'],
                'hint' => 'Transaksi berjalan di bengkel',
                'accent' => 'stat-accent-violet',
                'icon' => '<svg class="stat-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76Z"/></svg>',
                'href' => \Illuminate\Support\Facades\Route::has('peminjaman.aktif')
                    ? route('peminjaman.aktif')
                    : (\Illuminate\Support\Facades\Route::has('pengembalian.index') ? route('pengembalian.index') : null),
            ],
            [
                'label' => 'Melewati Batas Waktu',
                'value' => $peminjamanStats['terlambat'],
                'hint' => 'Prioritas pemeriksaan kembali',
                'accent' => 'stat-accent-green',
                'icon' => '<svg class="stat-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
                'href' => \Illuminate\Support\Facades\Route::has('pengembalian.index') ? route('pengembalian.index') : null,
            ],
            [
                'label' => 'Perawatan Jatuh Tempo',
                'value' => $perawatanStats['jatuhTempo'],
                'hint' => 'Mesin & instrumen terjadwal',
                'accent' => 'stat-accent-orange',
                'icon' => '<svg class="stat-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>',
                'href' => \Illuminate\Support\Facades\Route::has('perawatan.jadwal.index') ? route('perawatan.jadwal.index', ['filter' => 'jatuh-tempo']) : null,
            ],
        ];
    } elseif ($isKalab) {
        $statCards = [
            [
                'label' => 'Laporan Menunggu Tinjauan',
                'value' => $laporanInventarisKalabCount,
                'hint' => 'Dokumen inventaris resmi',
                'accent' => 'stat-accent-blue',
                'href' => route('kalab.persetujuan.index'),
            ],
            [
                'label' => 'Kerusakan Menunggu Tinjauan',
                'value' => $laporanKerusakanKalabCount,
                'hint' => 'Usulan perbaikan / penghapusan',
                'accent' => 'stat-accent-violet',
                'href' => route('kalab.kerusakan.index'),
            ],
            [
                'label' => 'Total Unit Alat',
                'value' => $unitStats['total'],
                'hint' => 'Tercatat di laboratorium',
                'accent' => 'stat-accent-green',
                'href' => route('alat.index'),
            ],
            [
                'label' => 'Alat Rusak / Perbaikan',
                'value' => $alatBermasalahKalabCount,
                'hint' => 'Lihat riwayat keputusan',
                'accent' => 'stat-accent-orange',
                'href' => route('kalab.riwayat.index'),
            ],
        ];
    } elseif ($isKajur) {
        $statCards = [
            [
                'label' => 'Laporan Inventaris Disetujui',
                'value' => $laporanInventarisKajurCount,
                'hint' => 'Dokumen resmi hasil tinjauan Kalab',
                'accent' => 'stat-accent-blue',
                'href' => route('kajur.laporan.index'),
            ],
            [
                'label' => 'Perbaikan & Penghapusan',
                'value' => $laporanKerusakanKajurCount,
                'hint' => $perbaikanDisetujuiKajurCount . ' perbaikan · ' . $penghapusanDisetujuiKajurCount . ' penghapusan',
                'accent' => 'stat-accent-violet',
                'href' => route('kajur.kerusakan.index'),
            ],
            [
                'label' => 'Total Unit Alat',
                'value' => $unitStats['total'],
                'hint' => $unitStats['tersedia'] . ' tersedia · ' . $unitStats['rusak'] . ' rusak',
                'accent' => 'stat-accent-green',
                'href' => route('alat.index'),
            ],
            [
                'label' => 'Total Barang Habis Pakai',
                'value' => $bahanStats['total'],
                'hint' => $stokPerluPengadaan . ' stok menipis / habis',
                'accent' => 'stat-accent-orange',
                'href' => route('bahan.index'),
            ],
        ];
    } else {
        $statCards = [
            [
                'label' => 'Total Unit Alat',
                'value' => $unitStats['total'],
                'hint' => $unitStats['jenisAlat'] . ' katalog alat terdaftar',
                'accent' => 'stat-accent-blue',
                'href' => route('alat.index'),
            ],
            [
                'label' => 'Unit Alat Tersedia',
                'value' => $unitStats['tersedia'],
                'hint' => 'Siap digunakan di laboratorium',
                'accent' => 'stat-accent-green',
                'href' => route('alat.index', ['status' => 'Tersedia']),
            ],
            [
                'label' => 'Alat Rusak / Tdk Tersedia',
                'value' => $alatBermasalahCount,
                'hint' => $unitStats['rusak'] . ' kondisi rusak',
                'accent' => 'stat-accent-coral',
                'href' => route('alat.index', ['status' => 'Tidak tersedia']),
            ],
            [
                'label' => 'Total Barang Habis Pakai',
                'value' => $bahanStats['total'],
                'hint' => $bahanStats['tersedia'] . ' barang stok tersedia',
                'accent' => 'stat-accent-violet',
                'href' => route('bahan.index'),
            ],
            [
                'label' => 'Stok Menipis & Habis',
                'value' => $stokPerluPengadaan,
                'hint' => $bahanStats['habis'] . ' habis · ' . $bahanStats['menipis'] . ' menipis',
                'accent' => 'stat-accent-orange',
                'href' => route('bahan.index', ['status' => 'Stok menipis']),
            ],
            [
                'label' => 'Laporan Kerusakan Aktif',
                'value' => $kerusakanStats['aktif'],
                'hint' => 'Dari total ' . $kerusakanStats['total'] . ' laporan',
                'accent' => 'stat-accent-coral',
                'href' => \Illuminate\Support\Facades\Route::has('kerusakan.index') ? route('kerusakan.index') : null,
            ],
        ];
    }
  @endphp

  <div class="stack-16">
    <div class="mumtaz-greeting-row">
      <div>
        <h2 class="mumtaz-greeting-title">Halo, {{ explode(',', $user->name)[0] }}!</h2>
        <p class="mumtaz-greeting-sub">
          @if ($isKalab)
            Ringkasan laporan inventaris resmi dan tindak lanjut kerusakan laboratorium.
          @elseif ($isKajur)
            Pemantauan inventaris laboratorium, laporan resmi, serta pengajuan perbaikan dan penghapusan yang telah disetujui Kalab.
          @elseif ($isPlp)
            Ringkasan operasional peminjaman, pengembalian, dan jadwal perawatan alat.
          @else
            Ringkasan inventaris dan operasional Lab Permesinan untuk peran {{ $roleLabel }}.
          @endif
        </p>
      </div>
      @unless ($isKalab)
        <span class="mumtaz-lab-pill">
          @if ($isPlp)
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/></svg>
            <span>Lab Permesinan</span>
          @else
            {{ $roleLabel }} · Lab Permesinan
          @endif
        </span>
      @endunless
    </div>

    <div class="{{ $isPlp ? 'grid-4' : 'dash-kpi-row' }} {{ $isAdmin ? 'dash-kpi-row-3' : '' }}">
      @foreach ($statCards as $card)
        @if ($card['href'])
          <a href="{{ $card['href'] }}" class="stat-card stat-card-interactive stat-card-link {{ $card['accent'] }}">
            <div class="stat-label">
              @if (! empty($card['icon']))
                {!! $card['icon'] !!}
              @endif
              <span class="stat-label-text">{{ $card['label'] }}</span>
              @if ($isPlp)
                <svg class="stat-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
              @endif
            </div>
            <div class="stat-value">{{ $card['value'] }}</div>
            <div class="stat-hint">{{ $card['hint'] }}</div>
          </a>
        @else
          <div class="stat-card {{ $card['accent'] }}">
            <div class="stat-label">
              @if (! empty($card['icon']))
                {!! $card['icon'] !!}
              @endif
              <span class="stat-label-text">{{ $card['label'] }}</span>
            </div>
            <div class="stat-value">{{ $card['value'] }}</div>
            <div class="stat-hint">{{ $card['hint'] }}</div>
          </div>
        @endif
      @endforeach
    </div>

    @if ($isAdmin)
      <section class="card card-flush">
        <div class="card-header-bar">
          <h2 class="card-title">Stok Barang Perlu Perhatian</h2>
          <a href="{{ route('bahan.index') }}" class="btn btn-outline btn-sm">Lihat Semua</a>
        </div>
        <div class="dash-table-scroll">
          <table>
            <thead>
              <tr>
                <th>Barang</th>
                <th>Lokasi</th>
                <th>Stok</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($stokMenipisItems as $item)
                <tr class="{{ in_array($item->status, ['Stok menipis', 'Habis'], true) ? 'row-stock-low' : '' }}">
                  <td>
                    <div><strong>{{ $item->nama }}</strong></div>
                    <div class="meta-note">{{ $item->kode }}</div>
                  </td>
                  <td>{{ $item->lokasiLabel() ?: '-' }}</td>
                  <td><strong>{{ $item->stok }}</strong> {{ $item->satuan }} <span class="meta-note">(min {{ $item->min_stok }})</span></td>
                  <td>
                    <span class="badge {{ $item->status === 'Habis' ? 'badge-danger' : 'badge-warn' }}">{{ $item->status }}</span>
                  </td>
                  <td>
                    <a href="{{ route('bahan.edit', $item) }}" class="btn btn-outline btn-sm">Kelola</a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="inventory-empty-cell">Semua stok barang masih di atas batas minimum.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>

      <section class="card card-flush">
        <div class="card-header-bar">
          <h2 class="card-title">Unit Alat Rusak / Tidak Tersedia</h2>
        </div>
        <div class="dash-table-scroll">
          <table>
            <thead>
              <tr>
                <th>Unit Alat</th>
                <th>Merek</th>
                <th>Lokasi</th>
                <th>Kondisi</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($alatBermasalah as $unit)
                <tr>
                  <td>
                    <span class="inv-code">{{ $unit->kode_inventaris }}</span>
                    <div><strong>{{ $unit->jenisAlat?->nama ?? '-' }}</strong></div>
                  </td>
                  <td>{{ $unit->merek ?: '-' }}</td>
                  <td>{{ $unit->lokasiLabel() ?: '-' }}</td>
                  <td>
                    <span class="badge {{ $unit->kondisi === 'Rusak' ? 'badge-danger' : 'badge-warn' }}">{{ $unit->kondisi }} · {{ $unit->status }}</span>
                  </td>
                  <td>
                    <a href="{{ route('alat.show', $unit) }}" class="btn btn-outline btn-sm">Detail</a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="inventory-empty-cell">Tidak ada unit alat yang rusak atau tidak tersedia.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>

      <section class="card card-flush">
        <div class="card-header-bar">
          <h2 class="card-title">Jadwal Perawatan Terdekat</h2>
        </div>
        <div class="dash-table-scroll">
          <table>
            <thead>
              <tr>
                <th>Unit Alat</th>
                <th>Jenis Perawatan</th>
                <th>Periode</th>
                <th>Jadwal</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($jadwalPerawatanDekat as $jadwal)
                <tr>
                  <td>
                    <span class="inv-code">{{ $jadwal->unitAlat?->kode_inventaris ?? '-' }}</span>
                    <div><strong>{{ $jadwal->unitAlat?->jenisAlat?->nama ?? '-' }}</strong></div>
                  </td>
                  <td>{{ $jadwal->jenis_perawatan }}</td>
                  <td>{{ $jadwal->periode }}</td>
                  <td>{{ $jadwal->jadwal_berikutnya?->format('d M Y') ?? '-' }}</td>
                  <td>
                    @php
                      $jadwalBadge = match ($jadwal->status_jadwal) {
                          'Jatuh tempo' => 'badge-danger',
                          'Segera' => 'badge-warn',
                          default => 'badge-info',
                      };
                    @endphp
                    <span class="badge {{ $jadwalBadge }}">{{ $jadwal->status_jadwal }}</span>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="inventory-empty-cell">Belum ada jadwal perawatan tercatat.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>

      <section class="card card-flush">
        <div class="card-header-bar">
          <h2 class="card-title">Laporan Kerusakan Terbaru</h2>
          @if (\Illuminate\Support\Facades\Route::has('kerusakan.index'))
            <a href="{{ route('kerusakan.index') }}" class="btn btn-outline btn-sm">Lihat Semua Laporan</a>
          @endif
        </div>
        <div class="dash-table-scroll">
          <table>
            <thead>
              <tr>
                <th>Item</th>
                <th>Kerusakan</th>
                <th>Tingkat</th>
                <th>Pelapor</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($kerusakanTerbaru as $laporan)
                <tr>
                  <td><strong>{{ $laporan->nama_alat_unit }}</strong></td>
                  <td>{{ $laporan->bagian_rusak }}</td>
                  <td><span class="badge {{ $laporan->tingkat_kerusakan === 'Berat' ? 'badge-danger' : 'badge-warn' }}">{{ $laporan->tingkat_kerusakan }}</span></td>
                  <td>{{ $laporan->plpTeknisi?->user?->name ?? '-' }}</td>
                  <td>
                    <span class="badge {{ in_array($laporan->status, ['Selesai', 'Diperbaiki'], true) ? 'badge-ok' : 'badge-info' }}">{{ $laporan->status }}</span>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="inventory-empty-cell">Belum ada laporan kerusakan.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>

      <section class="card card-flush">
        <div class="card-header-bar">
          <h2 class="card-title">Riwayat Aktivitas Alat Terbaru</h2>
          <a href="{{ route('alat.index') }}" class="btn btn-outline btn-sm">Telusuri Alat</a>
        </div>
        <div class="dash-table-scroll">
          <table>
            <thead>
              <tr>
                <th>Tanggal</th>
                <th>Unit Alat</th>
                <th>Kejadian</th>
                <th>Keterangan</th>
                <th>Petugas</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($riwayatTerbaru as $riwayat)
                <tr>
                  <td>{{ $riwayat->tanggal_kejadian?->format('d M Y') ?? '-' }}</td>
                  <td>
                    <span class="inv-code">{{ $riwayat->unitAlat?->kode_inventaris ?? '-' }}</span>
                    <div class="meta-note">{{ $riwayat->unitAlat?->jenisAlat?->nama ?? '-' }}</div>
                  </td>
                  <td><span class="badge badge-neutral">{{ $riwayat->jenis_kejadian }}</span></td>
                  <td>{{ $riwayat->kejadian }}</td>
                  <td>{{ $riwayat->user?->name ?? 'Sistem' }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="inventory-empty-cell">Belum ada riwayat aktivitas alat.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>

      <section class="card">
        <div class="inventory-card-head">
          <h2 class="card-title">Jejak Aktivitas Terbaru</h2>
          <a href="{{ route('log-aktivitas.index') }}" class="btn btn-outline btn-sm">Lihat semua</a>
        </div>
        @if ($logAktivitasTerbaru->isNotEmpty())
          <ul class="inventory-summary-list">
            @foreach ($logAktivitasTerbaru as $log)
              <li>
                <div>
                  <span>{{ $log->aksi }}</span>
                  <small>{{ $log->user_label }}</small>
                </div>
                <span class="inv-tag">{{ $log->waktu?->format('d/m H:i') }}</span>
              </li>
            @endforeach
          </ul>
        @else
          <p class="inventory-empty">Belum ada aktivitas yang tercatat.</p>
        @endif
      </section>
    @elseif ($isPlp)
      <div class="stack-16">
        <div class="card">
          <div class="card-head-between">
            <h2 class="card-title">Permintaan Menunggu Persetujuan ({{ $peminjamanStats['diajukan'] }})</h2>
            @if (\Illuminate\Support\Facades\Route::has('persetujuan.index'))
              <a href="{{ route('persetujuan.index') }}" class="btn btn-outline btn-sm">Semua antrean</a>
            @endif
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Peminjam</th>
                  <th>Isi</th>
                  <th>Jadwal</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($pengajuanMenunggu as $loan)
                  <tr>
                    <td>
                      <strong>{{ $loan->nama_peminjam }}</strong>
                      @if ($loan->nama_kelompok && $loan->nama_kelompok !== 'Individu')
                        <div class="meta-note">{{ $loan->nama_kelompok }}</div>
                      @endif
                    </td>
                    <td>{{ $loan->ringkasanIsi() }}</td>
                    <td style="white-space:nowrap;">{{ $loan->tanggal_pinjam->format('d/m/Y') }} {{ substr($loan->waktu_mulai, 0, 5) }}</td>
                    <td>
                      <a href="{{ route('persetujuan.index', ['open' => $loan->id]) }}" class="btn btn-primary btn-sm">Tinjau</a>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="4" class="inventory-empty-cell">Tidak ada permintaan menunggu persetujuan.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>

        <div class="card">
          <div class="card-head-between">
            <h2 class="card-title">Perlu Dikembalikan ({{ $peminjamanStats['aktif'] }})</h2>
            @if (\Illuminate\Support\Facades\Route::has('pengembalian.index'))
              <a href="{{ route('pengembalian.index') }}" class="btn btn-outline btn-sm">Halaman kembali</a>
            @endif
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Peminjam</th>
                  <th>Batas</th>
                  <th>Status</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($peminjamanAktifDekat as $loan)
                  <tr class="{{ $loan->status === 'Terlambat' ? 'row-late' : '' }}">
                    <td>
                      <strong>{{ $loan->nama_peminjam }}</strong>
                      <div class="meta-note">{{ $loan->ringkasanIsi() }}</div>
                    </td>
                    <td style="white-space:nowrap;">{{ $loan->tanggal_rencana_kembali->format('d/m/Y') }} {{ substr($loan->waktu_rencana_kembali, 0, 5) }}</td>
                    <td>
                      <span class="badge {{ $loan->status === 'Terlambat' ? 'badge-danger' : 'badge-info' }}">{{ $loan->status }}</span>
                    </td>
                    <td>
                      <a href="{{ route('pengembalian.index', ['open' => $loan->id]) }}" class="btn btn-primary btn-sm">Proses</a>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="4" class="inventory-empty-cell">Tidak ada peminjaman aktif yang perlu dikembalikan.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    @elseif ($isKalab)
      <section class="card card-flush">
        <div class="card-header-bar">
          <h2 class="card-title">Laporan Menunggu Tinjauan Kalab ({{ $laporanInventarisKalabCount }})</h2>
          <a href="{{ route('kalab.persetujuan.index') }}" class="btn btn-outline btn-sm">Halaman tinjauan</a>
        </div>
        <div class="dash-table-scroll">
          <table>
            <thead><tr><th>No. Dokumen</th><th>Isi</th><th>Periode</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
              @forelse ($laporanInventarisKalab as $laporan)
                <tr>
                  <td>{{ $laporan->nomor_dokumen }}</td>
                  <td><strong>{{ $laporan->isi_laporan }}</strong></td>
                  <td>{{ $laporan->periode }}</td>
                  <td><span class="badge badge-warn">Ditinjau Kalab</span></td>
                  <td>
                    <div class="table-actions">
                      <a href="{{ route('kalab.persetujuan.show', $laporan->getKey()) }}" class="btn btn-primary btn-sm">Tinjau</a>
                      <a href="{{ route('kalab.laporan-inventaris.pdf', $laporan) }}" class="btn btn-outline btn-sm">PDF</a>
                      <a href="{{ route('kalab.laporan-inventaris.excel', $laporan) }}" class="btn btn-outline btn-sm">Excel</a>
                    </div>
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="inventory-empty-cell">Tidak ada laporan yang menunggu tinjauan Kalab.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>

      <section class="card card-flush">
        <div class="card-header-bar">
          <h2 class="card-title">Kerusakan Menunggu Tinjauan Kalab ({{ $laporanKerusakanKalabCount }})</h2>
          <a href="{{ route('kalab.kerusakan.index') }}" class="btn btn-outline btn-sm">Halaman kerusakan</a>
        </div>
        <div class="dash-table-scroll">
          <table>
            <thead><tr><th>Alat</th><th>Bagian Rusak</th><th>Usulan</th><th>Aksi</th></tr></thead>
            <tbody>
              @forelse ($laporanKerusakanKalab as $laporan)
                <tr>
                  <td><strong>{{ $laporan->nama_alat_unit }}</strong></td>
                  <td>{{ $laporan->bagian_rusak ?: '—' }}</td>
                  <td>{{ $laporan->tindak_lanjut ?: '—' }}</td>
                  <td><a href="{{ route('kalab.kerusakan.show', $laporan->getKey()) }}" class="btn btn-primary btn-sm">Tinjau</a></td>
                </tr>
              @empty
                <tr><td colspan="4" class="inventory-empty-cell">Tidak ada pengajuan kerusakan yang menunggu tinjauan Kalab.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>
      <p class="meta-note">Kalab menjadi pihak terakhir yang meninjau dan menyetujui laporan inventaris serta usulan kerusakan dan perbaikan.</p>
    @elseif ($isKajur)
      <section class="card card-flush">
        <div class="card-header-bar">
          <h2 class="card-title">Laporan Inventaris Disetujui Kalab ({{ $laporanInventarisKajurCount }})</h2>
          <a href="{{ route('kajur.laporan.index') }}" class="btn btn-outline btn-sm">Lihat Semua</a>
        </div>
        <div class="dash-table-scroll">
          <table>
            <thead><tr><th>No. Dokumen</th><th>Isi Laporan</th><th>Periode</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
              @forelse ($laporanInventarisKajur as $laporan)
                <tr>
                  <td><strong>{{ $laporan->nomor_dokumen }}</strong></td>
                  <td>{{ $laporan->isi_laporan }}</td>
                  <td>{{ $laporan->kategori_periode }} · {{ $laporan->periode }}</td>
                  <td><span class="badge badge-ok">{{ $laporan->status_laporan }}</span></td>
                  <td>
                    <div class="table-actions">
                      <a href="{{ route('kajur.laporan.show', $laporan) }}" class="btn btn-primary btn-sm">Detail</a>
                      <a href="{{ route('kajur.laporan.pdf', $laporan) }}" class="btn btn-outline btn-sm">PDF</a>
                      <a href="{{ route('kajur.laporan.excel', $laporan) }}" class="btn btn-outline btn-sm">Excel</a>
                    </div>
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="inventory-empty-cell">Belum ada laporan inventaris yang disetujui Kalab.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>

      <section class="card card-flush">
        <div class="card-header-bar">
          <h2 class="card-title">Perbaikan &amp; Penghapusan Disetujui Kalab ({{ $laporanKerusakanKajurCount }})</h2>
          <a href="{{ route('kajur.kerusakan.index') }}" class="btn btn-outline btn-sm">Lihat Semua</a>
        </div>
        <div class="dash-table-scroll">
          <table>
            <thead><tr><th>ID</th><th>Alat / Bahan</th><th>Usulan</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
              @forelse ($laporanKerusakanKajur as $laporan)
                @php
                  $kajurDmgClass = match ($laporan->status) {
                      'Disetujui Kalab' => 'badge-info',
                      'Diperbaiki', 'Selesai' => 'badge-ok',
                      'Dihapuskan' => 'badge-solid',
                      default => 'badge-neutral',
                  };
                  $kajurDmgLabel = $laporan->status === 'Diperbaiki' ? 'Selesai' : $laporan->status;
                @endphp
                <tr>
                  <td><strong>DMG-{{ str_pad((string) $laporan->getKey(), 2, '0', STR_PAD_LEFT) }}</strong></td>
                  <td><strong>{{ $laporan->nama_alat_unit }}</strong></td>
                  <td>{{ $laporan->tindak_lanjut ?: '—' }}</td>
                  <td><span class="badge {{ $kajurDmgClass }}">{{ $kajurDmgLabel }}</span></td>
                  <td><a href="{{ route('kajur.kerusakan.show', $laporan) }}" class="btn btn-outline btn-sm">Detail</a></td>
                </tr>
              @empty
                <tr><td colspan="5" class="inventory-empty-cell">Belum ada pengajuan perbaikan atau penghapusan yang disetujui Kalab.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>
    @endif
  </div>
@endsection
