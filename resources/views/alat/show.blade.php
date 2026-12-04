@extends('layouts.app')

@section('title', 'Detail Alat: ' . ($unit->jenisAlat?->nama ?? $unit->kode_inventaris))
@section('page_title', 'Detail Alat: ' . ($unit->jenisAlat?->nama ?? $unit->kode_inventaris))

@section('header_actions')
  <a href="{{ route('lokasi.index', array_filter(['area_id' => $unit->area_id, 'lemari_id' => $unit->lemari_id, 'rak_id' => $unit->rak_id])) }}" class="btn btn-outline btn-sm">Lihat di Lokasi</a>
  <a href="{{ route('alat.index') }}" class="btn btn-outline btn-sm">← Kembali ke Daftar</a>
@endsection

@section('content')
  <div class="stack-16">
    @if ($errors->any())
      <div class="inline-alert inline-alert-danger" role="alert">
        <strong>Periksa input:</strong> <span>{{ $errors->first() }}</span>
      </div>
    @endif

    <div class="grid-3">
      <section class="card">
        <h2 class="card-title">Informasi</h2>
        <div class="stack-16" style="gap:10px;">
          @if ($unit->gambarUrl())
            <div>
              <img src="{{ $unit->gambarUrl() }}" alt="{{ $unit->jenisAlat?->nama ?? $unit->kode_inventaris }}" class="item-thumb-preview" />
            </div>
          @endif
          <div class="field-group"><label>No. inventaris</label><input class="input input-readonly" readonly value="{{ $unit->kode_inventaris }}" /></div>
          <div class="field-group"><label>Jenis alat</label><input class="input input-readonly" readonly value="{{ $unit->jenisAlat?->nama }}" /></div>
          <div class="field-group"><label>Kategori</label><input class="input input-readonly" readonly value="{{ $unit->jenisAlat?->kategori }}" /></div>
          <div class="field-group"><label>Merek</label><input class="input input-readonly" readonly value="{{ $unit->merek ?: '-' }}" /></div>
          <div class="field-group"><label>Spesifikasi</label><input class="input input-readonly" readonly value="{{ $unit->jenisAlat?->spesifikasi ?: '-' }}" /></div>
          <div class="field-group"><label>Kondisi / Status</label><input class="input input-readonly" readonly value="{{ $unit->kondisi }} / {{ $unit->status }}" /></div>
        </div>
      </section>

      <section class="card">
        <h2 class="card-title">Lokasi Penyimpanan</h2>
        <div class="location-pill" style="margin-bottom:14px;">{{ $unit->lokasiLabel() ?: '-' }}</div>
        @if ($readOnly)
          <div class="stack-16" style="gap:10px;">
            <div class="field-group"><label>Area</label><input class="input input-readonly" readonly value="{{ $unit->area?->nama ?: '-' }}" /></div>
            <div class="field-group"><label>Lemari</label><input class="input input-readonly" readonly value="{{ $unit->lemari?->nama ?: 'Langsung di Area' }}" /></div>
            <div class="field-group"><label>Rak</label><input class="input input-readonly" readonly value="{{ $unit->rak?->nama ?: 'Tanpa sekat rak' }}" /></div>
            <div class="field-group"><label>Catatan</label><input class="input input-readonly" readonly value="{{ $unit->catatan ?: '-' }}" /></div>
          </div>
        @else
          <form method="POST" action="{{ route('alat.update', $unit) }}" enctype="multipart/form-data" class="stack-16" style="gap:10px;">
            @csrf
            @method('PUT')
            <div class="field-group">
              <label for="det-jenis">Jenis Alat</label>
              <select id="det-jenis" name="jenis_alat_id" class="select" required>
                @foreach ($jenisAlats as $ja)
                  <option value="{{ $ja->id }}" {{ (string) old('jenis_alat_id', $unit->jenis_alat_id) === (string) $ja->id ? 'selected' : '' }}>{{ $ja->nama }}</option>
                @endforeach
              </select>
            </div>
            <div class="field-group">
              <label for="det-merek">Merek</label>
              <input id="det-merek" name="merek" class="input" value="{{ old('merek', $unit->merek) }}" />
            </div>
            <div class="field-group">
              <label for="loc-area">Area</label>
              <select id="loc-area" name="area_id" class="select" required>
                @foreach ($allAreas as $a)
                  <option value="{{ $a->id }}" {{ (string) old('area_id', $unit->area_id) === (string) $a->id ? 'selected' : '' }}>{{ $a->nama }}</option>
                @endforeach
              </select>
            </div>
            <div class="field-group">
              <label for="loc-lemari">Lemari (opsional)</label>
              <select id="loc-lemari" name="lemari_id" class="select">
                <option value="">— Simpan langsung di Area (tanpa lemari) —</option>
                @foreach ($allLemaris as $lk)
                  <option value="{{ $lk->id }}" data-area="{{ $lk->area_id }}" {{ (string) old('lemari_id', $unit->lemari_id) === (string) $lk->id ? 'selected' : '' }}>{{ $lk->nama }}</option>
                @endforeach
              </select>
            </div>
            <div class="field-group">
              <label for="loc-rak">Rak (opsional)</label>
              <select id="loc-rak" name="rak_id" class="select">
                <option value="">— Tanpa sekat rak —</option>
                @foreach ($allRaks as $rk)
                  <option value="{{ $rk->id }}" data-lemari="{{ $rk->lemari_id }}" {{ (string) old('rak_id', $unit->rak_id) === (string) $rk->id ? 'selected' : '' }}>{{ $rk->nama }}</option>
                @endforeach
              </select>
            </div>
            <div class="grid-2">
              <div class="field-group">
                <label for="det-kondisi">Kondisi</label>
                <select id="det-kondisi" name="kondisi" class="select" required>
                  <option value="Baik" {{ old('kondisi', $unit->kondisi) === 'Baik' ? 'selected' : '' }}>Baik</option>
                  <option value="Rusak" {{ old('kondisi', $unit->kondisi) === 'Rusak' ? 'selected' : '' }}>Rusak</option>
                </select>
              </div>
              <div class="field-group">
                <label for="det-status">Status</label>
                <select id="det-status" name="status" class="select" required>
                  <option value="Tersedia" {{ old('status', $unit->status) === 'Tersedia' ? 'selected' : '' }}>Tersedia</option>
                  <option value="Dipinjam" {{ old('status', $unit->status) === 'Dipinjam' ? 'selected' : '' }}>Dipinjam</option>
                  <option value="Tidak tersedia" {{ old('status', $unit->status) === 'Tidak tersedia' ? 'selected' : '' }}>Tidak tersedia</option>
                </select>
              </div>
            </div>
            <div class="field-group">
              <label for="det-catatan">Catatan</label>
              <input id="det-catatan" name="catatan" class="input" value="{{ old('catatan', $unit->catatan) }}" />
            </div>
            <div class="field-group">
              <label for="det-gambar">Ganti Foto / Gambar</label>
              <input id="det-gambar" type="file" name="gambar" class="input" accept="image/*" />
            </div>
            <div style="display:flex; gap:8px; justify-content:space-between; flex-wrap:wrap; margin-top:4px;">
              <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
              <button type="submit" form="delete-unit-form" class="btn btn-danger-outline btn-sm">Hapus Unit</button>
            </div>
          </form>
          <form id="delete-unit-form" method="POST" action="{{ route('alat.destroy', $unit) }}" onsubmit="return confirm('Hapus unit alat ini?');">
            @csrf
            @method('DELETE')
          </form>
        @endif
      </section>

      <section class="card">
        <h2 class="card-title">Riwayat Kejadian</h2>
        @if ($canAddRiwayat)
          <form method="POST" action="{{ route('alat.riwayat.store', $unit) }}" class="stack-16" style="gap:10px; margin-bottom:16px;">
            @csrf
            <div class="grid-2">
              <div class="field-group">
                <label for="rw-tanggal">Tanggal <span class="req-star">*</span></label>
                <input id="rw-tanggal" type="date" name="tanggal_kejadian" class="input" value="{{ old('tanggal_kejadian', now()->toDateString()) }}" required />
              </div>
              <div class="field-group">
                <label for="rw-jenis">Jenis <span class="req-star">*</span></label>
                <select id="rw-jenis" name="jenis_kejadian" class="select" required>
                  @foreach (['Catatan', 'Pengecekan', 'Kalibrasi', 'Pemeliharaan'] as $jenis)
                    <option value="{{ $jenis }}" {{ old('jenis_kejadian', 'Catatan') === $jenis ? 'selected' : '' }}>{{ $jenis }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="field-group">
              <label for="rw-kejadian">Keterangan <span class="req-star">*</span></label>
              <input id="rw-kejadian" name="kejadian" class="input" value="{{ old('kejadian') }}" placeholder="Contoh: Pengecekan berkala / kalibrasi" required />
            </div>
            <div>
              <button type="submit" class="btn btn-outline btn-sm">+ Tambah Catatan</button>
            </div>
          </form>
        @endif

        @if ($unit->riwayat->isEmpty())
          <p class="inventory-empty">Belum ada catatan riwayat.</p>
        @else
          <ul class="inventory-summary-list">
            @foreach ($unit->riwayat as $row)
              <li>
                <div>
                  <strong>{{ $row->jenis_kejadian }}</strong>
                  <small>{{ $row->kejadian }}</small>
                  <small>{{ $row->tanggal_kejadian?->format('d M Y') }}{{ $row->user ? ' · ' . explode(',', $row->user->name)[0] : '' }}</small>
                </div>
              </li>
            @endforeach
          </ul>
        @endif
      </section>
    </div>
  </div>
@endsection

@push('scripts')
  @include('partials.lokasi-cascade-script')
@endpush
