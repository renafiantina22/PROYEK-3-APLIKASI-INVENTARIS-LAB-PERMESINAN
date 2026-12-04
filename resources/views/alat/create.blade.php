@extends('layouts.app')

@section('title', 'Tambah Alat')
@section('page_title', 'Tambah Alat')

@section('header_actions')
  <a href="{{ route('alat.index') }}" class="btn btn-outline btn-sm">← Kembali ke Daftar</a>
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
      <form method="POST" action="{{ route('alat.store') }}" enctype="multipart/form-data" class="stack-16">
        @csrf

        <section class="card stack-16">
          <h2 class="card-title">Data alat</h2>
          <div class="form-grid-4">
            <div class="field-group">
              <label for="alat-inv">No. inventaris resmi <span class="req-star">*</span></label>
              <input id="alat-inv" name="kode_inventaris" class="input" value="{{ old('kode_inventaris') }}" placeholder="INV0025" required />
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
              <input id="alat-merek" name="merek" class="input" value="{{ old('merek') }}" placeholder="Contoh: Mitutoyo / Krisbow" />
            </div>
            <div class="field-group">
              <label for="alat-kondisi">Kondisi <span class="req-star">*</span></label>
              <select id="alat-kondisi" name="kondisi" class="select" required>
                <option value="Baik" {{ old('kondisi', 'Baik') === 'Baik' ? 'selected' : '' }}>Baik</option>
                <option value="Rusak" {{ old('kondisi') === 'Rusak' ? 'selected' : '' }}>Rusak</option>
              </select>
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
              <input id="new-jenis-spek" name="spesifikasi" class="input" value="{{ old('spesifikasi') }}" placeholder="Ukuran, tipe, ketelitian" />
            </div>
          </div>

          <div class="grid-3">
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
              <label for="alat-gambar">Foto / Gambar Alat</label>
              <input id="alat-gambar" type="file" name="gambar" class="input" accept="image/*" />
            </div>
          </div>
          <p class="footer-note">Satu nomor inventaris mewakili satu unit fisik.</p>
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
          <a href="{{ route('alat.index') }}" class="btn btn-outline">Batal</a>
        </div>
      </form>
    @endif
  </div>
@endsection

@push('scripts')
  @include('partials.lokasi-cascade-script')
@endpush
