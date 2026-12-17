@extends('layouts.app')

@section('title', 'Kerusakan')
@section('page_title', 'Kerusakan')

@section('header_actions')
  @if (auth()->user()?->hasRole('plp_teknisi'))
    <a href="{{ route('kerusakan.create') }}" class="btn btn-primary">+ Lapor Kerusakan</a>
  @endif
@endsection

@section('content')
  <section class="card">
    <div class="inventory-card-head">
      <h2 class="card-title">Laporan Kerusakan Alat</h2>
    </div>

    <nav class="chip-row" aria-label="Filter status laporan kerusakan">
      @foreach ($statusOptions as $status)
        <a
          href="{{ route('kerusakan.index', ['status' => $status]) }}"
          class="filter-chip {{ $statusFilter === $status ? 'active' : '' }}"
          @if ($statusFilter === $status) aria-current="page" @endif
        >{{ $status }}</a>
      @endforeach
    </nav>

    <div class="table-wrap allow-dropdown" style="margin-top:14px;">
      <table>
        <thead>
          <tr>
            <th>Alat</th>
            <th>Bagian Rusak</th>
            <th>Tindak Lanjut</th>
            <th>Status</th>
            <th style="width:140px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($laporans as $laporan)
            @php
              $statusClass = match ($laporan->status) {
                  'Dilaporkan', 'Perlu Revisi', 'Ditolak Kalab' => 'badge-danger',
                  'Ditinjau Kalab' => 'badge-warn',
                  'Disetujui Kalab' => 'badge-info',
                  'Diperbaiki', 'Selesai' => 'badge-ok',
                  'Dihapuskan' => 'badge-solid',
                  default => 'badge-neutral',
              };
              $statusLabel = in_array($laporan->status, ['Diperbaiki'], true)
                  ? 'Selesai'
                  : $laporan->status;
            @endphp
            <tr>
              <td style="white-space:nowrap;"><strong>{{ $laporan->nama_alat_unit }}</strong></td>
              <td>{{ $laporan->bagian_rusak ?: '—' }}</td>
              <td>{{ $laporan->tindak_lanjut ?: '—' }}</td>
              <td><span class="badge {{ $statusClass }}">{{ $statusLabel }}</span></td>
              <td>
                <div class="act-dd-wrap">
                  <button
                    type="button"
                    class="btn btn-outline btn-sm"
                    data-damage-action-toggle="{{ $laporan->getKey() }}"
                    aria-expanded="false"
                  >Pilih Aksi <span aria-hidden="true">▾</span></button>
                  <div class="act-dd-menu hidden" data-damage-action-menu="{{ $laporan->getKey() }}">
                    @if (auth()->user()?->hasRole('admin') && in_array($laporan->status, ['Dilaporkan', 'Diperiksa', 'Perlu Revisi'], true))
                      <a href="{{ route('kerusakan.tindak-lanjut.edit', $laporan) }}" class="act-dd-item">Tindak Lanjut</a>
                    @endif
                    @if (auth()->user()?->hasRole('admin') && $laporan->status === 'Disetujui Kalab')
                      <a href="{{ route('kerusakan.selesaikan.edit', $laporan) }}" class="act-dd-item">Selesaikan</a>
                    @endif
                    <a href="{{ route('kerusakan.index', ['status' => $statusFilter, 'detail' => $laporan->getKey()]) }}" class="act-dd-item">Lihat Detail</a>
                    <a href="{{ route('kerusakan.index', ['status' => $statusFilter, 'tracking' => $laporan->getKey()]) }}" class="act-dd-item">Tracking Alur</a>
                  </div>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="inventory-empty-cell">Tidak ada laporan kerusakan untuk filter ini.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="pagination-wrap">{{ $laporans->links() }}</div>
  </section>

  @if ($modalType === 'detail' && $laporanAktif)
    @include('laporan-kerusakan.partials.detail-modal', ['laporanKerusakan' => $laporanAktif])
  @elseif ($modalType === 'tracking' && $laporanAktif)
    @include('laporan-kerusakan.partials.tracking-modal', ['laporanKerusakan' => $laporanAktif])
  @endif
@endsection

@push('scripts')
  <script>
    document.addEventListener('click', (event) => {
      const toggle = event.target.closest('[data-damage-action-toggle]');
      const menus = document.querySelectorAll('[data-damage-action-menu]');

      menus.forEach((menu) => {
        const button = document.querySelector(`[data-damage-action-toggle="${menu.dataset.damageActionMenu}"]`);
        if (toggle && menu.dataset.damageActionMenu === toggle.dataset.damageActionToggle) {
          const isOpening = menu.classList.contains('hidden');
          menu.classList.toggle('hidden', !isOpening);
          button?.setAttribute('aria-expanded', String(isOpening));
        } else {
          menu.classList.add('hidden');
          button?.setAttribute('aria-expanded', 'false');
        }
      });
    });
  </script>
@endpush
