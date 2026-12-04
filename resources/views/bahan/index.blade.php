@extends('layouts.app')

@section('title', $readOnly ? 'Daftar Barang (Lihat)' : 'Daftar Barang')
@section('page_title', $readOnly ? 'Daftar Barang (Lihat)' : 'Daftar Barang')

@section('header_actions')
  @if (! $readOnly)
    <a href="{{ route('bahan.create') }}" class="btn btn-primary btn-sm">+ Tambah Barang</a>
  @endif
@endsection

@section('content')
  <div class="stack-16 inventory-page">
    <div class="grid-4">
      <a href="{{ route('bahan.index') }}" class="stat-card stat-card-interactive" style="text-decoration:none;">
        <div class="stat-label"><span class="stat-label-text">Total Barang</span></div>
        <div class="stat-value">{{ $summary['total'] }}</div>
        <div class="stat-hint">Semua jenis bahan</div>
      </a>
      <a href="{{ route('bahan.index', ['status' => 'Tersedia']) }}" class="stat-card stat-card-interactive stat-accent-green" style="text-decoration:none;">
        <div class="stat-label"><span class="stat-label-text">Tersedia</span></div>
        <div class="stat-value">{{ $summary['tersedia'] }}</div>
        <div class="stat-hint">Stok di atas batas minimum</div>
      </a>
      <a href="{{ route('bahan.index', ['status' => 'Stok menipis']) }}" class="stat-card stat-card-interactive stat-accent-orange" style="text-decoration:none;">
        <div class="stat-label"><span class="stat-label-text">Stok Menipis</span></div>
        <div class="stat-value">{{ $summary['menipis'] }}</div>
        <div class="stat-hint">Perlu pengadaan segera</div>
      </a>
      <a href="{{ route('bahan.index', ['status' => 'Habis']) }}" class="stat-card stat-card-interactive stat-accent-coral" style="text-decoration:none;">
        <div class="stat-label"><span class="stat-label-text">Habis</span></div>
        <div class="stat-value">{{ $summary['habis'] }}</div>
        <div class="stat-hint">Stok kosong (0)</div>
      </a>
    </div>

    <section class="card">
      <form method="GET" action="{{ route('bahan.index') }}" class="inventory-filters">
        <div class="field-group">
          <label for="bahan-search">Cari</label>
          <input id="bahan-search" type="search" name="q" class="input" value="{{ $query }}" placeholder="Nama, kode, merek, atau spesifikasi barang" />
        </div>
        <div class="field-group">
          <label for="bahan-sifat">Sifat</label>
          <select id="bahan-sifat" name="sifat" class="select">
            <option value="Semua" {{ $sifat === 'Semua' ? 'selected' : '' }}>Semua</option>
            <option value="Sekali habis" {{ $sifat === 'Sekali habis' ? 'selected' : '' }}>Sekali habis</option>
            <option value="Pakai ulang" {{ $sifat === 'Pakai ulang' ? 'selected' : '' }}>Pakai ulang</option>
          </select>
        </div>
        <div class="field-group">
          <label for="bahan-lokasi">Lokasi</label>
          <select id="bahan-lokasi" name="area_id" class="select">
            <option value="Semua" {{ $areaId === 'Semua' ? 'selected' : '' }}>Semua</option>
            @foreach ($areas as $area)
              <option value="{{ $area->id }}" {{ (string) $areaId === (string) $area->id ? 'selected' : '' }}>{{ $area->nama }}</option>
            @endforeach
          </select>
        </div>
        <div class="field-group">
          <label for="bahan-status">Status</label>
          <select id="bahan-status" name="status" class="select">
            <option value="Semua" {{ $status === 'Semua' ? 'selected' : '' }}>Semua</option>
            <option value="Tersedia" {{ $status === 'Tersedia' ? 'selected' : '' }}>Tersedia</option>
            <option value="Stok menipis" {{ $status === 'Stok menipis' ? 'selected' : '' }}>Stok menipis</option>
            <option value="Habis" {{ $status === 'Habis' ? 'selected' : '' }}>Habis</option>
          </select>
        </div>
        <div style="grid-column: 1 / -1; display:flex; gap:8px;">
          <button type="submit" class="btn btn-outline btn-sm">Terapkan Filter</button>
          @if ($query !== '' || $sifat !== 'Semua' || $areaId !== 'Semua' || $status !== 'Semua')
            <a href="{{ route('bahan.index') }}" class="btn btn-outline btn-sm">Reset Filter</a>
          @endif
        </div>
      </form>
    </section>

    <section class="card">
      <div class="inventory-card-head">
        <div>
          <h2 class="card-title">Barang dan bahan</h2>
          <p class="inventory-result-count">Menampilkan {{ $barangs->count() }} dari {{ $summary['total'] }} data</p>
        </div>
      </div>

      <div class="table-wrap inventory-scroll">
        <table>
          <thead>
            <tr>
              <th>Kode</th>
              <th>Nama barang</th>
              <th>Spesifikasi</th>
              <th>Sifat</th>
              <th>Stok</th>
              <th>Minimum</th>
              <th>Lokasi</th>
              <th>Status</th>
              @if (! $readOnly)
                <th>Aksi</th>
              @endif
            </tr>
          </thead>
          <tbody>
            @forelse ($barangs as $item)
              <tr>
                <td><span class="inv-tag">{{ $item->kode }}</span></td>
                <td>
                  <div class="item-media-row">
                    @if ($item->gambarUrl())
                      <img src="{{ $item->gambarUrl() }}" alt="{{ $item->nama }}" class="item-thumb-sm" />
                    @endif
                    <div>
                      <strong>{{ $item->nama }}</strong>
                      @if ($item->merek)
                        <div class="explorer-subtext">{{ $item->merek }}</div>
                      @endif
                    </div>
                  </div>
                </td>
                <td>{{ $item->spesifikasi ?: '-' }}</td>
                <td>
                  <span class="badge {{ $item->sifat === 'Sekali habis' ? 'badge-neutral' : 'badge-info' }}">{{ $item->sifat }}</span>
                </td>
                <td><strong>{{ $item->stok }}</strong> {{ $item->satuan }}</td>
                <td>{{ $item->min_stok }} {{ $item->satuan }}</td>
                <td>
                  <a href="{{ route('lokasi.index', array_filter(['area_id' => $item->area_id, 'lemari_id' => $item->lemari_id, 'rak_id' => $item->rak_id])) }}" class="explorer-crumb">{{ $item->lokasiLabel() ?: '-' }}</a>
                </td>
                <td>
                  <span class="badge {{ $item->status === 'Tersedia' ? 'badge-ok' : ($item->status === 'Stok menipis' ? 'badge-warn' : 'badge-danger') }}">{{ $item->status }}</span>
                </td>
                @if (! $readOnly)
                  <td>
                    <div class="table-actions">
                      <form method="POST" action="{{ route('bahan.stok', $item) }}" style="display:inline-flex; gap:4px; align-items:center;">
                        @csrf
                        <input type="hidden" name="jumlah" value="1" />
                        <button type="submit" name="mode" value="masuk" class="btn btn-outline btn-sm" title="Tambah stok 1">+1</button>
                        <button type="submit" name="mode" value="keluar" class="btn btn-outline btn-sm" title="Kurangi stok 1">-1</button>
                      </form>
                      <a href="{{ route('bahan.edit', $item) }}" class="btn btn-outline btn-sm">Kelola</a>
                    </div>
                  </td>
                @endif
              </tr>
            @empty
              <tr>
                <td colspan="{{ $readOnly ? 8 : 9 }}" class="inventory-empty-cell">
                  @if ($query !== '' || $sifat !== 'Semua' || $areaId !== 'Semua' || $status !== 'Semua')
                    Tidak ada barang yang cocok dengan filter.
                  @else
                    Belum ada data barang habis pakai.
                  @endif
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </div>
@endsection
