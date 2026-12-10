@extends('layouts.app')

@php
  $isEdit = $paket->exists;
  $pageTitle = $isEdit ? 'Ubah Paket Praktikum' : 'Buat Paket Praktikum Baru';
  $actionUrl = $isEdit ? route('paket.update', $paket) : route('paket.store');
@endphp

@section('title', $pageTitle)
@section('page_title', $pageTitle)

@section('header_actions')
  <a href="{{ route('paket.index') }}" class="btn btn-outline btn-sm">← Kembali</a>
@endsection

@section('content')
  <form id="form-paket" method="POST" action="{{ $actionUrl }}" enctype="multipart/form-data" class="stack-16">
    @csrf
    @if ($isEdit)
      @method('PUT')
    @endif

    @if ($errors->any())
      <div class="inline-alert inline-alert-danger" role="alert">
        <strong>Periksa input:</strong> <span>{{ $errors->first() }}</span>
      </div>
    @endif

    <section class="card">
      <div class="card-title">1. Informasi Paket &amp; Tambah Komponen</div>

      <div class="grid-3" style="margin-bottom:14px;">
        <div class="field-group">
          <label for="pkg-kode">Kode Paket</label>
          <input
            id="pkg-kode"
            name="kode"
            class="input"
            value="{{ old('kode', $paket->kode) }}"
            placeholder="Opsional, mis. PKG-005"
          />
        </div>
        <div class="field-group">
          <label for="pkg-nama">Nama Paket <span class="req-star">*</span></label>
          <input
            id="pkg-nama"
            name="nama"
            class="input"
            value="{{ old('nama', $paket->nama) }}"
            placeholder="Contoh: Paket Praktikum Las Listrik"
            required
          />
        </div>
        <div class="field-group">
          <label for="pkg-aktif">Status Paket</label>
          <select id="pkg-aktif" name="is_aktif" class="select">
            <option value="1" {{ old('is_aktif', $paket->is_aktif ?? true) ? 'selected' : '' }}>Aktif</option>
            <option value="0" {{ ! old('is_aktif', $paket->is_aktif ?? true) ? 'selected' : '' }}>Nonaktif</option>
          </select>
        </div>
      </div>

      <div class="grid-2" style="margin-bottom:16px;">
        <div class="field-group">
          <label for="pkg-ket">Keterangan Singkat</label>
          <input
            id="pkg-ket"
            name="keterangan"
            class="input"
            value="{{ old('keterangan', $paket->keterangan) }}"
            placeholder="Ringkasan singkat isi/fungsi paket"
          />
        </div>
        <div class="field-group">
          <label for="pkg-desk">Deskripsi</label>
          <input
            id="pkg-desk"
            name="deskripsi"
            class="input"
            value="{{ old('deskripsi', $paket->deskripsi) }}"
            placeholder="Penjelasan lengkap penggunaan paket praktikum"
          />
        </div>
      </div>

      <div class="grid-2" style="margin-bottom:16px; align-items:start;">
        <div class="field-group">
          <label for="pkg-gambar">Foto Paket (opsional)</label>
          <input id="pkg-gambar" type="file" name="gambar" class="input" accept="image/*" />
          <span class="meta-note">Format JPG, PNG, atau WEBP maksimal 2 MB. Tampil di katalog peminjaman.</span>
        </div>
        @if ($paket->gambarUrl())
          <div class="field-group">
            <label>Foto Saat Ini</label>
            <img src="{{ $paket->gambarUrl() }}" alt="{{ $paket->nama }}" class="item-thumb-preview" />
          </div>
        @endif
      </div>

      <div class="field-group" style="margin-bottom:12px;">
        <label for="pkg-combo-input">Pilih dari daftar alat atau barang/bahan (ketik untuk cari)</label>
        <div class="combo-wrap" id="pkg-combo-wrap">
          <input
            id="pkg-combo-input"
            type="text"
            class="input"
            autocomplete="off"
            placeholder="Ketik nama atau spesifikasi alat / bahan, atau klik untuk memilih..."
          />
          <div id="pkg-combo-list" class="combo-dropdown hidden"></div>
        </div>
      </div>

      <div class="form-grid-4" style="margin-bottom:12px;">
        <div class="field-group">
          <label for="pkg-pick-tipe">Jenis &amp; Sifat</label>
          <input id="pkg-pick-tipe" type="text" class="input input-readonly" placeholder="Pilih item di atas" readonly />
        </div>
        <div class="field-group">
          <label for="pkg-pick-nama">Nama Item</label>
          <input id="pkg-pick-nama" type="text" class="input input-readonly" placeholder="Otomatis terisi" readonly />
        </div>
        <div class="field-group">
          <label for="pkg-pick-spek">Spesifikasi</label>
          <input id="pkg-pick-spek" type="text" class="input input-readonly" placeholder="Otomatis terisi" readonly />
        </div>
        <div class="field-group">
          <label for="pkg-pick-jml">Jumlah</label>
          <input id="pkg-pick-jml" type="number" class="input" value="1" min="1" />
        </div>
      </div>

      <div>
        <button type="button" class="btn btn-outline btn-sm" id="pkg-add-btn">+ Tambah ke paket</button>
      </div>
    </section>

    <section class="card">
      <div class="card-title" id="pkg-items-title">2. Daftar Isi Paket ({{ count($initialItems) }})</div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Nama Item</th>
              <th>Jenis / Sifat</th>
              <th>Spesifikasi</th>
              <th>Jumlah</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody id="pkg-items-body"></tbody>
        </table>
      </div>
      <div id="pkg-hidden-inputs"></div>
    </section>

    <div style="display:flex; gap:10px;">
      <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan Perubahan' : 'Buat Paket' }}</button>
      <a href="{{ route('paket.index') }}" class="btn btn-outline">Batal</a>
    </div>
  </form>
