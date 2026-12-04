@extends('layouts.app')

@section('title', 'Master Jenis Alat')
@section('page_title', 'Master Jenis Alat')

@section('header_actions')
  @if (\Illuminate\Support\Facades\Route::has('alat.index'))
    <a href="{{ route('alat.index') }}" class="btn btn-outline btn-sm">Daftar Unit Alat</a>
  @endif
  @if (\Illuminate\Support\Facades\Route::has('jenis-alat.store'))
    <a href="{{ route('jenis-alat.index', array_filter(['q' => $query, 'kategori' => $kategori !== 'Semua' ? $kategori : null, 'tambah' => 1])) }}" class="btn btn-primary btn-sm">+ Tambah Jenis Alat</a>
  @endif
@endsection

@section('content')
  <div class="stack-16">
    <section class="card">
      <div class="inventory-card-head">
        <div>
          <h2 class="card-title">Daftar Jenis Alat</h2>
          <p class="inventory-result-count">Menampilkan {{ $jenisAlats->count() }} jenis alat</p>
        </div>
      </div>

      <form method="GET" action="{{ route('jenis-alat.index') }}" class="inline-filter-bar">
        <div class="field-group">
          <label for="ja-search">Cari</label>
          <input id="ja-search" type="search" name="q" class="input" value="{{ $query }}" placeholder="Nama, kode, kelompok, atau spesifikasi" />
        </div>
        <div class="field-group">
          <label for="ja-filter-kat">Kategori</label>
          <select id="ja-filter-kat" name="kategori" class="select">
            <option value="Semua" {{ $kategori === 'Semua' ? 'selected' : '' }}>Semua</option>
            @foreach ($kategoriOptions as $opt)
              <option value="{{ $opt }}" {{ $kategori === $opt ? 'selected' : '' }}>{{ $opt }}</option>
            @endforeach
          </select>
        </div>
        <div class="field-group" style="justify-content:flex-end;">
          <label>&nbsp;</label>
          <div style="display:flex; gap:8px;">
            <button type="submit" class="btn btn-outline btn-sm">Terapkan</button>
            @if ($query !== '' || $kategori !== 'Semua')
              <a href="{{ route('jenis-alat.index') }}" class="btn btn-outline btn-sm">Reset</a>
            @endif
          </div>
        </div>
      </form>

      <div class="table-wrap inventory-scroll">
        <table>
          <thead>
            <tr>
              <th>Kode</th>
              <th>Nama Jenis Alat</th>
              <th>Kategori</th>
              <th>Kelompok</th>
              <th>Spesifikasi</th>
              <th>Jumlah Unit</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($jenisAlats as $item)
              <tr>
                <td><span class="inv-tag">{{ $item->kode ?: '-' }}</span></td>
                <td><strong>{{ $item->nama }}</strong></td>
                <td>
                  <span class="badge {{ $item->kategori === 'Alat besar' ? 'badge-info' : 'badge-neutral' }}">{{ $item->kategori }}</span>
                </td>
                <td>{{ $item->jenis_ukur }}</td>
                <td>{{ $item->spesifikasi ?: '-' }}</td>
                <td><strong>{{ $item->unit_alat_count }}</strong> unit</td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="inventory-empty-cell">
                  @if ($query !== '' || $kategori !== 'Semua')
                    Tidak ada jenis alat yang cocok dengan filter.
                  @else
                    Belum ada data master jenis alat.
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
