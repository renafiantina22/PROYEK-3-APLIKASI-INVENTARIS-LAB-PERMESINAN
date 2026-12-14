@php
  $jenisPayload = $jenisAlats->map(fn ($ja) => [
      'id' => $ja->id,
      'kode' => $ja->kode ?? '',
      'nama' => $ja->nama,
      'kategori' => $ja->kategori,
      'jenis_ukur' => $ja->jenis_ukur,
      'spesifikasi' => $ja->spesifikasi ?? '',
      'gambar_url' => $ja->gambarUrl(),
      'unit_alat_count' => (int) ($ja->unit_alat_count ?? 0),
  ])->values();
@endphp

<div id="jenis-alat-modal" class="modal-overlay hidden" role="dialog" aria-modal="true" aria-labelledby="ja-modal-title">
  <div class="modal-box modal-lg">
    <div class="modal-header">
      <div>
        <h2 id="ja-modal-title" class="modal-title">Pilih Katalog Alat</h2>
      </div>
      <div style="display:flex; align-items:center; gap:8px;">
        <button type="button" id="ja-modal-to-create" class="btn btn-primary btn-sm">+ Tambah Katalog Alat Baru</button>
        <button type="button" id="ja-modal-to-list" class="btn btn-outline btn-sm hidden">← Kembali ke Daftar</button>
        <button type="button" id="ja-modal-close" class="modal-close" aria-label="Tutup">&times;</button>
      </div>
    </div>

    <div id="ja-modal-list-view" class="modal-body" style="gap:12px;">
      <div class="field-group">
        <label for="ja-modal-search">Cari Katalog Alat</label>
        <input
          id="ja-modal-search"
          type="search"
          class="input"
          placeholder="Ketik nama, kode, kategori, kelompok, atau spesifikasi..."
          autocomplete="off"
        />
      </div>

      <div class="table-wrap" style="max-height:360px; overflow-y:auto;">
        <table>
          <thead>
            <tr>
              <th>Kode</th>
              <th>Nama Katalog Alat</th>
              <th>Kategori</th>
              <th>Kelompok</th>
              <th>Spesifikasi</th>
              <th>Unit</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody id="ja-modal-tbody"></tbody>
        </table>
      </div>
    </div>

    <div id="ja-modal-create-view" class="modal-body hidden" style="gap:12px;">
      <div id="ja-create-error" class="inline-alert inline-alert-danger hidden" role="alert"></div>

      <div class="grid-2">
        <div class="field-group">
          <label for="ja-new-kode">Kode Katalog</label>
          <input id="ja-new-kode" type="text" class="input" placeholder="JA-001 (opsional)" />
        </div>
        <div class="field-group">
          <label for="ja-new-nama">Nama Katalog Alat <span class="req-star">*</span></label>
          <input id="ja-new-nama" type="text" class="input" placeholder="Contoh: Jangka Sorong Digital 150mm" />
        </div>
      </div>

      <div class="grid-2">
        <div class="field-group">
          <label for="ja-new-kat">Kategori <span class="req-star">*</span></label>
          <select id="ja-new-kat" class="select">
            <option value="Alat kecil">Alat kecil</option>
            <option value="Alat besar">Alat besar</option>
          </select>
        </div>
        <div class="field-group">
          <label for="ja-new-ukur">Kelompok Alat <span class="req-star">*</span></label>
          <select id="ja-new-ukur" class="select">
            <option value="Alat ukur">Alat ukur</option>
            <option value="Alat tangan">Alat tangan</option>
            <option value="Alat besar">Alat besar</option>
          </select>
        </div>
      </div>

      <div class="grid-2">
        <div class="field-group">
          <label for="ja-new-spek">Spesifikasi</label>
          <input id="ja-new-spek" type="text" class="input" placeholder="ukuran, tipe, ketelitian" />
        </div>
        <div class="field-group">
          <label for="ja-new-gambar">Foto / Gambar Katalog (opsional)</label>
          <input id="ja-new-gambar" type="file" class="input" accept="image/*" />
        </div>
      </div>
    </div>

    <div id="ja-modal-list-footer" class="modal-footer" style="justify-content:space-between;">
      <button type="button" id="ja-modal-manual-btn" class="btn btn-outline btn-sm">Isi Manual Tanpa Katalog</button>
      <button type="button" id="ja-modal-close-footer" class="btn btn-back btn-sm">Tutup</button>
    </div>

    <div id="ja-modal-create-footer" class="modal-footer hidden">
      <button type="button" id="ja-create-cancel" class="btn btn-back btn-sm">Batal</button>
      <button type="button" id="ja-create-submit" class="btn btn-primary btn-sm">Simpan &amp; Pilih Katalog Alat</button>
    </div>
  </div>
