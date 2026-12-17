@extends('layouts.app')

@section('title', 'Tambah Barang')
@section('page_title', 'Tambah Barang')

@section('header_actions')
  <a href="{{ route('bahan.index') }}" class="btn btn-back btn-sm">← Kembali ke Daftar</a>
@endsection

@section('content')
  <div class="stack-16">
    @if ($errors->any())
      <div class="inline-alert inline-alert-danger" role="alert">
        <strong>Periksa input:</strong> <span>{{ $errors->first() }}</span>
      </div>
    @endif

    @if ($allAreas->isEmpty())
      <section class="card">
        <p class="inventory-empty">Belum ada Area penyimpanan di database. Tambahkan Area di menu <a href="{{ route('lokasi.index', ['tambah' => 'area']) }}">Lokasi Penyimpanan</a> terlebih dahulu.</p>
      </section>
    @else
      <form method="POST" action="{{ route('bahan.store') }}" enctype="multipart/form-data" class="stack-16">
        @csrf

        <section class="card stack-16">
          <h2 class="card-title">Data barang</h2>
          <div class="form-grid-4">
            <div class="field-group">
              <label for="brg-kode">Kode <span class="req-star">*</span></label>
              <input id="brg-kode" name="kode" class="input" value="{{ old('kode') }}" placeholder="BHP-007" required />
            </div>
            <div class="field-group">
              <label for="brg-nama">Nama barang <span class="req-star">*</span></label>
              <input id="brg-nama" name="nama" class="input" value="{{ old('nama') }}" placeholder="Besi Silinder ST37" required />
            </div>
            <div class="field-group">
              <label for="brg-merek">Merek</label>
              <input id="brg-merek" name="merek" class="input" value="{{ old('merek') }}" placeholder="Opsional" />
            </div>
            <div class="field-group">
              <span class="help-heading-row">
                <label for="brg-sifat">Sifat <span class="req-star">*</span></label>
                @include('partials.help-tip', [
                  'label' => 'Penjelasan sifat barang',
                  'title' => 'Perbedaan Sifat Barang',
                  'text' => 'Sekali habis langsung berkurang permanen; Pakai ulang kembali ke stok jika kondisinya layak pakai.',
                  'steps' => [
                    'Pilih Sekali habis untuk bahan konsumsi seperti amplas, baut, pelumas, atau coolant.',
                    'Pilih Pakai ulang untuk perlengkapan seperti sarung tangan atau kacamata pelindung yang dikembalikan.',
                  ],
                ])
              </span>
              <select id="brg-sifat" name="sifat" class="select" required>
                <option value="Sekali habis" {{ old('sifat', 'Sekali habis') === 'Sekali habis' ? 'selected' : '' }}>Sekali habis</option>
                <option value="Pakai ulang" {{ old('sifat') === 'Pakai ulang' ? 'selected' : '' }}>Pakai ulang</option>
              </select>
            </div>
            <div class="field-group">
              <label for="brg-stok">Stok awal <span class="req-star">*</span></label>
              <input id="brg-stok" type="number" min="0" name="stok" class="input" value="{{ old('stok', 10) }}" required />
            </div>
            <div class="field-group">
              <span class="help-heading-row">
                <label for="brg-min">Stok minimum <span class="req-star">*</span></label>
                @include('partials.help-tip', [
                  'label' => 'Penjelasan stok minimum',
                  'title' => 'Cara Kerja Stok Minimum',
                  'text' => 'Jika jumlah stok saat ini kurang dari atau sama dengan batas ini, status otomatis menjadi Stok menipis.',
                  'steps' => [
                    'Stok > batas minimum → status Tersedia.',
                    'Stok 1 s.d. batas minimum → status Stok menipis.',
                    'Stok = 0 → status Habis.',
                  ],
                ])
              </span>
              <input id="brg-min" type="number" min="0" name="min_stok" class="input" value="{{ old('min_stok', 3) }}" required />
            </div>
            <div class="field-group">
              <label for="brg-satuan">Satuan <span class="req-star">*</span></label>
              <input id="brg-satuan" name="satuan" class="input" value="{{ old('satuan', 'Pcs') }}" placeholder="Batang / Pcs / Liter" required />
            </div>
            <div class="field-group">
              <label for="brg-spek">Spesifikasi</label>
              <input id="brg-spek" name="spesifikasi" class="input" value="{{ old('spesifikasi') }}" placeholder="Ukuran atau keterangan bahan" />
            </div>
          </div>
          <div class="field-group" style="max-width:24rem;">
            <label for="brg-gambar">Foto / Gambar Barang</label>
            <input id="brg-gambar" type="file" name="gambar" class="input" accept="image/*" />
          </div>
          <p class="footer-note">Status ketersediaan dihitung otomatis berdasarkan perbandingan stok dan batas minimum.</p>
        </section>

        <section class="card stack-16">
          <h2 class="card-title">Lokasi penyimpanan</h2>
          <div class="grid-3">
            <div class="field-group">
              <label for="loc-area">Area <span class="req-star">*</span></label>
              <select id="loc-area" name="area_id" class="select" required>
                @foreach ($allAreas as $a)
                  <option value="{{ $a->id }}" {{ (string) old('area_id', $defaultAreaId) === (string) $a->id ? 'selected' : '' }}>{{ $a->nama }}</option>
                @endforeach
              </select>
            </div>
            <div class="field-group">
              <label for="loc-lemari">Lemari (opsional)</label>
              <select id="loc-lemari" name="lemari_id" class="select">
                <option value="">— Simpan langsung di Area (tanpa lemari) —</option>
                @foreach ($allLemaris as $lk)
                  <option value="{{ $lk->id }}" data-area="{{ $lk->area_id }}" {{ (string) old('lemari_id', $defaultLemariId) === (string) $lk->id ? 'selected' : '' }}>{{ $lk->nama }}</option>
                @endforeach
              </select>
            </div>
            <div class="field-group">
              <label for="loc-rak">Rak (opsional)</label>
              <select id="loc-rak" name="rak_id" class="select">
                <option value="">— Tanpa sekat rak —</option>
                @foreach ($allRaks as $rk)
                  <option value="{{ $rk->id }}" data-lemari="{{ $rk->lemari_id }}" {{ (string) old('rak_id', $defaultRakId) === (string) $rk->id ? 'selected' : '' }}>{{ $rk->nama }}</option>
                @endforeach
              </select>
            </div>
          </div>
        </section>

        <div style="display:flex; gap:10px; flex-wrap:wrap;">
          <button type="submit" name="action" value="save" class="btn btn-primary">Simpan</button>
          <button type="submit" name="action" value="more" class="btn btn-outline">Simpan &amp; tambah lagi</button>
          <a href="{{ route('bahan.index') }}" class="btn btn-back">Batal</a>
        </div>
      </form>
    @endif
  </div>
@endsection

@push('scripts')
  @include('partials.lokasi-cascade-script')
@endpush
