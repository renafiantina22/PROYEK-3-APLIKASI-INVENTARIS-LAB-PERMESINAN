@php
  $currentJenisId = old('jenis_alat_id', $selectedJenisAlatId ?? '__new__');
  $selectedJenis = is_numeric($currentJenisId)
      ? $jenisAlats->firstWhere('id', (int) $currentJenisId)
      : null;
@endphp

<div class="field-group">
  <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap;">
    <span class="help-heading-row">
      <label for="alat-jenis-display">Katalog alat <span class="req-star">*</span></label>
      @include('partials.help-tip', [
        'label' => 'Penjelasan Katalog Alat',
        'title' => 'Tentang Katalog Alat & Unit',
        'text' => 'Katalog Alat adalah data induk jenis alat beserta gambarnya. Satu katalog bisa memiliki banyak unit INV.',
        'steps' => [
          'Klik Cari untuk memilih Katalog Alat yang sudah ada agar foto dan spesifikasi langsung terpakai.',
          'Jika alat benar-benar baru, isi Nama alat, Kategori, dan Spesifikasi atau klik + Katalog Baru.',
          'Upload dan ubah foto alat hanya dilakukan di menu Katalog Alat.',
        ],
      ])
    </span>
    <button type="button" id="btn-open-new-jenis" class="explorer-crumb" style="font-size:12px; background:none; border:0; padding:0; cursor:pointer;">+ Katalog Baru</button>
  </div>
  <input type="hidden" id="alat-jenis-id" name="jenis_alat_id" value="{{ $currentJenisId }}" />
  <div style="display:flex; gap:6px; align-items:center; min-width:0;">
    <input
      id="alat-jenis-display"
      type="text"
      class="input input-readonly"
      value="{{ $selectedJenis?->nama ?? '' }}"
      placeholder="Pilih / cari katalog alat..."
      readonly
      style="cursor:pointer; flex:1; min-width:0;"
      title="{{ $selectedJenis?->nama ?? '' }}"
    />
    <button type="button" id="btn-open-jenis-picker" class="btn btn-outline btn-sm" style="white-space:nowrap; flex-shrink:0;">Cari</button>
  </div>
</div>
