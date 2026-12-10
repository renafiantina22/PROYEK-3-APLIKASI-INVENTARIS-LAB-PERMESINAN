@extends('layouts.app')

@section('title', 'Riwayat Peminjaman')
@section('page_title', 'Riwayat Peminjaman')

@section('content')
  <div class="stack-16">
    <section class="card">
      <div class="inventory-card-head">
        <h2 class="card-title">Riwayat Peminjaman ({{ $loans->total() }})</h2>
      </div>

      <form method="GET" action="{{ route('peminjaman.riwayat') }}" class="inline-filter-bar" style="margin-bottom:14px;">
        <input
          type="text"
          name="q"
          class="input"
          value="{{ $query }}"
          placeholder="Cari kode, peminjam, NIM/NIP, kelompok, atau mata kuliah..."
        />
        <select name="jenis" class="select">
          <option value="Semua" {{ $jenis === 'Semua' ? 'selected' : '' }}>Semua jenis</option>
          <option value="Praktikum" {{ $jenis === 'Praktikum' ? 'selected' : '' }}>Praktikum</option>
          <option value="Dibawa keluar" {{ $jenis === 'Dibawa keluar' ? 'selected' : '' }}>Dibawa keluar</option>
          <option value="Antar-lab" {{ $jenis === 'Antar-lab' ? 'selected' : '' }}>Antar-lab</option>
        </select>
        <select name="status" class="select">
          <option value="Semua" {{ $status === 'Semua' ? 'selected' : '' }}>Semua status</option>
          <option value="Selesai" {{ $status === 'Selesai' ? 'selected' : '' }}>Selesai</option>
          <option value="Ditolak" {{ $status === 'Ditolak' ? 'selected' : '' }}>Ditolak</option>
        </select>
        <button type="submit" class="btn btn-outline btn-sm">Terapkan</button>
        @if ($query !== '' || $jenis !== 'Semua' || $status !== 'Semua')
          <a href="{{ route('peminjaman.riwayat') }}" class="btn btn-outline btn-sm">Reset</a>
        @endif
      </form>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Waktu Selesai / Verifikasi</th>
              <th>Peminjam</th>
              <th>Jenis</th>
              <th>Status / Hasil</th>
              <th>Detail</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($loans as $loan)
              @php
                $hasil = $loan->pengembalian?->hasil;
                $isIssue = $loan->status === 'Ditolak' || ($hasil !== null && $hasil !== 'Lengkap, baik');
                $waktu = $loan->pengembalian?->waktu_kembali ?? $loan->diverifikasi_pada ?? $loan->updated_at;
              @endphp
              <tr class="{{ $isIssue ? 'row-result-bad' : '' }}">
                <td style="white-space:nowrap;">{{ $waktu?->format('d/m/Y H:i') ?? '-' }}</td>
                <td>
                  <strong>{{ $loan->nama_peminjam }}</strong>
                  <div class="explorer-subtext">{{ $loan->kode_peminjaman }} · {{ $loan->nim_nip }}</div>
                </td>
                <td>{{ $loan->jenis_peminjaman }}</td>
                <td>
                  @if ($loan->status === 'Ditolak')
                    <span class="badge badge-danger">Ditolak</span>
                  @else
                    <span class="badge {{ $hasil === 'Lengkap, baik' ? 'badge-ok' : 'badge-danger' }}">
                      {{ $hasil ?? 'Selesai' }}
                    </span>
                  @endif
                </td>
                <td>
                  <button type="button" class="btn btn-outline btn-sm" data-toggle-rw="{{ $loan->id }}">Rincian</button>
                </td>
              </tr>
              <tr class="hidden" data-rw-detail="{{ $loan->id }}">
                <td colspan="5" class="pkg-nested-cell">
                  @if ($loan->status === 'Ditolak')
                    <div class="pkg-nested-title">Alasan Penolakan</div>
                    <p style="margin:0;">{{ $loan->alasan_tolak ?: '-' }}</p>
                  @else
                    <div class="pkg-nested-title">
                      Pemeriksaan Pengembalian
                      @if ($loan->pengembalian?->penerima?->user)
                        · Diterima oleh {{ $loan->pengembalian->penerima->user->name }}
                      @endif
                    </div>
                    @if ($loan->pengembalian?->catatan)
                      <p class="meta-note" style="margin:0 0 8px;">Catatan: {{ $loan->pengembalian->catatan }}</p>
                    @endif
                    @if ($loan->gambarSerahUrl() || $loan->pengembalian?->gambarUrl())
                      <div class="loan-photo-grid">
                        @if ($loan->gambarSerahUrl())
                          <div class="loan-photo-card">
                            <span>Foto Serah Terima</span>
                            <a href="{{ $loan->gambarSerahUrl() }}" target="_blank" rel="noopener">
                              <img src="{{ $loan->gambarSerahUrl() }}" alt="Foto serah {{ $loan->kode_peminjaman }}" class="item-thumb-preview" />
                            </a>
                          </div>
                        @endif
                        @if ($loan->pengembalian?->gambarUrl())
                          <div class="loan-photo-card">
                            <span>Foto Pengembalian</span>
                            <a href="{{ $loan->pengembalian->gambarUrl() }}" target="_blank" rel="noopener">
                              <img src="{{ $loan->pengembalian->gambarUrl() }}" alt="Foto kembali {{ $loan->kode_peminjaman }}" class="item-thumb-preview" />
                            </a>
                          </div>
                        @endif
                      </div>
                    @endif
                    <div class="table-wrap" style="background:var(--color-surface); border:1px solid var(--color-border); border-radius:var(--radius-md);">
                      <table>
                        <thead>
                          <tr>
                            <th>Item</th>
                            <th>Jumlah Kembali</th>
                            <th>Kondisi Kembali</th>
                            <th>Catatan</th>
                          </tr>
                        </thead>
                        <tbody>
                          @foreach ($loan->pengembalian?->rincian ?? [] as $retItem)
                            <tr>
                              <td>
                                @if ($retItem->serahUnit?->unitAlat)
                                  <div class="item-media-row">
                                    @if ($retItem->serahUnit->unitAlat->gambarUrl())
                                      <img src="{{ $retItem->serahUnit->unitAlat->gambarUrl() }}" alt="{{ $retItem->serahUnit->unitAlat->jenisAlat?->nama }}" class="item-thumb-sm" />
                                    @endif
                                    <div>
                                      <strong>{{ $retItem->serahUnit->unitAlat->jenisAlat?->nama }}</strong>
                                      <span class="meta-note">({{ $retItem->serahUnit->unitAlat->kode_inventaris }})</span>
                                    </div>
                                  </div>
                                @elseif ($retItem->rincianPeminjaman?->bahanHabisPakai)
                                  <div class="item-media-row">
                                    @if ($retItem->rincianPeminjaman->bahanHabisPakai->gambarUrl())
                                      <img src="{{ $retItem->rincianPeminjaman->bahanHabisPakai->gambarUrl() }}" alt="{{ $retItem->rincianPeminjaman->bahanHabisPakai->nama }}" class="item-thumb-sm" />
                                    @endif
                                    <strong>{{ $retItem->rincianPeminjaman->bahanHabisPakai->nama }}</strong>
                                  </div>
                                @else
                                  -
                                @endif
                              </td>
                              <td>{{ $retItem->jumlah_kembali }}</td>
                              <td>
                                <span class="badge {{ in_array($retItem->kondisi_kembali, ['Baik', 'Kembali, layak pakai', 'Habis terpakai'], true) ? 'badge-ok' : 'badge-danger' }}">
                                  {{ $retItem->kondisi_kembali }}
                                </span>
                              </td>
                              <td>{{ $retItem->catatan ?: '-' }}</td>
                            </tr>
                          @endforeach
                        </tbody>
                      </table>
                    </div>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="inventory-empty-cell">Belum ada riwayat peminjaman yang sesuai.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      @if ($loans->hasPages())
        <div style="margin-top:14px;">
          {{ $loans->links() }}
        </div>
      @endif
    </section>
  </div>
@endsection

@push('scripts')
  <script>
    (function () {
      document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-toggle-rw]');
        if (!btn) return;
        const id = btn.getAttribute('data-toggle-rw');
        const row = document.querySelector('[data-rw-detail="' + id + '"]');
        if (row) row.classList.toggle('hidden');
      });
    })();
  </script>
@endpush
