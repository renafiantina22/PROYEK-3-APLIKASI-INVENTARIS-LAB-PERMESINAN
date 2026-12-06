@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard')

@section('content')
  @php
    $isAdmin = $user->hasRole('admin');
    $isPlp = $user->hasRole('plp_teknisi');
    $isKalab = $user->hasRole('kalab');

    $roleLabel = $user->peran?->nama ?? match ($user->tipe_akun) {
        'admin' => 'Admin',
        'plp_teknisi' => 'PLP / Teknisi',
        'kalab' => 'Kalab',
        default => 'Staf Lab',
    };

    $stokPerluPengadaan = $bahanStats['menipis'] + $bahanStats['habis'];
    $alatBermasalahCount = $unitStats['rusak'] + $unitStats['tidakTersedia'];

    if ($isPlp) {
        $statCards = [
            [
                'label' => 'Pengajuan Peminjaman',
                'value' => $peminjamanStats['diajukan'],
                'hint' => 'Menunggu persetujuan PLP',
                'accent' => 'stat-accent-blue',
                'href' => \Illuminate\Support\Facades\Route::has('persetujuan.index') ? route('persetujuan.index') : null,
            ],
            [
                'label' => 'Peminjaman Berjalan',
                'value' => $peminjamanStats['aktif'],
                'hint' => $peminjamanStats['terlambat'] . ' peminjaman terlambat',
                'accent' => 'stat-accent-violet',
                'href' => \Illuminate\Support\Facades\Route::has('peminjaman.aktif')
                    ? route('peminjaman.aktif')
                    : (\Illuminate\Support\Facades\Route::has('pengembalian.index') ? route('pengembalian.index') : null),
            ],
            [
                'label' => 'Perawatan Mendesak',
                'value' => $perawatanStats['jatuhTempo'],
                'hint' => 'Jatuh tempo atau segera dirawat',
                'accent' => 'stat-accent-orange',
                'href' => \Illuminate\Support\Facades\Route::has('perawatan.jadwal.index') ? route('perawatan.jadwal.index', ['filter' => 'jatuh-tempo']) : null,
            ],
            [
                'label' => 'Jadwal Terjadwal',
                'value' => $perawatanStats['terjadwal'],
                'hint' => 'Jadwal perawatan rutin',
                'accent' => 'stat-accent-green',
                'href' => \Illuminate\Support\Facades\Route::has('perawatan.jadwal.index') ? route('perawatan.jadwal.index', ['filter' => 'terjadwal']) : null,
            ],
            [
                'label' => 'Laporan Kerusakan Aktif',
                'value' => $kerusakanStats['aktif'],
                'hint' => 'Dari total ' . $kerusakanStats['total'] . ' laporan',
                'accent' => 'stat-accent-coral',
                'href' => \Illuminate\Support\Facades\Route::has('kerusakan.index') ? route('kerusakan.index') : null,
            ],
            [
                'label' => 'Unit Alat Tersedia',
                'value' => $unitStats['tersedia'],
                'hint' => 'Dari ' . $unitStats['total'] . ' unit (' . $unitStats['dipinjam'] . ' dipinjam)',
                'accent' => 'stat-accent-blue',
                'href' => route('alat.index', ['status' => 'Tersedia']),
            ],
            [
                'label' => 'Alat Rusak / Tdk Tersedia',
                'value' => $alatBermasalahCount,
                'hint' => $unitStats['rusak'] . ' kondisi rusak',
                'accent' => 'stat-accent-orange',
                'href' => route('alat.index', ['status' => 'Tidak tersedia']),
            ],
            [
                'label' => 'Stok Menipis & Habis',
                'value' => $stokPerluPengadaan,
                'hint' => $bahanStats['habis'] . ' habis · ' . $bahanStats['menipis'] . ' menipis',
                'accent' => 'stat-accent-green',
                'href' => route('bahan.index', ['status' => 'Stok menipis']),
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
    } else {
        $statCards = [
            [
                'label' => 'Total Unit Alat',
                'value' => $unitStats['total'],
                'hint' => $unitStats['jenisAlat'] . ' jenis alat terdaftar',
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
                'label' => 'Unit Sedang Dipinjam',
                'value' => $unitStats['dipinjam'],
                'hint' => $peminjamanStats['aktif'] . ' peminjaman aktif',
                'accent' => 'stat-accent-violet',
                'href' => route('alat.index', ['status' => 'Dipinjam']),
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
                'accent' => 'stat-accent-green',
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
                'label' => 'Perawatan Mendesak',
                'value' => $perawatanStats['jatuhTempo'],
                'hint' => $perawatanStats['terjadwal'] . ' jadwal rutin terjadwal',
                'accent' => 'stat-accent-blue',
                'href' => null,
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
        <p class="mumtaz-greeting-sub">{{ $isKalab ? 'Ringkasan laporan inventaris resmi dan tindak lanjut kerusakan laboratorium.' : 'Ringkasan inventaris dan operasional Lab Permesinan untuk peran ' . $roleLabel . '.' }}</p>
      </div>
      <div class="dash-quick-bar">
        <span class="mumtaz-lab-pill">{{ $roleLabel }} · Lab Permesinan</span>
        @if ($isPlp)
          @if (\Illuminate\Support\Facades\Route::has('persetujuan.index'))
            <a href="{{ route('persetujuan.index') }}" class="btn btn-primary btn-sm">Persetujuan Peminjaman</a>
          @endif
          @if (\Illuminate\Support\Facades\Route::has('pengembalian.index'))
            <a href="{{ route('pengembalian.index') }}" class="btn btn-outline btn-sm">Pengembalian</a>
          @endif
          @if (\Illuminate\Support\Facades\Route::has('perawatan.jadwal.index'))
            <a href="{{ route('perawatan.jadwal.index') }}" class="btn btn-outline btn-sm">Jadwal Perawatan</a>
          @endif
          @if (\Illuminate\Support\Facades\Route::has('kerusakan.create'))
            <a href="{{ route('kerusakan.create') }}" class="btn btn-outline btn-sm">Lapor Kerusakan</a>
          @endif
        @elseif ($isKalab)
          <span class="mumtaz-lab-pill">Lab Permesinan</span>
        @endif
      </div>
    </div>

    <div class="dash-kpi-row">
      @foreach ($statCards as $card)
        @if ($card['href'])
          <a href="{{ $card['href'] }}" class="stat-card stat-card-interactive stat-card-link {{ $card['accent'] }}">
            <div class="stat-label"><span class="stat-label-text">{{ $card['label'] }}</span></div>
            <div class="stat-value">{{ $card['value'] }}</div>
            <div class="stat-hint">{{ $card['hint'] }}</div>
          </a>
        @else
          <div class="stat-card {{ $card['accent'] }}">
            <div class="stat-label"><span class="stat-label-text">{{ $card['label'] }}</span></div>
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
                <tr>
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
          <a href="{{ route('alat.index') }}" class="btn btn-outline btn-sm">Daftar Alat</a>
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
      <section class="card card-flush">
        <div class="card-header-bar">
          <h2 class="card-title">Antrean Pengajuan Menunggu Persetujuan</h2>
          @if (\Illuminate\Support\Facades\Route::has('persetujuan.index'))
            <a href="{{ route('persetujuan.index') }}" class="btn btn-outline btn-sm">Buka Persetujuan</a>
          @endif
        </div>
        <div class="dash-table-scroll">
          <table>
            <thead>
              <tr>
                <th>Kode &amp; Peminjam</th>
                <th>Jenis</th>
                <th>Jadwal</th>
                <th>Item</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($pengajuanMenunggu as $loan)
                <tr>
                  <td>
                    <div><strong>{{ $loan->nama_peminjam }}</strong></div>
                    <div class="meta-note">{{ $loan->kode_peminjaman }} · {{ $loan->nim_nip }}</div>
                  </td>
                  <td>{{ $loan->jenis_peminjaman }}</td>
                  <td style="white-space:nowrap;">{{ $loan->tanggal_pinjam->format('d/m/Y') }} {{ substr($loan->waktu_mulai, 0, 5) }}</td>
                  <td>{{ $loan->rincian_count }} item</td>
                  <td>
                    <a href="{{ route('persetujuan.index', ['open' => $loan->id]) }}" class="btn btn-primary btn-sm">Tinjau</a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="inventory-empty-cell">Tidak ada pengajuan peminjaman yang menunggu persetujuan.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>

      <section class="card card-flush">
        <div class="card-header-bar">
          <h2 class="card-title">Peminjaman Berjalan &amp; Terlambat</h2>
          @if (\Illuminate\Support\Facades\Route::has('peminjaman.aktif'))
            <a href="{{ route('peminjaman.aktif') }}" class="btn btn-outline btn-sm">Lihat Semua</a>
          @endif
        </div>
        <div class="dash-table-scroll">
          <table>
            <thead>
              <tr>
                <th>Kode &amp; Peminjam</th>
                <th>Jenis</th>
                <th>Batas Kembali</th>
                <th>Unit</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($peminjamanAktifDekat as $loan)
                <tr class="{{ $loan->status === 'Terlambat' ? 'row-late' : '' }}">
                  <td>
                    <div><strong>{{ $loan->nama_peminjam }}</strong></div>
                    <div class="meta-note">{{ $loan->kode_peminjaman }} · {{ $loan->nim_nip }}</div>
                  </td>
                  <td>{{ $loan->jenis_peminjaman }}</td>
                  <td style="white-space:nowrap;">{{ $loan->tanggal_rencana_kembali->format('d/m/Y') }} {{ substr($loan->waktu_rencana_kembali, 0, 5) }}</td>
                  <td>{{ $loan->serah_unit_count }} unit</td>
                  <td>
                    <span class="badge {{ $loan->status === 'Terlambat' ? 'badge-danger' : 'badge-info' }}">{{ $loan->status }}</span>
                  </td>
                  <td>
                    <a href="{{ route('pengembalian.index', ['open' => $loan->id]) }}" class="btn btn-outline btn-sm">Proses Kembali</a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="inventory-empty-cell">Tidak ada peminjaman aktif saat ini.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>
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
    @endif
  </div>
@endsection
