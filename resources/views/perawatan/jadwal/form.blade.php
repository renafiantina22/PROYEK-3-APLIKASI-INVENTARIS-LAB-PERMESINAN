@extends('layouts.app')

@section('title', $jadwalPerawatan->exists ? 'Edit Jadwal Perawatan' : 'Buat Jadwal Perawatan')
@section('page_title', $jadwalPerawatan->exists ? 'Edit Jadwal Perawatan' : 'Buat Jadwal Perawatan')

@section('header_actions')
  <span class="meta-note">PLP / Teknisi · Lab Permesinan</span>
@endsection

@section('content')
  @php
    $isEdit = $jadwalPerawatan->exists;
    $jenisPerawatan = ['Pelumasan & pembersihan', 'Pengecekan fungsi', 'Kalibrasi', 'Penggantian komponen'];
    $periodePerawatan = ['Mingguan', 'Bulanan', 'Per 3 bulan', 'Per semester', 'Per tahun'];
    $statusJadwal = ['Terjadwal', 'Jatuh tempo'];
  @endphp

  <form
    action="{{ $isEdit ? route('perawatan.jadwal.update', $jadwalPerawatan) : route('perawatan.jadwal.store') }}"
    method="POST"
    class="care-form"
  >
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <section class="card care-card">
      <h2 class="card-title">1. Pilih Alat</h2>
      <div class="care-equipment-grid">
        <div class="field-group">
          <label for="unit_alat_id">Alat (pilih atau ketik untuk mencari)</label>
          <select id="unit_alat_id" name="unit_alat_id" class="select" required>
            <option value="">Pilih alat</option>
            @foreach ($unitAlats as $unitAlat)
              @php
                $areaLokasi = collect([$unitAlat->area?->nama, $unitAlat->lemari?->nama, $unitAlat->rak?->nama])->filter()->implode(' · ');
                $alatLabel = ($unitAlat->jenisAlat?->nama ?? 'Alat') . ' · ' . $unitAlat->kode_inventaris;
              @endphp
              <option
                value="{{ $unitAlat->getKey() }}"
                data-detail="{{ $alatLabel }} · {{ $unitAlat->merek ?? 'Merek belum diisi' }} · {{ $unitAlat->jenisAlat?->spesifikasi ?? 'Spesifikasi belum diisi' }}"
                data-location="{{ $areaLokasi ?: 'Lokasi belum diisi' }}"
                @selected(old('unit_alat_id', $jadwalPerawatan->unit_alat_id) == $unitAlat->getKey())
              >{{ $alatLabel }}</option>
            @endforeach
          </select>
          @error('unit_alat_id') <span class="field-error">{{ $message }}</span> @enderror
        </div>
        <div class="care-equipment-summary" id="unit-alat-summary" aria-live="polite">
          <strong id="unit-alat-detail">Pilih alat untuk melihat detailnya.</strong>
          <span id="unit-alat-location"></span>
        </div>
      </div>
    </section>

    <section class="card care-card">
      <h2 class="card-title">2. Detail Jadwal Perawatan</h2>
      <div class="form-grid-2">
        <div class="field-group">
          <label for="jenis_perawatan">Jenis perawatan</label>
          <select id="jenis_perawatan" name="jenis_perawatan" class="select" required>
            <option value="">Pilih jenis perawatan</option>
            @foreach ($jenisPerawatan as $jenis)
              <option value="{{ $jenis }}" @selected(old('jenis_perawatan', $jadwalPerawatan->jenis_perawatan) === $jenis)>{{ $jenis }}</option>
            @endforeach
            @if ($isEdit && !in_array($jadwalPerawatan->jenis_perawatan, $jenisPerawatan, true))
              <option value="{{ $jadwalPerawatan->jenis_perawatan }}" selected>{{ $jadwalPerawatan->jenis_perawatan }}</option>
            @endif
          </select>
          @error('jenis_perawatan') <span class="field-error">{{ $message }}</span> @enderror
        </div>

        <div class="field-group">
          <label for="periode">Periode</label>
          <select id="periode" name="periode" class="select" required>
            <option value="">Pilih periode</option>
            @foreach ($periodePerawatan as $periode)
              <option value="{{ $periode }}" @selected(old('periode', $jadwalPerawatan->periode) === $periode)>{{ $periode }}</option>
            @endforeach
            @if ($isEdit && !in_array($jadwalPerawatan->periode, $periodePerawatan, true))
              <option value="{{ $jadwalPerawatan->periode }}" selected>{{ $jadwalPerawatan->periode }}</option>
            @endif
          </select>
          @error('periode') <span class="field-error">{{ $message }}</span> @enderror
        </div>

        @if ($isEdit)
          <div class="field-group">
            <label for="tanggal_terakhir">Tanggal terakhir dirawat</label>
            <input id="tanggal_terakhir" name="tanggal_terakhir" type="date" class="input" value="{{ old('tanggal_terakhir', $jadwalPerawatan->tanggal_terakhir?->format('Y-m-d')) }}">
            @error('tanggal_terakhir') <span class="field-error">{{ $message }}</span> @enderror
          </div>
        @endif

        <div class="field-group">
          <label for="jadwal_berikutnya">Jadwal berikutnya (Tanggal/Bulan/Tahun)</label>
          <input id="jadwal_berikutnya" name="jadwal_berikutnya" type="date" class="input" value="{{ old('jadwal_berikutnya', $jadwalPerawatan->jadwal_berikutnya?->format('Y-m-d')) }}" required>
          @error('jadwal_berikutnya') <span class="field-error">{{ $message }}</span> @enderror
        </div>

        <div class="field-group">
          <label for="status_jadwal">Status awal</label>
          <select id="status_jadwal" name="status_jadwal" class="select" required>
            @foreach ($statusJadwal as $status)
              <option value="{{ $status }}" @selected(old('status_jadwal', $jadwalPerawatan->status_jadwal ?: 'Terjadwal') === $status)>{{ $status }}</option>
            @endforeach
            @if ($isEdit && !in_array($jadwalPerawatan->status_jadwal, $statusJadwal, true))
              <option value="{{ $jadwalPerawatan->status_jadwal }}" selected>{{ $jadwalPerawatan->status_jadwal }}</option>
            @endif
          </select>
          @error('status_jadwal') <span class="field-error">{{ $message }}</span> @enderror
        </div>
      </div>
    </section>

    <div class="care-form-actions">
      <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan perubahan' : 'Simpan jadwal' }}</button>
      <a href="{{ route('perawatan.jadwal.index') }}" class="btn btn-outline">Batal</a>
    </div>
  </form>
