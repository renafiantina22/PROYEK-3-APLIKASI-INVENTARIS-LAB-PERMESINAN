@extends('layouts.app')

@section('title', 'Lapor Kerusakan')
@section('page_title', 'Lapor Kerusakan')

@section('content')
  @php
    $bagianTerpilih = old('bagian_rusak', []);
    $bagianTerpilih = is_array($bagianTerpilih) ? $bagianTerpilih : [];
    $opsiBagian = [
        'Mekanik / bergerak',
        'Kelistrikan',
        'Ketelitian alat ukur',
        'Komponen aus / patah',
        'Tampilan / bodi',
        'Lainnya',
    ];
    $namaUnitTerpilih = $selectedUnitAlat
        ? trim(($selectedUnitAlat->jenisAlat?->nama ?? 'Alat') . ' ' . $selectedUnitAlat->kode_inventaris)
        : '';
    $spesifikasiUnitTerpilih = $selectedUnitAlat?->jenisAlat?->spesifikasi ?: 'Spesifikasi belum diisi';
    $lokasiUnitTerpilih = $selectedUnitAlat?->lokasiLabel() ?: 'Lokasi belum ditetapkan';
    $tindakLanjutTerpilih = old('tindak_lanjut', 'Ajukan perbaikan');
  @endphp

  <div class="stack-16">
    @if ($errors->any())
      <div class="inline-alert inline-alert-danger" role="alert">
        <strong>Periksa input:</strong> <span>{{ $errors->first() }}</span>
      </div>
    @endif

    @if ($unitAlats->isEmpty())
      <div class="inline-alert inline-alert-danger" role="alert">
        Belum ada unit alat yang dapat dipilih untuk dilaporkan.
      </div>
    @endif

    <form method="POST" action="{{ route('kerusakan.store') }}" enctype="multipart/form-data" class="stack-16">
      @csrf

      <section class="card">
        <div class="card-title">1. Alat</div>
        <div class="form-grid-2" style="align-items:end;">
          <div class="field-group">
            <label for="lk-unit-search">Alat (pilih atau ketik untuk mencari)</label>
            <div class="searchable-select" id="lk-unit-combo">
              <div class="searchable-select-input-wrap">
                <input
                  id="lk-unit-search"
                  type="text"
                  class="input"
                  value="{{ $namaUnitTerpilih }}"
                  placeholder="Ketik nama alat atau kode inventaris..."
                  autocomplete="off"
                  aria-controls="lk-unit-menu"
                  aria-expanded="false"
                  {{ $unitAlats->isEmpty() ? 'disabled' : '' }}
                />
                <button type="button" class="searchable-select-toggle" id="lk-unit-toggle" aria-label="Buka daftar alat" aria-expanded="false">▾</button>
              </div>
              <div class="searchable-select-menu" id="lk-unit-menu" role="listbox" style="display:none;">
                @foreach ($unitAlats as $unitAlat)
                  @php
                    $unitLabel = trim(($unitAlat->jenisAlat?->nama ?? 'Alat') . ' ' . $unitAlat->kode_inventaris);
                    $unitInfo = trim(implode(' · ', array_filter([
                        $unitAlat->jenisAlat?->nama,
                        $unitAlat->kode_inventaris,
                        $unitAlat->merek,
                        $unitAlat->jenisAlat?->spesifikasi,
                    ])));
                    $unitLocation = $unitAlat->lokasiLabel() ?: 'Lokasi belum ditetapkan';
                  @endphp
                  <button
                    type="button"
                    class="searchable-select-item {{ $selectedUnitAlat?->is($unitAlat) ? 'active' : '' }}"
                    data-unit-option
                    data-id="{{ $unitAlat->getKey() }}"
                    data-label="{{ $unitLabel }}"
                    data-info="{{ $unitInfo }}"
                    data-location="{{ $unitLocation }}"
                    data-search="{{ mb_strtolower($unitInfo . ' ' . $unitLocation) }}"
                    role="option"
                    aria-selected="{{ $selectedUnitAlat?->is($unitAlat) ? 'true' : 'false' }}"
                  >
                    <span><strong>{{ $unitAlat->jenisAlat?->nama ?? 'Alat' }}</strong> · {{ $unitAlat->kode_inventaris }} <span style="font-size:12px; color:var(--color-muted);">({{ $unitAlat->jenisAlat?->spesifikasi ?: 'Spesifikasi belum diisi' }})</span></span>
                    <span style="font-size:12px; color:var(--color-muted);">{{ $unitAlat->area?->nama ?? '—' }}</span>
                  </button>
                @endforeach
                <div class="searchable-select-empty" id="lk-unit-empty" hidden>Alat tidak ditemukan.</div>
              </div>
            </div>
            <input type="hidden" id="unit-alat-id" name="unit_alat_id" value="{{ old('unit_alat_id', $selectedUnitAlat?->getKey()) }}" />
            <span class="meta-note">Unit yang masih memiliki laporan kerusakan aktif atau sudah dihapuskan tidak ditampilkan.</span>
            @error('unit_alat_id')<span class="field-error">{{ $message }}</span>@enderror
          </div>

          <div class="tool-info-box" id="lk-unit-info" role="status">
            <strong id="lk-unit-info-title">{{ $selectedUnitAlat ? $namaUnitTerpilih . ' · ' . $spesifikasiUnitTerpilih : 'Pilih unit alat' }}</strong>
            <span id="lk-unit-info-location">{{ $lokasiUnitTerpilih }}</span>
          </div>
        </div>
        <input type="hidden" name="tingkat_kerusakan" value="{{ old('tingkat_kerusakan', 'Minor') }}" />
      </section>

      <section class="card">
        <div class="card-title">2. Kerusakan</div>
        <div class="field-group" style="margin-bottom:14px;">
          <label>Bagian yang rusak</label>
          <div class="check-card-grid">
            @foreach ($opsiBagian as $bagian)
              @if ($bagian === 'Lainnya')
                <div class="check-card {{ in_array($bagian, $bagianTerpilih, true) ? 'checked' : '' }}" style="gap:8px;">
                  <label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer; margin:0; font-weight:inherit;">
                    <input type="checkbox" name="bagian_rusak[]" value="Lainnya" data-lk-part @checked(in_array('Lainnya', $bagianTerpilih, true)) />
                    <span style="white-space:nowrap;">Lainnya:</span>
                  </label>
                  <input
                    type="text"
                    id="lk-part-other"
                    name="bagian_rusak_lainnya"
                    value="{{ old('bagian_rusak_lainnya') }}"
                    placeholder="Sebutkan bagian..."
                    aria-label="Sebutkan bagian lain yang rusak"
                    style="flex:1; min-width:0; border:none; border-bottom:1.5px dotted var(--color-border-strong); background:transparent; font-family:inherit; font-size:13px; color:inherit; padding:1px 4px;"
                  />
                </div>
              @else
                <label class="check-card {{ in_array($bagian, $bagianTerpilih, true) ? 'checked' : '' }}">
                  <input type="checkbox" name="bagian_rusak[]" value="{{ $bagian }}" data-lk-part @checked(in_array($bagian, $bagianTerpilih, true)) />
                  <span>{{ $bagian }}</span>
                </label>
              @endif
            @endforeach
          </div>
          @error('bagian_rusak')<span class="field-error">Pilih minimal satu bagian yang rusak.</span>@enderror
          @error('bagian_rusak.*')<span class="field-error">Pilihan bagian rusak tidak valid.</span>@enderror
          @error('bagian_rusak_lainnya')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="form-grid-3" style="margin-bottom:14px;">
          <div class="field-group">
            <label for="lk-penyebab">Penyebab</label>
            <select id="lk-penyebab" name="penyebab" class="select" required>
              @foreach (['Pemakaian normal', 'Kesalahan penggunaan', 'Usia / aus', 'Lainnya'] as $penyebab)
                <option value="{{ $penyebab }}" @selected(old('penyebab', 'Pemakaian normal') === $penyebab)>{{ $penyebab }}</option>
              @endforeach
            </select>
            @error('penyebab')<span class="field-error">{{ $message }}</span>@enderror
          </div>
          <div class="field-group">
            <label for="lk-ditemukan">Ditemukan saat</label>
            <select id="lk-ditemukan" name="ditemukan_saat" class="select" required>
              @foreach (['Pengembalian', 'Pemakaian', 'Perawatan', 'Stock opname'] as $waktuTemuan)
                <option value="{{ $waktuTemuan }}" @selected(old('ditemukan_saat', 'Pengembalian') === $waktuTemuan)>{{ $waktuTemuan }}</option>
              @endforeach
            </select>
            @error('ditemukan_saat')<span class="field-error">{{ $message }}</span>@enderror
          </div>
          <div class="field-group">
            <label for="lk-foto">Foto</label>
            <input id="lk-foto" type="file" name="foto_kerusakan" class="input" accept="image/jpeg,image/png,image/webp" />
            @error('foto_kerusakan')<span class="field-error">{{ $message }}</span>@enderror
          </div>
        </div>

        <div class="field-group">
          <label for="lk-deskripsi">Deskripsi singkat</label>
          <input id="lk-deskripsi" name="deskripsi_kerusakan" class="input" value="{{ old('deskripsi_kerusakan') }}" placeholder="mis. angka tidak kembali ke nol" required />
          @error('deskripsi_kerusakan')<span class="field-error">{{ $message }}</span>@enderror
        </div>
      </section>

      <section class="card">
        <div class="card-title">3. Tindak lanjut</div>
        <input type="hidden" name="tindak_lanjut" id="lk-tindak-value" value="{{ $tindakLanjutTerpilih }}" />
        <div class="segmented-control" role="group" aria-label="Usulan tindak lanjut">
          @foreach (['Ajukan perbaikan', 'Ajukan penghapusan'] as $usulan)
            <button
              type="button"
              class="seg-btn {{ $tindakLanjutTerpilih === $usulan ? 'active' : '' }}"
              data-lk-tindak="{{ $usulan }}"
              aria-pressed="{{ $tindakLanjutTerpilih === $usulan ? 'true' : 'false' }}"
            >{{ $usulan }}</button>
          @endforeach
        </div>
        @error('tindak_lanjut')<span class="field-error">{{ $message }}</span>@enderror
        <p class="footer-note" style="margin-top:10px;">Setelah dilaporkan, alat otomatis berstatus Tidak tersedia.</p>
      </section>

      <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <button type="submit" class="btn btn-primary">Kirim laporan</button>
        <a href="{{ route('kerusakan.index') }}" class="btn btn-outline">Batal</a>
      </div>
    </form>
  </div>
