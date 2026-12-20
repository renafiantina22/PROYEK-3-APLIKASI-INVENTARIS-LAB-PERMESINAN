@extends('layouts.app')

@section('title', 'Persetujuan Peminjaman')
@section('page_title', 'Persetujuan Peminjaman')

@section('content')
  <div class="stack-16">
    <p class="meta-note">
      Klik permintaan untuk meninjau rincian item, melakukan pemeriksaan awal, dan menyerahkan unit. Setelah disetujui, status langsung <strong>Aktif</strong> dan stok tersedia berkurang.
    </p>

    @if ($errors->any())
      <div class="inline-alert inline-alert-danger" role="alert">
        <strong>Periksa input:</strong> <span>{{ $errors->first() }}</span>
      </div>
    @endif

    <form method="GET" action="{{ route('persetujuan.index') }}" class="card" style="padding:14px 18px;">
      <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <input
          type="text"
          name="q"
          class="input"
          style="flex:1; min-width:220px;"
          value="{{ $query }}"
          placeholder="Cari kode peminjaman, nama peminjam, NIM/NIP, kelompok, atau mata kuliah..."
        />
        <button type="submit" class="btn btn-outline btn-sm">Cari</button>
        @if ($query !== '')
          <a href="{{ route('persetujuan.index') }}" class="btn btn-outline btn-sm">Reset</a>
        @endif
      </div>
    </form>

    @forelse ($pengajuanList as $loan)
      @php
        $eval = $stockEvaluations[$loan->id] ?? ['has_shortage' => false, 'items' => []];
        $hasShortage = $eval['has_shortage'];
        $isOpen = $openId === $loan->id;
      @endphp

      <section class="card approval-card {{ $isOpen ? 'open' : '' }}" data-approval-card="{{ $loan->id }}">
        <button type="button" class="approval-header" data-toggle-card="{{ $loan->id }}" aria-expanded="{{ $isOpen ? 'true' : 'false' }}">
          <div class="approval-header-left">
            <span class="approval-chevron" aria-hidden="true">&#9654;</span>
            <div>
              <strong>{{ $loan->kode_peminjaman }} · {{ $loan->nama_peminjam }} ({{ $loan->nim_nip }})</strong>
              <div class="explorer-subtext">
                {{ $loan->nama_kelompok ?: 'Individu' }} · {{ $loan->jenis_peminjaman }} · {{ $loan->tanggal_pinjam->format('d/m/Y') }} {{ substr($loan->waktu_mulai, 0, 5) }} · {{ $loan->rincian->count() }} item
              </div>
            </div>
          </div>
          <div class="approval-header-right">
            <span class="badge {{ $hasShortage ? 'badge-danger' : 'badge-ok' }}">
              {{ $hasShortage ? 'Stok kurang' : 'Tersedia' }}
            </span>
            <span class="approval-action-pill" data-card-pill="{{ $loan->id }}">{{ $isOpen ? 'Tutup' : 'Detail' }}</span>
          </div>
        </button>

        <div class="approval-body {{ $isOpen ? '' : 'hidden' }}" data-card-body="{{ $loan->id }}">
          <div class="approval-meta-grid">
            <div><span>Kelas / Prodi</span><strong>{{ $loan->kelas_prodi }}</strong></div>
            <div><span>Mata Kuliah / Kegiatan</span><strong>{{ $loan->mata_kuliah ?: '-' }}</strong></div>
            <div><span>Dosen Pengampu</span><strong>{{ $loan->dosen_pengampu ?: '-' }}</strong></div>
            <div><span>Jadwal Peminjaman</span><strong>{{ $loan->tanggal_pinjam->format('d/m/Y') }} {{ substr($loan->waktu_mulai, 0, 5) }}</strong></div>
            <div><span>Batas Kembali</span><strong>{{ $loan->tanggal_rencana_kembali->format('d/m/Y') }} {{ substr($loan->waktu_rencana_kembali, 0, 5) }}</strong></div>
            <div><span>Terminal</span><strong>{{ $loan->peminjam?->identitas_terminal ?: '-' }}</strong></div>
            @if ($loan->sesi)
              <div><span>Sesi</span><strong>{{ $loan->sesi }}</strong></div>
            @endif
            @if ($loan->tujuan_lokasi)
              <div><span>Tujuan / Lokasi</span><strong>{{ $loan->tujuan_lokasi }}</strong></div>
            @endif
            @if ($loan->penanggung_jawab)
              <div><span>Penanggung Jawab</span><strong>{{ $loan->penanggung_jawab }}</strong></div>
            @endif
            @if ($loan->laboratorium_peminjam)
              <div><span>Lab Peminjam</span><strong>{{ $loan->laboratorium_peminjam }}</strong></div>
            @endif
            @if ($loan->info_surat)
              <div><span>Info Surat</span><strong>{{ $loan->info_surat }}</strong></div>
            @endif
            @if ($loan->jaminan)
              <div><span>Jaminan</span><strong>{{ $loan->jaminan }}</strong></div>
            @endif
            @if ($loan->catatan)
              <div><span>Catatan</span><strong>{{ $loan->catatan }}</strong></div>
            @endif
          </div>

          @if ($loan->pilihanPaket->isNotEmpty())
            <div style="margin-bottom:10px; display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
              <span class="meta-note">Paket dipilih:</span>
              @foreach ($loan->pilihanPaket as $pp)
                <span class="badge badge-info">{{ $pp->paketPraktikum?->nama }} ×{{ $pp->jumlah_paket }}</span>
              @endforeach
            </div>
          @endif

          <div class="table-wrap" style="background:var(--color-surface); border:1px solid var(--color-border); border-radius:var(--radius-md);">
            <table>
              <thead>
                <tr>
                  <th>Item</th>
                  <th>Jenis / Asal</th>
                  <th>Diminta</th>
                  <th>Stok Tersedia</th>
                  <th>Status</th>
                  <th>Aksi Item</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($loan->rincian as $item)
                  @php
                    $st = $eval['items'][$item->id] ?? ['tersedia' => 0, 'kurang' => true, 'units' => collect()];
                    $thumbUrl = $itemGambarMap[$item->id] ?? null;
                  @endphp
                  <tr>
                    <td>
                      <div class="item-media-row">
                        @if ($thumbUrl)
                          <img src="{{ $thumbUrl }}" alt="{{ $item->tipe_item === 'alat' ? $item->jenisAlat?->nama : $item->bahanHabisPakai?->nama }}" class="item-thumb-sm" />
                        @endif
                        <div>
                          @if ($item->tipe_item === 'alat')
                            <strong>{{ $item->jenisAlat?->nama }}</strong>
                            <div class="explorer-subtext">{{ $item->jenisAlat?->spesifikasi ?: '-' }}</div>
                            @if ($item->unitAlat)
                              <div class="explorer-subtext">
                                <span class="badge {{ ($st['requested_available'] ?? true) ? 'badge-info' : 'badge-warn' }}">
                                  Unit diminta: {{ $item->unitAlat->kode_inventaris }}{{ $item->unitAlat->merek ? ' · ' . $item->unitAlat->merek : '' }}{{ ! ($st['requested_available'] ?? true) ? ' (tidak tersedia)' : '' }}
                                </span>
                              </div>
                            @endif
                          @else
                            <strong>{{ $item->bahanHabisPakai?->nama }}</strong>
                            <div class="explorer-subtext">{{ $item->bahanHabisPakai?->spesifikasi ?: '-' }}</div>
                          @endif
                        </div>
                      </div>
                    </td>
                    <td>
                      @if ($item->tipe_item === 'alat')
                        <span class="badge badge-info">Alat</span>
                      @else
                        <span class="badge {{ $item->bahanHabisPakai?->sifat === 'Pakai ulang' ? 'badge-cyan' : 'badge-warn' }}">
                          {{ $item->bahanHabisPakai?->sifat ?? 'Bahan' }}
                        </span>
                      @endif
                      @if ($item->pilihanPaket?->paketPraktikum)
                        <div class="explorer-subtext">Dari {{ $item->pilihanPaket->paketPraktikum->nama }}</div>
                      @endif
                    </td>
                    <td>
                      {{ $item->jumlah }} {{ $item->tipe_item === 'alat' ? 'unit' : ($item->bahanHabisPakai?->satuan ?? '') }}
                    </td>
                    <td>
                      {{ $st['tersedia'] }} {{ $item->tipe_item === 'alat' ? 'unit' : ($item->bahanHabisPakai?->satuan ?? '') }}
                    </td>
                    <td>
                      <span class="badge {{ $st['kurang'] ? 'badge-danger' : 'badge-ok' }}">
                        {{ $st['kurang'] ? 'Stok kurang' : 'Tersedia' }}
                      </span>
                    </td>
                    <td>
                      <div class="table-actions">
                        <button type="button" class="btn btn-outline btn-sm" data-toggle-edit-item="{{ $item->id }}">Ubah</button>
                        <form method="POST" action="{{ route('persetujuan.rincian.destroy', [$loan, $item]) }}" onsubmit="return confirm('Hapus item ini dari pengajuan?');">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                  <tr class="hidden" data-edit-row="{{ $item->id }}">
                    <td colspan="6" class="pkg-nested-cell">
                      <form method="POST" action="{{ route('persetujuan.rincian.update', [$loan, $item]) }}" style="display:flex; gap:10px; align-items:end; flex-wrap:wrap;">
                        @csrf
                        @method('PUT')
                        @if ($item->tipe_item === 'alat')
                          <div class="field-group" style="flex:1; min-width:220px;">
                            <label>Ganti Katalog Alat</label>
                            <select name="jenis_alat_id" class="select" required>
                              @foreach ($jenisAlatOptions as $opt)
                                <option value="{{ $opt->id }}" {{ $opt->id === $item->jenis_alat_id ? 'selected' : '' }}>
                                  {{ $opt->nama }} (Tersedia: {{ $opt->tersedia_count }} unit)
                                </option>
                              @endforeach
                            </select>
                          </div>
                          @if ($st['units']->isNotEmpty())
                            <div class="field-group" style="flex:1; min-width:220px;">
                              <label>Unit Spesifik (opsional)</label>
                              <select name="unit_alat_id" class="select">
                                <option value="">— Bebas / tentukan saat serah —</option>
                                @foreach ($st['units'] as $unitOpt)
                                  <option value="{{ $unitOpt->id }}" {{ $unitOpt->id === $item->unit_alat_id ? 'selected' : '' }}>
                                    {{ $unitOpt->kode_inventaris }}{{ $unitOpt->merek ? ' · ' . $unitOpt->merek : '' }}{{ $unitOpt->lokasiLabel() ? ' · ' . $unitOpt->lokasiLabel() : '' }}
                                  </option>
                                @endforeach
                              </select>
                            </div>
                          @endif
                        @endif
                        <div class="field-group" style="width:110px;">
                          <label>Jumlah</label>
                          <input type="number" name="jumlah" min="1" class="input" value="{{ $item->jumlah }}" required />
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Simpan Item</button>
                        <button type="button" class="btn btn-outline btn-sm" data-toggle-edit-item="{{ $item->id }}">Batal</button>
                      </form>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          @if ($hasShortage)
            <div class="inline-alert inline-alert-danger" style="margin-top:12px;" role="alert">
              <strong>Stok belum mencukupi:</strong> <span>Ubah jumlah, ganti alat, atau hapus item yang stoknya kurang sebelum menyetujui.</span>
            </div>
          @endif

          <form method="POST" action="{{ route('persetujuan.approve', $loan) }}" enctype="multipart/form-data" class="card" style="margin-top:12px; padding:14px 16px;">
            @csrf
            <div class="pkg-nested-title" style="margin-bottom:10px;">Pemeriksaan Awal &amp; Serah Unit</div>
            @php
              $alatRincianList = $loan->rincian->where('tipe_item', 'alat')->values();
            @endphp
            @if ($alatRincianList->isNotEmpty())
              <div style="margin-bottom:12px;">
                <div class="meta-note" style="margin-bottom:8px;">Pilih unit fisik yang diserahkan kepada peminjam (bisa disesuaikan merek/kodenya sebelum menyetujui):</div>
                <div class="grid-2">
                  @foreach ($alatRincianList as $alatItem)
                    @php
                      $stAlat = $eval['items'][$alatItem->id] ?? ['units' => collect()];
                      $unitPool = $stAlat['units'] ?? collect();
                      $slotDefaults = $defaultUnitSlots[$loan->id][$alatItem->id] ?? [];
                    @endphp
                    @for ($slotIdx = 0; $slotIdx < $alatItem->jumlah; $slotIdx++)
                      @php
                        $preselectedId = $slotDefaults[$slotIdx] ?? null;
                      @endphp
                      <div class="field-group">
                        <label for="unit-serah-{{ $alatItem->id }}-{{ $slotIdx }}">
                          {{ $alatItem->jenisAlat?->nama }}{{ $alatItem->jumlah > 1 ? ' #' . ($slotIdx + 1) : '' }}
                          @if ($alatItem->unitAlat && $slotIdx === 0)
                            <span class="meta-note">(diminta {{ $alatItem->unitAlat->kode_inventaris }})</span>
                          @elseif ($alatItem->pilihanPaket?->paketPraktikum)
                            <span class="meta-note">({{ $alatItem->pilihanPaket->paketPraktikum->nama }})</span>
                          @endif
                        </label>
                        <select id="unit-serah-{{ $alatItem->id }}-{{ $slotIdx }}" name="unit_pilihan[{{ $alatItem->id }}][]" class="select" {{ $unitPool->isEmpty() ? 'disabled' : '' }}>
                          @forelse ($unitPool as $uOpt)
                            <option value="{{ $uOpt->id }}" {{ (int) $preselectedId === (int) $uOpt->id ? 'selected' : '' }}>
                              {{ $uOpt->kode_inventaris }}{{ $uOpt->merek ? ' · ' . $uOpt->merek : '' }}{{ $uOpt->lokasiLabel() ? ' · ' . $uOpt->lokasiLabel() : '' }}
                            </option>
                          @empty
                            <option value="">Tidak ada unit tersedia</option>
                          @endforelse
                        </select>
                      </div>
                    @endfor
                  @endforeach
                </div>
              </div>
            @endif
            <div class="grid-3" style="margin-bottom:10px;">
              <div class="field-group">
                <label for="kondisi-awal-{{ $loan->id }}">Kondisi Awal Alat</label>
                <select id="kondisi-awal-{{ $loan->id }}" name="kondisi_awal" class="select">
                  <option value="Baik" selected>Baik</option>
                  <option value="Rusak">Rusak</option>
                </select>
              </div>
              <div class="field-group">
                <label for="lengkap-awal-{{ $loan->id }}">Kelengkapan Awal</label>
                <select id="lengkap-awal-{{ $loan->id }}" name="lengkap_awal" class="select">
                  <option value="1" selected>Lengkap</option>
                  <option value="0">Tidak Lengkap</option>
                </select>
              </div>
              <div class="field-group">
                <label for="bersih-awal-{{ $loan->id }}">Kebersihan Awal</label>
                <select id="bersih-awal-{{ $loan->id }}" name="bersih_awal" class="select">
                  <option value="1" selected>Bersih</option>
                  <option value="0">Kurang Bersih</option>
                </select>
              </div>
            </div>
            <div class="grid-2" style="margin-bottom:12px;">
              <div class="field-group">
                <label for="catatan-awal-{{ $loan->id }}">Catatan Serah Terima (opsional)</label>
                <input id="catatan-awal-{{ $loan->id }}" name="catatan_awal" class="input" placeholder="Contoh: Unit sudah dicek bersama peminjam di loket PLP" />
              </div>
              <div class="field-group">
                <label for="gambar-serah-{{ $loan->id }}">Foto Bukti Serah Terima (opsional)</label>
                <input id="gambar-serah-{{ $loan->id }}" type="file" name="gambar_serah" class="input" accept="image/*" />
              </div>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <button type="submit" class="btn btn-primary btn-sm" {{ $hasShortage ? 'disabled' : '' }}>
                Setujui &amp; Serahkan Unit
              </button>
              <button type="button" class="btn btn-danger-outline btn-sm" data-toggle-reject="{{ $loan->id }}">
                Tolak Peminjaman
              </button>
            </div>
          </form>

          <form method="POST" action="{{ route('persetujuan.reject', $loan) }}" class="card hidden" style="margin-top:10px; padding:14px 16px;" data-reject-form="{{ $loan->id }}">
            @csrf
            <div class="pkg-nested-title" style="margin-bottom:8px;">Tolak Pengajuan {{ $loan->kode_peminjaman }}</div>
            <div class="field-group" style="margin-bottom:10px;">
              <label for="alasan-tolak-{{ $loan->id }}">Alasan Penolakan <span class="req-star">*</span></label>
              <textarea id="alasan-tolak-{{ $loan->id }}" name="alasan_tolak" class="textarea" rows="3" placeholder="Contoh: Stok sedang dipakai kelas lain / alat dalam perbaikan..." required></textarea>
            </div>
            <div style="display:flex; gap:8px;">
              <button type="submit" class="btn btn-danger btn-sm">Konfirmasi Tolak</button>
              <button type="button" class="btn btn-outline btn-sm" data-toggle-reject="{{ $loan->id }}">Batal</button>
            </div>
          </form>
        </div>
      </section>
    @empty
      <section class="card">
        <p class="meta-note" style="margin:0;">
          {{ $query !== '' ? 'Tidak ada pengajuan yang cocok dengan pencarian.' : 'Tidak ada permintaan peminjaman yang menunggu persetujuan.' }}
        </p>
      </section>
    @endforelse
  </div>
