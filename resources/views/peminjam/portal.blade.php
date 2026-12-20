@extends('layouts.peminjam')

@section('title', 'Portal Peminjaman')

@section('content')
  <header class="pm-top">
    <div class="pm-brand-wrap">
      <img src="{{ asset('images/logo-polban.png') }}" alt="Logo POLBAN" class="brand-logo brand-logo-sm" />
      <span class="pm-brand">Inventaris Lab</span>
    </div>
    <span class="pm-lab">Lab Permesinan · {{ $user->name }}</span>

    <nav class="pm-steps-bar" aria-label="Tahap pengajuan">
      <span class="pm-step-pill active" data-step-pill="identitas">
        <span class="pm-step-num">1</span>
        <span>Identitas</span>
      </span>
      <span class="pm-step-pill" data-step-pill="katalog">
        <span class="pm-step-num">2</span>
        <span>Katalog</span>
      </span>
      <span class="pm-step-pill" data-step-pill="form">
        <span class="pm-step-num">3</span>
        <span>Jadwal</span>
      </span>
      <span class="pm-step-pill" data-step-pill="konfirmasi">
        <span class="pm-step-num">4</span>
        <span>Periksa</span>
      </span>
    </nav>

    <div class="pm-top-actions">
      <button type="button" class="pm-btn out sm pm-cart-shortcut hidden" id="pm-cart-shortcut">Pilihan (0)</button>
      @include('partials.help-tip', [
        'class' => 'help-tip-btn-header',
        'label' => 'Bantuan portal peminjaman',
        'title' => 'Cara Mengajukan Peminjaman Lab',
        'text' => 'Ikuti 4 tahap di atas. Pengajuan baru dapat diambil setelah diverifikasi dan disetujui petugas PLP.',
        'steps' => [
          'Tahap 1 Identitas: Isi NIM/NIP (jika pernah meminjam, nama & kelas terisi otomatis), nama, dan kelas/prodi.',
          'Tahap 2 Katalog: Pilih Paket Praktikum, pilih unit alat fisik (INV), atau tambah bahan habis pakai.',
          'Tahap 3 Jadwal: Tentukan jenis peminjaman (Praktikum, Dibawa Keluar, atau Antar-Lab) dan waktu kembali.',
          'Tahap 4 Periksa: Pastikan semua data benar lalu klik Konfirmasi & Kirim Pengajuan.',
        ],
      ])
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="pm-btn sm pm-btn-logout">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
          <span>Keluar</span>
        </button>
      </form>
    </div>
  </header>

  @if ($errors->any())
    <div class="pm-wrap" style="padding-bottom:0; flex:0;">
      <div class="pm-alert" role="alert">
        <strong>Pengajuan belum dapat dikirim:</strong> {{ $errors->first() }}
      </div>
    </div>
  @endif

  <div id="pm-app"></div>

  <div id="pm-modal-overlay" class="modal-overlay hidden">
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="pm-modal-title">
      <div class="modal-header">
        <h3 id="pm-modal-title" class="modal-title">Detail Paket</h3>
        <button type="button" id="pm-modal-close" class="modal-close" aria-label="Tutup">&times;</button>
      </div>
      <div id="pm-modal-body" class="modal-body"></div>
      <div id="pm-modal-footer" class="modal-footer"></div>
    </div>
  </div>

  <form id="pm-real-form" method="POST" action="{{ route('peminjam.store') }}" class="hidden">
    @csrf
    <div id="pm-real-inputs"></div>
  </form>
@endsection

