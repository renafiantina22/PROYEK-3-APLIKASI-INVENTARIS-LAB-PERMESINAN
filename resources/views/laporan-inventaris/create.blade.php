@extends('layouts.app')

@section('title', 'Buat Laporan Inventaris')
@section('page_title', 'Buat Laporan Inventaris')

@section('header_actions')
  <a href="{{ route('laporan-inventaris.index') }}" class="btn btn-outline">Kembali ke daftar</a>
@endsection

@section('content')
  <div class="stack-16">
    <section class="card">
      <h2 class="card-title">Ringkasan inventaris yang akan disalin</h2>
      <p class="meta-note">Laporan akan menyimpan snapshot data terkini. Perubahan data inventaris setelah laporan dibuat tidak mengubah snapshot ini.</p>
      <div class="grid-4" style="margin-top:16px;">
        <div class="stat-card"><span class="meta-note">Unit alat</span><strong>{{ number_format($jumlahUnitAlat, 0, ',', '.') }}</strong></div>
        <div class="stat-card"><span class="meta-note">Katalog alat</span><strong>{{ number_format($jumlahJenisAlat, 0, ',', '.') }}</strong></div>
        <div class="stat-card"><span class="meta-note">Jenis bahan</span><strong>{{ number_format($jumlahJenisBahan, 0, ',', '.') }}</strong></div>
        <div class="stat-card"><span class="meta-note">Jumlah stok bahan</span><strong>{{ number_format($jumlahStokBahan, 0, ',', '.') }}</strong></div>
      </div>
    </section>

    <form method="POST" action="{{ route('laporan-inventaris.store') }}" class="stack-16">
      @csrf
      <section class="card">
        <h2 class="card-title">Informasi laporan</h2>
        <p class="meta-note">Nomor dokumen dibuat otomatis setelah laporan disimpan.</p>

        @if ($errors->any())
          <div class="inline-alert" role="alert" style="margin-top:14px;">
            <strong>Periksa kembali isian berikut:</strong>
            <ul style="margin:8px 0 0 18px;">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <div class="form-grid-2" style="margin-top:16px;">
          <div class="field-group">
            <label for="isi_laporan">Isi laporan</label>
            <select class="input" id="isi_laporan" name="isi_laporan" required>
              <option value="">Pilih isi laporan</option>
              @foreach ($laporanOptions as $option)
                <option value="{{ $option }}" @selected(old('isi_laporan') === $option)>{{ $option }}</option>
              @endforeach
            </select>
            @error('isi_laporan')<span class="field-error">{{ $message }}</span>@enderror
          </div>
          <div class="field-group">
            <label for="kategori_periode">Kategori periode</label>
            <select class="input" id="kategori_periode" name="kategori_periode" required>
              <option value="">Pilih kategori periode</option>
              @foreach ($kategoriPeriodeOptions as $kategori)
                <option value="{{ $kategori }}" @selected(old('kategori_periode') === $kategori)>{{ $kategori }}</option>
              @endforeach
            </select>
            @error('kategori_periode')<span class="field-error">{{ $message }}</span>@enderror
          </div>
          <div class="field-group">
            <label for="periode">Periode laporan</label>
            <select class="input" id="periode" name="periode" required disabled>
              <option value="">Pilih kategori periode terlebih dahulu</option>
            </select>
            @error('periode')<span class="field-error">{{ $message }}</span>@enderror
          </div>
          <div class="field-group">
            <label for="catatan_pengantar">Catatan pengantar <span class="meta-note">(opsional)</span></label>
            <textarea class="input" id="catatan_pengantar" name="catatan_pengantar" rows="4" maxlength="5000" placeholder="Tambahkan catatan untuk laporan ini">{{ old('catatan_pengantar') }}</textarea>
            @error('catatan_pengantar')<span class="field-error">{{ $message }}</span>@enderror
          </div>
        </div>
      </section>

      <div class="table-actions">
        <button type="submit" class="btn btn-primary">Simpan dan buat snapshot</button>
        <a href="{{ route('laporan-inventaris.index') }}" class="btn btn-outline">Batal</a>
      </div>
    </form>
  </div>
@endsection

@push('scripts')
  <script>
    (() => {
      const optionsByCategory = @json($periodeOptionsByKategori);
      const categorySelect = document.getElementById('kategori_periode');
      const periodSelect = document.getElementById('periode');
      const oldPeriod = @json(old('periode'));

      const updatePeriods = (selectedPeriod = '') => {
        const periods = optionsByCategory[categorySelect.value] ?? [];
        periodSelect.replaceChildren(new Option(
          periods.length ? 'Pilih periode laporan' : 'Pilih kategori periode terlebih dahulu',
          ''
        ));
        periods.forEach((period) => {
          periodSelect.add(new Option(period, period, false, period === selectedPeriod));
        });
        periodSelect.disabled = periods.length === 0;
      };

      categorySelect.addEventListener('change', () => updatePeriods());
      updatePeriods(oldPeriod);
    })();
  </script>
@endpush
