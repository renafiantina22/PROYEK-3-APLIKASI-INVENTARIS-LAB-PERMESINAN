@extends('layouts.app')

@section('title', 'Lokasi Penyimpanan')
@section('page_title', 'Lokasi Penyimpanan')

@php
  $baseParams = array_filter([
      'area_id' => $selectedArea?->id,
      'lemari_id' => $selectedLemari?->id,
      'rak_id' => $selectedRak?->id,
  ]);
  $backParams = $selectedRak
      ? ['area_id' => $selectedArea->id, 'lemari_id' => $selectedLemari->id]
      : ($selectedLemari ? ['area_id' => $selectedArea->id] : []);
  $folderTitle = $selectedRak
      ? $selectedRak->nama
      : ($selectedLemari
          ? $selectedLemari->nama
          : ($selectedArea ? $selectedArea->nama : 'Lab Permesinan'));
@endphp

@section('header_actions')
  <div class="win-new-wrap" id="win-new-wrap">
    <button type="button" class="btn btn-primary" id="hdr-win-new" aria-expanded="false">+ Tambah &#9662;</button>
    <div class="win-new-menu hidden" id="hdr-win-menu" role="menu">
      <a href="{{ route('lokasi.index', array_merge($baseParams, ['tambah' => 'area'])) }}" class="win-new-item" role="menuitem">
        <svg class="explorer-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/></svg>
        <span>Area</span>
      </a>
      <a href="{{ route('lokasi.index', array_merge($baseParams, ['tambah' => 'lemari'])) }}" class="win-new-item" role="menuitem">
        <svg class="explorer-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="2"/><line x1="12" y1="3" x2="12" y2="21"/></svg>
        <span>Lemari</span>
      </a>
      <a href="{{ route('lokasi.index', array_merge($baseParams, ['tambah' => 'rak'])) }}" class="win-new-item" role="menuitem">
        <svg class="explorer-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="3" y1="10" x2="21" y2="10"/><line x1="3" y1="15" x2="21" y2="15"/></svg>
        <span>Rak</span>
      </a>
      <a href="{{ route('lokasi.index', array_merge($baseParams, ['tambah' => 'alat'])) }}" class="win-new-item" role="menuitem">
        <svg class="explorer-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
        <span>Alat</span>
      </a>
      <a href="{{ route('lokasi.index', array_merge($baseParams, ['tambah' => 'barang'])) }}" class="win-new-item" role="menuitem">
        <svg class="explorer-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
        <span>Barang</span>
      </a>
    </div>
  </div>
@endsection

