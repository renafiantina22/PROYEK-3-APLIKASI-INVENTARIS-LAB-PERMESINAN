@extends('layouts.app')

@section('title', 'Catat Perawatan')
@section('page_title', 'Catat Perawatan')

@section('header_actions')
  <span class="meta-note">PLP / Teknisi · Lab Permesinan</span>
@endsection

@section('content')
  @php
    $jenisPilihan = ['Pembersihan', 'Pelumasan', 'Kalibrasi', 'Ganti komponen', 'Cek fungsi'];
    $checklistPilihan = [
      'Bersihkan geram / kotoran',
      'Cek dan tambah oli',
      'Periksa coolant',
      'Periksa sabuk dan kopling',
      'Kencangkan baut dudukan',
      'Uji jalan tanpa beban',
    ];
    $defaultChecklist = ['Bersihkan geram / kotoran', 'Cek dan tambah oli', 'Uji jalan tanpa beban'];
    $checklistTerpilih = old('checklist_kerja', $defaultChecklist);
    $jadwalJenis = match ($jadwalTerpilih?->jenis_perawatan) {
      'Pengecekan fungsi' => 'Cek fungsi',
      'Penggantian komponen' => 'Ganti komponen',
      'Pelumasan & pembersihan' => 'Pelumasan',
      default => $jadwalTerpilih?->jenis_perawatan,
    };
    $jenisTerpilih = old('jenis_perawatan', in_array($jadwalJenis, $jenisPilihan, true) ? $jadwalJenis : 'Pelumasan');
  @endphp

  @if ($jadwals->isEmpty())
    <section class="card care-card">
      <h2 class="card-title">Belum ada jadwal perawatan</h2>
      <p class="meta-note">Buat jadwal terlebih dahulu, kemudian catat pekerjaan perawatannya.</p>
      <a href="{{ route('perawatan.jadwal.create') }}" class="btn btn-primary">+ Buat jadwal</a>
    </section>
  @else
    <form action="{{ route('perawatan.catatan.store') }}" method="POST" enctype="multipart/form-data" class="care-form">
      @csrf

      <section class="card care-card">
        <h2 class="card-title">1. Alat dan jenis perawatan</h2>
        <div class="care-equipment-grid">
          <div class="field-group">
            <label for="jadwal_perawatan_id">Alat (pilih atau ketik untuk mencari)</label>
            <select id="jadwal_perawatan_id" name="jadwal_perawatan_id" class="select" required>
              @foreach ($jadwals as $jadwal)
                @php
                  $unit = $jadwal->unitAlat;
                  $alatLabel = ($unit?->jenisAlat?->nama ?? 'Alat') . ' · ' . ($unit?->kode_inventaris ?? 'Unit tidak tersedia');
                  $lokasi = collect([$unit?->area?->nama, $unit?->lemari?->nama, $unit?->rak?->nama])->filter()->implode(' · ');
                  $jenisCatatan = match ($jadwal->jenis_perawatan) {
                    'Pengecekan fungsi' => 'Cek fungsi',
                    'Penggantian komponen' => 'Ganti komponen',
                    'Pelumasan & pembersihan' => 'Pelumasan',
                    default => in_array($jadwal->jenis_perawatan, $jenisPilihan, true) ? $jadwal->jenis_perawatan : 'Pelumasan',
                  };
                @endphp
                <option
                  value="{{ $jadwal->getKey() }}"
                  data-detail="{{ $alatLabel }} · {{ $unit?->merek ?? 'Merek belum diisi' }} · {{ $unit?->jenisAlat?->spesifikasi ?? 'Spesifikasi belum diisi' }}"
                  data-location="{{ $lokasi ?: 'Lokasi belum diisi' }}"
                  data-periode="{{ $jadwal->periode }}"
                  data-jenis="{{ $jenisCatatan }}"
                  @selected((string) old('jadwal_perawatan_id', $jadwalTerpilih?->getKey()) === (string) $jadwal->getKey())
                >{{ $alatLabel }} — {{ $jadwal->jenis_perawatan }}</option>
              @endforeach
            </select>
            @error('jadwal_perawatan_id') <span class="field-error">{{ $message }}</span> @enderror
          </div>
          <div class="care-equipment-summary" aria-live="polite">
            <strong id="catatan-alat-detail">Pilih alat untuk melihat detailnya.</strong>
            <span id="catatan-alat-lokasi"></span>
          </div>
        </div>

        <div class="field-group care-field-spaced">
          <label>Jenis perawatan</label>
          <input type="hidden" id="jenis_perawatan" name="jenis_perawatan" value="{{ $jenisTerpilih }}">
          <div class="segmented-control" role="group" aria-label="Jenis perawatan">
            @foreach ($jenisPilihan as $jenis)
              <button type="button" class="seg-btn {{ $jenisTerpilih === $jenis ? 'active' : '' }}" data-catatan-jenis="{{ $jenis }}">{{ $jenis }}</button>
            @endforeach
          </div>
          @error('jenis_perawatan') <span class="field-error">{{ $message }}</span> @enderror
        </div>
      </section>

      <section class="card care-card">
        <h2 class="card-title">2. Yang dikerjakan (untuk mesin)</h2>
        <div class="check-card-grid">
          @foreach ($checklistPilihan as $item)
            <label class="check-card {{ in_array($item, $checklistTerpilih, true) ? 'checked' : '' }}">
              <input type="checkbox" name="checklist_kerja[]" value="{{ $item }}" @checked(in_array($item, $checklistTerpilih, true))>
              <span>{{ $item }}</span>
            </label>
          @endforeach
        </div>
        @error('checklist_kerja') <span class="field-error">{{ $message }}</span> @enderror
      </section>

      <section class="card care-card">
        <h2 class="card-title">3. Hasil</h2>
        <div class="form-grid-3 care-results-grid">
          <div class="field-group">
            <label for="tanggal_jam">Tanggal &amp; jam</label>
            <input id="tanggal_jam" name="tanggal_jam" type="datetime-local" class="input" value="{{ old('tanggal_jam', now()->format('Y-m-d\TH:i')) }}" required>
            @error('tanggal_jam') <span class="field-error">{{ $message }}</span> @enderror
          </div>
          <div class="field-group">
            <label for="komponen_diganti">Komponen diganti (jika ada)</label>
            <input id="komponen_diganti" name="komponen_diganti" class="input" value="{{ old('komponen_diganti') }}" placeholder="Nama komponen × jumlah">
            @error('komponen_diganti') <span class="field-error">{{ $message }}</span> @enderror
          </div>
          <div class="field-group">
            <label for="jadwal-berikutnya-preview">Perawatan berikutnya</label>
            <input id="jadwal-berikutnya-preview" class="input input-readonly" value="{{ $perkiraanBerikutnya?->format('d/m/Y') }}{{ $jadwalTerpilih ? ' (' . $jadwalTerpilih->periode . ')' : '' }}" readonly>
            <input id="perawatan_berikutnya" type="hidden" name="perawatan_berikutnya" value="{{ old('perawatan_berikutnya', $perkiraanBerikutnya?->toDateString()) }}">
          </div>
        </div>

        <div class="field-group care-field-spaced">
          <label>Kondisi setelah perawatan</label>
          <input type="hidden" id="kondisi_setelah" name="kondisi_setelah" value="{{ old('kondisi_setelah', 'Baik') }}">
          <div class="segmented-control" role="group" aria-label="Kondisi setelah perawatan">
            <button type="button" class="seg-btn {{ old('kondisi_setelah', 'Baik') === 'Baik' ? 'active' : '' }}" data-kondisi="Baik">Baik</button>
            <button type="button" class="seg-btn {{ old('kondisi_setelah', 'Baik') === 'Perlu perbaikan' ? 'active' : '' }}" data-kondisi="Perlu perbaikan">Perlu perbaikan (lapor kerusakan)</button>
          </div>
          @error('kondisi_setelah') <span class="field-error">{{ $message }}</span> @enderror
        </div>

        <div class="form-grid-2 care-field-spaced">
          <div class="field-group">
            <label for="catatan">Catatan</label>
            <input id="catatan" name="catatan" class="input" value="{{ old('catatan') }}" placeholder="Catatan hasil perawatan...">
            @error('catatan') <span class="field-error">{{ $message }}</span> @enderror
          </div>
          <div class="field-group">
            <label for="foto">Foto (opsional)</label>
            <input id="foto" name="foto" type="file" class="input" accept="image/*">
            @error('foto') <span class="field-error">{{ $message }}</span> @enderror
          </div>
        </div>
      </section>

      <div class="care-form-actions">
        <button type="submit" class="btn btn-primary">Simpan perawatan</button>
        <a href="{{ route('perawatan.jadwal.index') }}" class="btn btn-outline">Batal</a>
      </div>
    </form>
  @endif
