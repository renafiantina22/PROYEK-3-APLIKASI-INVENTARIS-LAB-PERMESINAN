@extends('layouts.app')

@section('title', 'Ubah Jenis Alat')
@section('page_title', 'Ubah Jenis Alat')

@section('header_actions')
  <a href="{{ route('jenis-alat.index') }}" class="btn btn-back btn-sm">← Kembali</a>
@endsection

@section('content')
  <div class="stack-16">
  <section class="card">
    @if ($errors->any())
      <div class="inline-alert inline-alert-danger" style="margin-bottom:16px;" role="alert">
        <strong>Periksa input:</strong> <span>{{ $errors->first() }}</span>
      </div>
    @endif

    <p class="meta-note" style="margin-bottom:16px;">Unit alat terdaftar pada jenis ini: <strong>{{ $jenisAlat->unit_alat_count }} unit</strong></p>

    <form method="POST" action="{{ route('jenis-alat.update', $jenisAlat) }}" class="stack-16">
      @csrf
      @method('PUT')

      <div class="grid-3">
        <div class="field-group">
          <label for="edit-ja-kode">Kode Jenis</label>
          <input id="edit-ja-kode" name="kode" class="input" value="{{ old('kode', $jenisAlat->kode) }}" placeholder="JA-001 (opsional)" />
        </div>
        <div class="field-group">
          <label for="edit-ja-nama">Nama Jenis Alat <span class="req-star">*</span></label>
          <input id="edit-ja-nama" name="nama" class="input" value="{{ old('nama', $jenisAlat->nama) }}" required />
        </div>
        <div class="field-group">
          <label for="edit-ja-kategori">Kategori <span class="req-star">*</span></label>
          <select id="edit-ja-kategori" name="kategori" class="select" required>
            @foreach ($kategoriOptions as $opt)
              <option value="{{ $opt }}" {{ old('kategori', $jenisAlat->kategori) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="grid-2">
        <div class="field-group">
          <label for="edit-ja-ukur">Kelompok Alat <span class="req-star">*</span></label>
          <select id="edit-ja-ukur" name="jenis_ukur" class="select" required>
            @foreach ($jenisUkurOptions as $opt)
              <option value="{{ $opt }}" {{ old('jenis_ukur', $jenisAlat->jenis_ukur) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
            @endforeach
          </select>
        </div>
        <div class="field-group">
          <label for="edit-ja-spek">Spesifikasi</label>
          <input id="edit-ja-spek" name="spesifikasi" class="input" value="{{ old('spesifikasi', $jenisAlat->spesifikasi) }}" />
        </div>
      </div>

      <div style="display:flex; gap:8px;">
        <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
        <a href="{{ route('jenis-alat.index') }}" class="btn btn-back btn-sm">Batal</a>
      </div>
    </form>
  </section>

  @include('partials.jenis-alat-unit-table', ['jenisAlat' => $jenisAlat])
  </div>
@endsection
