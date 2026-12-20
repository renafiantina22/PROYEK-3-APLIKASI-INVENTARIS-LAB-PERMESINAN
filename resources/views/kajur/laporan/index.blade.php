@extends('layouts.app')

@section('title', 'Laporan Inventaris (Kajur)')
@section('page_title', 'Laporan Inventaris')

@section('content')
  <section class="card">
    <div class="inventory-card-head">
      <div>
        <h2 class="card-title">Laporan Inventaris Disetujui Kalab</h2>
        <p class="meta-note">Menampilkan dokumen laporan inventaris resmi yang telah ditinjau dan disetujui Kepala Laboratorium.</p>
      </div>
    </div>

    <form method="GET" action="{{ route('kajur.laporan.index') }}" class="inline-filter-bar" style="margin-top:14px;">
      <input
        type="search"
        name="q"
        value="{{ $q }}"
        class="input"
        placeholder="Cari nomor dokumen, isi laporan, atau periode..."
        aria-label="Cari laporan inventaris"
      />
      <select name="kategori_periode" class="select" aria-label="Filter kategori periode">
        @foreach ($kategoriOptions as $opsi)
          <option value="{{ $opsi }}" @selected($kategoriFilter === $opsi)>{{ $opsi === 'Semua' ? 'Semua periode' : $opsi }}</option>
        @endforeach
      </select>
      <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
      @if ($q !== '' || $kategoriFilter !== 'Semua')
        <a href="{{ route('kajur.laporan.index') }}" class="btn btn-outline btn-sm">Reset</a>
      @endif
    </form>

    <div class="table-wrap" style="margin-top:14px;">
      <table>
        <thead>
          <tr>
            <th>No. Dokumen</th>
            <th>Isi Laporan</th>
            <th>Periode</th>
            <th>Dibuat Oleh</th>
            <th>Status</th>
            <th style="width:150px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($laporans as $laporan)
            <tr>
              <td><strong>{{ $laporan->nomor_dokumen }}</strong></td>
              <td>{{ $laporan->isi_laporan }}</td>
              <td>{{ $laporan->kategori_periode }} · {{ $laporan->periode }}</td>
              <td>{{ $laporan->admin?->user?->name ?? 'Admin tidak tercatat' }}</td>
              <td><span class="badge badge-ok">{{ $laporan->status_laporan }}</span></td>
              <td>
                <details class="report-actions-dropdown" data-report-actions-dropdown>
                  <summary class="btn btn-outline btn-sm" data-report-actions-trigger>Pilih Aksi <span aria-hidden="true">▾</span></summary>
                  <div class="report-actions-menu">
                    <a href="{{ route('kajur.laporan.show', $laporan) }}">Lihat Detail</a>
                    <a href="{{ route('kajur.laporan.tracking', $laporan) }}">Tracking Alur</a>
                    <a href="{{ route('kajur.laporan.pdf', $laporan) }}">Unduh PDF</a>
                    <a href="{{ route('kajur.laporan.excel', $laporan) }}">Unduh Excel</a>
                  </div>
                </details>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="inventory-empty-cell">Belum ada laporan inventaris yang disetujui Kalab.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="pagination-wrap">{{ $laporans->links() }}</div>
  </section>
@endsection

@push('scripts')
  <script>
    document.querySelectorAll('[data-report-actions-dropdown]').forEach((dropdown) => {
      const trigger = dropdown.querySelector('[data-report-actions-trigger]');
      const menu = dropdown.querySelector('.report-actions-menu');

      const positionMenu = () => {
        if (!dropdown.open || !trigger || !menu) {
          return;
        }

        menu.style.visibility = 'hidden';
        const triggerRect = trigger.getBoundingClientRect();
        const menuRect = menu.getBoundingClientRect();
        const margin = 8;
        const left = Math.max(margin, Math.min(
          triggerRect.right - menuRect.width,
          window.innerWidth - menuRect.width - margin
        ));
        let top = triggerRect.bottom + 6;

        if (top + menuRect.height > window.innerHeight - margin) {
          top = triggerRect.top - menuRect.height - 6;
        }

        menu.style.left = `${left}px`;
        menu.style.top = `${Math.max(margin, top)}px`;
        menu.style.visibility = '';
      };

      dropdown.addEventListener('toggle', () => {
        if (dropdown.open) {
          document.querySelectorAll('[data-report-actions-dropdown][open]').forEach((other) => {
            if (other !== dropdown) {
              other.open = false;
            }
          });
          positionMenu();
        }
      });

      window.addEventListener('resize', positionMenu);
      window.addEventListener('scroll', positionMenu, true);
    });

    document.addEventListener('click', (event) => {
      if (event.target.closest('[data-report-actions-dropdown]')) {
        return;
      }

      document.querySelectorAll('[data-report-actions-dropdown][open]').forEach((dropdown) => {
        dropdown.open = false;
      });
    });
  </script>
@endpush