@endsection

@push('scripts')
  <script>
    (() => {
      const jadwalSelect = document.getElementById('jadwal_perawatan_id');
      const alatDetail = document.getElementById('catatan-alat-detail');
      const alatLokasi = document.getElementById('catatan-alat-lokasi');
      const jenisInput = document.getElementById('jenis_perawatan');
      const nextInput = document.getElementById('perawatan_berikutnya');
      const nextPreview = document.getElementById('jadwal-berikutnya-preview');
      const waktuInput = document.getElementById('tanggal_jam');

      const chooseJenis = (jenis) => {
        if (!jenisInput) return;
        const button = [...document.querySelectorAll('[data-catatan-jenis]')]
          .find((item) => item.dataset.catatanJenis === jenis);
        if (!button) return;
        jenisInput.value = jenis;
        document.querySelectorAll('[data-catatan-jenis]').forEach((item) => item.classList.toggle('active', item === button));
      };

      const updateNextDate = () => {
        const option = jadwalSelect?.options[jadwalSelect.selectedIndex];
        if (!option || !option.value || !nextInput || !nextPreview) return;

        const base = waktuInput?.value ? new Date(waktuInput.value) : new Date();
        const period = option.dataset.periode || '';
        const lowerPeriod = period.toLowerCase();
        if (lowerPeriod.includes('minggu')) base.setDate(base.getDate() + 7);
        else {
          const months = lowerPeriod.includes('3 bulan') ? 3
            : lowerPeriod.includes('semester') ? 6
              : lowerPeriod.includes('tahun') ? 12
                : 1;
          const day = base.getDate();
          const next = new Date(base.getFullYear(), base.getMonth(), 1);
          next.setMonth(next.getMonth() + months);
          next.setDate(Math.min(day, new Date(next.getFullYear(), next.getMonth() + 1, 0).getDate()));
          base.setTime(next.getTime());
        }

        const pad = (value) => String(value).padStart(2, '0');
        const dateValue = `${base.getFullYear()}-${pad(base.getMonth() + 1)}-${pad(base.getDate())}`;
        nextInput.value = dateValue;
        nextPreview.value = `${pad(base.getDate())}/${pad(base.getMonth() + 1)}/${base.getFullYear()} (${period})`;
      };

      const updateJadwal = () => {
        const option = jadwalSelect?.options[jadwalSelect.selectedIndex];
        if (!option || !option.value) return;
        if (alatDetail) alatDetail.textContent = option.dataset.detail || 'Detail alat tidak tersedia.';
        if (alatLokasi) alatLokasi.textContent = option.dataset.location || '';
        chooseJenis(option.dataset.jenis);
        updateNextDate();
      };

      jadwalSelect?.addEventListener('change', updateJadwal);
      waktuInput?.addEventListener('change', updateNextDate);
      document.querySelectorAll('[data-catatan-jenis]').forEach((button) => {
        button.addEventListener('click', () => chooseJenis(button.dataset.catatanJenis));
      });
      document.querySelectorAll('[data-kondisi]').forEach((button) => {
        button.addEventListener('click', () => {
          document.getElementById('kondisi_setelah').value = button.dataset.kondisi;
          document.querySelectorAll('[data-kondisi]').forEach((item) => item.classList.toggle('active', item === button));
        });
      });
      document.querySelectorAll('.check-card input[type="checkbox"]').forEach((checkbox) => {
        checkbox.addEventListener('change', () => checkbox.closest('.check-card')?.classList.toggle('checked', checkbox.checked));
      });

      updateJadwal();
    })();
  </script>
@endpush
