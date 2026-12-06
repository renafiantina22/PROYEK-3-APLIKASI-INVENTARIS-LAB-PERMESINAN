<script>
  (function () {
    const jenisSel = document.getElementById('alat-jenis-id');
    const namaInput = document.getElementById('alat-nama');
    const katSelect = document.getElementById('alat-kat');
    const spekInput = document.getElementById('alat-spek');

    if (!jenisSel) return;

    const syncJenisFields = (isInitial) => {
      const val = jenisSel.value;
      const isNew = val === '__new__' || val === '';
      const opt = jenisSel.selectedOptions[0];

      if (isNew) {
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
      } else if (opt) {
        const nama = opt.getAttribute('data-nama') || '';
        const kat = opt.getAttribute('data-kategori') || 'Alat kecil';
        const spek = opt.getAttribute('data-spek') || '-';

        if (namaInput) {
          namaInput.value = nama;
          namaInput.readOnly = true;
          namaInput.disabled = true;
          namaInput.required = false;
          namaInput.dataset.autofilled = '1';
          namaInput.classList.add('input-readonly');
        }
        if (katSelect) {
          katSelect.value = kat;
          katSelect.disabled = true;
          katSelect.required = false;
          katSelect.classList.add('input-readonly');
        }
        if (spekInput) {
          spekInput.value = spek;
          spekInput.readOnly = true;
          spekInput.disabled = true;
          spekInput.required = false;
          spekInput.dataset.autofilled = '1';
          spekInput.classList.add('input-readonly');
        }
      }
    };

    jenisSel.addEventListener('change', () => syncJenisFields(false));
    syncJenisFields(true);
  })();
</script>