@endsection

@push('scripts')
  <script>
    (() => {
      const select = document.getElementById('unit_alat_id');
      const detail = document.getElementById('unit-alat-detail');
      const location = document.getElementById('unit-alat-location');
      if (!select || !detail || !location) return;

      const showUnitDetail = () => {
        const option = select.options[select.selectedIndex];
        detail.textContent = option?.dataset.detail || 'Pilih alat untuk melihat detailnya.';
        location.textContent = option?.dataset.location || '';
      };

      select.addEventListener('change', showUnitDetail);
      showUnitDetail();

      const periodSelect = document.getElementById('periode');
      const nextDateInput = document.getElementById('jadwal_berikutnya');
      const lastDateInput = document.getElementById('tanggal_terakhir');

      const updateNextDate = () => {
        if (!periodSelect || !nextDateInput || !periodSelect.value) return;

        const now = new Date();
        const pad = (value) => String(value).padStart(2, '0');
        const baseValue = lastDateInput?.value || `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
        const [year, month, day] = baseValue.split('-').map(Number);
        const date = new Date(year, month - 1, day);
        const addMonthsClamped = (value, months) => {
          const originalDay = value.getDate();
          const target = new Date(value.getFullYear(), value.getMonth(), 1);
          target.setMonth(target.getMonth() + months);
          const finalDay = new Date(target.getFullYear(), target.getMonth() + 1, 0).getDate();
          target.setDate(Math.min(originalDay, finalDay));
          return target;
        };
        const monthsToAdd = {
          'Bulanan': 1,
          'Per 3 bulan': 3,
          'Per semester': 6,
          'Per tahun': 12,
        };

        if (periodSelect.value === 'Mingguan') {
          date.setDate(date.getDate() + 7);
        } else {
          const nextDate = addMonthsClamped(date, monthsToAdd[periodSelect.value] || 1);
          date.setTime(nextDate.getTime());
        }

        nextDateInput.value = `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
      };

      periodSelect?.addEventListener('change', updateNextDate);
      lastDateInput?.addEventListener('change', updateNextDate);
    })();
  </script>
@endpush
