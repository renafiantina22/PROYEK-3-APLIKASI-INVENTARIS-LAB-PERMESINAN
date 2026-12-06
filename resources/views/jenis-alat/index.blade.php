@extends('layouts.app')

@section('title', 'Master Jenis Alat')
@section('page_title', 'Master Jenis Alat')

@section('header_actions')
  <a href="{{ route('jenis-alat.index', array_filter(['q' => $query, 'kategori' => $kategori !== 'Semua' ? $kategori : null, 'tambah' => 1])) }}" class="btn btn-primary btn-sm">+ Tambah Jenis Alat</a>
@endsection

@section('content')
  <div class="stack-16">
    @if ($errors->any())
      <div class="inline-alert inline-alert-danger" role="alert">
        <strong>Periksa input:</strong> <span>{{ $errors->first() }}</span>
      </div>
    @endif

    @if ($showForm || $errors->any())
      <section class="card">
        <div class="inventory-card-head">
          <h2 class="card-title">Tambah Jenis Alat</h2>
          <a href="{{ route('jenis-alat.index', array_filter(['q' => $query, 'kategori' => $kategori !== 'Semua' ? $kategori : null])) }}" class="btn btn-back btn-sm">Batal</a>
        </div>
        <form method="POST" action="{{ route('jenis-alat.store') }}" class="stack-16">
          @csrf
          <div class="grid-3">
            <div class="field-group">
              <label for="ja-kode">Kode Jenis</label>
              <input id="ja-kode" name="kode" class="input" value="{{ old('kode') }}" placeholder="JA-001 (opsional)" />
            </div>
            <div class="field-group">
              <label for="ja-nama">Nama Jenis Alat <span class="req-star">*</span></label>
              <input id="ja-nama" name="nama" class="input" value="{{ old('nama') }}" placeholder="Jangka Sorong Digital 150mm" required />
            </div>
            <div class="field-group">
              <label for="ja-kategori">Kategori <span class="req-star">*</span></label>
              <select id="ja-kategori" name="kategori" class="select" required>
                @foreach ($kategoriOptions as $opt)
                  <option value="{{ $opt }}" {{ old('kategori', 'Alat kecil') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                @endforeach
              </select>
            </div>
          </div>
          <div class="grid-2">
            <div class="field-group">
              <label for="ja-ukur">Kelompok Alat <span class="req-star">*</span></label>
              <select id="ja-ukur" name="jenis_ukur" class="select" required>
                @foreach ($jenisUkurOptions as $opt)
                  <option value="{{ $opt }}" {{ old('jenis_ukur', 'Alat ukur') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                @endforeach
              </select>
            </div>
            <div class="field-group">
              <label for="ja-spek">Spesifikasi</label>
              <input id="ja-spek" name="spesifikasi" class="input" value="{{ old('spesifikasi') }}" placeholder="Ketelitian 0.01 mm, bahan stainless steel" />
            </div>
          </div>
          <div>
            <button type="submit" class="btn btn-primary btn-sm">Simpan Jenis Alat</button>
          </div>
        </form>
      </section>
    @endif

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
              <th>Aksi</th>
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
                <td>
                  <a href="{{ route('jenis-alat.show', $item) }}" class="explorer-crumb"><strong>{{ $item->unit_alat_count }}</strong> unit</a>
                </td>
                <td>
                  <div class="table-actions">
                    <a href="{{ route('jenis-alat.show', $item) }}" class="btn btn-outline btn-sm">Lihat Unit</a>
                    <a href="{{ route('jenis-alat.edit', $item) }}" class="btn btn-outline btn-sm">Edit</a>
                    <form method="POST" action="{{ route('jenis-alat.destroy', $item) }}" onsubmit="return confirm('Hapus jenis alat ini?');">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                    </form>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="7" class="inventory-empty-cell">
                  @if ($query !== '' || $kategori !== 'Semua')
                    Tidak ada jenis alat yang cocok dengan filter.
                  @else
                    Belum ada master jenis alat. Klik <strong>+ Tambah Jenis Alat</strong> untuk menambahkan.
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
