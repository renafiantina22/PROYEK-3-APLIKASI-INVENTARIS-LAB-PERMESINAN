@extends('layouts.app')

@section('title', 'Selesaikan Tindak Lanjut Kerusakan')
@section('page_title', 'Selesaikan Tindak Lanjut Kerusakan')

@section('header_actions')
  <a href="{{ route('kerusakan.index') }}" class="btn btn-outline btn-sm">Kembali ke daftar</a>
@endsection

@section('content')
  @php
    $kodeLaporan = 'DMG-' . str_pad((string) $laporanKerusakan->getKey(), 2, '0', STR_PAD_LEFT);
    $isPenghapusan = $laporanKerusakan->tindak_lanjut === 'Ajukan penghapusan';
    $fotoPengembalian = $laporanKerusakan->rincianPengembalian?->pengembalian?->gambar;
  @endphp

  <form method="POST" action="{{ route('kerusakan.selesaikan.update', $laporanKerusakan) }}" enctype="multipart/form-data" class="stack-16">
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

    <div class="inline-alert inline-alert-info">
      <div>
        <strong>Usulan telah disetujui Kalab ({{ $laporanKerusakan->tindak_lanjut ?: 'Ajukan perbaikan' }}).</strong>
        <div style="margin-top:4px;">
          @if ($isPenghapusan)
            Selesaikan laporan ini setelah proses administrasi penghapusan aset selesai. Status laporan akan berubah menjadi <strong>Dihapuskan</strong> dan unit alat tetap berstatus <strong>Tidak tersedia</strong> sebagai jejak audit.
          @else
            Selesaikan laporan ini setelah perbaikan alat selesai dan dinyatakan layak pakai kembali. Status laporan akan berubah menjadi <strong>Diperbaiki (Selesai)</strong> dan kondisi unit alat otomatis kembali <strong>Baik</strong> serta <strong>Tersedia</strong>.
          @endif
        </div>
      </div>
    </div>

    <section class="card">
      <div class="inventory-card-head">
        <div>
          <p class="meta-note">{{ $kodeLaporan }}</p>
          <h2 class="card-title">1. Ringkasan Laporan Kerusakan</h2>
        </div>
        <span class="badge badge-info">{{ $laporanKerusakan->status }}</span>
      </div>

      <div class="grid-2" style="margin-top:12px;">
        <div class="field-group">
          <label>Alat / bahan</label>
          <input class="input input-readonly" readonly value="{{ $laporanKerusakan->nama_alat_unit }}" />
        </div>
        <div class="field-group">
          <label>Bagian yang rusak</label>
          <input class="input input-readonly" readonly value="{{ $laporanKerusakan->bagian_rusak }}" />
        </div>
        <div class="field-group">
          <label>Usulan yang disetujui Kalab</label>
          <input class="input input-readonly" readonly value="{{ $laporanKerusakan->tindak_lanjut ?: '—' }}" />
        </div>
        <div class="field-group">
          <label>Waktu persetujuan Kalab</label>
          <input class="input input-readonly" readonly value="{{ $laporanKerusakan->waktu_kalab?->format('d/m/Y H:i') ?? '—' }}" />
        </div>
        <div class="field-group">
          <label>Pelapor PLP/Teknisi</label>
          <input class="input input-readonly" readonly value="{{ $laporanKerusakan->plpTeknisi?->user?->name ?? 'Tidak tercatat' }}" />
        </div>
        <div class="field-group">
          <label>Ditemukan saat</label>
          <input class="input input-readonly" readonly value="{{ $laporanKerusakan->ditemukan_saat ?: '—' }}" />
        </div>
      </div>

      <div class="field-group" style="margin-top:16px;">
        <label>Deskripsi kerusakan</label>
        <div class="input input-readonly" style="min-height:64px; height:auto; white-space:pre-wrap;">{{ $laporanKerusakan->deskripsi_kerusakan }}</div>
      </div>

      @if ($laporanKerusakan->catatan_pemeriksaan)
        <div class="field-group" style="margin-top:14px;">
          <label>Catatan pemeriksaan Admin</label>
          <div class="input input-readonly" style="min-height:64px; height:auto; white-space:pre-wrap;">{{ $laporanKerusakan->catatan_pemeriksaan }}</div>
        </div>
      @endif

      <div class="damage-photo-section">
        <h3 class="damage-photo-section-title">Lampiran Foto Sebelumnya</h3>
        <div class="damage-photo-grid">
          <div class="damage-photo-card">
            <span class="damage-photo-label">Foto kerusakan (PLP/Teknisi)</span>
            @if ($laporanKerusakan->foto_kerusakan)
              <a class="damage-photo-link" href="{{ asset($laporanKerusakan->foto_kerusakan) }}" target="_blank" rel="noopener">
                <img src="{{ asset($laporanKerusakan->foto_kerusakan) }}" alt="Foto kerusakan {{ $laporanKerusakan->nama_alat_unit }}" class="damage-detail-photo" />
              </a>
            @else
              <div class="damage-photo-empty">Belum ada foto kerusakan dari PLP/Teknisi.</div>
            @endif
          </div>

          <div class="damage-photo-card">
            <span class="damage-photo-label">Foto pemeriksaan (Admin)</span>
            @if ($laporanKerusakan->foto_tindak_lanjut)
              <a class="damage-photo-link" href="{{ asset($laporanKerusakan->foto_tindak_lanjut) }}" target="_blank" rel="noopener">
                <img src="{{ asset($laporanKerusakan->foto_tindak_lanjut) }}" alt="Foto pemeriksaan Admin {{ $laporanKerusakan->nama_alat_unit }}" class="damage-detail-photo" />
              </a>
            @else
              <div class="damage-photo-empty">Belum ada foto pemeriksaan dari Admin.</div>
            @endif
          </div>

          @if ($fotoPengembalian)
            <div class="damage-photo-card">
              <span class="damage-photo-label">Foto bukti pengembalian</span>
              <a class="damage-photo-link" href="{{ asset($fotoPengembalian) }}" target="_blank" rel="noopener">
                <img src="{{ asset($fotoPengembalian) }}" alt="Foto pengembalian {{ $laporanKerusakan->nama_alat_unit }}" class="damage-detail-photo" />
              </a>
            </div>
          @endif
        </div>
      </div>
    </section>

    <section class="card">
      <h2 class="card-title">2. Penyelesaian {{ $isPenghapusan ? 'Penghapusan Aset' : 'Perbaikan Alat' }}</h2>

      <div class="field-group" style="margin-top:12px;">
        <label for="catatan_penyelesaian">Catatan hasil {{ $isPenghapusan ? 'penghapusan' : 'perbaikan' }}</label>
        <textarea
          id="catatan_penyelesaian"
          name="catatan_penyelesaian"
          class="input"
          rows="4"
          maxlength="5000"
          placeholder="{{ $isPenghapusan ? 'Mis. Berita acara penghapusan No. ... telah disahkan dan unit dipindahkan ke gudang barang rusak.' : 'Mis. Bearing eretan telah diganti, mesin sudah diuji jalan dan kembali berfungsi normal.' }}"
          required
        >{{ old('catatan_penyelesaian') }}</textarea>
        @error('catatan_penyelesaian')<span class="field-error">{{ $message }}</span>@enderror
      </div>

      <div class="field-group" style="margin-top:14px;">
        <label for="foto_penyelesaian">Foto bukti {{ $isPenghapusan ? 'penghapusan / berita acara' : 'kondisi alat setelah diperbaiki' }} (opsional, maksimal 5 MB)</label>
        <input id="foto_penyelesaian" type="file" name="foto_penyelesaian" class="input" accept="image/jpeg,image/png,image/webp" />
        @error('foto_penyelesaian')<span class="field-error">{{ $message }}</span>@enderror
      </div>
    </section>

    <div class="table-actions">
      <button type="submit" class="btn btn-primary">
        {{ $isPenghapusan ? 'Selesaikan Penghapusan' : 'Selesaikan Perbaikan' }}
      </button>
      <a href="{{ route('kerusakan.index') }}" class="btn btn-outline">Batal</a>
    </div>
  </form>
@endsection
