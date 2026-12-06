@extends('layouts.app')

@php
  $lokasiReturnParams = array_filter([
      'area_id' => $lockedArea?->id ?? $defaultAreaId,
      'lemari_id' => $lockedLemari?->id ?? $defaultLemariId,
      'rak_id' => $lockedRak?->id ?? $defaultRakId,
  ]);
  $isLockedLocation = ! empty($fromLokasi) && $lockedArea !== null;
  $backUrl = ! empty($fromLokasi) ? route('lokasi.index', $lokasiReturnParams) : route('alat.index');
  $backLabel = ! empty($fromLokasi) ? '← Kembali ke Lokasi' : '← Kembali ke Daftar';
@endphp

@section('title', ! empty($fromLokasi) ? 'Tambah Unit Alat ke Lokasi' : 'Tambah Alat')
@section('page_title', ! empty($fromLokasi) ? 'Tambah Unit Alat ke Lokasi' : 'Tambah Alat')

@section('header_actions')
  <a href="{{ $backUrl }}" class="btn btn-back btn-sm">{{ $backLabel }}</a>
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
    @elseif (! empty($fromLokasi) && ! $lockedArea)
      <section class="card stack-16">
        <p class="inventory-empty">Silakan buka salah satu <strong>Area</strong> (atau <strong>Lemari / Rak</strong>) di Lokasi Penyimpanan terlebih dahulu untuk menambahkan unit alat ke lokasi tersebut.</p>
        <div>
          <a href="{{ route('lokasi.index') }}" class="btn btn-primary btn-sm">← Pilih Lokasi di Lokasi Penyimpanan</a>
        </div>
      </section>
    @else
      <form method="POST" action="{{ route('alat.store') }}" enctype="multipart/form-data" class="stack-16">
        @csrf
        @if ($isLockedLocation)
          <input type="hidden" name="from" value="lokasi" />
          <input type="hidden" name="locked_area_id" value="{{ $lockedArea->id }}" />
          <input type="hidden" name="locked_lemari_id" value="{{ $lockedLemari?->id ?? '' }}" />
          <input type="hidden" name="locked_rak_id" value="{{ $lockedRak?->id ?? '' }}" />
          <input type="hidden" name="area_id" value="{{ $lockedArea->id }}" />
          <input type="hidden" name="lemari_id" value="{{ $lockedLemari?->id ?? '' }}" />
          <input type="hidden" name="rak_id" value="{{ $lockedRak?->id ?? '' }}" />
        @endif

        <section class="card stack-16">
          <h2 class="card-title">Data alat</h2>
          <div class="form-grid-4">
            <div class="field-group">
              <label for="alat-inv">No. inventaris resmi <span class="req-star">*</span></label>
              <input id="alat-inv" name="kode_inventaris" class="input" value="{{ old('kode_inventaris') }}" placeholder="INV0025 (dari pengelola aset)" required />
            </div>
            <div class="field-group">
              <label for="alat-nama">Nama alat <span class="req-star">*</span></label>
              <input id="alat-nama" name="nama_alat" class="input" value="{{ old('nama_alat') }}" placeholder="Contoh: Jangka sorong digital" required />
            </div>
            <div class="field-group">
              <label for="alat-merek">Merk</label>
              <input id="alat-merek" name="merek" class="input" value="{{ old('merek') }}" placeholder="Contoh: Mitutoyo / Krisbow" />
            </div>
            <div class="field-group">
              <label for="alat-kat">Kategori <span class="req-star">*</span></label>
              <select id="alat-kat" name="kategori" class="select" required>
                <option value="Alat kecil" {{ old('kategori', 'Alat kecil') === 'Alat kecil' ? 'selected' : '' }}>Alat kecil</option>
                <option value="Alat besar" {{ old('kategori') === 'Alat besar' ? 'selected' : '' }}>Alat besar</option>
              </select>
            </div>
            <div class="field-group" style="grid-column: span 2;">
              <label for="alat-spek">Spesifikasi <span class="req-star">*</span></label>
              <input id="alat-spek" name="spesifikasi" class="input" value="{{ old('spesifikasi') }}" placeholder="ukuran, tipe, ketelitian" required />
            </div>
            @include('partials.jenis-alat-selector', [
              'jenisAlats' => $jenisAlats,
              'selectedJenisAlatId' => $defaultJenisAlatId ?? null,
            ])
            <div class="field-group">
              <label for="alat-gambar">Foto</label>
              <input id="alat-gambar" type="file" name="gambar" class="input" accept="image/*" />
            </div>
          </div>
          <p class="footer-note">Satu nomor = satu unit. Untuk beberapa unit sejenis, tambahkan satu per satu.</p>
        </section>

        <section class="card stack-16">
          <h2 class="card-title">Lokasi penyimpanan</h2>
          @if ($isLockedLocation)
            <div class="form-grid-3">
              <div class="field-group">
                <label for="loc-area-readonly">Area</label>
                <input id="loc-area-readonly" type="text" class="input input-readonly" value="{{ $lockedArea->nama }}" readonly />
              </div>
              <div class="field-group">
                <label for="loc-lemari-readonly">Lemari / Loker</label>
                <input id="loc-lemari-readonly" type="text" class="input input-readonly" value="{{ $lockedLemari?->nama ?? 'Langsung di Area (tanpa lemari)' }}" readonly />
              </div>
              <div class="field-group">
                <label for="loc-rak-readonly">Rak</label>
                <input id="loc-rak-readonly" type="text" class="input input-readonly" value="{{ $lockedRak?->nama ?? 'Tanpa sekat rak' }}" readonly />
              </div>
            </div>
            <p class="footer-note">Lokasi penyimpanan dikunci sesuai folder yang sedang dibuka.</p>
          @else
            <div class="form-grid-3">
              <div class="field-group">
                <label for="loc-area">Area <span class="req-star">*</span></label>
                <select id="loc-area" name="area_id" class="select" required>
                  @foreach ($allAreas as $a)
                    <option value="{{ $a->id }}" {{ (string) old('area_id', $defaultAreaId) === (string) $a->id ? 'selected' : '' }}>{{ $a->nama }}</option>
                  @endforeach
                </select>
              </div>
              <div class="field-group">
                <label for="loc-lemari">Lemari / Loker (opsional)</label>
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
            <p class="footer-note">Nomor inventaris diberikan pengelola aset; lab mencatat alat yang sudah terdaftar.</p>
          @endif
        </section>

        <div style="display:flex; gap:10px; flex-wrap:wrap;">
          <button type="submit" name="action" value="save" class="btn btn-primary">Simpan</button>
          <button type="submit" name="action" value="more" class="btn btn-outline">Simpan &amp; tambah lagi</button>
          <a href="{{ $backUrl }}" class="btn btn-back">Batal</a>
        </div>
      </form>
    @endif
  </div>
@endsection

@push('scripts')
  @if (! $isLockedLocation)
    @include('partials.lokasi-cascade-script')
  @endif
  @include('partials.jenis-alat-selector-script')
@endpush
