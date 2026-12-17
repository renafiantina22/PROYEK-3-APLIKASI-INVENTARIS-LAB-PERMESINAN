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

    @if ($errors->any())
      <div class="inline-alert inline-alert-danger">
        <div>
          <strong>Periksa kembali isian formulir:</strong>
          <ul style="margin:6px 0 0 18px; padding:0;">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      </div>
    @endif

    @if ($laporanKerusakan->catatan_revisi)
      <div class="inline-alert inline-alert-danger">
        <div>
          <strong>Catatan revisi Kalab:</strong>
          <div style="margin-top:4px; white-space:pre-wrap;">{{ $laporanKerusakan->catatan_revisi }}</div>
        </div>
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

      @php
        $fotoPengembalian = $laporanKerusakan->rincianPengembalian?->pengembalian?->gambar;
      @endphp
      <div class="damage-photo-section">
        <div class="damage-photo-grid">
          <div class="damage-photo-card">
            <span class="damage-photo-label">Foto kerusakan dari pelapor (PLP/Teknisi)</span>
            @if ($laporanKerusakan->foto_kerusakan)
              <a class="damage-photo-link" href="{{ asset($laporanKerusakan->foto_kerusakan) }}" target="_blank" rel="noopener">
                <img src="{{ asset($laporanKerusakan->foto_kerusakan) }}" alt="Foto kerusakan {{ $laporanKerusakan->nama_alat_unit }}" class="damage-detail-photo" />
              </a>
              <span class="meta-note">Klik foto untuk melihat ukuran penuh.</span>
            @else
              <div class="damage-photo-empty">Pelapor tidak melampirkan foto kerusakan.</div>
            @endif
          </div>

          @if ($fotoPengembalian)
            <div class="damage-photo-card">
              <span class="damage-photo-label">Foto bukti pengembalian</span>
              <a class="damage-photo-link" href="{{ asset($fotoPengembalian) }}" target="_blank" rel="noopener">
                <img src="{{ asset($fotoPengembalian) }}" alt="Foto pengembalian {{ $laporanKerusakan->nama_alat_unit }}" class="damage-detail-photo" />
              </a>
              <span class="meta-note">Klik foto untuk melihat ukuran penuh.</span>
            </div>
          @endif
        </div>
      </div>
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
        <label for="foto_tindak_lanjut">Foto bukti pemeriksaan (opsional, maksimal 5 MB)</label>
        <input id="foto_tindak_lanjut" type="file" name="foto_tindak_lanjut" class="input" accept="image/jpeg,image/png,image/webp" />
        @error('foto_tindak_lanjut')<span class="field-error">{{ $message }}</span>@enderror
        @if ($laporanKerusakan->foto_tindak_lanjut)
          <p class="meta-note" style="margin-top:8px;">Foto bukti yang tersimpan saat ini (klik untuk melihat ukuran penuh):</p>
          <a class="damage-photo-link" href="{{ asset($laporanKerusakan->foto_tindak_lanjut) }}" target="_blank" rel="noopener">
            <img src="{{ asset($laporanKerusakan->foto_tindak_lanjut) }}" alt="Foto bukti tindak lanjut {{ $laporanKerusakan->nama_alat_unit }}" class="damage-detail-photo" />
          </a>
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
