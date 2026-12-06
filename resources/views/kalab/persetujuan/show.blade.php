@extends('layouts.app')

@section('title', $jenis === 'inventaris' ? 'Detail Tinjauan Laporan Alat' : 'Tinjau Kerusakan')
@section('page_title', $jenis === 'inventaris' ? 'Detail Tinjauan Laporan Alat' : 'Tinjau Kerusakan dan Perbaikan')

@section('header_actions')
  <a href="{{ route($jenis === 'inventaris' ? 'kalab.persetujuan.index' : 'kalab.kerusakan.index') }}" class="btn btn-outline btn-sm">Kembali ke daftar</a>
@endsection

@section('content')
  @php
    $isInventaris = $jenis === 'inventaris';
    $menunggu = $isInventaris
        ? $laporan->status_laporan === 'Ditinjau Kalab' && $laporan->status_kalab === 'Belum Ditinjau'
        : $laporan->status === 'Ditinjau Kalab' && $laporan->status_kalab === 'Belum Ditinjau';
    $status = $isInventaris ? $laporan->status_laporan : $laporan->status;
    $alatItems = $isInventaris ? $laporan->rincianLaporan->filter(fn ($item) => ! str_starts_with(mb_strtolower($item->kategori_salinan), 'bahan habis pakai')) : collect();
    $bahanItems = $isInventaris ? $laporan->rincianLaporan->filter(fn ($item) => str_starts_with(mb_strtolower($item->kategori_salinan), 'bahan habis pakai')) : collect();
    $approvedCount = $alatItems->where('tinjauan_kalab', 'Disetujui')->count();
    $needsCheck = $alatItems->contains(fn ($item) => $item->tinjauan_kalab === 'Perlu Cek');
  @endphp

  <div class="stack-16">
    @if (session('success'))
      <div class="inline-alert inline-alert-ok" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
      <div class="inline-alert inline-alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    @if ($isInventaris)
      <section class="card">
        <div class="inventory-card-head">
          <div>
            <h2 class="card-title">{{ $laporan->nomor_dokumen }} · {{ $laporan->isi_laporan }}</h2>
            <p class="meta-note">Periode {{ $laporan->kategori_periode }} · {{ $laporan->periode }} · {{ $approvedCount }}/{{ $alatItems->count() }} alat disetujui</p>
          </div>
          <span class="badge {{ $menunggu ? 'badge-warn' : ($status === 'Disetujui Kalab' ? 'badge-ok' : 'badge-danger') }}">{{ $status }}</span>
        </div>
        <p class="meta-note">Dibuat oleh {{ $laporan->admin?->user?->name ?? 'Admin tidak tercatat' }} · {{ $laporan->created_at?->format('d/m/Y H:i') ?? '—' }}</p>
        @if ($laporan->catatan_pengantar)
          <div class="inline-alert inline-alert-info" style="margin-top:12px;"><strong>Catatan pengantar:</strong> {{ $laporan->catatan_pengantar }}</div>
        @endif
      </section>

      <section class="card">
        <div class="inventory-card-head">
          <div>
            <h2 class="card-title">Tinjau alat dalam laporan</h2>
            <p class="meta-note">Periksa snapshot tiap alat. Keputusan akhir dokumen aktif setelah seluruh alat disetujui.</p>
          </div>
          @if ($menunggu && $alatItems->isNotEmpty())
            <form method="POST" action="{{ route('kalab.persetujuan.approve-all', $laporan->getKey()) }}">
              @csrf <button class="btn btn-outline btn-sm" type="submit">Setujui Semua Alat</button>
            </form>
          @endif
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Nama Alat / Inventaris</th><th>Spesifikasi / Lokasi</th><th>Kondisi Fisik</th><th>Status Alat</th><th>Hasil Tinjauan Kalab</th><th>Tindakan Peninjauan</th></tr></thead>
            <tbody>
              @forelse ($alatItems as $item)
                @php
                  $hasilClass = $item->tinjauan_kalab === 'Disetujui' ? 'badge-ok' : ($item->tinjauan_kalab === 'Perlu Cek' ? 'badge-danger' : 'badge-neutral');
                  $hasilText = $item->tinjauan_kalab ?: 'Belum Ditinjau';
                @endphp
                <tr>
                  <td><strong>{{ $item->nama_item_salinan }}</strong></td>
                  <td>{{ $item->spesifikasi_salinan ?: '—' }}<div class="meta-note">{{ $item->lokasi_salinan ?: 'Lokasi tidak dicatat' }}</div></td>
                  <td>{{ $item->kondisi_stok_salinan ?: '—' }}</td>
                  <td>{{ $item->status_salinan ?: '—' }}</td>
                  <td><span class="badge {{ $hasilClass }}">{{ $hasilText }}</span></td>
                  <td>
                    @if ($menunggu)
                      <div class="table-actions">
                        <form method="POST" action="{{ route('kalab.persetujuan.item-review', ['id' => $laporan->getKey(), 'rincianId' => $item->getKey()]) }}">
                          @csrf <input type="hidden" name="tinjauan_kalab" value="Disetujui" />
                          <button class="btn btn-sm {{ $item->tinjauan_kalab === 'Disetujui' ? 'btn-primary' : 'btn-outline' }}" type="submit">Setujui</button>
                        </form>
                        <form method="POST" action="{{ route('kalab.persetujuan.item-review', ['id' => $laporan->getKey(), 'rincianId' => $item->getKey()]) }}">
                          @csrf <input type="hidden" name="tinjauan_kalab" value="Perlu Cek" />
                          <button class="btn btn-sm {{ $item->tinjauan_kalab === 'Perlu Cek' ? 'btn-danger' : 'btn-outline' }}" type="submit">Perlu Cek</button>
                        </form>
                      </div>
                    @else
                      <span class="meta-note">Tinjauan ditutup</span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="6" class="inventory-empty-cell">Tidak ada snapshot alat pada dokumen ini.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>

        <div style="margin-top:14px;">
          <h3 class="section-subhead">Daftar Bahan &amp; Barang Habis Pakai Terlampir ({{ $bahanItems->count() }} jenis bahan)</h3>
          <div class="table-wrap" style="margin-top:8px;">
            <table>
              <thead><tr><th>Nama Bahan</th><th>Kategori / Sifat</th><th>Spesifikasi</th><th>Lokasi</th><th>Stok Snapshot</th><th>Status</th></tr></thead>
              <tbody>
                @forelse ($bahanItems as $item)
                  <tr><td><strong>{{ $item->nama_item_salinan }}</strong></td><td>{{ $item->kategori_salinan }}</td><td>{{ $item->spesifikasi_salinan ?: '—' }}</td><td>{{ $item->lokasi_salinan ?: '—' }}</td><td>{{ $item->kondisi_stok_salinan ?: '—' }}</td><td>{{ $item->status_salinan ?: '—' }}</td></tr>
                @empty
                  <tr><td colspan="6" class="inventory-empty-cell">Tidak ada bahan habis pakai pada snapshot ini.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </section>

      @if ($menunggu)
        <section class="card">
          <h2 class="card-title">Keputusan akhir dokumen</h2>
          <p class="meta-note" style="margin:6px 0 12px;">Setujui setelah semua alat ditinjau. Jika ada item yang perlu dicek, kembalikan laporan kepada Admin dengan catatan.</p>
          <div class="table-actions">
            <form method="POST" action="{{ route('kalab.persetujuan.decide', $laporan->getKey()) }}">
              @csrf <input type="hidden" name="keputusan" value="Disetujui" />
              <button class="btn btn-primary" type="submit" {{ $alatItems->isEmpty() || $approvedCount !== $alatItems->count() ? 'disabled' : '' }}>Setujui ({{ $approvedCount }}/{{ $alatItems->count() }} Alat)</button>
            </form>
          </div>
          @if ($needsCheck)
            <div class="inline-alert inline-alert-danger" style="margin-top:12px;">Ada alat yang ditandai Perlu Cek. Catatan revisi wajib diisi sebelum mengembalikan laporan.</div>
          @endif
          <form method="POST" action="{{ route('kalab.persetujuan.decide', $laporan->getKey()) }}" style="margin-top:14px;">
            @csrf <input type="hidden" name="keputusan" value="Perlu Revisi" />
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
          <span class="badge {{ $menunggu ? 'badge-warn' : ($status === 'Disetujui Kalab' ? 'badge-info' : 'badge-danger') }}">{{ $status }}</span>
        </div>
        <dl class="approval-meta-grid damage-detail-grid">
          <div><dt>Bagian rusak</dt><dd>{{ $laporan->bagian_rusak }}</dd></div>
          <div><dt>Usulan tindak lanjut</dt><dd>{{ $laporan->tindak_lanjut ?: '—' }}</dd></div>
          <div><dt>Pelapor PLP/Teknisi</dt><dd>{{ $laporan->plpTeknisi?->user?->name ?? 'Tidak tercatat' }}</dd></div>
          <div><dt>Ditemukan saat</dt><dd>{{ $laporan->ditemukan_saat ?: '—' }}</dd></div>
          <div><dt>Penyebab</dt><dd>{{ $laporan->penyebab ?: '—' }}</dd></div>
          <div class="damage-detail-wide"><dt>Deskripsi kerusakan</dt><dd>{{ $laporan->deskripsi_kerusakan }}</dd></div>
          @if ($laporan->catatan_pemeriksaan)<div class="damage-detail-wide"><dt>Catatan pemeriksaan Admin</dt><dd>{{ $laporan->catatan_pemeriksaan }}</dd></div>@endif
          @if ($laporan->rincianPengembalian?->pengembalian?->peminjaman)<div><dt>Peminjaman sumber</dt><dd>{{ $laporan->rincianPengembalian->pengembalian->peminjaman->kode_peminjaman }}</dd></div>@endif
        </dl>
        @if ($laporan->foto_kerusakan)<div class="field-group" style="margin-top:14px;"><label>Foto kerusakan</label><img src="{{ asset($laporan->foto_kerusakan) }}" alt="Foto {{ $laporan->nama_alat_unit }}" class="item-thumb-preview" /></div>@endif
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
