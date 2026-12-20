@extends('layouts.app')

@section('title', 'Pengembalian')
@section('page_title', 'Pengembalian')

@section('content')
  <div class="stack-16">
    <p class="meta-note">
      Klik transaksi di bawah untuk memeriksa kondisi unit alat dan bahan pakai ulang, lalu selesaikan pengembalian. Unit yang <strong>Baik</strong> otomatis kembali <strong>Tersedia</strong>, sedangkan yang <strong>Rusak</strong> otomatis tercatat ke menu <strong>Kerusakan</strong>.
    </p>

    @if ($errors->any())
      <div class="inline-alert inline-alert-danger" role="alert">
        <strong>Periksa input:</strong> <span>{{ $errors->first() }}</span>
      </div>
    @endif

    <form method="GET" action="{{ route('pengembalian.index') }}" class="card" style="padding:14px 18px;">
      <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <input
          type="text"
          name="q"
          class="input"
          style="flex:1; min-width:220px;"
          value="{{ $query }}"
          placeholder="Cari kode peminjaman, nama peminjam, NIM/NIP, atau kelompok..."
        />
        <button type="submit" class="btn btn-outline btn-sm">Cari</button>
        @if ($query !== '')
          <a href="{{ route('pengembalian.index') }}" class="btn btn-outline btn-sm">Reset</a>
        @endif
      </div>
    </form>

    @forelse ($loans as $loan)
      @php
        $isOpen = $openId === $loan->id;
        $bahanRincian = $loan->rincian->where('tipe_item', 'bahan');
      @endphp

      <section class="card approval-card {{ $isOpen ? 'open' : '' }}" data-ret-card="{{ $loan->id }}">
        <button type="button" class="approval-header" data-toggle-ret="{{ $loan->id }}" aria-expanded="{{ $isOpen ? 'true' : 'false' }}">
          <div class="approval-header-left">
            <span class="approval-chevron" aria-hidden="true">&#9654;</span>
            <div>
              <strong>{{ $loan->kode_peminjaman }} · {{ $loan->nama_peminjam }} ({{ $loan->nim_nip }})</strong>
              <div class="explorer-subtext">
                Batas kembali {{ $loan->tanggal_rencana_kembali->format('d/m/Y') }} {{ substr($loan->waktu_rencana_kembali, 0, 5) }} · {{ $loan->serahUnit->count() }} unit alat · {{ $bahanRincian->count() }} item bahan
              </div>
            </div>
          </div>
          <div class="approval-header-right">
            <span class="badge {{ $loan->status === 'Terlambat' ? 'badge-danger' : 'badge-info' }}">{{ $loan->status }}</span>
            <span class="approval-action-pill" data-ret-pill="{{ $loan->id }}">{{ $isOpen ? 'Tutup' : 'Proses' }}</span>
          </div>
        </button>

        <div class="approval-body {{ $isOpen ? '' : 'hidden' }}" data-ret-body="{{ $loan->id }}">
          <div class="approval-meta-grid">
            <div><span>Peminjam</span><strong>{{ $loan->nama_peminjam }} ({{ $loan->nim_nip }})</strong></div>
            <div><span>Kelas / Prodi</span><strong>{{ $loan->kelas_prodi }}</strong></div>
            <div><span>Jenis Peminjaman</span><strong>{{ $loan->jenis_peminjaman }}</strong></div>
            <div><span>Dosen Pengampu</span><strong>{{ $loan->dosen_pengampu ?: '-' }}</strong></div>
            <div><span>Jadwal Pinjam</span><strong>{{ $loan->tanggal_pinjam->format('d/m/Y') }} {{ substr($loan->waktu_mulai, 0, 5) }}</strong></div>
            <div><span>Batas Kembali</span><strong>{{ $loan->tanggal_rencana_kembali->format('d/m/Y') }} {{ substr($loan->waktu_rencana_kembali, 0, 5) }}</strong></div>
          </div>

          @if ($loan->gambarSerahUrl())
            <div class="loan-photo-grid">
              <div class="loan-photo-card">
                <span>Foto Bukti Serah Terima</span>
                <a href="{{ $loan->gambarSerahUrl() }}" target="_blank" rel="noopener">
                  <img src="{{ $loan->gambarSerahUrl() }}" alt="Foto serah {{ $loan->kode_peminjaman }}" class="item-thumb-preview" />
                </a>
              </div>
            </div>
          @endif

          <form method="POST" action="{{ route('pengembalian.store', $loan) }}" enctype="multipart/form-data" class="stack-16" data-ret-form="{{ $loan->id }}">
            @csrf

            @if ($loan->serahUnit->isNotEmpty())
              <div class="table-wrap" style="background:var(--color-surface); border:1px solid var(--color-border); border-radius:var(--radius-md);">
                <table>
                  <thead>
                    <tr>
                      <th>Unit Alat</th>
                      <th>Kondisi Kembali</th>
                      <th>Lengkap</th>
                      <th>Bersih</th>
                      <th>Catatan Unit</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($loan->serahUnit as $serah)
                      <tr>
                        <td>
                          <div class="item-media-row">
                            @if ($serah->unitAlat?->gambarUrl())
                              <img src="{{ $serah->unitAlat->gambarUrl() }}" alt="{{ $serah->unitAlat?->jenisAlat?->nama }}" class="item-thumb-sm" />
                            @endif
                            <div>
                              <strong>{{ $serah->unitAlat?->jenisAlat?->nama }}</strong>
                              <div class="explorer-subtext">
                                {{ $serah->unitAlat?->kode_inventaris }}
                                @if ($serah->rincianPeminjaman?->pilihanPaket?->paketPraktikum)
                                  · {{ $serah->rincianPeminjaman->pilihanPaket->paketPraktikum->nama }}
                                @endif
                              </div>
                            </div>
                          </div>
                        </td>
                        <td>
                          <select
                            name="unit[{{ $serah->id }}][kondisi_kembali]"
                            class="select"
                            style="min-width:120px;"
                            data-ret-unit-cond="{{ $loan->id }}"
                          >
                            <option value="Baik" selected>Baik</option>
                            <option value="Rusak">Rusak</option>
                            <option value="Hilang">Hilang</option>
                          </select>
                        </td>
                        <td>
                          <select name="unit[{{ $serah->id }}][lengkap]" class="select" style="min-width:90px;">
                            <option value="1" selected>Ya</option>
                            <option value="0">Tidak</option>
                          </select>
                        </td>
                        <td>
                          <select name="unit[{{ $serah->id }}][bersih]" class="select" style="min-width:90px;">
                            <option value="1" selected>Ya</option>
                            <option value="0">Tidak</option>
                          </select>
                        </td>
                        <td>
                          <input
                            type="text"
                            name="unit[{{ $serah->id }}][catatan]"
                            class="input"
                            placeholder="Opsional, mis. bagian rusak"
                          />
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            @endif

            @if ($bahanRincian->isNotEmpty())
              <div class="table-wrap" style="background:var(--color-surface); border:1px solid var(--color-border); border-radius:var(--radius-md);">
                <table>
                  <thead>
                    <tr>
                      <th>Barang / Bahan</th>
                      <th>Dipinjam</th>
                      <th>Kembali</th>
                      <th>Kondisi Kembali</th>
                      <th>Catatan Bahan</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($bahanRincian as $item)
                      @php
                        $bahan = $item->bahanHabisPakai;
                        $isReusable = $bahan && $bahan->sifat === 'Pakai ulang';
                      @endphp
                      <tr>
                        <td>
                          <div class="item-media-row">
                            @if ($bahan?->gambarUrl())
                              <img src="{{ $bahan->gambarUrl() }}" alt="{{ $bahan->nama }}" class="item-thumb-sm" />
                            @endif
                            <div>
                              <strong>{{ $bahan?->nama }}</strong>
                              <div class="explorer-subtext">
                                <span class="badge {{ $isReusable ? 'badge-cyan' : 'badge-warn' }}">{{ $bahan?->sifat ?? 'Sekali habis' }}</span>
                              </div>
                            </div>
                          </div>
                        </td>
                        <td>{{ $item->jumlah }} {{ $bahan?->satuan }}</td>
                        @if (! $isReusable)
                          <td colspan="3" class="meta-note">Sekali habis — tidak perlu dikembalikan (otomatis tercatat habis terpakai)</td>
                        @else
                          <td>
                            <input
                              type="number"
                              name="bahan[{{ $item->id }}][jumlah_kembali]"
                              min="0"
                              max="{{ $item->jumlah }}"
                              value="{{ $item->jumlah }}"
                              class="input"
                              style="width:84px;"
                            />
                          </td>
                          <td>
                            <select
                              name="bahan[{{ $item->id }}][kondisi_kembali]"
                              class="select"
                              style="min-width:170px;"
                              data-ret-bahan-cond="{{ $loan->id }}"
                            >
                              <option value="Kembali, layak pakai" selected>Kembali, layak pakai</option>
                              <option value="Habis / aus terpakai">Habis / aus terpakai</option>
                              <option value="Rusak / patah">Rusak / patah</option>
                            </select>
                          </td>
                          <td>
                            <input
                              type="text"
                              name="bahan[{{ $item->id }}][catatan]"
                              class="input"
                              placeholder="Opsional"
                            />
                          </td>
                        @endif
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            @endif

            <div class="grid-2">
              <div class="field-group">
                <label for="ret-catatan-{{ $loan->id }}">Catatan Pengembalian (opsional)</label>
                <input
                  id="ret-catatan-{{ $loan->id }}"
                  type="text"
                  name="catatan"
                  class="input"
                  placeholder="Catatan kondisi keseluruhan atau tindak lanjut..."
                />
              </div>
              <div class="field-group">
                <label for="ret-gambar-{{ $loan->id }}">Foto Bukti Pengembalian (opsional)</label>
                <input
                  id="ret-gambar-{{ $loan->id }}"
                  type="file"
                  name="gambar"
                  class="input"
                  accept="image/*"
                />
              </div>
            </div>

            <div class="card" style="padding:12px 14px;">
              <div class="pkg-nested-title">Ringkasan Hasil Pemeriksaan</div>
              <div id="ret-summary-{{ $loan->id }}" style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                <span class="badge badge-ok">Lengkap, baik</span>
                <span class="meta-note">Semua alat kembali dalam kondisi baik. Stok tersedia bertambah kembali.</span>
              </div>
            </div>

            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <button type="submit" class="btn btn-primary btn-sm">Selesaikan Pengembalian</button>
              <button type="button" class="btn btn-outline btn-sm" data-toggle-ret="{{ $loan->id }}">Tutup</button>
            </div>
          </form>
        </div>
      </section>
    @empty
      <section class="card">
        <p class="meta-note" style="margin:0;">
          {{ $query !== '' ? 'Tidak ada peminjaman aktif yang cocok dengan pencarian.' : 'Semua peminjaman aktif sudah dikembalikan.' }}
        </p>
      </section>
    @endforelse
  </div>