@section('content')
  <div class="stack-16">
    @if ($errors->any())
      <div class="inline-alert inline-alert-danger" role="alert">
        <strong>Periksa input:</strong> <span>{{ $errors->first() }}</span>
      </div>
    @endif

    <div class="lokasi-split {{ in_array($tambah, ['area', 'lemari', 'rak', 'alat', 'barang'], true) ? 'lokasi-split-open' : '' }}">
      @if (in_array($tambah, ['area', 'lemari', 'rak', 'alat', 'barang'], true))
        <aside class="lokasi-form-panel">
    @endif

    @if ($tambah === 'area')
      <section class="card">
        <div class="inventory-card-head">
          <h2 class="card-title">Tambah Area Penyimpanan</h2>
          <a href="{{ route('lokasi.index', $baseParams) }}" class="btn btn-back btn-sm">Batal</a>
        </div>
        <form method="POST" action="{{ route('lokasi.area.store') }}" class="stack-16">
          @csrf
          <input type="hidden" name="return_area_id" value="{{ $selectedArea?->id }}" />
          <input type="hidden" name="return_lemari_id" value="{{ $selectedLemari?->id }}" />
          <input type="hidden" name="return_rak_id" value="{{ $selectedRak?->id }}" />
          <div class="grid-3">
            <div class="field-group">
              <label for="area-kode">Kode Area <span class="req-star">*</span></label>
              <input id="area-kode" name="kode" class="input" value="{{ old('kode') }}" placeholder="AREA-BUBUT" required />
            </div>
            <div class="field-group">
              <label for="area-nama">Nama Area <span class="req-star">*</span></label>
              <input id="area-nama" name="nama" class="input" value="{{ old('nama') }}" placeholder="Area Bubut" required />
            </div>
            <div class="field-group">
              <label for="area-ket">Keterangan</label>
              <input id="area-ket" name="keterangan" class="input" value="{{ old('keterangan') }}" placeholder="Opsional" />
            </div>
          </div>
          <div>
            <button type="submit" class="btn btn-primary btn-sm">Simpan Area</button>
          </div>
        </form>
      </section>
    @elseif ($tambah === 'lemari')
      <section class="card">
        <div class="inventory-card-head">
          <h2 class="card-title">Tambah Lemari</h2>
          <a href="{{ route('lokasi.index', $baseParams) }}" class="btn btn-back btn-sm">Batal</a>
        </div>
        @if ($allAreas->isEmpty())
          <p class="inventory-empty">Belum ada Area. Tambahkan Area terlebih dahulu lewat tombol <strong>+ Tambah ▾ → Area</strong>.</p>
        @else
          <form method="POST" action="{{ route('lokasi.lemari.store') }}" class="stack-16">
            @csrf
            <input type="hidden" name="return_area_id" value="{{ $selectedArea?->id }}" />
            <input type="hidden" name="return_lemari_id" value="{{ $selectedLemari?->id }}" />
            <input type="hidden" name="return_rak_id" value="{{ $selectedRak?->id }}" />
            <div class="grid-2">
              <div class="field-group">
                <label for="lemari-area">Area <span class="req-star">*</span></label>
                <select id="lemari-area" name="area_id" class="select" required>
                  @foreach ($allAreas as $a)
                    <option value="{{ $a->id }}" {{ (string) old('area_id', $selectedArea?->id) === (string) $a->id ? 'selected' : '' }}>{{ $a->nama }}</option>
                  @endforeach
                </select>
              </div>
              <div class="field-group">
                <label for="lemari-kode">Kode Lemari <span class="req-star">*</span></label>
                <input id="lemari-kode" name="kode" class="input" value="{{ old('kode') }}" placeholder="LMR-901" required />
              </div>
              <div class="field-group">
                <label for="lemari-nama">Nama Lemari <span class="req-star">*</span></label>
                <input id="lemari-nama" name="nama" class="input" value="{{ old('nama') }}" placeholder="Lemari 901" required />
              </div>
              <div class="field-group">
                <label for="lemari-ket">Keterangan</label>
                <input id="lemari-ket" name="keterangan" class="input" value="{{ old('keterangan') }}" placeholder="Opsional" />
              </div>
            </div>
            <div>
              <button type="submit" class="btn btn-primary btn-sm">Simpan Lemari</button>
            </div>
          </form>
        @endif
      </section>
    @elseif ($tambah === 'rak')
      <section class="card">
        <div class="inventory-card-head">
          <h2 class="card-title">Tambah Rak Penyimpanan</h2>
          <a href="{{ route('lokasi.index', $baseParams) }}" class="btn btn-back btn-sm">Batal</a>
        </div>
        @if ($allLemaris->isEmpty())
          <p class="inventory-empty">Belum ada Lemari. Tambahkan Lemari terlebih dahulu lewat tombol <strong>+ Tambah ▾ → Lemari</strong>.</p>
        @else
          <form method="POST" action="{{ route('lokasi.rak.store') }}" class="stack-16">
            @csrf
            <input type="hidden" name="return_area_id" value="{{ $selectedArea?->id }}" />
            <input type="hidden" name="return_lemari_id" value="{{ $selectedLemari?->id }}" />
            <input type="hidden" name="return_rak_id" value="{{ $selectedRak?->id }}" />
            <div class="grid-2">
              <div class="field-group">
                <label for="rak-lemari">Lemari <span class="req-star">*</span></label>
                <select id="rak-lemari" name="lemari_id" class="select" required>
                  @foreach ($allLemaris as $lk)
                    @php
                      $areaName = $allAreas->firstWhere('id', $lk->area_id)?->nama;
                    @endphp
                    <option value="{{ $lk->id }}" {{ (string) old('lemari_id', $selectedLemari?->id) === (string) $lk->id ? 'selected' : '' }}>{{ $areaName ? $areaName . ' › ' : '' }}{{ $lk->nama }}</option>
                  @endforeach
                </select>
              </div>
              <div class="field-group">
                <label for="rak-kode">Kode Rak <span class="req-star">*</span></label>
                <input id="rak-kode" name="kode" class="input" value="{{ old('kode') }}" placeholder="RAK-A" required />
              </div>
              <div class="field-group">
                <label for="rak-nama">Nama Rak <span class="req-star">*</span></label>
                <input id="rak-nama" name="nama" class="input" value="{{ old('nama') }}" placeholder="Rak A" required />
              </div>
              <div class="field-group">
                <label for="rak-ket">Keterangan</label>
                <input id="rak-ket" name="keterangan" class="input" value="{{ old('keterangan') }}" placeholder="Opsional" />
              </div>
            </div>
            <div>
              <button type="submit" class="btn btn-primary btn-sm">Simpan Rak</button>
            </div>
          </form>
        @endif
      </section>
    @elseif ($tambah === 'alat')
      <section class="card">
        <div class="inventory-card-head">
          <h2 class="card-title">Tambah Unit Alat ke Lokasi</h2>
          <a href="{{ route('lokasi.index', $baseParams) }}" class="btn btn-back btn-sm">Batal</a>
        </div>
        @if ($allAreas->isEmpty())
          <p class="inventory-empty">Belum ada Area penyimpanan. Tambahkan Area terlebih dahulu.</p>
        @else
          <form method="POST" action="{{ route('lokasi.alat.store') }}" enctype="multipart/form-data" class="stack-16">
            @csrf
            <input type="hidden" name="return_area_id" value="{{ $selectedArea?->id }}" />
            <input type="hidden" name="return_lemari_id" value="{{ $selectedLemari?->id }}" />
            <input type="hidden" name="return_rak_id" value="{{ $selectedRak?->id }}" />
            <div class="grid-3">
              <div class="field-group">
                <label for="alat-inv">Kode Inventaris <span class="req-star">*</span></label>
                <input id="alat-inv" name="kode_inventaris" class="input" value="{{ old('kode_inventaris') }}" placeholder="INV0027" required />
              </div>
              <div class="field-group">
                <label for="alat-jenis">Jenis Alat <span class="req-star">*</span></label>
                <select id="alat-jenis" name="jenis_alat_id" class="select" required>
                  @foreach ($jenisAlats as $ja)
                    <option value="{{ $ja->id }}" {{ (string) old('jenis_alat_id') === (string) $ja->id ? 'selected' : '' }}>{{ $ja->nama }} ({{ $ja->kategori }})</option>
                  @endforeach
                  <option value="__new__" {{ $jenisAlats->isEmpty() || old('jenis_alat_id') === '__new__' ? 'selected' : '' }}>+ Buat jenis alat baru</option>
                </select>
              </div>
              <div class="field-group">
                <label for="alat-merek">Merek</label>
                <input id="alat-merek" name="merek" class="input" value="{{ old('merek') }}" placeholder="Mitutoyo / Krisbow" />
              </div>
            </div>
            <div id="new-jenis-fields" class="grid-4 {{ $jenisAlats->isNotEmpty() && old('jenis_alat_id') !== '__new__' ? 'hidden' : '' }}">
              <div class="field-group">
                <label for="new-jenis-nama">Nama Jenis Alat Baru <span class="req-star">*</span></label>
                <input id="new-jenis-nama" name="nama_jenis_baru" class="input" value="{{ old('nama_jenis_baru') }}" placeholder="Contoh: Jangka sorong digital" />
              </div>
              <div class="field-group">
                <label for="new-jenis-kat">Kategori <span class="req-star">*</span></label>
                <select id="new-jenis-kat" name="kategori" class="select">
                  <option value="Alat kecil" {{ old('kategori', 'Alat kecil') === 'Alat kecil' ? 'selected' : '' }}>Alat kecil</option>
                  <option value="Alat besar" {{ old('kategori') === 'Alat besar' ? 'selected' : '' }}>Alat besar</option>
                </select>
              </div>
              <div class="field-group">
                <label for="new-jenis-ukur">Kelompok Alat <span class="req-star">*</span></label>
                <select id="new-jenis-ukur" name="jenis_ukur" class="select">
                  <option value="Alat ukur" {{ old('jenis_ukur', 'Alat ukur') === 'Alat ukur' ? 'selected' : '' }}>Alat ukur</option>
                  <option value="Alat tangan" {{ old('jenis_ukur') === 'Alat tangan' ? 'selected' : '' }}>Alat tangan</option>
                  <option value="Alat besar" {{ old('jenis_ukur') === 'Alat besar' ? 'selected' : '' }}>Alat besar</option>
                </select>
              </div>
              <div class="field-group">
                <label for="new-jenis-spek">Spesifikasi</label>
                <input id="new-jenis-spek" name="spesifikasi" class="input" value="{{ old('spesifikasi') }}" placeholder="Opsional" />
              </div>
            </div>
            <div class="grid-3">
              <div class="field-group">
                <label for="loc-area">Area <span class="req-star">*</span></label>
                <select id="loc-area" name="area_id" class="select" required>
                  @foreach ($allAreas as $a)
                    <option value="{{ $a->id }}" {{ (string) old('area_id', $selectedArea?->id) === (string) $a->id ? 'selected' : '' }}>{{ $a->nama }}</option>
                  @endforeach
                </select>
              </div>
              <div class="field-group">
                <label for="loc-lemari">Lemari (opsional)</label>
                <select id="loc-lemari" name="lemari_id" class="select">
                  <option value="">— Simpan langsung di Area (tanpa lemari) —</option>
                  @foreach ($allLemaris as $lk)
                    <option value="{{ $lk->id }}" data-area="{{ $lk->area_id }}" {{ (string) old('lemari_id', $selectedLemari?->id) === (string) $lk->id ? 'selected' : '' }}>{{ $lk->nama }}</option>
                  @endforeach
                </select>
              </div>
              <div class="field-group">
                <label for="loc-rak">Rak (opsional)</label>
                <select id="loc-rak" name="rak_id" class="select">
                  <option value="">— Tanpa sekat rak —</option>
                  @foreach ($allRaks as $rk)
                    <option value="{{ $rk->id }}" data-lemari="{{ $rk->lemari_id }}" {{ (string) old('rak_id', $selectedRak?->id) === (string) $rk->id ? 'selected' : '' }}>{{ $rk->nama }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="grid-4">
              <div class="field-group">
                <label for="alat-kondisi">Kondisi <span class="req-star">*</span></label>
                <select id="alat-kondisi" name="kondisi" class="select" required>
                  <option value="Baik" {{ old('kondisi', 'Baik') === 'Baik' ? 'selected' : '' }}>Baik</option>
                  <option value="Rusak" {{ old('kondisi') === 'Rusak' ? 'selected' : '' }}>Rusak</option>
                </select>
              </div>
              <div class="field-group">
                <label for="alat-status">Status <span class="req-star">*</span></label>
                <select id="alat-status" name="status" class="select" required>
                  <option value="Tersedia" {{ old('status', 'Tersedia') === 'Tersedia' ? 'selected' : '' }}>Tersedia</option>
                  <option value="Dipinjam" {{ old('status') === 'Dipinjam' ? 'selected' : '' }}>Dipinjam</option>
                  <option value="Tidak tersedia" {{ old('status') === 'Tidak tersedia' ? 'selected' : '' }}>Tidak tersedia</option>
                </select>
              </div>
              <div class="field-group">
                <label for="alat-catatan">Catatan</label>
                <input id="alat-catatan" name="catatan" class="input" value="{{ old('catatan') }}" placeholder="Opsional" />
              </div>
              <div class="field-group">
                <label for="alat-gambar">Foto / Gambar</label>
                <input id="alat-gambar" type="file" name="gambar" class="input" accept="image/*" />
              </div>
            </div>
            <div>
              <button type="submit" class="btn btn-primary btn-sm">Simpan Unit Alat</button>
            </div>
          </form>
        @endif
      </section>
    @elseif ($tambah === 'barang')
      <section class="card">
        <div class="inventory-card-head">
          <h2 class="card-title">Tambah Barang / Bahan ke Lokasi</h2>
          <a href="{{ route('lokasi.index', $baseParams) }}" class="btn btn-back btn-sm">Batal</a>
        </div>
        @if ($allAreas->isEmpty())
          <p class="inventory-empty">Belum ada Area penyimpanan. Tambahkan Area terlebih dahulu.</p>
        @else
          <form method="POST" action="{{ route('lokasi.barang.store') }}" enctype="multipart/form-data" class="stack-16">
            @csrf
            <input type="hidden" name="return_area_id" value="{{ $selectedArea?->id }}" />
            <input type="hidden" name="return_lemari_id" value="{{ $selectedLemari?->id }}" />
            <input type="hidden" name="return_rak_id" value="{{ $selectedRak?->id }}" />
            <div class="grid-3">
              <div class="field-group">
                <label for="brg-kode">Kode Barang <span class="req-star">*</span></label>
                <input id="brg-kode" name="kode" class="input" value="{{ old('kode') }}" placeholder="BHP-007" required />
              </div>
              <div class="field-group">
                <label for="brg-nama">Nama Barang <span class="req-star">*</span></label>
                <input id="brg-nama" name="nama" class="input" value="{{ old('nama') }}" placeholder="Besi Silinder ST37" required />
              </div>
              <div class="field-group">
                <label for="brg-merek">Merek</label>
                <input id="brg-merek" name="merek" class="input" value="{{ old('merek') }}" placeholder="Opsional" />
              </div>
            </div>
            <div class="grid-4">
              <div class="field-group">
                <label for="brg-sifat">Sifat <span class="req-star">*</span></label>
                <select id="brg-sifat" name="sifat" class="select" required>
                  <option value="Sekali habis" {{ old('sifat', 'Sekali habis') === 'Sekali habis' ? 'selected' : '' }}>Sekali habis</option>
                  <option value="Pakai ulang" {{ old('sifat') === 'Pakai ulang' ? 'selected' : '' }}>Pakai ulang</option>
                </select>
              </div>
              <div class="field-group">
                <label for="brg-satuan">Satuan <span class="req-star">*</span></label>
                <input id="brg-satuan" name="satuan" class="input" value="{{ old('satuan') }}" placeholder="Pcs / Batang / Liter" required />
              </div>
              <div class="field-group">
                <label for="brg-stok">Stok Awal <span class="req-star">*</span></label>
                <input id="brg-stok" type="number" min="0" name="stok" class="input" value="{{ old('stok', 10) }}" required />
              </div>
              <div class="field-group">
                <label for="brg-min">Stok Minimum <span class="req-star">*</span></label>
                <input id="brg-min" type="number" min="0" name="min_stok" class="input" value="{{ old('min_stok', 3) }}" required />
              </div>
            </div>
            <div class="grid-3">
              <div class="field-group">
                <label for="loc-area">Area <span class="req-star">*</span></label>
                <select id="loc-area" name="area_id" class="select" required>
                  @foreach ($allAreas as $a)
                    <option value="{{ $a->id }}" {{ (string) old('area_id', $selectedArea?->id) === (string) $a->id ? 'selected' : '' }}>{{ $a->nama }}</option>
                  @endforeach
                </select>
              </div>
              <div class="field-group">
                <label for="loc-lemari">Lemari (opsional)</label>
                <select id="loc-lemari" name="lemari_id" class="select">
                  <option value="">— Simpan langsung di Area (tanpa lemari) —</option>
                  @foreach ($allLemaris as $lk)
                    <option value="{{ $lk->id }}" data-area="{{ $lk->area_id }}" {{ (string) old('lemari_id', $selectedLemari?->id) === (string) $lk->id ? 'selected' : '' }}>{{ $lk->nama }}</option>
                  @endforeach
                </select>
              </div>
              <div class="field-group">
                <label for="loc-rak">Rak (opsional)</label>
                <select id="loc-rak" name="rak_id" class="select">
                  <option value="">— Tanpa sekat rak —</option>
                  @foreach ($allRaks as $rk)
                    <option value="{{ $rk->id }}" data-lemari="{{ $rk->lemari_id }}" {{ (string) old('rak_id', $selectedRak?->id) === (string) $rk->id ? 'selected' : '' }}>{{ $rk->nama }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="grid-2">
              <div class="field-group">
                <label for="brg-spek">Spesifikasi</label>
                <input id="brg-spek" name="spesifikasi" class="input" value="{{ old('spesifikasi') }}" placeholder="Ukuran atau keterangan bahan" />
              </div>
              <div class="field-group">
                <label for="brg-gambar">Foto / Gambar</label>
                <input id="brg-gambar" type="file" name="gambar" class="input" accept="image/*" />
              </div>
            </div>
            <div>
              <button type="submit" class="btn btn-primary btn-sm">Simpan Barang</button>
            </div>
          </form>
        @endif
      </section>
    @endif

    @if (in_array($tambah, ['area', 'lemari', 'rak', 'alat', 'barang'], true))
        </aside>
    @endif

    <div class="card explorer-card">
      <div class="explorer-header-row">
        <div>
          <div class="card-title">{{ $folderTitle }}</div>
          <div class="explorer-subtitle">
            @if (! $selectedArea)
              {{ $areas->count() }} area
            @elseif (! $selectedLemari)
              {{ $lemaris->count() }} lemari · {{ $directTools->count() }} alat langsung · {{ $directBahan->count() }} barang langsung
            @elseif (! $selectedRak)
              {{ $raks->count() }} rak · {{ $directTools->count() }} alat langsung · {{ $directBahan->count() }} barang langsung
            @else
              {{ $directTools->count() }} unit alat · {{ $directBahan->count() }} barang habis pakai
            @endif
          </div>
        </div>
      </div>

      <div class="win-toolbar">
        <form method="GET" action="{{ route('lokasi.index') }}" style="display:flex; align-items:center; gap:8px;">
          @if ($selectedArea)
            <input type="hidden" name="area_id" value="{{ $selectedArea->id }}" />
          @endif
          @if ($selectedLemari)
            <input type="hidden" name="lemari_id" value="{{ $selectedLemari->id }}" />
          @endif
          @if ($selectedRak)
            <input type="hidden" name="rak_id" value="{{ $selectedRak->id }}" />
          @endif
          <div class="win-search-wrap">
            <svg class="win-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
            <input type="search" name="q" class="input win-search-box" value="{{ $query }}" placeholder="Cari di area ini..." />
          </div>
          <button type="submit" class="btn btn-outline btn-sm">Cari</button>
        </form>

        <div class="win-address-bar" aria-label="Alamat lokasi">
          <svg class="explorer-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/></svg>
          <nav class="explorer-breadcrumbs" aria-label="Jalur lokasi">
            <a href="{{ route('lokasi.index') }}" class="explorer-crumb {{ ! $selectedArea ? 'current' : '' }}">Lab Permesinan</a>
            @if ($selectedArea)
              <span class="explorer-sep" aria-hidden="true">›</span>
              <a href="{{ route('lokasi.index', ['area_id' => $selectedArea->id]) }}" class="explorer-crumb {{ ! $selectedLemari ? 'current' : '' }}">{{ $selectedArea->nama }}</a>
            @endif
            @if ($selectedLemari)
              <span class="explorer-sep" aria-hidden="true">›</span>
              <a href="{{ route('lokasi.index', ['area_id' => $selectedArea->id, 'lemari_id' => $selectedLemari->id]) }}" class="explorer-crumb {{ ! $selectedRak ? 'current' : '' }}">{{ $selectedLemari->nama }}</a>
            @endif
            @if ($selectedRak)
              <span class="explorer-sep" aria-hidden="true">›</span>
              <span class="explorer-crumb current">{{ $selectedRak->nama }}</span>
            @endif
          </nav>
        </div>

        @if ($selectedArea)
          <a href="{{ route('lokasi.index', $backParams) }}" class="btn btn-back btn-sm win-up-btn">← Kembali</a>
        @endif
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              @if (! $selectedArea)
                <th>Area</th>
                <th>Lemari</th>
                <th>Jumlah Isi</th>
                <th>Aksi</th>
              @elseif (! $selectedRak)
                <th>Nama</th>
                <th>Kategori / Isi</th>
                <th>Jumlah / Status</th>
                <th>Aksi</th>
              @else
                <th>Alat / Barang</th>
                <th>Kategori &amp; Spesifikasi</th>
                <th>Status / Stok</th>
                <th>Aksi</th>
              @endif
            </tr>
          </thead>
          <tbody>
            @if (! $selectedArea)
              @forelse ($areas as $area)
                @php
                  $lemariList = $area->lemari->pluck('nama')->implode(', ');
                  $totalIsi = $area->unit_alat_count + $area->bahan_habis_pakai_count;
                @endphp
                <tr class="explorer-row-clickable">
                  <td>
                    <div class="explorer-item-cell">
                      <svg class="explorer-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/></svg>
                      <a href="{{ route('lokasi.index', ['area_id' => $area->id]) }}" class="explorer-name-btn">{{ $area->nama }}</a>
                    </div>
                  </td>
                  <td>{{ $area->lemari_count ? "{$area->lemari_count} lemari ({$lemariList})" : 'Penempatan langsung di area' }}</td>
                  <td>{{ $area->unit_alat_count }} alat · {{ $area->bahan_habis_pakai_count }} barang</td>
                  <td>
                    <div class="table-actions">
                      <a href="{{ route('lokasi.index', ['area_id' => $area->id]) }}" class="btn btn-outline btn-sm">Buka</a>
                      <a href="{{ route('lokasi.area.edit', $area) }}" class="btn btn-outline btn-sm">Edit</a>
                      <form method="POST" action="{{ route('lokasi.area.destroy', $area) }}" onsubmit="return confirm('Hapus area ini?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                      </form>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="4" class="inventory-empty-cell">Belum ada area penyimpanan. Klik <strong>+ Tambah ▾ → Area</strong> untuk membuat area baru.</td>
                </tr>
              @endforelse
            @elseif (! $selectedLemari)
              @foreach ($lemaris as $lemari)
                @php
                  $rakList = $lemari->rak->pluck('nama')->implode(', ');
                @endphp
                <tr class="explorer-row-clickable">
                  <td>
                    <div class="explorer-item-cell">
                      <svg class="explorer-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="2"/><line x1="12" y1="3" x2="12" y2="21"/></svg>
                      <a href="{{ route('lokasi.index', ['area_id' => $selectedArea->id, 'lemari_id' => $lemari->id]) }}" class="explorer-name-btn">{{ $lemari->nama }}</a>
                    </div>
                  </td>
                  <td>{{ $lemari->rak_count ? $rakList : 'Tanpa sekat rak' }}</td>
                  <td>{{ $lemari->unit_alat_count }} alat · {{ $lemari->bahan_habis_pakai_count }} barang</td>
                  <td>
                    <div class="table-actions">
                      <a href="{{ route('lokasi.index', ['area_id' => $selectedArea->id, 'lemari_id' => $lemari->id]) }}" class="btn btn-outline btn-sm">Buka</a>
                      <a href="{{ route('lokasi.lemari.edit', $lemari) }}" class="btn btn-outline btn-sm">Edit</a>
                      <form method="POST" action="{{ route('lokasi.lemari.destroy', $lemari) }}" onsubmit="return confirm('Hapus lemari ini?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                      </form>
                    </div>
                  </td>
                </tr>
              @endforeach

              @foreach ($directTools as $unit)
                <tr>
                  <td>
                    <div class="explorer-item-cell">
                      @if ($unit->gambarUrl())
                        <img src="{{ $unit->gambarUrl() }}" alt="{{ $unit->jenisAlat?->nama }}" class="item-thumb-sm" />
                      @else
                        <svg class="explorer-icon file" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                      @endif
                      <div>
                        <strong>{{ $unit->jenisAlat?->nama }}</strong>
                        <div class="explorer-subtext">{{ $unit->kode_inventaris }}{{ $unit->merek ? ' · ' . $unit->merek : '' }}</div>
                      </div>
                    </div>
                  </td>
                  <td>{{ $unit->jenisAlat?->kategori }} · Langsung di area</td>
                  <td><span class="badge {{ $unit->status === 'Tersedia' ? 'badge-ok' : ($unit->status === 'Dipinjam' ? 'badge-info' : 'badge-danger') }}">{{ $unit->status }}</span></td>
                  <td>
                    @if (\Illuminate\Support\Facades\Route::has('alat.show'))
                      <a href="{{ route('alat.show', ['unitAlat' => $unit, 'kelola' => 1]) }}" class="btn btn-outline btn-sm">Kelola</a>
                    @else
                      <span class="meta-note">Unit alat</span>
                    @endif
                  </td>
                </tr>
              @endforeach

              @foreach ($directBahan as $bahan)
                <tr>
                  <td>
                    <div class="explorer-item-cell">
                      @if ($bahan->gambarUrl())
                        <img src="{{ $bahan->gambarUrl() }}" alt="{{ $bahan->nama }}" class="item-thumb-sm" />
                      @else
                        <svg class="explorer-icon file" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                      @endif
                      <div>
                        <strong>{{ $bahan->nama }}</strong>
                        <div class="explorer-subtext">{{ $bahan->kode }}{{ $bahan->merek ? ' · ' . $bahan->merek : '' }}</div>
                      </div>
                    </div>
                  </td>
                  <td>Barang ({{ $bahan->sifat }}) · Langsung di area</td>
                  <td><strong>{{ $bahan->stok }} {{ $bahan->satuan }}</strong> <span class="badge {{ $bahan->status === 'Tersedia' ? 'badge-ok' : ($bahan->status === 'Stok menipis' ? 'badge-warn' : 'badge-danger') }}">{{ $bahan->status }}</span></td>
                  <td>
                    @if (\Illuminate\Support\Facades\Route::has('bahan.edit'))
                      <a href="{{ route('bahan.edit', $bahan) }}" class="btn btn-outline btn-sm">Kelola</a>
                    @else
                      <span class="meta-note">Bahan</span>
                    @endif
                  </td>
                </tr>
              @endforeach

              @if ($lemaris->isEmpty() && $directTools->isEmpty() && $directBahan->isEmpty())
                <tr>
                  <td colspan="4" class="inventory-empty-cell">Belum ada lemari, alat, atau barang di area ini. Gunakan tombol <strong>+ Tambah ▾</strong> untuk menambahkan.</td>
                </tr>
              @endif
            @elseif (! $selectedRak)
              @foreach ($raks as $rak)
                <tr class="explorer-row-clickable">
                  <td>
                    <div class="explorer-item-cell">
                      <svg class="explorer-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="3" y1="10" x2="21" y2="10"/><line x1="3" y1="15" x2="21" y2="15"/></svg>
                      <a href="{{ route('lokasi.index', ['area_id' => $selectedArea->id, 'lemari_id' => $selectedLemari->id, 'rak_id' => $rak->id]) }}" class="explorer-name-btn">{{ $rak->nama }}</a>
                    </div>
                  </td>
                  <td>{{ $rak->keterangan ?: 'Rak penyimpanan' }}</td>
                  <td>{{ $rak->unit_alat_count }} alat · {{ $rak->bahan_habis_pakai_count }} barang</td>
                  <td>
                    <div class="table-actions">
                      <a href="{{ route('lokasi.index', ['area_id' => $selectedArea->id, 'lemari_id' => $selectedLemari->id, 'rak_id' => $rak->id]) }}" class="btn btn-outline btn-sm">Buka</a>
                      <a href="{{ route('lokasi.rak.edit', $rak) }}" class="btn btn-outline btn-sm">Edit</a>
                      <form method="POST" action="{{ route('lokasi.rak.destroy', $rak) }}" onsubmit="return confirm('Hapus rak ini?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                      </form>
                    </div>
                  </td>
                </tr>
              @endforeach

              @foreach ($directTools as $unit)
                <tr>
                  <td>
                    <div class="explorer-item-cell">
                      @if ($unit->gambarUrl())
                        <img src="{{ $unit->gambarUrl() }}" alt="{{ $unit->jenisAlat?->nama }}" class="item-thumb-sm" />
                      @else
                        <svg class="explorer-icon file" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                      @endif
                      <div>
                        <strong>{{ $unit->jenisAlat?->nama }}</strong>
                        <div class="explorer-subtext">{{ $unit->kode_inventaris }}{{ $unit->merek ? ' · ' . $unit->merek : '' }}</div>
                      </div>
                    </div>
                  </td>
                  <td>{{ $unit->jenisAlat?->kategori }} · Tanpa sekat rak</td>
                  <td><span class="badge {{ $unit->status === 'Tersedia' ? 'badge-ok' : ($unit->status === 'Dipinjam' ? 'badge-info' : 'badge-danger') }}">{{ $unit->status }}</span></td>
                  <td>
                    @if (\Illuminate\Support\Facades\Route::has('alat.show'))
                      <a href="{{ route('alat.show', ['unitAlat' => $unit, 'kelola' => 1]) }}" class="btn btn-outline btn-sm">Kelola</a>
                    @else
                      <span class="meta-note">Unit alat</span>
                    @endif
                  </td>
                </tr>
              @endforeach

              @foreach ($directBahan as $bahan)
                <tr>
                  <td>
                    <div class="explorer-item-cell">
                      @if ($bahan->gambarUrl())
                        <img src="{{ $bahan->gambarUrl() }}" alt="{{ $bahan->nama }}" class="item-thumb-sm" />
                      @else
                        <svg class="explorer-icon file" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                      @endif
                      <div>
                        <strong>{{ $bahan->nama }}</strong>
                        <div class="explorer-subtext">{{ $bahan->kode }}{{ $bahan->merek ? ' · ' . $bahan->merek : '' }}</div>
                      </div>
                    </div>
                  </td>
                  <td>Barang ({{ $bahan->sifat }}) · Tanpa sekat rak</td>
                  <td><strong>{{ $bahan->stok }} {{ $bahan->satuan }}</strong> <span class="badge {{ $bahan->status === 'Tersedia' ? 'badge-ok' : ($bahan->status === 'Stok menipis' ? 'badge-warn' : 'badge-danger') }}">{{ $bahan->status }}</span></td>
                  <td>
                    @if (\Illuminate\Support\Facades\Route::has('bahan.edit'))
                      <a href="{{ route('bahan.edit', $bahan) }}" class="btn btn-outline btn-sm">Kelola</a>
                    @else
                      <span class="meta-note">Bahan</span>
                    @endif
                  </td>
                </tr>
              @endforeach

              @if ($raks->isEmpty() && $directTools->isEmpty() && $directBahan->isEmpty())
                <tr>
                  <td colspan="4" class="inventory-empty-cell">Belum ada rak, alat, atau barang di lemari ini.</td>
                </tr>
              @endif
            @else
              @foreach ($directTools as $unit)
                <tr>
                  <td>
                    <div class="explorer-item-cell">
                      @if ($unit->gambarUrl())
                        <img src="{{ $unit->gambarUrl() }}" alt="{{ $unit->jenisAlat?->nama }}" class="item-thumb-sm" />
                      @else
                        <svg class="explorer-icon file" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                      @endif
                      <div>
                        <strong>{{ $unit->jenisAlat?->nama }}</strong>
                        <div class="explorer-subtext">{{ $unit->kode_inventaris }}{{ $unit->merek ? ' · ' . $unit->merek : '' }}</div>
                      </div>
                    </div>
                  </td>
                  <td>{{ $unit->jenisAlat?->kategori }}{{ $unit->jenisAlat?->spesifikasi ? ' · ' . $unit->jenisAlat->spesifikasi : '' }}</td>
                  <td><span class="badge {{ $unit->status === 'Tersedia' ? 'badge-ok' : ($unit->status === 'Dipinjam' ? 'badge-info' : 'badge-danger') }}">{{ $unit->status }}</span></td>
                  <td>
                    @if (\Illuminate\Support\Facades\Route::has('alat.show'))
                      <a href="{{ route('alat.show', ['unitAlat' => $unit, 'kelola' => 1]) }}" class="btn btn-outline btn-sm">Kelola</a>
                    @else
                      <span class="meta-note">Unit alat</span>
                    @endif
                  </td>
                </tr>
              @endforeach

              @foreach ($directBahan as $bahan)
                <tr>
                  <td>
                    <div class="explorer-item-cell">
                      @if ($bahan->gambarUrl())
                        <img src="{{ $bahan->gambarUrl() }}" alt="{{ $bahan->nama }}" class="item-thumb-sm" />
                      @else
                        <svg class="explorer-icon file" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                      @endif
                      <div>
                        <strong>{{ $bahan->nama }}</strong>
                        <div class="explorer-subtext">{{ $bahan->kode }}{{ $bahan->merek ? ' · ' . $bahan->merek : '' }}</div>
                      </div>
                    </div>
                  </td>
                  <td>Barang ({{ $bahan->sifat }}){{ $bahan->spesifikasi ? ' · ' . $bahan->spesifikasi : '' }}</td>
                  <td><strong>{{ $bahan->stok }} {{ $bahan->satuan }}</strong> <span class="badge {{ $bahan->status === 'Tersedia' ? 'badge-ok' : ($bahan->status === 'Stok menipis' ? 'badge-warn' : 'badge-danger') }}">{{ $bahan->status }}</span></td>
                  <td>
                    @if (\Illuminate\Support\Facades\Route::has('bahan.edit'))
                      <a href="{{ route('bahan.edit', $bahan) }}" class="btn btn-outline btn-sm">Kelola</a>
                    @else
                      <span class="meta-note">Bahan</span>
                    @endif
                  </td>
                </tr>
              @endforeach

              @if ($directTools->isEmpty() && $directBahan->isEmpty())
                <tr>
                  <td colspan="4" class="inventory-empty-cell">Belum ada alat atau barang di rak ini.</td>
                </tr>
              @endif
            @endif
          </tbody>
        </table>
      </div>
    </div>
    </div>
  </div>
@endsection

@push('scripts')
  @include('partials.lokasi-cascade-script')
@endpush
