@extends('layouts.app')

@section('title', $readOnly ? 'Daftar Alat (Lihat)' : 'Daftar Alat')
@section('page_title', $readOnly ? 'Daftar Alat (Lihat)' : 'Daftar Alat')

@section('header_actions')
  @if (! $readOnly)
    <a href="{{ route('jenis-alat.index') }}" class="btn btn-outline btn-sm">Master Jenis Alat</a>
    @if (\Illuminate\Support\Facades\Route::has('alat.create'))
      <a href="{{ route('alat.create') }}" class="btn btn-primary btn-sm">+ Tambah Alat</a>
    @endif
  @endif
@endsection

@section('content')
  <div class="stack-16 inventory-page">
    <section class="card">
      <form method="GET" action="{{ route('alat.index') }}" class="inventory-filters">
        <div class="field-group">
          <label for="inventory-search">Cari</label>
          <input id="inventory-search" type="search" name="q" class="input" value="{{ $query }}" placeholder="Nama, merek, spesifikasi, atau no. inventaris" />
        </div>
        <div class="field-group">
          <label for="daftar-kat">Kategori</label>
          <select id="daftar-kat" name="kategori" class="select">
            <option value="Semua" {{ $kategori === 'Semua' ? 'selected' : '' }}>Semua</option>
            <option value="Alat besar" {{ $kategori === 'Alat besar' ? 'selected' : '' }}>Alat besar</option>
            <option value="Alat kecil" {{ $kategori === 'Alat kecil' ? 'selected' : '' }}>Alat kecil</option>
          </select>
        </div>
        <div class="field-group">
          <label for="daftar-lokasi">Lokasi</label>
          <select id="daftar-lokasi" name="area_id" class="select">
            <option value="Semua" {{ $areaId === 'Semua' ? 'selected' : '' }}>Semua</option>
            @foreach ($areas as $area)
              <option value="{{ $area->id }}" {{ (string) $areaId === (string) $area->id ? 'selected' : '' }}>{{ $area->nama }}</option>
            @endforeach
          </select>
        </div>
        <div class="field-group">
          <label for="daftar-status">Status</label>
          <select id="daftar-status" name="status" class="select">
            <option value="Semua" {{ $status === 'Semua' ? 'selected' : '' }}>Semua</option>
            <option value="Tersedia" {{ $status === 'Tersedia' ? 'selected' : '' }}>Tersedia</option>
            <option value="Dipinjam" {{ $status === 'Dipinjam' ? 'selected' : '' }}>Dipinjam</option>
            <option value="Tidak tersedia" {{ $status === 'Tidak tersedia' ? 'selected' : '' }}>Tidak tersedia</option>
          </select>
        </div>
        <div style="grid-column: 1 / -1; display:flex; gap:8px;">
          <button type="submit" class="btn btn-outline btn-sm">Terapkan Filter</button>
          @if ($query !== '' || $kategori !== 'Semua' || $areaId !== 'Semua' || $status !== 'Semua')
            <a href="{{ route('alat.index') }}" class="btn btn-outline btn-sm">Reset Filter</a>
          @endif
        </div>
      </form>
    </section>

    <section class="card">
      <div class="inventory-card-head">
        <div>
          <h2 class="card-title">Unit alat</h2>
          <p class="inventory-result-count">Menampilkan {{ $units->count() }} dari {{ $totalUnits }} data</p>
        </div>
      </div>

      <div class="table-wrap inventory-scroll">
        <table>
          <thead>
            <tr>
              <th>No. inventaris</th>
              <th>Nama alat</th>
              <th>Spesifikasi</th>
              <th>Lokasi</th>
              <th>Kondisi</th>
              <th>Status</th>
              <th>Detail</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($units as $unit)
              <tr>
                <td><span class="inv-tag">{{ $unit->kode_inventaris }}</span></td>
                <td>
                  <div class="item-media-row">
                    @if ($unit->gambarUrl())
                      <img src="{{ $unit->gambarUrl() }}" alt="{{ $unit->jenisAlat?->nama }}" class="item-thumb-sm" />
                    @endif
                    <div>
                      <strong>{{ $unit->jenisAlat?->nama }}</strong>
                      @if ($unit->merek)
                        <div class="explorer-subtext">{{ $unit->merek }} · {{ $unit->jenisAlat?->kategori }}</div>
                      @else
                        <div class="explorer-subtext">{{ $unit->jenisAlat?->kategori }}</div>
                      @endif
                    </div>
                  </div>
                </td>
                <td>{{ $unit->jenisAlat?->spesifikasi ?: '-' }}</td>
                <td>
                  <a href="{{ route('lokasi.index', array_filter(['area_id' => $unit->area_id, 'lemari_id' => $unit->lemari_id, 'rak_id' => $unit->rak_id])) }}" class="explorer-crumb">{{ $unit->lokasiLabel() ?: '-' }}</a>
                </td>
                <td>
                  <span class="badge {{ $unit->kondisi === 'Baik' ? 'badge-ok' : 'badge-danger' }}">{{ $unit->kondisi }}</span>
                </td>
                <td>
                  <span class="badge {{ $unit->status === 'Tersedia' ? 'badge-ok' : ($unit->status === 'Dipinjam' ? 'badge-info' : 'badge-danger') }}">{{ $unit->status }}</span>
                </td>
                <td>
                  @if (\Illuminate\Support\Facades\Route::has('alat.show'))
                    <a href="{{ route('alat.show', $unit) }}" class="btn btn-outline btn-sm">Rincian</a>
                  @else
                    <span class="meta-note">-</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="7" class="inventory-empty-cell">
                  @if ($query !== '' || $kategori !== 'Semua' || $areaId !== 'Semua' || $status !== 'Semua')
                    Tidak ada unit alat yang cocok dengan filter.
                  @else
                    Belum ada unit alat terdaftar.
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