@endsection

@push('scripts')
  <script>
    (() => {
      const searchInput = document.getElementById('lk-unit-search');
      const unitIdInput = document.getElementById('unit-alat-id');
      const menu = document.getElementById('lk-unit-menu');
      const toggle = document.getElementById('lk-unit-toggle');
      const empty = document.getElementById('lk-unit-empty');
      const infoTitle = document.getElementById('lk-unit-info-title');
      const infoLocation = document.getElementById('lk-unit-info-location');
      const options = [...document.querySelectorAll('[data-unit-option]')];
      const otherInput = document.getElementById('lk-part-other');

      const closeMenu = () => {
        menu.style.display = 'none';
        searchInput.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-expanded', 'false');
      };

      const openMenu = () => {
        menu.style.display = 'block';
        searchInput.setAttribute('aria-expanded', 'true');
        toggle.setAttribute('aria-expanded', 'true');
        filterOptions();
      };

      const filterOptions = () => {
        const query = searchInput.value.trim().toLowerCase();
        let visibleCount = 0;

        options.forEach((option) => {
          const matches = !query || option.dataset.search.includes(query);
          option.hidden = !matches;
          visibleCount += matches ? 1 : 0;
        });

        empty.hidden = visibleCount > 0;
      };

      searchInput.addEventListener('focus', openMenu);
      searchInput.addEventListener('input', () => {
        unitIdInput.value = '';
        openMenu();
      });
      toggle.addEventListener('click', () => {
        if (menu.style.display === 'block') {
          closeMenu();
        } else {
          openMenu();
          searchInput.focus();
        }
      });

      options.forEach((option) => {
        option.addEventListener('mousedown', (event) => event.preventDefault());
        option.addEventListener('click', () => {
          unitIdInput.value = option.dataset.id;
          searchInput.value = option.dataset.label;
          infoTitle.textContent = option.dataset.info;
          infoLocation.textContent = option.dataset.location;
          options.forEach((item) => {
            item.classList.toggle('active', item === option);
            item.setAttribute('aria-selected', String(item === option));
          });
          closeMenu();
        });
      });

      document.addEventListener('click', (event) => {
        if (!event.target.closest('#lk-unit-combo')) {
          closeMenu();
        }
      });

      document.querySelectorAll('[data-lk-part]').forEach((checkbox) => {
        checkbox.addEventListener('change', () => {
          checkbox.closest('.check-card')?.classList.toggle('checked', checkbox.checked);
          if (checkbox.value === 'Lainnya' && checkbox.checked) {
            otherInput.focus();
          }
        });
      });

      otherInput.addEventListener('input', () => {
        const otherCheckbox = document.querySelector('[data-lk-part][value="Lainnya"]');
        if (otherInput.value.trim() && !otherCheckbox.checked) {
          otherCheckbox.checked = true;
          otherCheckbox.dispatchEvent(new Event('change'));
        }
      });

      document.querySelectorAll('[data-lk-tindak]').forEach((button) => {
        button.addEventListener('click', () => {
          document.getElementById('lk-tindak-value').value = button.dataset.lkTindak;
          document.querySelectorAll('[data-lk-tindak]').forEach((item) => {
            const active = item === button;
            item.classList.toggle('active', active);
            item.setAttribute('aria-pressed', String(active));
          });
        });
      });
    })();
  </script>
@endpush
