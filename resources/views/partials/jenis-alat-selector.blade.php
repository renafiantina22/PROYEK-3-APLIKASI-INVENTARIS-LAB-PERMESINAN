@php
  $currentJenisId = old('jenis_alat_id', $selectedJenisAlatId ?? '__new__');
@endphp

<div class="field-group">
  <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap;">
    <label for="alat-jenis-id">Jenis alat <span class="req-star">*</span></label>
    <a href="{{ route('jenis-alat.index') }}" class="explorer-crumb" style="font-size:12px;">Kelola Jenis</a>
  </div>
  <select id="alat-jenis-id" name="jenis_alat_id" class="select" required>
    <option value="__new__" {{ (string) $currentJenisId === '__new__' ? 'selected' : '' }}>+ Jenis alat baru (isi manual)</option>
    @foreach ($jenisAlats as $ja)
      <option
        value="{{ $ja->id }}"
        data-nama="{{ $ja->nama }}"
        data-kategori="{{ $ja->kategori }}"
        data-ukur="{{ $ja->jenis_ukur }}"
        data-spek="{{ $ja->spesifikasi ?? '' }}"
        {{ (string) $currentJenisId === (string) $ja->id ? 'selected' : '' }}
      >
        {{ $ja->nama }}{{ $ja->spesifikasi ? ' — ' . \Illuminate\Support\Str::limit($ja->spesifikasi, 45) : '' }}
      </option>
    @endforeach
  </select>
</div>