@endsection

@push('scripts')
  @php
    $toolOptions = $jenisAlat->map(fn ($ja) => [
        'tipe_item' => 'alat',
        'item_id' => $ja->id,
        'nama' => $ja->nama,
        'spesifikasi' => $ja->spesifikasi ?: '-',
        'sifat' => null,
        'satuan' => 'unit',
    ])->values();

    $bahanOptions = $bahanList->map(fn ($bh) => [
        'tipe_item' => 'bahan',
        'item_id' => $bh->id,
        'nama' => $bh->nama,
        'spesifikasi' => $bh->spesifikasi ?: '-',
        'sifat' => $bh->sifat,
        'satuan' => $bh->satuan,
    ])->values();
  @endphp

  <script>
    (function () {
      const toolOptions = @json($toolOptions);
      const bahanOptions = @json($bahanOptions);
      const draftItems = @json($initialItems);

      const comboWrap = document.getElementById('pkg-combo-wrap');
      const comboInput = document.getElementById('pkg-combo-input');
      const comboList = document.getElementById('pkg-combo-list');
      const pickTipe = document.getElementById('pkg-pick-tipe');
      const pickNama = document.getElementById('pkg-pick-nama');
      const pickSpek = document.getElementById('pkg-pick-spek');
      const pickJml = document.getElementById('pkg-pick-jml');
      const addBtn = document.getElementById('pkg-add-btn');
      const itemsTitle = document.getElementById('pkg-items-title');
      const itemsBody = document.getElementById('pkg-items-body');
      const hiddenInputs = document.getElementById('pkg-hidden-inputs');
      const formPaket = document.getElementById('form-paket');

      let selectedOption = null;

      const esc = (val) => String(val ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

      const badgeHtml = (item) => {
        if (item.tipe_item === 'alat') {
          return '<span class="badge badge-info">Alat</span>';
        }
        const cls = item.sifat === 'Pakai ulang' ? 'badge-cyan' : 'badge-warn';
        return '<span class="badge ' + cls + '">' + esc(item.sifat || 'Sekali habis') + '</span>';
      };

      const renderItems = () => {
        itemsTitle.textContent = '2. Daftar Isi Paket (' + draftItems.length + ')';

        if (!draftItems.length) {
          itemsBody.innerHTML = '<tr><td colspan="5" class="inventory-empty-cell">Belum ada item dalam paket. Pilih alat atau bahan di atas lalu klik "+ Tambah ke paket".</td></tr>';
          hiddenInputs.innerHTML = '';
          return;
        }

        itemsBody.innerHTML = draftItems.map((item, idx) => {
          return '<tr>' +
            '<td><strong>' + esc(item.nama) + '</strong></td>' +
            '<td>' + badgeHtml(item) + '</td>' +
            '<td>' + esc(item.spesifikasi || '-') + '</td>' +
            '<td><input type="number" min="1" class="input" style="width:84px; padding:5px 8px;" value="' + Number(item.jumlah) + '" data-qty-idx="' + idx + '" /></td>' +
            '<td><button type="button" class="btn btn-danger-outline btn-sm" data-del-idx="' + idx + '">Hapus</button></td>' +
          '</tr>';
        }).join('');

        hiddenInputs.innerHTML = draftItems.map((item, idx) => {
          return '<input type="hidden" name="komponen[' + idx + '][tipe_item]" value="' + esc(item.tipe_item) + '" />' +
            '<input type="hidden" name="komponen[' + idx + '][item_id]" value="' + Number(item.item_id) + '" />' +
            '<input type="hidden" name="komponen[' + idx + '][jumlah]" value="' + Number(item.jumlah) + '" data-hidden-qty="' + idx + '" />';
        }).join('');

        itemsBody.querySelectorAll('[data-qty-idx]').forEach((inp) => {
          inp.addEventListener('input', () => {
            const idx = Number(inp.getAttribute('data-qty-idx'));
            const qty = Math.max(1, Number(inp.value) || 1);
            draftItems[idx].jumlah = qty;
            const hiddenQty = hiddenInputs.querySelector('[data-hidden-qty="' + idx + '"]');
            if (hiddenQty) hiddenQty.value = String(qty);
          });
        });

        itemsBody.querySelectorAll('[data-del-idx]').forEach((btn) => {
          btn.addEventListener('click', () => {
            const idx = Number(btn.getAttribute('data-del-idx'));
            draftItems.splice(idx, 1);
            renderItems();
          });
        });
      };

      const renderCombo = (query) => {
        const q = (query || '').trim().toLowerCase();
        const tools = toolOptions.filter((t) => !q || t.nama.toLowerCase().includes(q) || t.spesifikasi.toLowerCase().includes(q));
        const bahans = bahanOptions.filter((b) => !q || b.nama.toLowerCase().includes(q) || b.spesifikasi.toLowerCase().includes(q));

        if (!tools.length && !bahans.length) {
          comboList.innerHTML = '<div style="padding:10px 12px; font-size:12.5px; color:#64748B;">Tidak ada alat atau bahan yang cocok.</div>';
          return;
        }

        let html = '';
        if (tools.length) {
          html += '<div class="combo-group-label">Alat (' + tools.length + ')</div>';
          html += tools.map((t) => {
            return '<button type="button" class="combo-option" data-pick-tipe="alat" data-pick-id="' + t.item_id + '">' +
              '<span><strong>' + esc(t.nama) + '</strong> <span class="meta-note">· ' + esc(t.spesifikasi) + '</span></span>' +
              '<span class="badge badge-info">Alat</span>' +
            '</button>';
          }).join('');
        }

        if (bahans.length) {
          html += '<div class="combo-group-label">Barang / Bahan (' + bahans.length + ')</div>';
          html += bahans.map((b) => {
            const cls = b.sifat === 'Pakai ulang' ? 'badge-cyan' : 'badge-warn';
            return '<button type="button" class="combo-option" data-pick-tipe="bahan" data-pick-id="' + b.item_id + '">' +
              '<span><strong>' + esc(b.nama) + '</strong> <span class="meta-note">· ' + esc(b.spesifikasi) + ' (' + esc(b.satuan) + ')</span></span>' +
              '<span class="badge ' + cls + '">' + esc(b.sifat) + '</span>' +
            '</button>';
          }).join('');
        }

        comboList.innerHTML = html;

        comboList.querySelectorAll('[data-pick-id]').forEach((opt) => {
          opt.addEventListener('click', () => {
            const tipe = opt.getAttribute('data-pick-tipe');
            const id = Number(opt.getAttribute('data-pick-id'));
            const pool = tipe === 'alat' ? toolOptions : bahanOptions;
            const found = pool.find((x) => x.item_id === id);
            if (!found) return;

            selectedOption = found;
            pickTipe.value = tipe === 'alat' ? 'Alat (dikembalikan)' : 'Bahan · ' + found.sifat;
            pickNama.value = found.nama;
            pickSpek.value = found.spesifikasi;
            comboInput.value = found.nama + ' · ' + found.spesifikasi;
            comboList.classList.add('hidden');
          });
        });
      };

      comboInput.addEventListener('focus', () => {
        renderCombo(comboInput.value);
        comboList.classList.remove('hidden');
      });

      comboInput.addEventListener('input', () => {
        renderCombo(comboInput.value);
        comboList.classList.remove('hidden');
      });

      document.addEventListener('click', (e) => {
        if (comboWrap && !comboWrap.contains(e.target)) {
          comboList.classList.add('hidden');
        }
      });

      addBtn.addEventListener('click', () => {
        if (!selectedOption) {
          alert('Pilih alat atau bahan terlebih dahulu.');
          comboInput.focus();
          return;
        }

        const qty = Math.max(1, Number(pickJml.value) || 1);
        const existing = draftItems.find((x) => x.tipe_item === selectedOption.tipe_item && x.item_id === selectedOption.item_id);
        if (existing) {
          existing.jumlah += qty;
        } else {
          draftItems.push({ ...selectedOption, jumlah: qty });
        }

        selectedOption = null;
        comboInput.value = '';
        pickTipe.value = '';
        pickNama.value = '';
        pickSpek.value = '';
        pickJml.value = '1';
        renderItems();
      });

      formPaket.addEventListener('submit', (e) => {
        if (!draftItems.length) {
          e.preventDefault();
          alert('Tambahkan minimal 1 alat atau bahan ke dalam paket.');
        }
      });

      renderItems();
    })();
  </script>
@endpush
