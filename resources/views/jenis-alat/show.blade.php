@extends('layouts.app')

@section('title', 'Unit Katalog Alat: ' . $jenisAlat->nama)
@section('page_title', 'Daftar Unit: ' . $jenisAlat->nama)

@section('header_actions')
  <a href="{{ route('jenis-alat.index') }}" class="btn btn-back btn-sm">← Kembali ke Katalog Alat</a>
@endsection

@section('content')
  @php
    $tersediaCount = $jenisAlat->unitAlat->where('status', 'Tersedia')->count();
    $dipinjamCount = $jenisAlat->unitAlat->where('status', 'Dipinjam')->count();
    $tidakTersediaCount = $jenisAlat->unitAlat->where('status', 'Tidak tersedia')->count();
  @endphp

  <div class="stack-16">
    <section class="card stack-16">
      <div class="card-head-between">
        <div>
          <h2 class="card-title">{{ $jenisAlat->nama }}</h2>
          <p class="meta-note">
            Kode: <span class="inv-code">{{ $jenisAlat->kode ?: '-' }}</span> · {{ $jenisAlat->kategori }} · {{ $jenisAlat->jenis_ukur }}
          </p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
          <span class="badge badge-neutral">Total: {{ $jenisAlat->unitAlat->count() }} unit</span>
          <span class="badge badge-ok">Tersedia: {{ $tersediaCount }}</span>
          <span class="badge badge-info">Dipinjam: {{ $dipinjamCount }}</span>
          @if ($tidakTersediaCount > 0)
            <span class="badge badge-danger">Tidak tersedia: {{ $tidakTersediaCount }}</span>
          @endif
        </div>
      </div>

      @if ($jenisAlat->gambarUrl())
        <div>
          <img src="{{ $jenisAlat->gambarUrl() }}" alt="{{ $jenisAlat->nama }}" class="item-thumb-preview" />
        </div>
      @endif

      <div class="approval-meta-grid">
        <div><span>Kode Katalog</span><strong>{{ $jenisAlat->kode ?: '-' }}</strong></div>
        <div><span>Nama Katalog Alat</span><strong>{{ $jenisAlat->nama }}</strong></div>
        <div><span>Kategori</span><strong>{{ $jenisAlat->kategori }}</strong></div>
        <div><span>Kelompok</span><strong>{{ $jenisAlat->jenis_ukur }}</strong></div>
        <div><span>Spesifikasi</span><strong>{{ $jenisAlat->spesifikasi ?: '-' }}</strong></div>
        <div><span>Jumlah Unit</span><strong>{{ $jenisAlat->unitAlat->count() }} unit</strong></div>
      </div>

      <div style="border-top:1px solid var(--color-border); padding-top:12px; display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap;">
        <span class="meta-note">Perubahan nama, kategori, atau spesifikasi berlaku untuk seluruh unit pada katalog alat ini.</span>
        <a href="{{ route('jenis-alat.edit', $jenisAlat) }}" class="btn btn-outline btn-sm">Ubah Katalog Alat</a>
      </div>
    </section>

    @include('partials.jenis-alat-unit-table', ['jenisAlat' => $jenisAlat])
  </div>
@endsection
