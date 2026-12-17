@extends('layouts.app')

@section('title', 'Kelola Barang: ' . $bahan->nama)
@section('page_title', 'Kelola Barang: ' . $bahan->nama)

@section('header_actions')
  <a href="{{ route('lokasi.index', array_filter(['area_id' => $bahan->area_id, 'lemari_id' => $bahan->lemari_id, 'rak_id' => $bahan->rak_id])) }}" class="btn btn-outline btn-sm">Lihat di Lokasi</a>
  <a href="{{ route('bahan.index') }}" class="btn btn-back btn-sm">← Kembali ke Daftar</a>
@endsection

@section('content')
  <div class="stack-16">
    @if ($errors->any())
      <div class="inline-alert inline-alert-danger" role="alert">
        <strong>Periksa input:</strong> <span>{{ $errors->first() }}</span>
      </div>
    @endif

    <div class="stack-16">
      <section class="card">
        <h2 class="card-title">Ubah Data &amp; Lokasi Barang</h2>
        <form method="POST" action="{{ route('bahan.update', $bahan) }}" enctype="multipart/form-data" class="stack-16">
          @csrf
          @method('PUT')

          <div class="grid-3">
            <div class="field-group">
              <label for="edit-brg-kode">Kode <span class="req-star">*</span></label>
              <input id="edit-brg-kode" name="kode" class="input" value="{{ old('kode', $bahan->kode) }}" required />
            </div>
            <div class="field-group">
              <label for="edit-brg-nama">Nama barang <span class="req-star">*</span></label>
              <input id="edit-brg-nama" name="nama" class="input" value="{{ old('nama', $bahan->nama) }}" required />
            </div>
            <div class="field-group">
              <label for="edit-brg-merek">Merek</label>
              <input id="edit-brg-merek" name="merek" class="input" value="{{ old('merek', $bahan->merek) }}" />
            </div>
          </div>

          <div class="grid-4">
            <div class="field-group">
              <span class="help-heading-row">
                <label for="edit-brg-sifat">Sifat <span class="req-star">*</span></label>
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
              <select id="edit-brg-sifat" name="sifat" class="select" required>
                <option value="Sekali habis" {{ old('sifat', $bahan->sifat) === 'Sekali habis' ? 'selected' : '' }}>Sekali habis</option>
                <option value="Pakai ulang" {{ old('sifat', $bahan->sifat) === 'Pakai ulang' ? 'selected' : '' }}>Pakai ulang</option>
              </select>
            </div>
            <div class="field-group">
              <label for="edit-brg-satuan">Satuan <span class="req-star">*</span></label>
              <input id="edit-brg-satuan" name="satuan" class="input" value="{{ old('satuan', $bahan->satuan) }}" required />
            </div>
            <div class="field-group">
              <label for="edit-brg-stok">Stok <span class="req-star">*</span></label>
              <input id="edit-brg-stok" type="number" min="0" name="stok" class="input" value="{{ old('stok', $bahan->stok) }}" required />
            </div>
            <div class="field-group">
              <span class="help-heading-row">
                <label for="edit-brg-min">Stok minimum <span class="req-star">*</span></label>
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
              <input id="edit-brg-min" type="number" min="0" name="min_stok" class="input" value="{{ old('min_stok', $bahan->min_stok) }}" required />
            </div>
          </div>

          <div class="grid-2">
            <div class="field-group">
              <label for="edit-brg-spek">Spesifikasi</label>
              <input id="edit-brg-spek" name="spesifikasi" class="input" value="{{ old('spesifikasi', $bahan->spesifikasi) }}" />
            </div>
            <div class="field-group">
              <label for="edit-brg-gambar">Foto / Gambar Barang</label>
              <input id="edit-brg-gambar" type="file" name="gambar" class="input" accept="image/*" />
            </div>
          </div>

          @if ($bahan->gambarUrl())
            <div>
              <img src="{{ $bahan->gambarUrl() }}" alt="{{ $bahan->nama }}" class="item-thumb-preview" />
            </div>
          @endif

          <div class="grid-3">
            <div class="field-group">
              <label for="loc-area">Area <span class="req-star">*</span></label>
              <select id="loc-area" name="area_id" class="select" required>
                @foreach ($allAreas as $a)
                  <option value="{{ $a->id }}" {{ (string) old('area_id', $bahan->area_id) === (string) $a->id ? 'selected' : '' }}>{{ $a->nama }}</option>
                @endforeach
              </select>
            </div>
            <div class="field-group">
              <label for="loc-lemari">Lemari (opsional)</label>
              <select id="loc-lemari" name="lemari_id" class="select">
                <option value="">— Simpan langsung di Area (tanpa lemari) —</option>
                @foreach ($allLemaris as $lk)
                  <option value="{{ $lk->id }}" data-area="{{ $lk->area_id }}" {{ (string) old('lemari_id', $bahan->lemari_id) === (string) $lk->id ? 'selected' : '' }}>{{ $lk->nama }}</option>
                @endforeach
              </select>
            </div>
            <div class="field-group">
              <label for="loc-rak">Rak (opsional)</label>
              <select id="loc-rak" name="rak_id" class="select">
                <option value="">— Tanpa sekat rak —</option>
                @foreach ($allRaks as $rk)
                  <option value="{{ $rk->id }}" data-lemari="{{ $rk->lemari_id }}" {{ (string) old('rak_id', $bahan->rak_id) === (string) $rk->id ? 'selected' : '' }}>{{ $rk->nama }}</option>
                @endforeach
              </select>
            </div>
          </div>

          <div style="display:flex; gap:8px; justify-content:space-between; flex-wrap:wrap;">
            <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
            <button type="submit" form="delete-bahan-form" class="btn btn-danger-outline btn-sm">Hapus Barang</button>
          </div>
        </form>
        <form id="delete-bahan-form" method="POST" action="{{ route('bahan.destroy', $bahan) }}" onsubmit="return confirm('Hapus barang ini?');">
          @csrf
          @method('DELETE')
        </form>
      </section>

      <section class="card stack-16">
        <div class="inventory-card-head" style="margin-bottom:0;">
          <h2 class="card-title">Penyesuaian Stok Cepat</h2>
          <div class="table-actions">
            <form method="POST" action="{{ route('bahan.stok', $bahan) }}" style="display:inline-flex; gap:6px; align-items:center;">
              @csrf
              <input type="hidden" name="jumlah" value="1" />
              <button type="submit" name="mode" value="masuk" class="btn btn-outline btn-sm" title="Tambah stok 1">+1</button>
              <button type="submit" name="mode" value="keluar" class="btn btn-outline btn-sm" title="Kurangi stok 1">-1</button>
            </form>
          </div>
        </div>
        <div class="location-pill">Stok saat ini: {{ $bahan->stok }} {{ $bahan->satuan }} ({{ $bahan->status }})</div>
        <form method="POST" action="{{ route('bahan.stok', $bahan) }}" class="stack-16">
          @csrf
          <div class="grid-2">
            <div class="field-group">
              <label for="stok-mode">Jenis penyesuaian</label>
              <select id="stok-mode" name="mode" class="select" required>
                <option value="masuk">Tambah Stok (Barang Masuk)</option>
                <option value="keluar">Kurangi Stok (Pemakaian)</option>
              </select>
            </div>
            <div class="field-group">
              <label for="stok-jumlah">Jumlah ({{ $bahan->satuan }})</label>
              <input id="stok-jumlah" type="number" min="1" name="jumlah" class="input" value="1" required />
            </div>
          </div>
          <div>
            <button type="submit" class="btn btn-primary btn-sm">Terapkan Penyesuaian</button>
          </div>
        </form>
      </section>
    </div>
  </div>
@endsection

@push('scripts')
  @include('partials.lokasi-cascade-script')
@endpush
