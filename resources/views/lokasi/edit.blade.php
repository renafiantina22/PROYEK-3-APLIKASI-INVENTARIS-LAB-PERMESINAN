@extends('layouts.app')

@php
  $titleMap = [
      'area' => 'Ubah Area Penyimpanan',
      'lemari' => 'Ubah Lemari Penyimpanan',
      'rak' => 'Ubah Rak Penyimpanan',
  ];
  $actionUrl = match ($level) {
      'area' => route('lokasi.area.update', $record),
      'lemari' => route('lokasi.lemari.update', $record),
      'rak' => route('lokasi.rak.update', $record),
  };
@endphp

@section('title', $titleMap[$level])
@section('page_title', $titleMap[$level])

@section('header_actions')
  <a href="{{ $backUrl }}" class="btn btn-outline btn-sm">← Kembali</a>
@endsection

@section('content')
  <section class="card">
    @if ($errors->any())
      <div class="inline-alert inline-alert-danger" style="margin-bottom:16px;" role="alert">
        <strong>Periksa input:</strong> <span>{{ $errors->first() }}</span>
      </div>
    @endif

    <form method="POST" action="{{ $actionUrl }}" class="stack-16">
      @csrf
      @method('PUT')

      @if ($level === 'lemari')
        <p class="meta-note">Area: <strong>{{ $record->area?->nama }}</strong></p>
      @elseif ($level === 'rak')
        <p class="meta-note">Lokasi: <strong>{{ $record->lemari?->area?->nama }} › {{ $record->lemari?->nama }}</strong></p>
      @endif

      <div class="grid-3">
        <div class="field-group">
          <label for="edit-kode">Kode <span class="req-star">*</span></label>
          <input id="edit-kode" name="kode" class="input" value="{{ old('kode', $record->kode) }}" required />
        </div>
        <div class="field-group">
          <label for="edit-nama">Nama <span class="req-star">*</span></label>
          <input id="edit-nama" name="nama" class="input" value="{{ old('nama', $record->nama) }}" required />
        </div>
        <div class="field-group">
          <label for="edit-ket">Keterangan</label>
          <input id="edit-ket" name="keterangan" class="input" value="{{ old('keterangan', $record->keterangan) }}" />
        </div>
      </div>

      <div style="display:flex; gap:8px;">
        <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
        <a href="{{ $backUrl }}" class="btn btn-outline btn-sm">Batal</a>
      </div>
    </form>
  </section>
@endsection
