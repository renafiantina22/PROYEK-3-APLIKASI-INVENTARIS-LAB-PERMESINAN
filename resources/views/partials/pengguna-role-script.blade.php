<script>
  (function () {
    const roleSelect = document.getElementById('pg-role');
    const terminalWrap = document.getElementById('pg-terminal-fields');
    const terminalId = document.getElementById('pg-terminal-id');
    if (!roleSelect || !terminalWrap) return;

    const syncTerminal = () => {
      const isPeminjam = roleSelect.value === 'peminjam';
      terminalWrap.classList.toggle('hidden', !isPeminjam);
      if (terminalId) {
        terminalId.required = isPeminjam;
      }
    };

    roleSelect.addEventListener('change', syncTerminal);
    syncTerminal();
  })();
</script>
