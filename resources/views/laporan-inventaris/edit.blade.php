@extends('layouts.app')

@section('title', 'Revisi Laporan Inventaris')
@section('page_title', 'Revisi & Ajukan Ulang Laporan')

@section('header_actions')
  <div class="table-actions">
    <a href="{{ route('laporan-inventaris.show', $laporanInventaris) }}" class="btn btn-outline">Kembali ke detail</a>
    <a href="{{ route('laporan-inventaris.index') }}" class="btn btn-outline">Daftar laporan</a>
  </div>
@endsection

@section('content')
  <div class="stack-16">
    <section class="card">
      <div class="inventory-card-head">
        <div>
          <h2 class="card-title">{{ $laporanInventaris->nomor_dokumen }}</h2>
          <p class="meta-note">Nomor dokumen tetap sama saat laporan diajukan ulang ke Kalab.</p>
        </div>
        <span class="badge badge-danger">{{ $laporanInventaris->status_laporan }}</span>
      </div>

      @if ($laporanInventaris->catatan_revisi)
        <div class="inline-alert inline-alert-danger" role="status" style="margin-top:12px;">
          <div>
            <strong>Catatan revisi dari Kalab:</strong>
            <div style="margin-top:4px; white-space:pre-wrap;">{{ $laporanInventaris->catatan_revisi }}</div>
          </div>
        </div>
      @endif

      @if ($itemPerluCek->isNotEmpty())
        <div style="margin-top:14px;">
          <h3 class="card-title" style="font-size:14px; margin-bottom:8px;">Item yang ditandai Perlu Cek oleh Kalab ({{ $itemPerluCek->count() }} item)</h3>
          <div class="table-wrap inventory-scroll">
            <table>
              <thead>
                <tr>
                  <th>Nama item</th>
                  <th>Kategori</th>
                  <th>Kondisi / stok (snapshot lama)</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($itemPerluCek as $item)
                  <tr>
                    <td>
                      <strong>{{ $item->nama_item_salinan }}</strong>
                      @if ($item->lokasi_salinan)
                        <div class="explorer-subtext">{{ $item->lokasi_salinan }}</div>
                      @endif
                    </td>
                    <td>{{ $item->kategori_salinan }}</td>
                    <td>{{ $item->kondisi_stok_salinan ?: '—' }}</td>
                    <td><span class="badge badge-danger">{{ $item->status_salinan ?: '—' }}</span></td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
          <p class="meta-note" style="margin-top:8px;">Jika revisi memerlukan perbaikan data unit alat atau stok bahan, perbarui terlebih dahulu di menu Daftar Alat / Daftar Barang lalu centang opsi pembaruan snapshot di bawah.</p>
        </div>
      @endif
    </section>

    <form method="POST" action="{{ route('laporan-inventaris.update', $laporanInventaris) }}" class="stack-16">
      @csrf
      @method('PUT')
      <section class="card">
        <h2 class="card-title">Perbaikan informasi laporan</h2>
        <p class="meta-note">Ubah informasi laporan bila diperlukan, lalu ajukan ulang kepada Kalab.</p>

        @if ($errors->any())
          <div class="inline-alert inline-alert-danger" role="alert" style="margin-top:14px;">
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
                <option value="{{ $option }}" @selected(old('isi_laporan', $laporanInventaris->isi_laporan) === $option)>{{ $option }}</option>
              @endforeach
            </select>
            @error('isi_laporan')<span class="field-error">{{ $message }}</span>@enderror
          </div>

          <div class="field-group">
            <label for="kategori_periode">Kategori periode</label>
            <select class="input" id="kategori_periode" name="kategori_periode" required>
              <option value="">Pilih kategori periode</option>
              @foreach ($kategoriPeriodeOptions as $kategori)
                <option value="{{ $kategori }}" @selected(old('kategori_periode', $laporanInventaris->kategori_periode) === $kategori)>{{ $kategori }}</option>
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
            <label for="catatan_pengantar">Catatan pengantar / keterangan revisi <span class="meta-note">(opsional)</span></label>
            <textarea class="input" id="catatan_pengantar" name="catatan_pengantar" rows="4" maxlength="5000" placeholder="Jelaskan perbaikan yang sudah dilakukan untuk Kalab">{{ old('catatan_pengantar', $laporanInventaris->catatan_pengantar) }}</textarea>
            @error('catatan_pengantar')<span class="field-error">{{ $message }}</span>@enderror
          </div>
        </div>

        <div class="field-group" style="margin-top:14px;">
          <input type="hidden" name="perbarui_snapshot" value="0" />
          <label style="display:flex; align-items:flex-start; gap:8px; cursor:pointer;">
            <input
              type="checkbox"
              name="perbarui_snapshot"
              value="1"
              @checked((bool) old('perbarui_snapshot', true))
              style="margin-top:3px;"
            />
            <span>
              <strong>Perbarui snapshot dari data inventaris terkini</strong>
              <span class="meta-note" style="display:block;">Centang jika Anda sudah memperbaiki data alat/bahan. Hapus centang bila revisi hanya mengubah periode atau catatan pengantar.</span>
            </span>
          </label>
        </div>
      </section>

      <div class="table-actions">
        <button type="submit" class="btn btn-primary">Simpan Revisi &amp; Ajukan Ulang ke Kalab</button>
        <a href="{{ route('laporan-inventaris.show', $laporanInventaris) }}" class="btn btn-outline">Batal</a>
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
      const initialPeriod = @json(old('periode', $laporanInventaris->periode));

      const updatePeriods = (selectedPeriod = '') => {
        const periods = [...(optionsByCategory[categorySelect.value] ?? [])];
        if (selectedPeriod && !periods.includes(selectedPeriod)) {
          periods.unshift(selectedPeriod);
        }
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
      updatePeriods(initialPeriod);
    })();
  </script>
@endpush
