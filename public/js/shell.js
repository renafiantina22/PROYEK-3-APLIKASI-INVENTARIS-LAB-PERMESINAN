(function () {
  const collapseKey = 'inventaris-lab-sidebar-collapsed';
  const $ = (sel) => document.querySelector(sel);

  const loginSpot = $('#login-spotlight-card');
  if (loginSpot) {
    loginSpot.addEventListener('pointermove', (event) => {
      const rect = loginSpot.getBoundingClientRect();
      loginSpot.style.setProperty('--spot-x', `${event.clientX - rect.left}px`);
      loginSpot.style.setProperty('--spot-y', `${event.clientY - rect.top}px`);
    });
  }

  const pwToggleBtn = $('#toggle-pw-btn');
  if (pwToggleBtn) {
    pwToggleBtn.addEventListener('click', () => {
      const pwInput = $('#staff-password');
      if (!pwInput) return;
      const showing = pwInput.type === 'text';
      pwInput.type = showing ? 'password' : 'text';
      pwToggleBtn.setAttribute('aria-pressed', String(!showing));
      pwToggleBtn.setAttribute('aria-label', showing ? 'Tampilkan password' : 'Sembunyikan password');
      pwToggleBtn.querySelector('.pw-eye-open')?.classList.toggle('hidden', !showing);
      pwToggleBtn.querySelector('.pw-eye-closed')?.classList.toggle('hidden', showing);
    });
  }

  let sidebarCollapsed = false;
  try {
    sidebarCollapsed = localStorage.getItem(collapseKey) === '1';
  } catch (_) {}

  function syncSidebarCollapseUi() {
    const sb = $('#sidebar');
    const btn = $('#sidebar-collapse-btn');
    if (!sb || !btn) return;
    sb.classList.toggle('collapsed', sidebarCollapsed);
    btn.setAttribute('aria-expanded', String(!sidebarCollapsed));
    btn.setAttribute('aria-label', sidebarCollapsed ? 'Lebarkan sidebar' : 'Ciutkan sidebar');
  }
  syncSidebarCollapseUi();

  $('#sidebar-collapse-btn')?.addEventListener('click', () => {
    sidebarCollapsed = !sidebarCollapsed;
    try {
      localStorage.setItem(collapseKey, sidebarCollapsed ? '1' : '0');
    } catch (_) {}
    syncSidebarCollapseUi();
  });

  function setMobileDrawer(open) {
    const sb = $('#sidebar');
    const backdrop = $('#sidebar-backdrop');
    const toggleBtn = $('#sidebar-menu-toggle');
    if (!sb) return;
    sb.classList.toggle('mobile-open', open);
    backdrop?.classList.toggle('hidden', !open);
    toggleBtn?.setAttribute('aria-expanded', String(open));
  }

  $('#sidebar-menu-toggle')?.addEventListener('click', () => {
    const isOpen = $('#sidebar')?.classList.contains('mobile-open');
    setMobileDrawer(!isOpen);
  });
  $('#sidebar-close-mobile')?.addEventListener('click', () => setMobileDrawer(false));
  $('#sidebar-backdrop')?.addEventListener('click', () => setMobileDrawer(false));

  function closeAccountMenu() {
    const dd = $('#account-menu-dropdown');
    const btn = $('#account-menu-btn');
    if (dd) dd.classList.add('hidden');
    if (btn) btn.setAttribute('aria-expanded', 'false');
  }

  $('#account-menu-btn')?.addEventListener('click', (e) => {
    e.stopPropagation();
    const dd = $('#account-menu-dropdown');
    const btn = $('#account-menu-btn');
    if (!dd || !btn) return;
    const willOpen = dd.classList.contains('hidden');
    dd.classList.toggle('hidden', !willOpen);
    btn.setAttribute('aria-expanded', String(willOpen));
  });

  document.addEventListener('click', (e) => {
    const wrap = $('#account-menu-wrap');
    if (wrap && !wrap.contains(e.target)) closeAccountMenu();

    const winWrap = $('#win-new-wrap');
    const winMenu = $('#hdr-win-menu');
    if (winWrap && winMenu && !winWrap.contains(e.target)) {
      winMenu.classList.add('hidden');
      $('#hdr-win-new')?.setAttribute('aria-expanded', 'false');
    }
  });

  $('#hdr-win-new')?.addEventListener('click', (e) => {
    e.stopPropagation();
    const menu = $('#hdr-win-menu');
    const btn = $('#hdr-win-new');
    if (!menu || !btn) return;
    const willOpen = menu.classList.contains('hidden');
    menu.classList.toggle('hidden', !willOpen);
    btn.setAttribute('aria-expanded', String(willOpen));
  });

  let cmdActiveIndex = 0;
  let cmdItems = [];

  function collectNavItems() {
    const links = Array.from(document.querySelectorAll('#sidebar-nav .nav-item'));
    return links
      .filter((el) => {
        const href = el.getAttribute('href') || '#';
        return href !== '#' && href !== '';
      })
      .map((el) => {
        const labelEl = el.querySelector('.nav-item-text');
        const sectionEl = el.closest('.nav-section')?.querySelector('.nav-section-title, .nav-section-toggle span');
        const iconEl = el.querySelector('.nav-item-icon');
        return {
          href: el.getAttribute('href') || '#',
          label: (labelEl ? labelEl.textContent : el.textContent || '').trim(),
          context: sectionEl ? sectionEl.textContent.trim() : 'Menu',
          iconHtml: iconEl ? iconEl.outerHTML : ''
        };
      });
  }

  function renderCmdResults() {
    const resEl = $('#cmd-results');
    if (!resEl) return;
    const q = ($('#cmd-input')?.value || '').trim().toLowerCase();
    const all = collectNavItems();
    cmdItems = q ? all.filter((d) => `${d.label} ${d.context}`.toLowerCase().includes(q)) : all;
    if (cmdActiveIndex >= cmdItems.length) cmdActiveIndex = 0;

    if (!cmdItems.length) {
      resEl.innerHTML = `<div class="cmd-empty" role="status">Tidak ada menu yang cocok.</div>`;
      return;
    }

    resEl.innerHTML = cmdItems
      .map(
        (d, idx) => `
          <a href="${d.href}" role="option" aria-selected="${idx === cmdActiveIndex}" class="cmd-option ${idx === cmdActiveIndex ? 'active' : ''}" data-cmd-idx="${idx}">
            <span class="cmd-option-left">
              <span class="cmd-option-icon" aria-hidden="true">${d.iconHtml}</span>
              <span>
                <span class="cmd-option-label">${d.label}</span>
                <span class="cmd-option-ctx">${d.context}</span>
              </span>
            </span>
          </a>
        `
      )
      .join('');
  }

  function openCmdPalette() {
    const overlay = $('#cmd-overlay');
    const inp = $('#cmd-input');
    if (!overlay || !inp) return;
    inp.value = '';
    cmdActiveIndex = 0;
    renderCmdResults();
    overlay.classList.remove('hidden');
    inp.focus();
  }

  function closeCmdPalette() {
    $('#cmd-overlay')?.classList.add('hidden');
  }

  $('#nav-search-btn')?.addEventListener('click', openCmdPalette);
  $('#cmd-close')?.addEventListener('click', closeCmdPalette);
  $('#cmd-overlay')?.addEventListener('click', (e) => {
    if (e.target === $('#cmd-overlay')) closeCmdPalette();
  });
  $('#cmd-input')?.addEventListener('input', () => {
    cmdActiveIndex = 0;
    renderCmdResults();
  });
  $('#cmd-input')?.addEventListener('keydown', (e) => {
    if (!cmdItems.length) return;
    if (e.key === 'ArrowDown') {
      e.preventDefault();
      cmdActiveIndex = (cmdActiveIndex + 1) % cmdItems.length;
      renderCmdResults();
    } else if (e.key === 'ArrowUp') {
      e.preventDefault();
      cmdActiveIndex = (cmdActiveIndex - 1 + cmdItems.length) % cmdItems.length;
      renderCmdResults();
    } else if (e.key === 'Enter') {
      e.preventDefault();
      const picked = cmdItems[cmdActiveIndex];
      if (picked && picked.href !== '#') {
        window.location.href = picked.href;
      }
    }
  });

  document.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
      if ($('#cmd-overlay')) {
        e.preventDefault();
        openCmdPalette();
      }
    } else if (e.key === 'Escape') {
      if ($('#cmd-overlay') && !$('#cmd-overlay').classList.contains('hidden')) {
        closeCmdPalette();
      } else if ($('#account-menu-dropdown') && !$('#account-menu-dropdown').classList.contains('hidden')) {
        closeAccountMenu();
      } else if ($('#hdr-win-menu') && !$('#hdr-win-menu').classList.contains('hidden')) {
        $('#hdr-win-menu').classList.add('hidden');
        $('#hdr-win-new')?.setAttribute('aria-expanded', 'false');
      } else if ($('#sidebar')?.classList.contains('mobile-open')) {
        setMobileDrawer(false);
      }
    }
  });

  document.querySelectorAll('.toast[data-auto-dismiss]').forEach((toastEl) => {
    const delay = Number(toastEl.getAttribute('data-auto-dismiss')) || 3800;
    setTimeout(() => {
      toastEl.classList.add('toast-leaving');
      setTimeout(() => toastEl.remove(), 220);
    }, delay);
  });

  const mainContent = $('#main-content');
  if (mainContent) {
    const getFilterForms = (root) =>
      Array.from(root.querySelectorAll('form[method="GET"], form[method="get"]')).filter(
        (f) => !f.hasAttribute('data-no-auto-submit')
      );

    const hideSubmitControls = (root) => {
      getFilterForms(root).forEach((form) => {
        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
          btn.classList.add('hidden');
          const parent = btn.parentElement;
          if (parent && parent !== form) {
            const hasVisibleSibling = Array.from(parent.children).some(
              (ch) => !ch.classList.contains('hidden')
            );
            parent.classList.toggle('hidden', !hasVisibleSibling);
          }
        });
      });
    };

    const syncFormResetLink = (liveForm, freshForm) => {
      if (!freshForm) return;
      const freshReset = freshForm.querySelector('a.btn');
      const liveReset = liveForm.querySelector('a.btn');

      if (freshReset && !liveReset) {
        const submitBtn = liveForm.querySelector('button[type="submit"], input[type="submit"]');
        const cloned = document.importNode(freshReset, true);
        if (submitBtn && submitBtn.parentElement) {
          submitBtn.parentElement.insertBefore(cloned, submitBtn.nextSibling);
        } else {
          liveForm.appendChild(cloned);
        }
      } else if (!freshReset && liveReset) {
        liveReset.remove();
      } else if (freshReset && liveReset) {
        liveReset.setAttribute('href', freshReset.getAttribute('href') || '#');
      }

      hideSubmitControls(liveForm.parentElement || mainContent);
    };

    const patchChildrenKeeping = (oldParent, newParent, keepNode) => {
      if (oldParent === keepNode) return;
      const oldChildren = Array.from(oldParent.children);
      const keepChild = oldChildren.find((ch) => ch === keepNode || ch.contains(keepNode));
      if (!keepChild) {
        oldParent.innerHTML = newParent.innerHTML;
        return;
      }

      const keepIdx = oldChildren.indexOf(keepChild);
      const newChildren = Array.from(newParent.children);
      let newKeepChild = newChildren[keepIdx];
      if (!newKeepChild || newKeepChild.tagName !== keepChild.tagName) {
        newKeepChild = newChildren.find((ch) => ch.tagName === keepChild.tagName);
      }
      if (!newKeepChild) {
        oldParent.innerHTML = newParent.innerHTML;
        return;
      }
      const newKeepIdx = newChildren.indexOf(newKeepChild);

      for (let i = 0; i < keepIdx; i++) oldChildren[i].remove();
      for (let i = keepIdx + 1; i < oldChildren.length; i++) oldChildren[i].remove();

      for (let i = 0; i < newKeepIdx; i++) {
        oldParent.insertBefore(document.importNode(newChildren[i], true), keepChild);
      }
      for (let i = newKeepIdx + 1; i < newChildren.length; i++) {
        oldParent.appendChild(document.importNode(newChildren[i], true));
      }

      if (keepChild !== keepNode) {
        patchChildrenKeeping(keepChild, newKeepChild, keepNode);
      }
    };

    let filterController = null;

    const runLiveFilter = async (form) => {
      const action = form.getAttribute('action') || window.location.pathname;
      const targetUrl = new URL(action, window.location.origin);
      targetUrl.search = new URLSearchParams(new FormData(form)).toString();

      if (filterController) filterController.abort();
      filterController = new AbortController();

      try {
        const res = await fetch(targetUrl.toString(), {
          signal: filterController.signal,
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!res.ok) {
          window.location.assign(targetUrl.toString());
          return;
        }
        const html = await res.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const newMain = doc.getElementById('main-content');
        if (!newMain) {
          window.location.assign(targetUrl.toString());
          return;
        }

        const liveForms = getFilterForms(mainContent);
        const formIdx = liveForms.indexOf(form);
        const newForms = getFilterForms(newMain);
        const newForm = formIdx >= 0 ? newForms[formIdx] : null;

        hideSubmitControls(newMain);
        syncFormResetLink(form, newForm);
        patchChildrenKeeping(mainContent, newMain, form);
        window.history.replaceState(null, '', targetUrl.toString());
      } catch (err) {
        if (err && err.name === 'AbortError') return;
        form.submit();
      }
    };

    hideSubmitControls(mainContent);

    mainContent.addEventListener('input', (e) => {
      const target = e.target;
      if (!(target instanceof HTMLElement)) return;
      const form = target.closest('form[method="GET"], form[method="get"]');
      if (!form || form.hasAttribute('data-no-auto-submit')) return;
      if (target.matches('select, input[type="date"], input[type="checkbox"], input[type="radio"]')) return;

      runLiveFilter(form);
    });

    mainContent.addEventListener('change', (e) => {
      const target = e.target;
      if (!(target instanceof HTMLElement)) return;
      const form = target.closest('form[method="GET"], form[method="get"]');
      if (!form || form.hasAttribute('data-no-auto-submit')) return;
      if (!target.matches('select, input[type="date"], input[type="checkbox"], input[type="radio"]')) return;

      runLiveFilter(form);
    });

    mainContent.addEventListener('submit', (e) => {
      const form = e.target;
      if (!(form instanceof HTMLFormElement)) return;
      if (!form.matches('form[method="GET"], form[method="get"]') || form.hasAttribute('data-no-auto-submit')) return;
      e.preventDefault();
      runLiveFilter(form);
    });
  }
})();