@endsection

@push('scripts')
  <script>
    (function () {
      document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-toggle-ret]');
        if (!btn) return;
        const id = btn.getAttribute('data-toggle-ret');
        const card = document.querySelector('[data-ret-card="' + id + '"]');
        const body = document.querySelector('[data-ret-body="' + id + '"]');
        const pill = document.querySelector('[data-ret-pill="' + id + '"]');
        if (!card || !body) return;
        const willOpen = body.classList.contains('hidden');
        body.classList.toggle('hidden', !willOpen);
        card.classList.toggle('open', willOpen);
        if (pill) pill.textContent = willOpen ? 'Tutup' : 'Proses';
      });

      const refreshSummary = (loanId) => {
        const box = document.getElementById('ret-summary-' + loanId);
        if (!box) return;
        let hasDamage = false;
        let hasLoss = false;

        document.querySelectorAll('[data-ret-unit-cond="' + loanId + '"]').forEach((sel) => {
          if (sel.value === 'Rusak') hasDamage = true;
          if (sel.value === 'Hilang') hasLoss = true;
        });

        document.querySelectorAll('[data-ret-bahan-cond="' + loanId + '"]').forEach((sel) => {
          if (sel.value === 'Rusak / patah') hasDamage = true;
        });

        if (hasDamage && hasLoss) {
          box.innerHTML = '<span class="badge badge-danger">Rusak &amp; Hilang</span><span class="meta-note">Alat rusak otomatis masuk ke Kerusakan dan unit hilang ditandai Tidak tersedia.</span>';
        } else if (hasDamage) {
          box.innerHTML = '<span class="badge badge-danger">Ada kerusakan</span><span class="meta-note">Item rusak otomatis dicatat ke menu Kerusakan. Stok bertambah hanya untuk item yang kembali baik.</span>';
        } else if (hasLoss) {
          box.innerHTML = '<span class="badge badge-danger">Ada kehilangan</span><span class="meta-note">Unit hilang ditandai Tidak tersedia dan dicatat ke riwayat alat.</span>';
        } else {
          box.innerHTML = '<span class="badge badge-ok">Lengkap, baik</span><span class="meta-note">Semua alat kembali dalam kondisi baik. Stok tersedia bertambah kembali.</span>';
        }
      };

      document.addEventListener('change', (e) => {
        const sel = e.target.closest('[data-ret-unit-cond], [data-ret-bahan-cond]');
        if (!sel) return;
        const loanId = sel.getAttribute('data-ret-unit-cond') || sel.getAttribute('data-ret-bahan-cond');
        if (loanId) refreshSummary(loanId);
      });
    })();
  </script>
@endpush