@push('scripts')
  <script>
    (function () {
      const JENIS_OPTIONS = @json($jenisOptions);
      const SESI_OPTIONS = @json($sesiOptions);
      const DOSEN_LIST = @json($dosenList);
      const MATKUL_LIST = @json($matkulList);
      const PAKET_LIST = @json($paketCatalog);
      const ALAT_LIST = @json($alatCatalog);
      const BAHAN_LIST = @json($bahanCatalog);
      const LOOKUP_NIM_URL = @json($lookupNimUrl);
      const OLD_INPUT = @json($oldInput);
      const TODAY = @json($today);
      const HAS_SERVER_ERRORS = @json($errors->any());
      const SERVER_ERRORS = @json($errors->getMessages());

      const appEl = document.getElementById('pm-app');
      const modalOverlay = document.getElementById('pm-modal-overlay');
      const modalTitle = document.getElementById('pm-modal-title');
      const modalBody = document.getElementById('pm-modal-body');
      const modalFooter = document.getElementById('pm-modal-footer');
      const modalClose = document.getElementById('pm-modal-close');
      const cartShortcut = document.getElementById('pm-cart-shortcut');
      const realForm = document.getElementById('pm-real-form');
      const realInputs = document.getElementById('pm-real-inputs');

      const paketMap = Object.fromEntries(PAKET_LIST.map((p) => [String(p.id), p]));
      const alatMap = Object.fromEntries(ALAT_LIST.map((a) => [String(a.id), a]));
      const bahanMap = Object.fromEntries(BAHAN_LIST.map((b) => [String(b.id), b]));

      const initialPk = {};
      if (Array.isArray(OLD_INPUT.paket)) {
        OLD_INPUT.paket.forEach((row) => {
          const id = String(row.paket_praktikum_id || '');
          const qty = Math.max(0, Number(row.jumlah_paket) || 0);
          if (id && qty > 0 && paketMap[id]) initialPk[id] = (initialPk[id] || 0) + qty;
        });
      }

      const initialAlatUnits = {};
      if (Array.isArray(OLD_INPUT.alat)) {
        OLD_INPUT.alat.forEach((row) => {
          const jenisId = String(row.jenis_alat_id || '');
          const alat = alatMap[jenisId];
          if (!alat) return;
          if (!initialAlatUnits[jenisId]) initialAlatUnits[jenisId] = [];

          const unitId = row.unit_alat_id ? String(row.unit_alat_id) : '';
          if (unitId) {
            const found = (alat.units || []).find((u) => String(u.id) === unitId && u.tersedia);
            if (found && !initialAlatUnits[jenisId].includes(unitId)) {
              initialAlatUnits[jenisId].push(unitId);
            }
          } else {
            const qty = Math.max(0, Number(row.jumlah) || 0);
            const avail = (alat.units || []).filter((u) => u.tersedia && !initialAlatUnits[jenisId].includes(String(u.id)));
            avail.slice(0, qty).forEach((u) => initialAlatUnits[jenisId].push(String(u.id)));
          }
        });
        Object.keys(initialAlatUnits).forEach((k) => {
          if (!initialAlatUnits[k].length) delete initialAlatUnits[k];
        });
      }

      const initialBahan = {};
      if (Array.isArray(OLD_INPUT.bahan)) {
        OLD_INPUT.bahan.forEach((row) => {
          const id = String(row.bahan_habis_pakai_id || '');
          const qty = Math.max(0, Number(row.jumlah) || 0);
          if (id && qty > 0 && bahanMap[id]) initialBahan[id] = (initialBahan[id] || 0) + qty;
        });
      }

      const serverErrMap = (!Array.isArray(SERVER_ERRORS) && SERVER_ERRORS && typeof SERVER_ERRORS === 'object')
        ? SERVER_ERRORS
        : {};
      const initialErrs = {};
      Object.entries(serverErrMap).forEach(([k, msgs]) => {
        if (Array.isArray(msgs) && msgs.length) initialErrs[k] = String(msgs[0]);
      });

      const identityErrKeys = ['nama_peminjam', 'nim_nip', 'kelas_prodi', 'dosen_pengampu', 'mata_kuliah'];
      const formErrKeys = ['jenis_peminjaman', 'tanggal_pinjam', 'waktu_mulai', 'tanggal_rencana_kembali', 'waktu_rencana_kembali', 'sesi', 'tujuan_lokasi', 'penanggung_jawab', 'laboratorium_peminjam', 'info_surat', 'jaminan', 'catatan'];
      const initialStep = HAS_SERVER_ERRORS
        ? (initialErrs.items
          ? 'katalog'
          : (identityErrKeys.some((k) => initialErrs[k])
            ? 'identitas'
            : (formErrKeys.some((k) => initialErrs[k]) || OLD_INPUT.jenis_peminjaman ? 'form' : 'identitas')))
        : 'identitas';

      const pm = {
        step: initialStep,
        q: '',
        filter: 'Semua',
        openPkg: {},
        alert: initialErrs.items || '',
        errs: initialErrs,
        isSubmitting: false,
        nimNotice: '',
        nimNoticeTone: '',
        lastAddedKey: '',
        lastAddedLabel: '',
        pk: initialPk,
        alatUnits: initialAlatUnits,
        bahan: initialBahan,
        F: {
          nama_peminjam: OLD_INPUT.nama_peminjam || '',
          nim_nip: OLD_INPUT.nim_nip || '',
          kelas_prodi: String(OLD_INPUT.kelas_prodi || '').toUpperCase(),
          dosen_pengampu: OLD_INPUT.dosen_pengampu || '',
          mata_kuliah: OLD_INPUT.mata_kuliah || '',
          jenis_peminjaman: OLD_INPUT.jenis_peminjaman || '',
          tanggal_pinjam: OLD_INPUT.tanggal_pinjam || TODAY,
          waktu_mulai: OLD_INPUT.waktu_mulai || '',
          tanggal_rencana_kembali: OLD_INPUT.tanggal_rencana_kembali || TODAY,
          waktu_rencana_kembali: OLD_INPUT.waktu_rencana_kembali || '',
          sesi: OLD_INPUT.sesi || '',
          tujuan_lokasi: OLD_INPUT.tujuan_lokasi || '',
          penanggung_jawab: OLD_INPUT.penanggung_jawab || '',
          laboratorium_peminjam: OLD_INPUT.laboratorium_peminjam || '',
          info_surat: OLD_INPUT.info_surat || '',
          jaminan: OLD_INPUT.jaminan || '',
          catatan: OLD_INPUT.catatan || '',
        },
      };

      const FILTERS = ['Semua', 'Paket Praktikum', 'Alat Ukur', 'Alat Tangan', 'Alat Besar', 'Bahan', 'Tersedia Saja'];
      const STEP_ORDER = ['identitas', 'katalog', 'form', 'konfirmasi'];

      const esc = (v) => String(v ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

      const badge = (label) => {
        if (label === 'Tersedia') return '<span class="pm-badge pm-b-ok">Tersedia</span>';
        if (label === 'Stok Kurang') return '<span class="pm-badge pm-b-warn">Stok kurang</span>';
        return '<span class="pm-badge pm-b-bad">' + esc(label) + '</span>';
      };

      const thumbHtml = (imgUrl, altText, kind, badgeText, badgeClass) => {
        const hasImg = Boolean(imgUrl);
        return '<div class="pm-thumb' + (hasImg ? ' has-img' : '') + '" data-kind="' + esc(kind) + '">' +
          (hasImg ? '<img src="' + esc(imgUrl) + '" alt="' + esc(altText) + '" class="pm-thumb-img" loading="lazy" />' : '') +
          '<span class="pm-badge ' + badgeClass + ' pm-thumb-badge">' + esc(badgeText) + '</span>' +
        '</div>';
      };

      const paketDemandAlat = (id) => {
        const key = String(id);
        let total = 0;
        Object.entries(pm.pk).forEach(([pid, pQty]) => {
          const p = paketMap[pid];
          if (!p || !pQty) return;
          p.komponen.forEach((k) => {
            if (k.tipe_item === 'alat' && String(k.item_id) === key) {
              total += k.jumlah * pQty;
            }
          });
        });
        return total;
      };

      const selectedUnitIds = (id) => pm.alatUnits[String(id)] || [];

      const findUnit = (alat, unitId) => (alat?.units || []).find((u) => String(u.id) === String(unitId)) || null;

      const unitShortLabel = (u) => {
        if (!u) return '';
        return u.merek && u.merek !== '-' ? u.kode_inventaris + ' · ' + u.merek : u.kode_inventaris;
      };

      const maxPickableAlat = (alat) => Math.max(0, (alat?.stok || 0) - paketDemandAlat(alat?.id));

      const demandAlat = (id) => selectedUnitIds(id).length + paketDemandAlat(id);

      const demandBahan = (id) => {
        const key = String(id);
        let total = pm.bahan[key] || 0;
        Object.entries(pm.pk).forEach(([pid, pQty]) => {
          const p = paketMap[pid];
          if (!p || !pQty) return;
          p.komponen.forEach((k) => {
            if (k.tipe_item === 'bahan' && String(k.item_id) === key) {
              total += k.jumlah * pQty;
            }
          });
        });
        return total;
      };

      const canAddPaket = (p) => {
        if (!p || !p.komponen.length) return false;
        return p.komponen.every((k) => {
          if (k.tipe_item === 'alat') {
            const a = alatMap[String(k.item_id)];
            return a && (demandAlat(k.item_id) + k.jumlah) <= a.stok;
          }
          const b = bahanMap[String(k.item_id)];
          return b && (demandBahan(k.item_id) + k.jumlah) <= b.stok;
        });
      };

      const paketStatus = (p) => {
        const ok = p.komponen.every((k) => {
          if (k.tipe_item === 'alat') {
            const a = alatMap[String(k.item_id)];
            return a && demandAlat(k.item_id) <= a.stok;
          }
          const b = bahanMap[String(k.item_id)];
          return b && demandBahan(k.item_id) <= b.stok;
        });
        return ok ? 'Tersedia' : 'Stok Kurang';
      };

      const totals = () => {
        const alatIds = new Set();
        const bahanIds = new Set();
        let alatU = 0;
        let bahanU = 0;

        ALAT_LIST.forEach((a) => {
          const d = demandAlat(a.id);
          if (d > 0) {
            alatIds.add(a.id);
            alatU += d;
          }
        });

        BAHAN_LIST.forEach((b) => {
          const d = demandBahan(b.id);
          if (d > 0) {
            bahanIds.add(b.id);
            bahanU += d;
          }
        });

        return {
          alatK: alatIds.size,
          alatU,
          bahanK: bahanIds.size,
          bahanU,
          k: alatIds.size + bahanIds.size,
          u: alatU + bahanU,
        };
      };

      const stockProblem = () => {
        for (const a of ALAT_LIST) {
          const d = demandAlat(a.id);
          if (d > a.stok) return 'Stok alat ' + a.nama + ' tidak mencukupi (diminta ' + d + ', tersedia ' + a.stok + ' unit).';
        }
        for (const b of BAHAN_LIST) {
          const d = demandBahan(b.id);
          if (d > b.stok) return 'Stok bahan ' + b.nama + ' tidak mencukupi (diminta ' + d + ', tersedia ' + b.stok + ' ' + b.satuan + ').';
        }
        return '';
      };

      const syncStepPills = () => {
        const curStep = pm.step === 'keranjang' ? 'katalog' : pm.step;
        const curIdx = STEP_ORDER.indexOf(curStep);
        document.querySelectorAll('[data-step-pill]').forEach((el) => {
          const key = el.getAttribute('data-step-pill');
          const idx = STEP_ORDER.indexOf(key);
          el.classList.toggle('active', idx === curIdx);
          el.classList.toggle('done', idx < curIdx);
        });
        const t = totals();
        if (cartShortcut) {
          cartShortcut.textContent = 'Pilihan (' + t.u + ')';
          cartShortcut.classList.toggle('hidden', pm.step !== 'katalog' || t.u === 0);
        }
      };

      const modalBox = modalOverlay.querySelector('.modal-box');

      const openModal = (title, bodyHtml, footerHtml, isWide = false) => {
        modalTitle.textContent = title;
        modalBody.innerHTML = bodyHtml;
        modalFooter.innerHTML = footerHtml;
        modalBox?.classList.toggle('modal-lg', Boolean(isWide));
        modalOverlay.classList.remove('hidden');
      };

      const closeModal = () => {
        modalOverlay.classList.add('hidden');
        modalBox?.classList.remove('modal-lg');
      };

      modalClose.addEventListener('click', closeModal);
      modalOverlay.addEventListener('click', (e) => {
        if (e.target === modalOverlay) closeModal();
      });
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modalOverlay.classList.contains('hidden')) {
          closeModal();
        }
      });

      const fieldHtml = (name, label, ph, type, req, listId, extraClass, helperHtml) => {
        const err = pm.errs[name];
        const minAttr = type === 'number'
          ? ' min="1" step="1"'
          : type === 'date'
            ? ' min="' + esc(name === 'tanggal_rencana_kembali' && pm.F.tanggal_pinjam ? pm.F.tanggal_pinjam : TODAY) + '"'
            : '';
        const listAttr = listId ? ' list="' + listId + '"' : '';
        const clsAttr = extraClass ? ' class="' + esc(extraClass) + '"' : '';
        return '<div class="pm-fld' + (err ? ' err' : '') + '">' +
          '<label for="pm_f_' + name + '">' + esc(label) + (req ? ' *' : '') + '</label>' +
          '<input id="pm_f_' + name + '" data-pm-field="' + name + '" type="' + (type || 'text') + '"' + clsAttr + minAttr + listAttr + ' placeholder="' + esc(ph) + '" value="' + esc(pm.F[name]) + '" />' +
          (helperHtml || '') +
          (err ? '<span class="pm-err-msg">' + esc(err) + '</span>' : '') +
        '</div>';
      };

      const qtyHtml = (qty, kind, id, canInc) => {
        return '<div class="pm-qty">' +
          '<button type="button" data-dec-' + kind + '="' + esc(id) + '" ' + (qty <= 0 ? 'disabled' : '') + '>&minus;</button>' +
          '<span>' + qty + '</span>' +
          '<button type="button" data-inc-' + kind + '="' + esc(id) + '" ' + (!canInc ? 'disabled' : '') + '>+</button>' +
        '</div>';
      };

      const helpBtnHtml = (label, title, text, steps) => {
        return '<button type="button" class="help-tip-btn" aria-label="' + esc(label) + '" aria-expanded="false" data-help-trigger' +
          ' data-help-title="' + esc(title) + '"' +
          ' data-help-text="' + esc(text) + '"' +
          ' data-help-steps="' + esc(JSON.stringify(steps || [])) + '">' +
          '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>' +
        '</button>';
      };

      const renderIdentitas = () => {
        const nimHintText = pm.nimNotice || 'Jika NIM / NIP pernah meminjam, nama dan kelas otomatis terisi.';
        const nimHintClass = pm.nimNoticeTone === 'ok' ? 'pm-nim-hint is-found' : 'pm-nim-hint';
        return '<main class="pm-wrap">' +
          '<h1>Data Peminjam</h1>' +
          '<form id="pm-identity-form" class="pm-card pm-step-card" novalidate>' +
            '<div class="pm-f2">' +
              fieldHtml('nim_nip', 'NIM / NIP / identitas lain', 'Ketik NIM / NIP', 'text', true, '', '', '<span id="pm-nim-notice" class="' + nimHintClass + '">' + esc(nimHintText) + '</span>') +
              fieldHtml('nama_peminjam', 'Nama peminjam', 'Nama lengkap', 'text', true) +
              fieldHtml('kelas_prodi', 'Kelas / Program Studi / unit kerja', 'MIS. 2A - D3 TEKNIK MESIN', 'text', true, '', 'pm-uppercase') +
              fieldHtml('dosen_pengampu', 'Dosen pengampu (jika relevan)', 'Pilih atau ketik nama dosen', 'text', false, 'pm-dosen-list') +
              fieldHtml('mata_kuliah', 'Mata kuliah / kegiatan', 'Pilih atau ketik kegiatan', 'text', false, 'pm-mk-list') +
            '</div>' +
            '<datalist id="pm-dosen-list">' + DOSEN_LIST.map((d) => '<option value="' + esc(d) + '"></option>').join('') + '</datalist>' +
            '<datalist id="pm-mk-list">' + MATKUL_LIST.map((m) => '<option value="' + esc(m) + '"></option>').join('') + '</datalist>' +
            '<button type="submit" class="pm-btn pm-step-action">Lanjut ke Katalog</button>' +
          '</form>' +
        '</main>';
      };

      const renderCart = (t) => {
        let lines = '';
        if (!t.u) {
          lines = '<div class="pm-cart-empty">' +
            '<strong>Belum ada item dipilih</strong>' +
            '<span>Pilih paket, unit alat, atau bahan dari katalog di sebelah kiri.</span>' +
          '</div>';
        } else {
          PAKET_LIST.forEach((p) => {
            const qty = pm.pk[String(p.id)] || 0;
            if (!qty) return;
            const isOpen = !!pm.openPkg[String(p.id)];
            const isFresh = pm.lastAddedKey === 'pkg:' + p.id;
            const img = p.gambar_url ? '<img src="' + esc(p.gambar_url) + '" alt="' + esc(p.nama) + '" class="item-thumb-sm" />' : '';
            const subHtml = isOpen
              ? '<ul class="pm-acc-b">' + p.komponen.map((k) => '<li><span>' + esc(k.nama) + '</span><span>' + (k.jumlah * qty) + ' ' + esc(k.satuan) + '</span></li>').join('') + '</ul>'
              : '';
            lines += '<div class="pm-cart-line' + (isOpen ? ' open' : '') + (isFresh ? ' is-fresh' : '') + '">' +
              '<div class="pm-cart-line-top">' +
                '<div class="pm-cart-tags"><span class="pm-badge pm-b-ok">Paket</span></div>' +
                badge(paketStatus(p)) +
              '</div>' +
              '<div class="item-media-row" style="margin-top:6px;">' +
                img +
                '<div style="min-width:0; flex:1;">' +
                  '<button type="button" class="pm-acc-h" data-toggle-pkg="' + p.id + '"><span class="pm-chev">&#9656;</span><span>' + esc(p.nama) + '</span></button>' +
                  '<div class="pm-note">' + esc(p.info_label) + '</div>' +
                '</div>' +
              '</div>' +
              subHtml +
              '<div class="pm-row" style="margin-top:8px;">' +
                qtyHtml(qty, 'pkg', p.id, canAddPaket(p)) +
                '<button type="button" class="pm-btn out sm" data-del-pkg="' + p.id + '">Hapus</button>' +
              '</div>' +
            '</div>';
          });

          ALAT_LIST.forEach((a) => {
            const unitIds = selectedUnitIds(a.id);
            const qty = unitIds.length;
            if (!qty) return;
            const d = demandAlat(a.id);
            const isFresh = pm.lastAddedKey === 'alat:' + a.id;
            const img = a.gambar_url ? '<img src="' + esc(a.gambar_url) + '" alt="' + esc(a.nama) + '" class="item-thumb-sm" />' : '';
            const unitDetails = unitIds.map((uid) => {
              const u = findUnit(a, uid);
              if (!u) return '';
              return '<li class="pm-cart-unit-item">' +
                '<div class="pm-cart-unit-info">' +
                  '<strong>' + esc(u.kode_inventaris) + '</strong>' +
                  '<span>' + esc(u.merek !== '-' ? u.merek : 'Tanpa merek') + (u.lokasi && u.lokasi !== '-' ? ' · ' + esc(u.lokasi) : '') + '</span>' +
                '</div>' +
                '<button type="button" class="pm-cart-unit-del" data-remove-unit-jenis="' + a.id + '" data-remove-unit-id="' + esc(uid) + '" aria-label="Hapus unit ' + esc(u.kode_inventaris) + '">&times;</button>' +
              '</li>';
            }).join('');
            lines += '<div class="pm-cart-line' + (isFresh ? ' is-fresh' : '') + '">' +
              '<div class="pm-cart-line-top">' +
                '<div class="pm-cart-tags"><span class="pm-badge pm-b-blue">Alat · ' + qty + ' unit</span></div>' +
                badge(d <= a.stok ? 'Tersedia' : 'Stok Kurang') +
              '</div>' +
              '<div class="item-media-row" style="margin-top:6px;">' +
                img +
                '<div style="min-width:0; flex:1;">' +
                  '<b>' + esc(a.nama) + '</b>' +
                  '<div class="pm-note">' + esc(a.spesifikasi) + '</div>' +
                '</div>' +
              '</div>' +
              '<ul class="pm-cart-unit-list">' + unitDetails + '</ul>' +
              '<div class="pm-row" style="margin-top:8px;">' +
                '<button type="button" class="pm-btn out sm" data-pick-alat="' + a.id + '">Ubah Unit</button>' +
                '<button type="button" class="pm-btn out sm" data-del-alat="' + a.id + '">Hapus</button>' +
              '</div>' +
            '</div>';
          });

          BAHAN_LIST.forEach((b) => {
            const qty = pm.bahan[String(b.id)] || 0;
            if (!qty) return;
            const d = demandBahan(b.id);
            const isFresh = pm.lastAddedKey === 'bahan:' + b.id;
            const img = b.gambar_url ? '<img src="' + esc(b.gambar_url) + '" alt="' + esc(b.nama) + '" class="item-thumb-sm" />' : '';
            lines += '<div class="pm-cart-line' + (isFresh ? ' is-fresh' : '') + '">' +
              '<div class="pm-cart-line-top">' +
                '<div class="pm-cart-tags"><span class="pm-badge ' + (b.sifat === 'Pakai ulang' ? 'pm-b-blue' : 'pm-b-warn') + '">Bahan</span></div>' +
                badge(d <= b.stok ? 'Tersedia' : 'Stok Kurang') +
              '</div>' +
              '<div class="item-media-row" style="margin-top:6px;">' +
                img +
                '<div style="min-width:0; flex:1;">' +
                  '<b>' + esc(b.nama) + '</b>' +
                  '<div class="pm-note">' + esc(b.spesifikasi) + ' · ' + esc(b.sifat) + '</div>' +
                '</div>' +
              '</div>' +
              '<div class="pm-row" style="margin-top:8px;">' +
                qtyHtml(qty, 'bahan', b.id, d < b.stok) +
                '<button type="button" class="pm-btn out sm" data-del-bahan="' + b.id + '">Hapus</button>' +
              '</div>' +
            '</div>';
          });
        }

        return '<aside id="pm-cart" class="pm-cart pm-card' + (t.u ? ' has-items' : '') + '" aria-label="Ringkasan Peminjaman">' +
          '<div class="pm-cart-head">' +
            '<div class="pm-cart-title-wrap">' +
              '<svg class="pm-cart-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>' +
              '<h2>Ringkasan Peminjaman</h2>' +
            '</div>' +
          '</div>' +
          (pm.alert ? '<div class="pm-alert" role="alert">' + esc(pm.alert) + '</div>' : '') +
          '<div class="pm-cart-items">' + lines + '</div>' +
          '<div class="pm-cart-foot">' +
            '<div class="pm-tot-main"><span>Total Pilihan</span><b>' + t.k + ' jenis · ' + t.u + ' unit</b></div>' +
            '<div class="pm-note" style="margin-bottom:10px;">Alat: ' + t.alatK + ' jenis (' + t.alatU + ' unit) · Bahan: ' + t.bahanK + ' jenis (' + t.bahanU + ' unit)</div>' +
            '<button type="button" class="pm-btn pm-cart-cta" id="pm-cart-submit" style="width:100%;" ' + (t.u ? '' : 'disabled') + '>Lanjut ke Jadwal &rarr;</button>' +
          '</div>' +
        '</aside>';
      };

      const renderKatalog = () => {
        const t = totals();
        const q = pm.q.trim().toLowerCase();
        const fl = pm.filter;

        const showPaket = fl === 'Semua' || fl === 'Paket Praktikum' || fl === 'Tersedia Saja';
        const showAlat = ['Semua', 'Alat Ukur', 'Alat Tangan', 'Alat Besar', 'Tersedia Saja'].includes(fl);
        const showBahan = fl === 'Semua' || fl === 'Bahan' || fl === 'Tersedia Saja';

        const ps = showPaket ? PAKET_LIST.filter((p) => {
          const matchQ = !q || p.nama.toLowerCase().includes(q) || p.keterangan.toLowerCase().includes(q);
          const matchAvail = fl !== 'Tersedia Saja' || canAddPaket(p);
          return matchQ && matchAvail;
        }) : [];

        const as = showAlat ? ALAT_LIST.filter((a) => {
          const unitHaystack = (a.units || []).map((u) => u.kode_inventaris + ' ' + u.merek + ' ' + u.catatan).join(' ');
          const matchQ = !q || (a.nama + ' ' + a.spesifikasi + ' ' + a.jenis_ukur + ' ' + (a.merek_ringkas || '') + ' ' + unitHaystack).toLowerCase().includes(q);
          const matchCat = fl === 'Semua' || fl === 'Tersedia Saja'
            || (fl === 'Alat Ukur' && a.jenis_ukur.toLowerCase().includes('ukur'))
            || (fl === 'Alat Tangan' && a.jenis_ukur.toLowerCase().includes('tangan'))
            || (fl === 'Alat Besar' && a.kategori === 'Alat besar');
          const matchAvail = fl !== 'Tersedia Saja' || a.stok > 0;
          return matchQ && matchCat && matchAvail;
        }) : [];

        const bs = showBahan ? BAHAN_LIST.filter((b) => {
          const matchQ = !q || (b.nama + ' ' + b.spesifikasi + ' ' + b.sifat).toLowerCase().includes(q);
          const matchAvail = fl !== 'Tersedia Saja' || b.stok > 0;
          return matchQ && matchAvail;
        }) : [];

        let leftHtml = '<div class="pm-catalog-col">' +
          '<div class="pm-sticky-search">' +
            '<input id="pm-search-input" class="pm-search" type="search" placeholder="Cari paket, alat, atau bahan ..." value="' + esc(pm.q) + '" />' +
            '<div class="pm-chips">' +
              FILTERS.map((f) => '<button type="button" class="pm-chip" data-pm-chip="' + esc(f) + '" aria-pressed="' + (fl === f ? 'true' : 'false') + '">' + esc(f) + '</button>').join('') +
            '</div>' +
          '</div>';

        if (ps.length) {
          leftHtml += '<section class="pm-catalog-section"><h2 class="pm-catalog-section-title">Paket Praktikum</h2><div class="pm-grid">' +
            ps.map((p) => {
              const qty = pm.pk[String(p.id)] || 0;
              return '<div class="pm-item">' +
                thumbHtml(p.gambar_url, p.nama, 'paket', 'Paket', 'pm-b-ok') +
                '<b>' + esc(p.nama) + '</b>' +
                '<span class="pm-muted">' + esc(p.keterangan) + '</span>' +
                '<span class="pm-info">' + esc(p.info_label) + '</span>' +
                '<div class="pm-row pm-push">' +
                  '<button type="button" class="pm-btn out sm" data-detail-pkg="' + p.id + '">Lihat isi</button>' +
                  '<button type="button" class="pm-btn sm" data-add-pkg="' + p.id + '" ' + (!canAddPaket(p) ? 'disabled' : '') + '>' + (qty ? '+ Tambah (' + qty + ')' : 'Pilih Paket') + '</button>' +
                '</div>' +
              '</div>';
            }).join('') +
          '</div></section>';
        }

        if (as.length) {
          leftHtml += '<section class="pm-catalog-section"><h2 class="pm-catalog-section-title">Alat Individual</h2><div class="pm-grid">' +
            as.map((a) => {
              const unitIds = selectedUnitIds(a.id);
              const qty = unitIds.length;
              const kind = a.jenis_ukur.toLowerCase().includes('ukur') ? 'ukur' : 'alat';
              const dipinjamNote = a.dipinjam_count > 0
                ? '<span class="pm-note">Sedang dipinjam: ' + a.dipinjam_count + ' unit</span>'
                : '';
              const pickedDetail = qty
                ? '<div class="pm-picked-box">' +
                    '<div class="pm-picked-title">Dipilih untuk dipinjam (' + qty + ' unit)</div>' +
                    '<ul class="pm-picked-list">' + unitIds.map((uid) => {
                      const u = findUnit(a, uid);
                      if (!u) return '';
                      return '<li>' +
                        '<span><strong>' + esc(u.kode_inventaris) + '</strong>' + (u.merek && u.merek !== '-' ? ' · ' + esc(u.merek) : '') + (u.lokasi && u.lokasi !== '-' ? ' · ' + esc(u.lokasi) : '') + '</span>' +
                        '<button type="button" class="pm-cart-unit-del" data-remove-unit-jenis="' + a.id + '" data-remove-unit-id="' + esc(uid) + '" aria-label="Hapus unit ' + esc(u.kode_inventaris) + '">&times;</button>' +
                      '</li>';
                    }).join('') + '</ul>' +
                  '</div>'
                : '';
              return '<div class="pm-item' + (qty ? ' is-selected' : '') + '">' +
                '<button type="button" class="pm-thumb-btn" data-pick-alat="' + a.id + '" aria-label="Pilih unit ' + esc(a.nama) + '">' +
                  thumbHtml(a.gambar_url, a.nama, kind, a.jenis_ukur, 'pm-b-blue') +
                '</button>' +
                '<b>' + esc(a.nama) + '</b>' +
                '<span class="pm-muted">' + esc(a.spesifikasi) + '</span>' +
                (a.merek_ringkas ? '<span class="pm-info">Merek: ' + esc(a.merek_ringkas) + '</span>' : '') +
                '<span>Tersedia ' + a.stok + ' unit ' + badge(a.stok > 0 ? 'Tersedia' : 'Habis') + '</span>' +
                dipinjamNote +
                pickedDetail +
                '<div class="pm-row pm-push">' +
                  '<button type="button" class="pm-btn ' + (qty ? '' : 'out ') + 'sm" style="width:100%;" data-pick-alat="' + a.id + '" ' + (!(a.units || []).length ? 'disabled' : '') + '>' + (qty ? 'Ubah Pilihan Unit (' + qty + ')' : 'Pilih Unit') + '</button>' +
                '</div>' +
              '</div>';
            }).join('') +
          '</div></section>';
        }

        if (bs.length) {
          leftHtml += '<section class="pm-catalog-section"><h2 class="pm-catalog-section-title">Bahan / Barang</h2><div class="pm-grid">' +
            bs.map((b) => {
              const qty = pm.bahan[String(b.id)] || 0;
              const canAdd = demandBahan(b.id) < b.stok;
              return '<div class="pm-item' + (qty ? ' is-selected' : '') + '">' +
                thumbHtml(b.gambar_url, b.nama, 'bahan', b.sifat, b.sifat === 'Pakai ulang' ? 'pm-b-blue' : 'pm-b-warn') +
                '<b>' + esc(b.nama) + '</b>' +
                '<span class="pm-muted">' + esc(b.spesifikasi) + '</span>' +
                '<span>Tersedia ' + b.stok + ' ' + esc(b.satuan) + ' ' + badge(b.stok > 0 ? 'Tersedia' : 'Habis') + '</span>' +
                '<div class="pm-row pm-push">' +
                  '<button type="button" class="pm-btn ' + (qty ? '' : 'out ') + 'sm" style="width:100%;" data-inc-bahan="' + b.id + '" ' + (!canAdd ? 'disabled' : '') + '>' + (qty ? '+ Tambah (' + qty + ')' : 'Pilih') + '</button>' +
                '</div>' +
              '</div>';
            }).join('') +
          '</div></section>';
        }

        if (!ps.length && !as.length && !bs.length) {
          leftHtml += '<div class="pm-card pm-empty"><p style="margin:0;">Tidak ada paket, alat, atau bahan yang cocok.</p><button type="button" class="pm-btn out sm" id="pm-reset-search">Reset filter</button></div>';
        }

        leftHtml += '</div>';

        return '<main class="pm-wrap wide">' +
          '<div class="pm-catalog-heading">' +
            '<span class="help-heading-row">' +
              '<h1>Katalog Peminjaman</h1>' +
              helpBtnHtml(
                'Bantuan memilih katalog',
                'Cara Memilih Paket, Unit Alat, & Bahan',
                'Jika memilih Paket Praktikum, stok alat di dalamnya otomatis dialokasikan sebelum Anda memilih unit tambahan.',
                [
                  'Paket Praktikum berisi satu set alat dan bahan sekaligus; klik Lihat isi untuk memeriksa rinciannya.',
                  'Untuk alat satuan, klik Pilih Unit untuk menentukan nomor inventaris (INV) fisik yang tersedia.',
                  'Gunakan kolom pencarian atau filter kategori di bawah untuk menemukan item dengan cepat.',
                ]
              ) +
            '</span>' +
            '<button type="button" id="pm-edit-identity" class="pm-btn out sm">Ubah Data Peminjam</button>' +
          '</div>' +
          '<div class="pm-layout">' + leftHtml + renderCart(t) + '</div>' +
        '</main>' +
        '<div id="pm-mobile-bar" class="pm-mobile-bar" role="region" aria-label="Ringkasan keranjang peminjaman">' +
          '<button type="button" id="pm-mobile-cart-jump" class="pm-mobile-bar-info">' +
            '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>' +
            '<span class="pm-mobile-bar-text">' +
              '<strong>' + (t.u ? (t.k + ' jenis · ' + t.u + ' unit') : 'Belum ada item') + '</strong>' +
              '<span>' + (t.u ? 'Buka ringkasan &rarr;' : 'Pilih dari katalog') + '</span>' +
            '</span>' +
          '</button>' +
          '<button type="button" id="pm-mobile-next" class="pm-btn pm-mobile-bar-cta"' + (t.u ? '' : ' disabled') + '>Lanjut &rarr;</button>' +
        '</div>';
      };

      const renderKeranjang = () => {
        const t = totals();
        return '<main class="pm-wrap compact">' +
          '<div class="pm-catalog-heading">' +
            '<h1>Ringkasan Peminjaman</h1>' +
            '<button type="button" id="pm-cart-back-katalog" class="pm-btn out sm">&larr; Kembali ke Katalog</button>' +
          '</div>' +
          renderCart(t) +
        '</main>';
      };

      const renderFormJadwal = () => {
        const j = pm.F.jenis_peminjaman;
        let dyn = '';
        if (j === JENIS_OPTIONS[0]) {
          const sesiErr = pm.errs.sesi;
          dyn = '<h3>Detail Peminjaman: ' + esc(j) + '</h3><div class="pm-f2">' +
            fieldHtml('tanggal_pinjam', 'Tanggal penggunaan', '', 'date', true) +
            '<div class="pm-fld' + (sesiErr ? ' err' : '') + '">' +
              '<span class="pm-fld-label">Sesi *</span>' +
              '<div class="pm-sesi-radios" role="radiogroup" aria-label="Sesi">' +
                SESI_OPTIONS.map((s) =>
                  '<label class="pm-rcard pm-rcard-sm' + (pm.F.sesi === s ? ' sel' : '') + '">' +
                    '<input type="radio" name="pm_sesi_radio" value="' + esc(s) + '" ' + (pm.F.sesi === s ? 'checked' : '') + ' />' +
                    '<span>' + esc(s) + '</span>' +
                  '</label>'
                ).join('') +
              '</div>' +
              (sesiErr ? '<span class="pm-err-msg">' + esc(sesiErr) + '</span>' : '') +
            '</div>' +
            fieldHtml('waktu_mulai', 'Waktu peminjaman', '', 'time', true) +
            fieldHtml('waktu_rencana_kembali', 'Waktu pengembalian', '', 'time', true) +
            fieldHtml('catatan', 'Catatan tambahan', 'Opsional', 'text', false) +
          '</div>';
        } else if (j === JENIS_OPTIONS[1]) {
          dyn = '<h3>Detail Peminjaman: ' + esc(j) + '</h3><div class="pm-f2">' +
            fieldHtml('tujuan_lokasi', 'Tujuan / lokasi penggunaan', 'mis. Bengkel Tugas Akhir', 'text', true) +
            fieldHtml('penanggung_jawab', 'Penanggung jawab', 'Nama penanggung jawab', 'text', true) +
            fieldHtml('tanggal_pinjam', 'Tanggal peminjaman', '', 'date', true) +
            fieldHtml('waktu_mulai', 'Waktu peminjaman', '', 'time', true) +
            fieldHtml('tanggal_rencana_kembali', 'Tanggal pengembalian', '', 'date', true) +
            fieldHtml('waktu_rencana_kembali', 'Waktu pengembalian', '', 'time', true) +
            fieldHtml('jaminan', 'Jaminan', 'mis. KTM Asli (opsional)', 'text', false) +
            fieldHtml('catatan', 'Keterangan tambahan', 'Opsional', 'text', false) +
          '</div>';
        } else if (j === JENIS_OPTIONS[2]) {
          dyn = '<h3>Detail Peminjaman: ' + esc(j) + '</h3><div class="pm-f2">' +
            fieldHtml('laboratorium_peminjam', 'Laboratorium peminjam', 'Nama laboratorium', 'text', true) +
            fieldHtml('penanggung_jawab', 'Penanggung jawab', 'Nama penanggung jawab', 'text', true) +
            fieldHtml('tujuan_lokasi', 'Tujuan peminjaman', 'Tujuan penggunaan', 'text', true) +
            fieldHtml('info_surat', 'Info surat / persetujuan', 'Nomor surat (opsional)', 'text', false) +
            fieldHtml('tanggal_pinjam', 'Tanggal peminjaman', '', 'date', true) +
            fieldHtml('waktu_mulai', 'Waktu peminjaman', '', 'time', true) +
            fieldHtml('tanggal_rencana_kembali', 'Tanggal pengembalian', '', 'date', true) +
            fieldHtml('waktu_rencana_kembali', 'Waktu pengembalian', '', 'time', true) +
          '</div>';
        }

        return '<main class="pm-wrap">' +
          '<h1>Jadwal dan Jenis Peminjaman</h1>' +
          '<form id="pm-schedule-form" class="pm-card pm-step-card" novalidate>' +
            (pm.alert ? '<div class="pm-alert" role="alert">' + esc(pm.alert) + '</div>' : '') +
            '<fieldset class="pm-fieldset">' +
              '<legend class="pm-step-legend"><span class="help-heading-row"><span>Jenis Peminjaman *</span>' +
                helpBtnHtml(
                  'Penjelasan jenis peminjaman',
                  'Perbedaan Jenis Peminjaman',
                  'Pilih sesuai lokasi dan durasi penggunaan alat agar form syarat yang muncul tepat.',
                  [
                    'Praktikum di Laboratorium: pengembalian di hari yang sama sesuai sesi praktikum.',
                    'Dibawa Keluar Laboratorium: wajib mengisi tujuan lokasi dan penanggung jawab.',
                    'Peminjaman Antar-Laboratorium: wajib mengisi laboratorium peminjam, tujuan, dan penanggung jawab.',
                  ]
                ) +
              '</span></legend>' +
              (pm.errs.jenis_peminjaman ? '<span class="pm-err-msg" style="margin-bottom:8px;">' + esc(pm.errs.jenis_peminjaman) + '</span>' : '') +
              '<div class="pm-radios">' +
                JENIS_OPTIONS.map((opt) =>
                  '<label class="pm-rcard' + (j === opt ? ' sel' : '') + '">' +
                    '<input type="radio" name="pm_jenis_radio" value="' + esc(opt) + '" ' + (j === opt ? 'checked' : '') + ' />' +
                    '<span>' + esc(opt) + '</span>' +
                  '</label>'
                ).join('') +
              '</div>' +
            '</fieldset>' +
            dyn +
            '<div class="pm-row" style="margin-top:16px;">' +
              '<button type="button" class="pm-btn out" id="pm-back-katalog">Kembali ke Katalog</button>' +
              '<button type="submit" class="pm-btn">Periksa Pengajuan</button>' +
            '</div>' +
          '</form>' +
        '</main>';
      };

      const renderKonfirmasi = () => {
        const F = pm.F;
        const t = totals();
        const tglKembali = F.jenis_peminjaman === JENIS_OPTIONS[0] ? F.tanggal_pinjam : F.tanggal_rencana_kembali;

        const infoRows = [
          ['Nama peminjam', F.nama_peminjam],
          ['NIM / NIP', F.nim_nip],
          ['Kelas / Prodi', F.kelas_prodi],
          ['Dosen pengampu', F.dosen_pengampu || '-'],
          ['Mata kuliah / kegiatan', F.mata_kuliah || '-'],
          ['Jenis peminjaman', F.jenis_peminjaman],
          ['Jadwal peminjaman', F.tanggal_pinjam + ' ' + F.waktu_mulai],
          ['Rencana pengembalian', tglKembali + ' ' + F.waktu_rencana_kembali],
        ];
        if (F.sesi && F.jenis_peminjaman === JENIS_OPTIONS[0]) infoRows.push(['Sesi', F.sesi]);
        if (F.laboratorium_peminjam) infoRows.push(['Lab peminjam', F.laboratorium_peminjam]);
        if (F.penanggung_jawab) infoRows.push(['Penanggung jawab', F.penanggung_jawab]);
        if (F.tujuan_lokasi) infoRows.push(['Tujuan / lokasi', F.tujuan_lokasi]);
        if (F.info_surat) infoRows.push(['Info surat', F.info_surat]);
        if (F.jaminan) infoRows.push(['Jaminan', F.jaminan]);
        if (F.catatan) infoRows.push(['Catatan', F.catatan]);

        const itemRows = [];
        PAKET_LIST.forEach((p) => {
          const qty = pm.pk[String(p.id)] || 0;
          if (!qty) return;
          const img = p.gambar_url ? '<img src="' + esc(p.gambar_url) + '" alt="' + esc(p.nama) + '" class="item-thumb-sm" />' : '';
          itemRows.push('<tr><td><div class="item-media-row">' + img + '<div><strong>' + esc(p.nama) + '</strong><div class="pm-note">Paket Praktikum · ' + esc(p.info_label) + '</div></div></div></td><td class="r">' + qty + ' paket</td><td>' + badge(paketStatus(p)) + '</td></tr>');
        });
        ALAT_LIST.forEach((a) => {
          const unitIds = selectedUnitIds(a.id);
          if (!unitIds.length) return;
          unitIds.forEach((uid) => {
            const u = findUnit(a, uid);
            const imgUrl = u?.gambar_url || a.gambar_url;
            const img = imgUrl ? '<img src="' + esc(imgUrl) + '" alt="' + esc(a.nama) + '" class="item-thumb-sm" />' : '';
            const specText = a.spesifikasi && a.spesifikasi !== '-' ? a.spesifikasi : '';
            const merekText = u && u.merek && u.merek !== '-' && !specText.toLowerCase().includes(u.merek.toLowerCase())
              ? u.merek
              : '';
            const unitMeta = u
              ? ['Unit ' + u.kode_inventaris, merekText, specText].filter(Boolean).join(' · ')
              : 'Alat' + (specText ? ' · ' + specText : '');
            itemRows.push('<tr><td><div class="item-media-row">' + img + '<div><strong>' + esc(a.nama) + '</strong><div class="pm-note">' + esc(unitMeta) + '</div></div></div></td><td class="r">1 unit</td><td>' + badge(demandAlat(a.id) <= a.stok ? 'Tersedia' : 'Stok Kurang') + '</td></tr>');
          });
        });
        BAHAN_LIST.forEach((b) => {
          const qty = pm.bahan[String(b.id)] || 0;
          if (!qty) return;
          const img = b.gambar_url ? '<img src="' + esc(b.gambar_url) + '" alt="' + esc(b.nama) + '" class="item-thumb-sm" />' : '';
          itemRows.push('<tr><td><div class="item-media-row">' + img + '<div><strong>' + esc(b.nama) + '</strong><div class="pm-note">Bahan (' + esc(b.sifat) + ') · ' + esc(b.spesifikasi) + '</div></div></div></td><td class="r">' + qty + ' ' + esc(b.satuan) + '</td><td>' + badge(demandBahan(b.id) <= b.stok ? 'Tersedia' : 'Stok Kurang') + '</td></tr>');
        });

        return '<main class="pm-wrap pm-wrap-confirm">' +
          '<div class="pm-card">' +
            '<div class="pm-confirm-header">' +
              '<h1>Periksa Pengajuan</h1>' +
              '<p class="pm-muted" style="margin:0;">Pastikan semua data sudah benar sebelum mengirim ke petugas laboratorium.</p>' +
            '</div>' +
            '<div class="pm-confirm-grid">' +
              '<section class="pm-confirm-panel pm-confirm-panel-data" aria-labelledby="pm-confirm-data-title">' +
                '<div class="pm-confirm-panel-head"><h2 id="pm-confirm-data-title">Data Pengajuan</h2></div>' +
                '<div class="pm-scroll"><table class="pm-tbl pm-confirm-info-tbl"><tbody>' +
                  infoRows.map((r) => '<tr><th scope="row">' + esc(r[0]) + '</th><td>' + esc(r[1]) + '</td></tr>').join('') +
                '</tbody></table></div>' +
              '</section>' +
              '<section class="pm-confirm-panel pm-confirm-panel-summary" aria-labelledby="pm-confirm-summary-title">' +
                '<div class="pm-confirm-panel-head"><h2 id="pm-confirm-summary-title">Ringkasan Item Peminjaman</h2></div>' +
                '<div class="pm-scroll"><table class="pm-tbl pm-confirm-items-tbl"><thead><tr><th>Paket / Alat / Bahan</th><th class="r">Jml</th><th>Status</th></tr></thead><tbody>' +
                  itemRows.join('') +
                '</tbody></table></div>' +
                '<div class="pm-confirm-totals">' +
                  '<div class="pm-confirm-subtotals">' +
                    '<div class="pm-total"><span>Total alat</span><span>' + t.alatK + ' jenis (' + t.alatU + ' unit)</span></div>' +
                    '<div class="pm-total"><span>Total bahan</span><span>' + t.bahanK + ' jenis (' + t.bahanU + ' unit)</span></div>' +
                  '</div>' +
                  '<div class="pm-confirm-grand">' +
                    '<div class="pm-total pm-total-grand"><span>Total keseluruhan</span><span>' + t.k + ' jenis (' + t.u + ' unit)</span></div>' +
                  '</div>' +
                '</div>' +
              '</section>' +
            '</div>' +
            '<div class="pm-confirm-actions">' +
              '<button type="button" class="pm-btn out" id="pm-edit-form" ' + (pm.isSubmitting ? 'disabled' : '') + '>Ubah Pengajuan</button>' +
              '<button type="button" class="pm-btn" id="pm-confirm-submit" ' + (pm.isSubmitting ? 'disabled' : '') + '>' + (pm.isSubmitting ? 'Mengirim Pengajuan...' : 'Konfirmasi &amp; Kirim Pengajuan') + '</button>' +
            '</div>' +
          '</div>' +
        '</main>';
      };

      const submitRealForm = () => {
        if (pm.isSubmitting) return;
        const problem = stockProblem();
        if (problem) {
          pm.alert = problem;
          pm.step = 'katalog';
          render();
          return;
        }

        pm.isSubmitting = true;
        const submitBtn = document.getElementById('pm-confirm-submit');
        const editBtn = document.getElementById('pm-edit-form');
        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.textContent = 'Mengirim Pengajuan...';
        }
        if (editBtn) editBtn.disabled = true;

        const addHidden = (name, value) => {
          if (value === null || value === undefined || value === '') return;
          const inp = document.createElement('input');
          inp.type = 'hidden';
          inp.name = name;
          inp.value = String(value);
          realInputs.appendChild(inp);
        };

        realInputs.innerHTML = '';
        Object.entries(pm.F).forEach(([k, v]) => {
          if (k === 'tanggal_rencana_kembali' && pm.F.jenis_peminjaman === JENIS_OPTIONS[0]) {
            addHidden(k, pm.F.tanggal_pinjam);
          } else {
            addHidden(k, v);
          }
        });

        let idx = 0;
        Object.entries(pm.pk).forEach(([id, qty]) => {
          if (!qty) return;
          addHidden('paket[' + idx + '][paket_praktikum_id]', id);
          addHidden('paket[' + idx + '][jumlah_paket]', qty);
          idx++;
        });

        idx = 0;
        Object.entries(pm.alatUnits).forEach(([jenisId, unitIds]) => {
          if (!Array.isArray(unitIds) || !unitIds.length) return;
          unitIds.forEach((unitId) => {
            addHidden('alat[' + idx + '][jenis_alat_id]', jenisId);
            addHidden('alat[' + idx + '][unit_alat_id]', unitId);
            addHidden('alat[' + idx + '][jumlah]', 1);
            idx++;
          });
        });

        idx = 0;
        Object.entries(pm.bahan).forEach(([id, qty]) => {
          if (!qty) return;
          addHidden('bahan[' + idx + '][bahan_habis_pakai_id]', id);
          addHidden('bahan[' + idx + '][jumlah]', qty);
          idx++;
        });

        realForm.submit();
      };

      const syncFieldsFromDom = () => {
        appEl.querySelectorAll('[data-pm-field]').forEach((el) => {
          const key = el.getAttribute('data-pm-field');
          if (!key) return;
          pm.F[key] = key === 'kelas_prodi' ? el.value.toUpperCase() : el.value;
        });
      };

      let nimLookupTimer = null;
      let nimLookupSeq = 0;

      const lookupNimIdentity = (rawNim) => {
        const nim = String(rawNim || '').trim();
        const noticeEl = document.getElementById('pm-nim-notice');
        if (nim.length < 3) {
          pm.nimNotice = '';
          pm.nimNoticeTone = '';
          if (noticeEl) {
            noticeEl.textContent = 'Jika NIM / NIP pernah meminjam, nama dan kelas otomatis terisi.';
            noticeEl.className = 'pm-nim-hint';
          }
          return;
        }

        const seq = ++nimLookupSeq;
        fetch(LOOKUP_NIM_URL + '?nim=' + encodeURIComponent(nim), {
          headers: { Accept: 'application/json' },
        })
          .then((res) => {
            if (!res.ok) throw new Error('Lookup failed');
            return res.json();
          })
          .then((data) => {
            if (seq !== nimLookupSeq || pm.step !== 'identitas') return;
            const liveNotice = document.getElementById('pm-nim-notice');
            if (data && data.found) {
              const upperKelas = String(data.kelas_prodi || '').toUpperCase();
              pm.F.nama_peminjam = data.nama_peminjam || '';
              pm.F.kelas_prodi = upperKelas;
              delete pm.errs.nama_peminjam;
              delete pm.errs.kelas_prodi;

              const namaInput = document.getElementById('pm_f_nama_peminjam');
              const kelasInput = document.getElementById('pm_f_kelas_prodi');
              if (namaInput) {
                namaInput.value = pm.F.nama_peminjam;
                namaInput.closest('.pm-fld')?.classList.remove('err');
              }
              if (kelasInput) {
                kelasInput.value = pm.F.kelas_prodi;
                kelasInput.closest('.pm-fld')?.classList.remove('err');
              }

              pm.nimNotice = 'Data ditemukan otomatis untuk ' + data.nim_nip + ' (nama & kelas terisi).';
              pm.nimNoticeTone = 'ok';
              if (liveNotice) {
                liveNotice.textContent = pm.nimNotice;
                liveNotice.className = 'pm-nim-hint is-found';
              }
            } else {
              pm.nimNotice = '';
              pm.nimNoticeTone = '';
              if (liveNotice) {
                liveNotice.textContent = 'Jika NIM / NIP pernah meminjam, nama dan kelas otomatis terisi.';
                liveNotice.className = 'pm-nim-hint';
              }
            }
          })
          .catch(() => {
            if (seq !== nimLookupSeq || pm.step !== 'identitas') return;
            const liveNotice = document.getElementById('pm-nim-notice');
            pm.nimNotice = 'Gagal memeriksa NIM otomatis; silakan isi nama dan kelas secara manual.';
            pm.nimNoticeTone = '';
            if (liveNotice) {
              liveNotice.textContent = pm.nimNotice;
              liveNotice.className = 'pm-nim-hint';
            }
          });
      };

      const render = (keepSearchFocus = false) => {
        syncStepPills();
        if (pm.step === 'identitas') appEl.innerHTML = renderIdentitas();
        else if (pm.step === 'katalog') appEl.innerHTML = renderKatalog();
        else if (pm.step === 'keranjang') appEl.innerHTML = renderKeranjang();
        else if (pm.step === 'form') appEl.innerHTML = renderFormJadwal();
        else appEl.innerHTML = renderKonfirmasi();

        appEl.querySelectorAll('[data-pm-field]').forEach((el) => {
          const key = el.getAttribute('data-pm-field');
          const syncField = () => {
            if (key === 'kelas_prodi') {
              const start = el.selectionStart;
              const end = el.selectionEnd;
              const upper = el.value.toUpperCase();
              if (el.value !== upper) {
                el.value = upper;
                if (start !== null && end !== null) {
                  el.setSelectionRange(start, end);
                }
              }
              pm.F[key] = upper;
            } else {
              pm.F[key] = el.value;
            }
            delete pm.errs[key];
          };
          el.addEventListener('input', syncField);
          el.addEventListener('change', syncField);
        });

        if (pm.step === 'identitas') {
          const nimInput = document.getElementById('pm_f_nim_nip');
          if (nimInput) {
            nimInput.addEventListener('input', () => {
              clearTimeout(nimLookupTimer);
              nimLookupTimer = setTimeout(() => lookupNimIdentity(nimInput.value), 220);
            });
            nimInput.addEventListener('change', () => {
              clearTimeout(nimLookupTimer);
              lookupNimIdentity(nimInput.value);
            });
          }

          document.getElementById('pm-identity-form')?.addEventListener('submit', (e) => {
            e.preventDefault();
            syncFieldsFromDom();
            pm.F.kelas_prodi = String(pm.F.kelas_prodi || '').toUpperCase();
            const errs = {};
            if (!pm.F.nama_peminjam.trim()) errs.nama_peminjam = 'Wajib diisi';
            if (!pm.F.nim_nip.trim()) errs.nim_nip = 'Wajib diisi';
            if (!pm.F.kelas_prodi.trim()) errs.kelas_prodi = 'Wajib diisi';
            pm.errs = errs;
            if (Object.keys(errs).length) {
              render();
              return;
            }
            pm.step = 'katalog';
            render();
            window.scrollTo(0, 0);
          });
        }

        if (pm.step === 'katalog' || pm.step === 'keranjang') {
          const searchEl = document.getElementById('pm-search-input');
          if (searchEl) {
            searchEl.addEventListener('input', (e) => {
              pm.q = e.target.value;
              render(true);
            });
            if (keepSearchFocus) {
              searchEl.focus();
              searchEl.setSelectionRange(searchEl.value.length, searchEl.value.length);
            }
          }

          document.getElementById('pm-edit-identity')?.addEventListener('click', () => {
            pm.step = 'identitas';
            render();
            window.scrollTo(0, 0);
          });

          document.getElementById('pm-reset-search')?.addEventListener('click', () => {
            pm.q = '';
            pm.filter = 'Semua';
            render();
          });

          appEl.querySelectorAll('[data-pm-chip]').forEach((btn) => {
            btn.addEventListener('click', () => {
              pm.filter = btn.getAttribute('data-pm-chip');
              render();
            });
          });

          appEl.querySelectorAll('[data-detail-pkg]').forEach((btn) => {
            btn.addEventListener('click', () => {
              const p = paketMap[btn.getAttribute('data-detail-pkg')];
              if (!p) return;
              const rows = p.komponen.map((k) => {
                const kat = k.tipe_item === 'bahan' ? 'Bahan (' + k.sifat + ')' : 'Alat';
                const img = k.gambar_url ? '<img src="' + esc(k.gambar_url) + '" alt="' + esc(k.nama) + '" class="item-thumb-sm" />' : '';
                return '<tr><td><div class="item-media-row">' + img + '<span>' + esc(k.nama) + '</span></div></td><td>' + esc(kat) + '</td><td>' + esc(k.spesifikasi) + '</td><td class="r">' + k.jumlah + ' ' + esc(k.satuan) + '</td></tr>';
              }).join('');
              const previewImg = p.gambar_url
                ? '<img src="' + esc(p.gambar_url) + '" alt="' + esc(p.nama) + '" class="pm-modal-thumb" />'
                : '';
              openModal(
                'Isi ' + p.nama,
                previewImg +
                '<p class="pm-muted" style="margin:0 0 10px;">' + esc(p.deskripsi || p.keterangan) + '</p>' +
                '<div class="pm-scroll"><table class="pm-tbl"><thead><tr><th>Alat / Bahan</th><th>Kategori</th><th>Spesifikasi</th><th class="r">Jml</th></tr></thead><tbody>' + rows + '</tbody></table></div>',
                '<button type="button" class="pm-btn out sm" id="pm-modal-cancel">Tutup</button>' +
                '<button type="button" class="pm-btn sm" id="pm-modal-add" ' + (!canAddPaket(p) ? 'disabled' : '') + '>Tambah Paket</button>'
              );
              document.getElementById('pm-modal-cancel')?.addEventListener('click', closeModal);
              document.getElementById('pm-modal-add')?.addEventListener('click', () => {
                if (canAddPaket(p)) {
                  pm.pk[String(p.id)] = (pm.pk[String(p.id)] || 0) + 1;
                  pm.lastAddedKey = 'pkg:' + p.id;
                  pm.lastAddedLabel = p.nama + ' (' + pm.pk[String(p.id)] + ' paket)';
                  pm.alert = '';
                  closeModal();
                  render();
                }
              });
            });
          });

          appEl.querySelectorAll('[data-add-pkg], [data-inc-pkg]').forEach((btn) => {
            btn.addEventListener('click', () => {
              const id = btn.getAttribute('data-add-pkg') || btn.getAttribute('data-inc-pkg');
              const p = paketMap[id];
              if (p && canAddPaket(p)) {
                pm.pk[id] = (pm.pk[id] || 0) + 1;
                pm.lastAddedKey = 'pkg:' + id;
                pm.lastAddedLabel = p.nama + ' (' + pm.pk[id] + ' paket)';
                pm.alert = '';
                render();
              }
            });
          });

          appEl.querySelectorAll('[data-dec-pkg]').forEach((btn) => {
            btn.addEventListener('click', () => {
              const id = btn.getAttribute('data-dec-pkg');
              const next = (pm.pk[id] || 0) - 1;
              if (next > 0) pm.pk[id] = next;
              else {
                delete pm.pk[id];
                if (pm.lastAddedKey === 'pkg:' + id) {
                  pm.lastAddedKey = '';
                  pm.lastAddedLabel = '';
                }
              }
              pm.alert = '';
              render();
            });
          });

          appEl.querySelectorAll('[data-del-pkg]').forEach((btn) => {
            btn.addEventListener('click', () => {
              const id = btn.getAttribute('data-del-pkg');
              delete pm.pk[id];
              if (pm.lastAddedKey === 'pkg:' + id) {
                pm.lastAddedKey = '';
                pm.lastAddedLabel = '';
              }
              pm.alert = '';
              render();
            });
          });

          appEl.querySelectorAll('[data-toggle-pkg]').forEach((btn) => {
            btn.addEventListener('click', () => {
              const id = btn.getAttribute('data-toggle-pkg');
              pm.openPkg[id] = !pm.openPkg[id];
              render();
            });
          });

          const openUnitPicker = (jenisId) => {
            const a = alatMap[String(jenisId)];
            if (!a) return;
            const maxAllowed = maxPickableAlat(a);
            const reservedPkg = paketDemandAlat(a.id);
            const draft = new Set(selectedUnitIds(a.id).map(String));
            let modalErr = '';

            const renderUnitModal = () => {
              const prevGridScroll = modalBody.querySelector('.pm-unit-grid')?.scrollTop || 0;
              const unitCards = (a.units || []).map((u) => {
                const uid = String(u.id);
                const isSel = draft.has(uid);
                const disabled = !u.tersedia;
                const statusBadge = disabled
                  ? '<span class="pm-badge pm-b-bad">' + esc(u.kondisi === 'Rusak' ? 'Rusak' : u.status) + '</span>'
                  : (isSel ? '<span class="pm-badge pm-b-selected">&#10003; Dipilih</span>' : '<span class="pm-badge pm-b-avail">Tersedia</span>');
                return '<button type="button" class="pm-unit-card' + (isSel ? ' selected' : '') + (disabled ? ' is-disabled' : '') + '" data-toggle-unit-card="' + esc(uid) + '" ' + (disabled ? 'disabled' : '') + '>' +
                  '<img src="' + esc(u.gambar_url) + '" alt="' + esc(u.kode_inventaris) + '" class="pm-unit-thumb" />' +
                  '<div class="pm-unit-meta">' +
                    '<div class="pm-unit-head"><strong>' + esc(u.kode_inventaris) + '</strong>' + statusBadge + '</div>' +
                    '<div class="pm-unit-brand">Merek: ' + esc(u.merek) + '</div>' +
                    '<div class="pm-note">Spesifikasi: ' + esc(a.spesifikasi || '-') + '</div>' +
                    '<div class="pm-note">Lokasi: ' + esc(u.lokasi) + '</div>' +
                    (u.catatan ? '<div class="pm-note">' + esc(u.catatan) + '</div>' : '') +
                  '</div>' +
                '</button>';
              }).join('');

              const pkgNote = reservedPkg > 0
                ? ' · ' + reservedPkg + ' unit sudah dialokasikan untuk paket terpilih'
                : '';

              openModal(
                'Pilih Unit · ' + a.nama,
                '<p class="pm-muted" style="margin:0 0 6px;">' + esc(a.spesifikasi) + '</p>' +
                '<div class="pm-unit-summary">Dipilih <strong>' + draft.size + '</strong> dari maks <strong>' + maxAllowed + '</strong> unit tersedia' + esc(pkgNote) + '</div>' +
                (modalErr ? '<div class="pm-alert" role="alert" style="margin-bottom:10px;">' + esc(modalErr) + '</div>' : '') +
                '<div class="pm-unit-grid">' + (unitCards || '<p class="pm-empty">Belum ada unit terdaftar untuk alat ini.</p>') + '</div>',
                '<button type="button" class="pm-btn out sm" id="pm-unit-reset">Reset</button>' +
                '<button type="button" class="pm-btn out sm" id="pm-unit-cancel">Batal</button>' +
                '<button type="button" class="pm-btn sm" id="pm-unit-save">Simpan Pilihan (' + draft.size + ')</button>',
                true
              );

              const nextGrid = modalBody.querySelector('.pm-unit-grid');
              if (nextGrid && prevGridScroll > 0) nextGrid.scrollTop = prevGridScroll;

              modalBody.querySelectorAll('[data-toggle-unit-card]').forEach((card) => {
                card.addEventListener('click', () => {
                  const uid = card.getAttribute('data-toggle-unit-card');
                  modalErr = '';
                  if (draft.has(uid)) {
                    draft.delete(uid);
                  } else {
                    if (draft.size >= maxAllowed) {
                      modalErr = 'Maksimal ' + maxAllowed + ' unit tersedia dapat dipilih untuk alat ini.';
                    } else {
                      draft.add(uid);
                    }
                  }
                  renderUnitModal();
                });
              });

              document.getElementById('pm-unit-reset')?.addEventListener('click', () => {
                draft.clear();
                modalErr = '';
                renderUnitModal();
              });
              document.getElementById('pm-unit-cancel')?.addEventListener('click', closeModal);
              document.getElementById('pm-unit-save')?.addEventListener('click', () => {
                const picked = Array.from(draft);
                if (picked.length) {
                  pm.alatUnits[String(a.id)] = picked;
                  pm.lastAddedKey = 'alat:' + a.id;
                  pm.lastAddedLabel = a.nama + ' (' + picked.length + ' unit)';
                } else {
                  delete pm.alatUnits[String(a.id)];
                  if (pm.lastAddedKey === 'alat:' + a.id) {
                    pm.lastAddedKey = '';
                    pm.lastAddedLabel = '';
                  }
                }
                pm.alert = '';
                closeModal();
                render();
              });
            };

            renderUnitModal();
          };

          appEl.querySelectorAll('[data-pick-alat]').forEach((btn) => {
            btn.addEventListener('click', () => {
              openUnitPicker(btn.getAttribute('data-pick-alat'));
            });
          });

          appEl.querySelectorAll('[data-remove-unit-id]').forEach((btn) => {
            btn.addEventListener('click', () => {
              const jenisId = btn.getAttribute('data-remove-unit-jenis');
              const uid = btn.getAttribute('data-remove-unit-id');
              const next = selectedUnitIds(jenisId).filter((id) => String(id) !== String(uid));
              if (next.length) pm.alatUnits[String(jenisId)] = next;
              else delete pm.alatUnits[String(jenisId)];
              if (!next.length && pm.lastAddedKey === 'alat:' + jenisId) {
                pm.lastAddedKey = '';
                pm.lastAddedLabel = '';
              }
              pm.alert = '';
              render();
            });
          });

          appEl.querySelectorAll('[data-del-alat]').forEach((btn) => {
            btn.addEventListener('click', () => {
              const id = btn.getAttribute('data-del-alat');
              delete pm.alatUnits[id];
              if (pm.lastAddedKey === 'alat:' + id) {
                pm.lastAddedKey = '';
                pm.lastAddedLabel = '';
              }
              pm.alert = '';
              render();
            });
          });

          appEl.querySelectorAll('[data-inc-bahan]').forEach((btn) => {
            btn.addEventListener('click', () => {
              const id = btn.getAttribute('data-inc-bahan');
              const b = bahanMap[id];
              if (b && demandBahan(id) < b.stok) {
                pm.bahan[id] = (pm.bahan[id] || 0) + 1;
                pm.lastAddedKey = 'bahan:' + id;
                pm.lastAddedLabel = b.nama + ' (' + pm.bahan[id] + ' ' + b.satuan + ')';
                pm.alert = '';
                render();
              }
            });
          });

          appEl.querySelectorAll('[data-dec-bahan]').forEach((btn) => {
            btn.addEventListener('click', () => {
              const id = btn.getAttribute('data-dec-bahan');
              const next = (pm.bahan[id] || 0) - 1;
              if (next > 0) pm.bahan[id] = next;
              else {
                delete pm.bahan[id];
                if (pm.lastAddedKey === 'bahan:' + id) {
                  pm.lastAddedKey = '';
                  pm.lastAddedLabel = '';
                }
              }
              pm.alert = '';
              render();
            });
          });

          appEl.querySelectorAll('[data-del-bahan]').forEach((btn) => {
            btn.addEventListener('click', () => {
              const id = btn.getAttribute('data-del-bahan');
              delete pm.bahan[id];
              if (pm.lastAddedKey === 'bahan:' + id) {
                pm.lastAddedKey = '';
                pm.lastAddedLabel = '';
              }
              pm.alert = '';
              render();
            });
          });

          const proceedToSchedule = () => {
            if (!totals().u) return;
            const problem = stockProblem();
            if (problem) {
              pm.alert = problem;
              if (pm.step === 'katalog' && window.matchMedia('(max-width: 767px)').matches) {
                pm.step = 'keranjang';
              }
              render();
              document.getElementById('pm-cart')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
              return;
            }
            pm.alert = '';
            pm.step = 'form';
            render();
            window.scrollTo(0, 0);
          };

          document.getElementById('pm-cart-submit')?.addEventListener('click', proceedToSchedule);
          document.getElementById('pm-mobile-next')?.addEventListener('click', proceedToSchedule);
          document.getElementById('pm-mobile-cart-jump')?.addEventListener('click', () => {
            pm.step = 'keranjang';
            render();
            window.scrollTo(0, 0);
          });
          document.getElementById('pm-cart-back-katalog')?.addEventListener('click', () => {
            pm.step = 'katalog';
            render();
            window.scrollTo(0, 0);
          });

          const freshLine = appEl.querySelector('.pm-cart-line.is-fresh');
          if (freshLine) {
            freshLine.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
          }
        }

        if (pm.step === 'form') {
          appEl.querySelectorAll('input[name="pm_jenis_radio"]').forEach((radio) => {
            radio.addEventListener('change', () => {
              pm.F.jenis_peminjaman = radio.value;
              delete pm.errs.jenis_peminjaman;
              render();
            });
          });

          appEl.querySelectorAll('input[name="pm_sesi_radio"]').forEach((radio) => {
            radio.addEventListener('change', () => {
              pm.F.sesi = radio.value;
              delete pm.errs.sesi;
              const fld = radio.closest('.pm-fld');
              fld?.classList.remove('err');
              fld?.querySelector('.pm-err-msg')?.remove();
              appEl.querySelectorAll('input[name="pm_sesi_radio"]').forEach((r) => {
                r.closest('.pm-rcard')?.classList.toggle('sel', r.checked);
              });
            });
          });

          document.getElementById('pm-back-katalog')?.addEventListener('click', () => {
            pm.step = 'katalog';
            render();
            window.scrollTo(0, 0);
          });

          document.getElementById('pm-schedule-form')?.addEventListener('submit', (e) => {
            e.preventDefault();
            syncFieldsFromDom();
            const F = pm.F;
            const errs = {};
            const jIdx = JENIS_OPTIONS.indexOf(F.jenis_peminjaman);
            if (jIdx < 0) errs.jenis_peminjaman = 'Pilih jenis peminjaman';
            else {
              if (!F.tanggal_pinjam) errs.tanggal_pinjam = 'Wajib diisi';
              if (!F.waktu_mulai) errs.waktu_mulai = 'Wajib diisi';
              if (!F.waktu_rencana_kembali) errs.waktu_rencana_kembali = 'Wajib diisi';
              if (jIdx === 0 && !F.sesi) errs.sesi = 'Wajib diisi';
              if (jIdx === 1) {
                if (!F.tujuan_lokasi.trim()) errs.tujuan_lokasi = 'Wajib diisi';
                if (!F.penanggung_jawab.trim()) errs.penanggung_jawab = 'Wajib diisi';
                if (!F.tanggal_rencana_kembali) errs.tanggal_rencana_kembali = 'Wajib diisi';
              }
              if (jIdx === 2) {
                if (!F.laboratorium_peminjam.trim()) errs.laboratorium_peminjam = 'Wajib diisi';
                if (!F.penanggung_jawab.trim()) errs.penanggung_jawab = 'Wajib diisi';
                if (!F.tujuan_lokasi.trim()) errs.tujuan_lokasi = 'Wajib diisi';
                if (!F.tanggal_rencana_kembali) errs.tanggal_rencana_kembali = 'Wajib diisi';
              }
              if (F.tanggal_pinjam && F.tanggal_pinjam < TODAY) errs.tanggal_pinjam = 'Tidak boleh sebelum hari ini';
              if (jIdx > 0 && F.tanggal_pinjam && F.tanggal_rencana_kembali && F.tanggal_rencana_kembali < F.tanggal_pinjam) {
                errs.tanggal_rencana_kembali = 'Tidak boleh sebelum tanggal peminjaman';
              }
              const sameDay = jIdx === 0 || F.tanggal_pinjam === F.tanggal_rencana_kembali;
              if (sameDay && F.waktu_mulai && F.waktu_rencana_kembali && F.waktu_rencana_kembali <= F.waktu_mulai) {
                errs.waktu_rencana_kembali = 'Harus setelah waktu peminjaman';
              }
            }

            pm.errs = errs;
            pm.alert = stockProblem();
            if (!totals().u) pm.alert = 'Pilih paket, alat, atau bahan di Katalog terlebih dahulu.';
            if (Object.keys(errs).length || pm.alert) {
              render();
              return;
            }
            pm.step = 'konfirmasi';
            render();
            window.scrollTo(0, 0);
          });
        }

        if (pm.step === 'konfirmasi') {
          document.getElementById('pm-edit-form')?.addEventListener('click', () => {
            pm.step = 'form';
            render();
            window.scrollTo(0, 0);
          });
          document.getElementById('pm-confirm-submit')?.addEventListener('click', submitRealForm);
        }
      };

      cartShortcut?.addEventListener('click', () => {
        if (window.matchMedia('(max-width: 767px)').matches) {
          pm.step = 'keranjang';
          render();
          window.scrollTo(0, 0);
          return;
        }
        document.getElementById('pm-cart')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });

      const mobileMq = window.matchMedia('(max-width: 767px)');
      mobileMq.addEventListener?.('change', (e) => {
        if (!e.matches && pm.step === 'keranjang') {
          pm.step = 'katalog';
          render();
        }
      });

      render();
    })();
  </script>
@endpush