@endsection

@push('scripts')
  <script>
    (function () {
      document.addEventListener('click', (e) => {
        const cardBtn = e.target.closest('[data-toggle-card]');
        if (cardBtn) {
          const id = cardBtn.getAttribute('data-toggle-card');
          const card = document.querySelector('[data-approval-card="' + id + '"]');
          const body = document.querySelector('[data-card-body="' + id + '"]');
          const pill = document.querySelector('[data-card-pill="' + id + '"]');
          if (!card || !body) return;
          const willOpen = body.classList.contains('hidden');
          body.classList.toggle('hidden', !willOpen);
          card.classList.toggle('open', willOpen);
          cardBtn.setAttribute('aria-expanded', String(willOpen));
          if (pill) pill.textContent = willOpen ? 'Tutup' : 'Detail';
          return;
        }

        const editBtn = e.target.closest('[data-toggle-edit-item]');
        if (editBtn) {
          const itemId = editBtn.getAttribute('data-toggle-edit-item');
          const row = document.querySelector('[data-edit-row="' + itemId + '"]');
          if (row) row.classList.toggle('hidden');
          return;
        }

        const rejectBtn = e.target.closest('[data-toggle-reject]');
        if (rejectBtn) {
          const id = rejectBtn.getAttribute('data-toggle-reject');
          const form = document.querySelector('[data-reject-form="' + id + '"]');
          if (form) form.classList.toggle('hidden');
        }
      });
    })();
  </script>
@endpush
