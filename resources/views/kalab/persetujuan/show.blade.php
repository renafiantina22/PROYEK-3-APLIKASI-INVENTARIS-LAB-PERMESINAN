@extends('layouts.app')

@section('title', $jenis === 'inventaris' ? 'Detail Tinjauan Laporan Alat' : 'Tinjau Kerusakan')
@section('page_title', $jenis === 'inventaris' ? 'Detail Tinjauan Laporan Alat' : 'Tinjau Kerusakan dan Perbaikan')

@section('header_actions')
  <div class="table-actions">
    @if ($jenis === 'inventaris')
      <a href="{{ route('kalab.laporan-inventaris.pdf', $laporan) }}" class="btn btn-outline btn-sm">Unduh PDF</a>
      <a href="{{ route('kalab.laporan-inventaris.excel', $laporan) }}" class="btn btn-outline btn-sm">Unduh Excel</a>
    @endif
    <a href="{{ route($jenis === 'inventaris' ? 'kalab.persetujuan.index' : 'kalab.kerusakan.index') }}" class="btn btn-outline btn-sm">Kembali ke daftar</a>
  </div>
@endsection

@section('content')
  @php
    $isInventaris = $jenis === 'inventaris';
    $menunggu = $isInventaris
        ? $laporan->status_laporan === 'Ditinjau Kalab' && $laporan->status_kalab === 'Belum Ditinjau'
        : $laporan->status === 'Ditinjau Kalab' && $laporan->status_kalab === 'Belum Ditinjau';
    $status = $isInventaris ? $laporan->status_laporan : $laporan->status;
  @endphp

  <div class="stack-16">
    @if ($errors->any())
      <div class="inline-alert inline-alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    @if ($isInventaris)
      @php
        $review = $dataLaporan['review'];
        $approvedCount = $review['approved'];
        $totalReviewCount = $review['total'];
        $needsCheck = $review['needs_check'];
        $canApprove = ($totalReviewCount > 0 || $review['can_approve_empty']) && $approvedCount === $totalReviewCount;
      @endphp

      <section class="card">
        <div class="inventory-card-head">
          <div>
            <h2 class="card-title">{{ $laporan->nomor_dokumen }} · {{ $laporan->isi_laporan }}</h2>
            <p class="meta-note">
              Periode {{ $laporan->kategori_periode }} · {{ $laporan->periode }} ·
              <span data-review-progress>{{ $approvedCount }}/{{ $totalReviewCount }}</span> {{ $review['label'] }} disetujui
            </p>
          </div>
          <span class="badge {{ $menunggu ? 'badge-warn' : ($status === 'Disetujui Kalab' ? 'badge-ok' : 'badge-danger') }}">{{ $status }}</span>
        </div>

        <dl class="approval-meta-grid damage-detail-grid" style="margin-top:12px;">
          <div><dt>Dibuat oleh</dt><dd>{{ $laporan->admin?->user?->name ?? 'Admin tidak tercatat' }} · {{ $laporan->created_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
          <div><dt>{{ $dataLaporan['meta'][2][2] }}</dt><dd>{{ $dataLaporan['meta'][2][3] }}</dd></div>
          <div><dt>{{ $dataLaporan['meta'][3][2] }}</dt><dd>{{ $dataLaporan['meta'][3][3] }}</dd></div>
        </dl>

        @if ($laporan->catatan_pengantar)
          <div class="inline-alert inline-alert-info" style="margin-top:12px;"><strong>Catatan pengantar:</strong> {{ $laporan->catatan_pengantar }}</div>
        @endif
      </section>

      @include('partials.laporan-inventaris-sections', [
        'dataLaporan' => $dataLaporan,
        'laporan' => $laporan,
        'canReview' => true,
        'menunggu' => $menunggu,
      ])

      @if ($menunggu)
        <section class="card">
          <div class="help-heading-row">
            <h2 class="card-title">Keputusan akhir dokumen</h2>
            @include('partials.help-tip', [
              'label' => 'Bantuan keputusan Kalab',
              'title' => 'Aturan Keputusan Laporan Kalab',
              'text' => 'Tombol Setujui baru aktif setelah seluruh item snapshot ditandai Disetujui terlebih dahulu.',
              'steps' => [
                'Klik Setujui pada setiap item snapshot di tabel atas atau gunakan tombol setujui semua item jika tersedia.',
                'Jika ada data yang keliru atau perlu perbaikan, isi Catatan Kalab lalu pilih Tolak / Minta Revisi ke Admin.',
              ],
            ])
          </div>
          <p class="meta-note" style="margin:6px 0 12px;">
            Setujui setelah semua {{ $review['label'] }} ditinjau. Jika ada item yang perlu dicek, kembalikan laporan kepada Admin dengan catatan.
          </p>
          <div class="table-actions">
            <form method="POST" action="{{ route('kalab.persetujuan.decide', $laporan->getKey()) }}">
              @csrf
              <input type="hidden" name="keputusan" value="Disetujui" />
              <button
                data-final-approve
                data-label-title="{{ $review['label_title'] }}"
                class="btn btn-primary"
                type="submit"
                {{ $canApprove ? '' : 'disabled' }}
              >
                Setujui ({{ $approvedCount }}/{{ $totalReviewCount }} {{ $review['label_title'] }})
              </button>
            </form>
          </div>
          <div data-needs-check class="inline-alert inline-alert-danger {{ $needsCheck ? '' : 'hidden' }}" style="margin-top:12px;">
            Ada {{ $review['label'] }} yang ditandai Perlu Cek. Catatan revisi wajib diisi sebelum mengembalikan laporan.
          </div>
          <form method="POST" action="{{ route('kalab.persetujuan.decide', $laporan->getKey()) }}" style="margin-top:14px;">
            @csrf
            <input type="hidden" name="keputusan" value="Perlu Revisi" />
            <div class="field-group" style="margin-bottom:10px;">
              <label for="catatan_revisi">Catatan Kalab (wajib diisi bila menolak / meminta revisi ke Admin)</label>
              <textarea class="input" id="catatan_revisi" name="catatan_revisi" rows="3" maxlength="5000" required>{{ old('catatan_revisi') }}</textarea>
            </div>
            <button class="btn btn-outline" type="submit">Tolak / Minta Revisi ke Admin</button>
          </form>
        </section>
      @elseif ($laporan->catatan_revisi)
        <section class="card"><h2 class="card-title">Catatan Kalab</h2><p style="white-space:pre-wrap;">{{ $laporan->catatan_revisi }}</p></section>
      @endif
    @else
      <section class="card">
        <div class="inventory-card-head">
          <div><p class="meta-note">ID DMG-{{ str_pad((string) $laporan->getKey(), 2, '0', STR_PAD_LEFT) }}</p><h2 class="card-title">{{ $laporan->nama_alat_unit }}</h2></div>
          @php
            $damageBadgeClass = match ($status) {
                'Ditinjau Kalab', 'Diperiksa' => 'badge-warn',
                'Disetujui Kalab' => 'badge-info',
                'Diperbaiki', 'Selesai' => 'badge-ok',
                'Dihapuskan' => 'badge-solid',
                default => 'badge-danger',
            };
          @endphp
          <span class="badge {{ $damageBadgeClass }}">{{ $status }}</span>
        </div>
        <dl class="approval-meta-grid damage-detail-grid">
          <div><dt>Bagian rusak</dt><dd>{{ $laporan->bagian_rusak }}</dd></div>
          <div><dt>Usulan tindak lanjut</dt><dd>{{ $laporan->tindak_lanjut ?: '—' }}</dd></div>
          <div><dt>Pelapor PLP/Teknisi</dt><dd>{{ $laporan->plpTeknisi?->user?->name ?? 'Tidak tercatat' }}</dd></div>
          <div><dt>Ditemukan saat</dt><dd>{{ $laporan->ditemukan_saat ?: '—' }}</dd></div>
          <div><dt>Penyebab</dt><dd>{{ $laporan->penyebab ?: '—' }}</dd></div>
          <div class="damage-detail-wide"><dt>Deskripsi kerusakan</dt><dd>{{ $laporan->deskripsi_kerusakan }}</dd></div>
          @if ($laporan->catatan_pemeriksaan)<div class="damage-detail-wide"><dt>Catatan pemeriksaan Admin</dt><dd>{{ $laporan->catatan_pemeriksaan }}</dd></div>@endif
          @if ($laporan->waktu_selesai)<div><dt>Waktu selesai</dt><dd>{{ $laporan->waktu_selesai->format('d/m/Y H:i') }}</dd></div>@endif
          @if ($laporan->catatan_penyelesaian)<div class="damage-detail-wide"><dt>Catatan penyelesaian Admin</dt><dd>{{ $laporan->catatan_penyelesaian }}</dd></div>@endif
          @if ($laporan->rincianPengembalian?->pengembalian?->peminjaman)<div><dt>Peminjaman sumber</dt><dd>{{ $laporan->rincianPengembalian->pengembalian->peminjaman->kode_peminjaman }}</dd></div>@endif
        </dl>

        @php
          $fotoPengembalian = $laporan->rincianPengembalian?->pengembalian?->gambar;
        @endphp
        <div class="damage-photo-section">
          <h3 class="damage-photo-section-title">Lampiran Foto Kondisi Alat</h3>
          <div class="damage-photo-grid">
            <div class="damage-photo-card">
              <span class="damage-photo-label">Foto kerusakan (PLP/Teknisi)</span>
              @if ($laporan->foto_kerusakan)
                <a class="damage-photo-link" href="{{ asset($laporan->foto_kerusakan) }}" target="_blank" rel="noopener">
                  <img src="{{ asset($laporan->foto_kerusakan) }}" alt="Foto kerusakan {{ $laporan->nama_alat_unit }}" class="damage-detail-photo" />
                </a>
                <span class="meta-note">Klik foto untuk melihat ukuran penuh.</span>
              @else
                <div class="damage-photo-empty">Belum ada foto kerusakan dari PLP/Teknisi.</div>
              @endif
            </div>

            <div class="damage-photo-card">
              <span class="damage-photo-label">Foto pemeriksaan / tindak lanjut (Admin)</span>
              @if ($laporan->foto_tindak_lanjut)
                <a class="damage-photo-link" href="{{ asset($laporan->foto_tindak_lanjut) }}" target="_blank" rel="noopener">
                  <img src="{{ asset($laporan->foto_tindak_lanjut) }}" alt="Foto pemeriksaan Admin {{ $laporan->nama_alat_unit }}" class="damage-detail-photo" />
                </a>
                <span class="meta-note">Klik foto untuk melihat ukuran penuh.</span>
              @else
                <div class="damage-photo-empty">Belum ada foto pemeriksaan dari Admin.</div>
              @endif
            </div>

            @if ($fotoPengembalian)
              <div class="damage-photo-card">
                <span class="damage-photo-label">Foto bukti pengembalian</span>
                <a class="damage-photo-link" href="{{ asset($fotoPengembalian) }}" target="_blank" rel="noopener">
                  <img src="{{ asset($fotoPengembalian) }}" alt="Foto pengembalian {{ $laporan->nama_alat_unit }}" class="damage-detail-photo" />
                </a>
                <span class="meta-note">Klik foto untuk melihat ukuran penuh.</span>
              </div>
            @endif

            @if ($laporan->foto_penyelesaian)
              <div class="damage-photo-card">
                <span class="damage-photo-label">Foto bukti penyelesaian (Admin)</span>
                <a class="damage-photo-link" href="{{ asset($laporan->foto_penyelesaian) }}" target="_blank" rel="noopener">
                  <img src="{{ asset($laporan->foto_penyelesaian) }}" alt="Foto penyelesaian {{ $laporan->nama_alat_unit }}" class="damage-detail-photo" />
                </a>
                <span class="meta-note">Klik foto untuk melihat ukuran penuh.</span>
              </div>
            @endif
          </div>
        </div>
      </section>

      @if ($menunggu)
        <section class="card">
          <h2 class="card-title">Keputusan Kalab</h2>
          <p class="meta-note" style="margin:6px 0 12px;">Jika disetujui, Kalab menjadi pihak terakhir yang menyetujui usulan. Jika perlu perubahan, sertakan catatan untuk Admin.</p>
          <div class="table-actions">
            <form method="POST" action="{{ route('kalab.kerusakan.decide', $laporan->getKey()) }}">
              @csrf <input type="hidden" name="keputusan" value="Disetujui" />
              <button class="btn btn-primary" type="submit">Setujui</button>
            </form>
          </div>
          <form method="POST" action="{{ route('kalab.kerusakan.decide', $laporan->getKey()) }}" style="margin-top:14px;">
            @csrf <input type="hidden" name="keputusan" value="Perlu Revisi" />
            <div class="field-group" style="margin-bottom:10px;"><label for="catatan_revisi">Catatan Revisi Kalab (wajib diisi)</label><textarea id="catatan_revisi" class="input" name="catatan_revisi" rows="3" maxlength="5000" required>{{ old('catatan_revisi') }}</textarea></div>
            <button class="btn btn-outline" type="submit">Tolak / Revisi ke Admin</button>
          </form>
        </section>
      @elseif ($laporan->catatan_revisi)
        <section class="card"><h2 class="card-title">Catatan Kalab</h2><p style="white-space:pre-wrap;">{{ $laporan->catatan_revisi }}</p></section>
      @endif
    @endif

    <section class="card">
      <h2 class="card-title">Riwayat keputusan</h2>
      <div class="table-wrap" style="margin-top:12px;">
        <table>
          <thead><tr><th>Waktu</th><th>Kalab</th><th>Keputusan</th><th>Catatan</th></tr></thead>
          <tbody>
            @forelse ($riwayat as $keputusan)
              <tr><td>{{ $keputusan->waktu?->format('d/m/Y H:i') ?? '—' }}</td><td>{{ $keputusan->kalab?->user?->name ?? 'Kalab' }}</td><td>{{ $keputusan->keputusan }}</td><td>{{ $keputusan->catatan_revisi ?: '—' }}</td></tr>
            @empty
              <tr><td colspan="4" class="inventory-empty-cell">Belum ada keputusan untuk laporan ini.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </div>
@endsection

@push('scripts')
  <script>
    (() => {
      let saving = false;
      document.querySelectorAll('[data-review-form]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
          event.preventDefault();
          if (saving) return;
          saving = true;
          const row = form.closest('[data-review-row]');
          const error = row.querySelector('[data-review-error]');
          error.hidden = true;
          try {
            const response = await fetch(form.action, {
              method: 'POST',
              body: new FormData(form),
              headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!response.ok) throw new Error('Tinjauan gagal disimpan. Silakan coba lagi.');
            const data = await response.json();
            row.querySelectorAll('[data-review-form]').forEach((itemForm) => {
              const value = itemForm.querySelector('[name="tinjauan_kalab"]').value;
              const button = itemForm.querySelector('button');
              button.classList.remove('btn-primary', 'btn-danger', 'btn-outline');
              button.classList.add(value === data.tinjauan ? (value === 'Disetujui' ? 'btn-primary' : 'btn-danger') : 'btn-outline');
            });
            const progress = document.querySelector('[data-review-progress]');
            if (progress) {
              progress.textContent = data.approvedCount + '/' + data.totalCount;
            }
            const approve = document.querySelector('[data-final-approve]');
            if (approve) {
              const labelTitle = data.labelTitle || approve.dataset.labelTitle || 'Item';
              approve.textContent = 'Setujui (' + data.approvedCount + '/' + data.totalCount + ' ' + labelTitle + ')';
              const emptyBlocked = data.totalCount === 0 && !data.canApproveEmpty;
              approve.disabled = emptyBlocked || data.approvedCount !== data.totalCount;
            }
            const notice = document.querySelector('[data-needs-check]');
            if (notice) notice.classList.toggle('hidden', !data.needsCheck);
          } catch (failure) {
            error.textContent = failure.message || 'Tinjauan gagal disimpan. Silakan coba lagi.';
            error.hidden = false;
          } finally {
            saving = false;
          }
        });
      });
    })();
  </script>
@endpush
