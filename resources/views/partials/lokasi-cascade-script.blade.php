<script>
  (function () {
    const areaSel = document.getElementById('loc-area');
    const lemariSel = document.getElementById('loc-lemari');
    const rakSel = document.getElementById('loc-rak');

    if (areaSel && lemariSel && rakSel) {
      const filterRak = () => {
        const lId = lemariSel.value;
        Array.from(rakSel.options).forEach((opt) => {
          if (!opt.value) return;
          const match = lId !== '' && opt.getAttribute('data-lemari') === lId;
          opt.hidden = !match;
          opt.disabled = !match;
        });
        if (rakSel.selectedOptions[0]?.disabled) {
          rakSel.value = '';
        }
      };

      const filterLemari = () => {
        const aId = areaSel.value;
        Array.from(lemariSel.options).forEach((opt) => {
          if (!opt.value) return;
          const match = opt.getAttribute('data-area') === aId;
          opt.hidden = !match;
          opt.disabled = !match;
        });
        if (lemariSel.selectedOptions[0]?.disabled) {
          lemariSel.value = '';
        }
        filterRak();
      };

      areaSel.addEventListener('change', filterLemari);
      lemariSel.addEventListener('change', filterRak);
      filterLemari();
    }

    const jenisSel = document.getElementById('alat-jenis');
    const newJenisWrap = document.getElementById('new-jenis-fields');
    const newJenisNama = document.getElementById('new-jenis-nama');
    if (jenisSel && newJenisWrap) {
      const syncJenisFields = () => {
        const isNew = !jenisSel.value || jenisSel.value === '__new__';
        newJenisWrap.classList.toggle('hidden', !isNew);
        if (newJenisNama) {
          newJenisNama.required = isNew;
        }
      };
      jenisSel.addEventListener('change', syncJenisFields);
      syncJenisFields();
    }
  })();
</script>
