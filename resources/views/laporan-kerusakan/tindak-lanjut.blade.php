@extends('layouts.app')

@section('title', 'Tindak Lanjut Kerusakan')
@section('page_title', 'Tindak Lanjut Kerusakan')

@section('header_actions')
  <a href="{{ route('kerusakan.index') }}" class="btn btn-outline btn-sm">Kembali ke daftar</a>
@endsection

@section('content')
  <form method="POST" action="{{ route('kerusakan.tindak-lanjut.update', $laporanKerusakan) }}" enctype="multipart/form-data" class="stack-16">
    @csrf
    @method('PUT')

    @if ($laporanKerusakan->catatan_revisi)
      <div class="inline-alert inline-alert-danger">
        <strong>Catatan revisi Kalab:</strong> {{ $laporanKerusakan->catatan_revisi }}
      </div>
    @endif

    <section class="card">
      <h2 class="card-title">1. Informasi Laporan Kerusakan</h2>
      <div class="grid-2">
        <div class="field-group">
          <label>ID laporan</label>
          <input class="input input-readonly" readonly value="{{ $laporanKerusakan->getKey() }}" />
        </div>
        <div class="field-group">
          <label>Alat / bahan</label>
          <input class="input input-readonly" readonly value="{{ $laporanKerusakan->nama_alat_unit }}" />
        </div>
        <div class="field-group">
          <label>Bagian yang rusak</label>
          <input class="input input-readonly" readonly value="{{ $laporanKerusakan->bagian_rusak }}" />
        </div>
        <div class="field-group">
          <label>Status saat ini</label>
          <input class="input input-readonly" readonly value="{{ $laporanKerusakan->status }}" />
        </div>
        <div class="field-group">
          <label>Ditemukan saat</label>
          <input class="input input-readonly" readonly value="{{ $laporanKerusakan->ditemukan_saat ?: '—' }}" />
        </div>
        <div class="field-group">
          <label>Pelapor PLP/Teknisi</label>
          <input class="input input-readonly" readonly value="{{ $laporanKerusakan->plpTeknisi?->user?->name ?? 'Tidak tercatat' }}" />
        </div>
      </div>

      <div class="field-group" style="margin-top:16px;">
        <label>Deskripsi kerusakan</label>
        <div class="input input-readonly" style="min-height:72px; height:auto; white-space:pre-wrap;">{{ $laporanKerusakan->deskripsi_kerusakan }}</div>
      </div>

      @if ($laporanKerusakan->foto_kerusakan)
        <div class="field-group" style="margin-top:16px;">
          <label>Foto kerusakan dari pelapor</label>
          <img src="{{ asset($laporanKerusakan->foto_kerusakan) }}" alt="Foto kerusakan {{ $laporanKerusakan->nama_alat_unit }}" class="item-thumb-preview" />
        </div>
      @endif
    </section>

    <section class="card">
      <h2 class="card-title">2. Pemeriksaan dan Tindak Lanjut Admin</h2>
      <div class="field-group">
        <label for="tindak_lanjut">Usulan tindak lanjut</label>
        <select id="tindak_lanjut" name="tindak_lanjut" class="input" required>
          <option value="Ajukan perbaikan" @selected(old('tindak_lanjut', $laporanKerusakan->tindak_lanjut) === 'Ajukan perbaikan')>Ajukan perbaikan</option>
          <option value="Ajukan penghapusan" @selected(old('tindak_lanjut', $laporanKerusakan->tindak_lanjut) === 'Ajukan penghapusan')>Ajukan penghapusan</option>
        </select>
        @error('tindak_lanjut')<span class="field-error">{{ $message }}</span>@enderror
      </div>

      <div class="field-group" style="margin-top:14px;">
        <label for="catatan_pemeriksaan">Catatan pemeriksaan / tindak lanjut</label>
        <textarea id="catatan_pemeriksaan" name="catatan_pemeriksaan" class="input" rows="4" maxlength="5000" required>{{ old('catatan_pemeriksaan', $laporanKerusakan->catatan_pemeriksaan) }}</textarea>
        @error('catatan_pemeriksaan')<span class="field-error">{{ $message }}</span>@enderror
      </div>

      <div class="field-group" style="margin-top:14px;">
        <label for="foto_tindak_lanjut">Foto bukti pemeriksaan (opsional, maksimal 2 MB)</label>
        <input id="foto_tindak_lanjut" type="file" name="foto_tindak_lanjut" class="input" accept="image/jpeg,image/png,image/webp" />
        @error('foto_tindak_lanjut')<span class="field-error">{{ $message }}</span>@enderror
        @if ($laporanKerusakan->foto_tindak_lanjut)
          <p class="meta-note" style="margin-top:8px;">Foto bukti yang tersimpan saat ini:</p>
          <img src="{{ asset($laporanKerusakan->foto_tindak_lanjut) }}" alt="Foto bukti tindak lanjut {{ $laporanKerusakan->nama_alat_unit }}" class="item-thumb-preview" />
        @endif
      </div>
    </section>

    <p class="meta-note">Setelah dikirim, status laporan berubah menjadi <strong>Ditinjau Kalab</strong> dan usulan masuk ke antrean persetujuan Kalab.</p>
    <div class="table-actions">
      <button type="submit" class="btn btn-primary">Ajukan ke Kalab</button>
      <a href="{{ route('kerusakan.index') }}" class="btn btn-outline">Batal</a>
    </div>
  </form>
@endsection