</div>

<script>
  (function () {
    const JENIS_LIST = @json($jenisPayload);
    const STORE_URL = @json(route('jenis-alat.store'));
    const CSRF_TOKEN = @json(csrf_token());

    const jenisHidden = document.getElementById('alat-jenis-id');
    const jenisDisplay = document.getElementById('alat-jenis-display');
    const openPickerBtn = document.getElementById('btn-open-jenis-picker');
    const openNewBtn = document.getElementById('btn-open-new-jenis');

    const namaInput = document.getElementById('alat-nama');
    const katSelect = document.getElementById('alat-kat');
    const spekInput = document.getElementById('alat-spek');

    const modal = document.getElementById('jenis-alat-modal');
    const modalTitle = document.getElementById('ja-modal-title');
    const toCreateBtn = document.getElementById('ja-modal-to-create');
    const toListBtn = document.getElementById('ja-modal-to-list');
    const closeBtn = document.getElementById('ja-modal-close');
    const closeFooterBtn = document.getElementById('ja-modal-close-footer');
    const manualBtn = document.getElementById('ja-modal-manual-btn');

    const listView = document.getElementById('ja-modal-list-view');
    const createView = document.getElementById('ja-modal-create-view');
    const listFooter = document.getElementById('ja-modal-list-footer');
    const createFooter = document.getElementById('ja-modal-create-footer');

    const searchInput = document.getElementById('ja-modal-search');
    const tbody = document.getElementById('ja-modal-tbody');

    const createErr = document.getElementById('ja-create-error');
    const newKode = document.getElementById('ja-new-kode');
    const newNama = document.getElementById('ja-new-nama');
    const newKat = document.getElementById('ja-new-kat');
    const newUkur = document.getElementById('ja-new-ukur');
    const newSpek = document.getElementById('ja-new-spek');
    const newGambar = document.getElementById('ja-new-gambar');
    const createCancelBtn = document.getElementById('ja-create-cancel');
    const createSubmitBtn = document.getElementById('ja-create-submit');

    if (!jenisHidden || !modal) return;

    const esc = (val) =>
      String(val ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const showToast = (msg) => {
      const container = document.getElementById('toast-container');
      if (!container) return;
      const el = document.createElement('div');
      el.className = 'toast toast-success';
      el.setAttribute('role', 'status');
      el.innerHTML = `<span class="toast-msg">${esc(msg)}</span>`;
      container.appendChild(el);
      setTimeout(() => {
        el.classList.add('toast-leaving');
        setTimeout(() => el.remove(), 220);
      }, 3600);
    };

    const syncJenisFields = (isInitial) => {
      const val = jenisHidden.value;
      const isNew = val === '__new__' || val === '';
      const selected = !isNew
        ? JENIS_LIST.find((item) => String(item.id) === String(val))
        : null;

      if (!selected) {
        if (jenisDisplay) {
          jenisDisplay.value = '';
          jenisDisplay.title = '';
        }
        if (namaInput) {
          namaInput.disabled = false;
          namaInput.readOnly = false;
          namaInput.required = true;
          namaInput.classList.remove('input-readonly');
          if (!isInitial && namaInput.dataset.autofilled === '1') {
            namaInput.value = '';
          }
          namaInput.dataset.autofilled = '0';
        }
        if (katSelect) {
          katSelect.disabled = false;
          katSelect.required = true;
          katSelect.classList.remove('input-readonly');
        }
        if (spekInput) {
          spekInput.disabled = false;
          spekInput.readOnly = false;
          spekInput.required = true;
          spekInput.classList.remove('input-readonly');
          if (!isInitial && spekInput.dataset.autofilled === '1') {
            spekInput.value = '';
          }
          spekInput.dataset.autofilled = '0';
        }
        return;
      }

      if (jenisDisplay) {
        jenisDisplay.value = selected.nama;
        jenisDisplay.title = selected.nama;
      }
      if (namaInput) {
        namaInput.value = selected.nama;
        namaInput.readOnly = true;
        namaInput.disabled = true;
        namaInput.required = false;
        namaInput.dataset.autofilled = '1';
        namaInput.classList.add('input-readonly');
      }
      if (katSelect) {
        katSelect.value = selected.kategori || 'Alat kecil';
        katSelect.disabled = true;
        katSelect.required = false;
        katSelect.classList.add('input-readonly');
      }
      if (spekInput) {
        spekInput.value = selected.spesifikasi || '-';
        spekInput.readOnly = true;
        spekInput.disabled = true;
        spekInput.required = false;
        spekInput.dataset.autofilled = '1';
        spekInput.classList.add('input-readonly');
      }
    };

    const renderTable = () => {
      if (!tbody) return;
      const q = (searchInput?.value || '').trim().toLowerCase();
      const currentId = String(jenisHidden.value);
      const filtered = JENIS_LIST.filter((item) => {
        if (!q) return true;
        const hay = `${item.kode} ${item.nama} ${item.kategori} ${item.jenis_ukur} ${item.spesifikasi}`.toLowerCase();
        return hay.includes(q);
      });

      if (!filtered.length) {
        tbody.innerHTML = `
          <tr>
            <td colspan="7" class="inventory-empty-cell">
              Tidak ada katalog alat yang cocok. Klik <strong>+ Tambah Katalog Alat Baru</strong> untuk membuatnya.
            </td>
          </tr>
        `;
        return;
      }

      tbody.innerHTML = filtered
        .map((item) => {
          const isActive = String(item.id) === currentId;
          const badgeCls = item.kategori === 'Alat besar' ? 'badge-info' : 'badge-neutral';
          const thumbHtml = item.gambar_url
            ? `<img src="${esc(item.gambar_url)}" alt="${esc(item.nama)}" class="item-thumb-sm" />`
            : '';
          return `
            <tr>
              <td><span class="inv-tag">${esc(item.kode || '-')}</span></td>
              <td>
                <div class="item-media-row">
                  ${thumbHtml}
                  <strong>${esc(item.nama)}</strong>
                </div>
              </td>
              <td><span class="badge ${badgeCls}">${esc(item.kategori)}</span></td>
              <td>${esc(item.jenis_ukur)}</td>
              <td>${esc(item.spesifikasi || '-')}</td>
              <td>${item.unit_alat_count} unit</td>
              <td>
                <button
                  type="button"
                  class="btn ${isActive ? 'btn-primary' : 'btn-outline'} btn-sm"
                  data-pick-jenis="${item.id}"
                >
                  ${isActive ? 'Dipilih' : 'Pilih'}
                </button>
              </td>
            </tr>
          `;
        })
        .join('');
    };

    const setModalMode = (mode) => {
      const isCreate = mode === 'create';
      if (modalTitle) {
        modalTitle.textContent = isCreate ? 'Tambah Katalog Alat Baru' : 'Pilih Katalog Alat';
      }
      listView?.classList.toggle('hidden', isCreate);
      listFooter?.classList.toggle('hidden', isCreate);
      toCreateBtn?.classList.toggle('hidden', isCreate);

      createView?.classList.toggle('hidden', !isCreate);
      createFooter?.classList.toggle('hidden', !isCreate);
      toListBtn?.classList.toggle('hidden', !isCreate);

      if (createErr) {
        createErr.textContent = '';
        createErr.classList.add('hidden');
      }

      if (isCreate) {
        setTimeout(() => newNama?.focus(), 40);
      } else {
        renderTable();
        setTimeout(() => searchInput?.focus(), 40);
      }
    };

    const openModal = (mode) => {
      modal.classList.remove('hidden');
      setModalMode(mode || 'list');
    };

    const closeModal = () => {
      modal.classList.add('hidden');
    };

    openPickerBtn?.addEventListener('click', () => openModal('list'));
    jenisDisplay?.addEventListener('click', () => openModal('list'));
    openNewBtn?.addEventListener('click', () => openModal('create'));

    toCreateBtn?.addEventListener('click', () => setModalMode('create'));
    toListBtn?.addEventListener('click', () => setModalMode('list'));
    createCancelBtn?.addEventListener('click', () => setModalMode('list'));
    closeBtn?.addEventListener('click', closeModal);
    closeFooterBtn?.addEventListener('click', closeModal);

    modal.addEventListener('click', (e) => {
      if (e.target === modal) closeModal();
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
        closeModal();
      }
    });

    searchInput?.addEventListener('input', renderTable);

    tbody?.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-pick-jenis]');
      if (!btn) return;
      jenisHidden.value = btn.getAttribute('data-pick-jenis') || '__new__';
      syncJenisFields(false);
      closeModal();
    });

    manualBtn?.addEventListener('click', () => {
      jenisHidden.value = '__new__';
      syncJenisFields(false);
      closeModal();
      namaInput?.focus();
    });

    createSubmitBtn?.addEventListener('click', async () => {
      const nama = (newNama?.value || '').trim();
      if (!nama) {
        if (createErr) {
          createErr.textContent = 'Nama katalog alat wajib diisi.';
          createErr.classList.remove('hidden');
        }
        newNama?.focus();
        return;
      }

      if (createErr) {
        createErr.textContent = '';
        createErr.classList.add('hidden');
      }
      createSubmitBtn.disabled = true;

      try {
        const fd = new FormData();
        const kodeVal = (newKode?.value || '').trim();
        const spekVal = (newSpek?.value || '').trim();
        if (kodeVal) fd.append('kode', kodeVal);
        fd.append('nama', nama);
        fd.append('kategori', newKat?.value || 'Alat kecil');
        fd.append('jenis_ukur', newUkur?.value || 'Alat ukur');
        if (spekVal) fd.append('spesifikasi', spekVal);
        if (newGambar?.files?.[0]) fd.append('gambar', newGambar.files[0]);

        const res = await fetch(STORE_URL, {
          method: 'POST',
          headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': CSRF_TOKEN,
          },
          body: fd,
        });

        const payload = await res.json().catch(() => ({}));
        if (!res.ok) {
          const firstErr =
            payload?.errors && Object.values(payload.errors)[0]?.[0]
              ? Object.values(payload.errors)[0][0]
              : payload?.message || 'Gagal menyimpan katalog alat baru.';
          if (createErr) {
            createErr.textContent = firstErr;
            createErr.classList.remove('hidden');
          }
          return;
        }

        if (payload?.data) {
          JENIS_LIST.push(payload.data);
          JENIS_LIST.sort((a, b) => a.nama.localeCompare(b.nama));
          jenisHidden.value = String(payload.data.id);
          syncJenisFields(false);
          if (newKode) newKode.value = '';
          if (newNama) newNama.value = '';
          if (newSpek) newSpek.value = '';
          if (newGambar) newGambar.value = '';
          closeModal();
          showToast(payload.message || 'Katalog alat baru berhasil ditambahkan dan dipilih.');
        }
      } catch (_) {
        if (createErr) {
          createErr.textContent = 'Terjadi kesalahan jaringan saat menyimpan katalog alat.';
          createErr.classList.remove('hidden');
        }
      } finally {
        createSubmitBtn.disabled = false;
      }
    });

    syncJenisFields(true);
  })();
</script>
