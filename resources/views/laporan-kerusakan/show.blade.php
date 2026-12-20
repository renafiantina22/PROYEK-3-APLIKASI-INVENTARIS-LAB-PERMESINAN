@extends('layouts.app')

@section('title', 'Detail Laporan Kerusakan')
@section('page_title', 'Detail Laporan Kerusakan')

@section('header_actions')
  <a href="{{ route('kerusakan.index') }}" class="btn btn-outline btn-sm">Kembali ke daftar</a>
@endsection

@section('content')
  @php
    $tahapAktif = match ($laporanKerusakan->status) {
        'Ditinjau Kalab' => 2,
        'Disetujui Kalab' => 3,
        'Diperbaiki', 'Dihapuskan', 'Selesai' => 4,
        default => 1,
    };
  @endphp

  <div class="stack-16">
    <section class="card">
      <div class="inventory-card-head">
        <div>
          <h2 class="card-title">{{ $laporanKerusakan->nama_alat_unit }}</h2>
          <p class="meta-note">Dibuat {{ $laporanKerusakan->created_at?->format('d/m/Y H:i') ?? '—' }}</p>
        </div>
        <span class="badge badge-neutral">{{ $laporanKerusakan->status }}</span>
      </div>

      <div class="grid-2">
        <div class="field-group">
          <label>Bagian yang rusak</label>
          <input class="input input-readonly" readonly value="{{ $laporanKerusakan->bagian_rusak }}" />
        </div>
        <div class="field-group">
          <label>Tindak lanjut</label>
          <input class="input input-readonly" readonly value="{{ $laporanKerusakan->tindak_lanjut ?: '—' }}" />
        </div>
        <div class="field-group">
          <label>Penyebab</label>
          <input class="input input-readonly" readonly value="{{ $laporanKerusakan->penyebab ?: '—' }}" />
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
        <label>Deskripsi singkat</label>
        <div class="input input-readonly" style="min-height:72px; height:auto; white-space:pre-wrap;">{{ $laporanKerusakan->deskripsi_kerusakan }}</div>
      </div>

      @if ($laporanKerusakan->foto_kerusakan)
        <div class="field-group" style="margin-top:16px;">
          <label>Foto kerusakan</label>
          <img src="{{ asset($laporanKerusakan->foto_kerusakan) }}" alt="Foto {{ $laporanKerusakan->nama_alat_unit }}" class="item-thumb-preview" />
        </div>
      @endif
    </section>

    <section class="card" id="tracking">
      <div class="inventory-card-head">
        <div>
          <h2 class="card-title">Tracking Alur</h2>
          <p class="meta-note">Status saat ini: {{ $laporanKerusakan->status }}</p>
        </div>
      </div>
      <div class="stepper" aria-label="Tahapan laporan kerusakan">
        @foreach (['Dilaporkan', 'Ditinjau Kalab', 'Disetujui Kalab', 'Selesai'] as $index => $tahap)
          <div class="step-item {{ $tahapAktif >= $index + 1 ? 'step-active' : '' }}">
            <div class="step-circle">{{ $index + 1 }}</div>
            <div class="step-label">{{ $tahap }}</div>
          </div>
        @endforeach
      </div>
          @if ($laporanKerusakan->catatan_pemeriksaan)
        <div class="field-group" style="margin-top:16px;">
          <label>Catatan pemeriksaan Admin</label>
          <div class="input input-readonly" style="min-height:72px; height:auto; white-space:pre-wrap;">{{ $laporanKerusakan->catatan_pemeriksaan }}</div>
        </div>
      @endif

      @if ($laporanKerusakan->foto_tindak_lanjut)
        <div class="field-group" style="margin-top:16px;">
          <label>Foto bukti tindak lanjut</label>
          <img src="{{ asset($laporanKerusakan->foto_tindak_lanjut) }}" alt="Bukti tindak lanjut {{ $laporanKerusakan->nama_alat_unit }}" class="item-thumb-preview" />
        </div>
      @endif
</section>
  </div>
@endsection
