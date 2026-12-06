@extends('layouts.app')

@section('title', 'Riwayat Persetujuan Kalab')
@section('page_title', 'Riwayat Persetujuan Kalab')

@section('content')
  <div class="stack-16">
    <section class="card">
      <h2 class="card-title">Riwayat Persetujuan Laporan Alat ({{ $keputusanInventaris->total() }} dokumen)</h2>
      <div class="table-wrap" style="margin-top:12px;">
        <table>
          <thead><tr><th>No. Dokumen</th><th>Isi</th><th>Periode</th><th>Keputusan Kalab</th><th>Waktu / Catatan</th><th>Aksi</th></tr></thead>
          <tbody>
            @forelse ($keputusanInventaris as $keputusan)
              @php $laporan = $keputusan->laporanInventaris; @endphp
              @if ($laporan)
                <tr>
                  <td><strong>{{ $laporan->nomor_dokumen }}</strong></td><td>{{ $laporan->isi_laporan }}</td><td>{{ $laporan->kategori_periode }} · {{ $laporan->periode }}</td>
                  <td><span class="badge {{ $keputusan->keputusan === 'Disetujui' ? 'badge-ok' : 'badge-danger' }}">{{ $keputusan->keputusan }}</span></td>
                  <td>{{ $keputusan->waktu?->format('d/m/Y H:i') ?? '—' }}@if ($keputusan->catatan_revisi) · {{ $keputusan->catatan_revisi }}@endif</td>
                  <td>
                    <details class="report-actions-dropdown">
                      <summary class="btn btn-outline btn-sm">Pilih Aksi <span aria-hidden="true">▾</span></summary>
                      <div class="report-actions-menu">
                        <a href="{{ route('kalab.persetujuan.show', $laporan->getKey()) }}">Lihat Detail</a>
                        <a href="{{ route('kalab.laporan-inventaris.tracking', $laporan) }}">Tracking Alur</a>
                        <a href="{{ route('kalab.laporan-inventaris.pdf', $laporan) }}">Unduh PDF</a>
                        <a href="{{ route('kalab.laporan-inventaris.excel', $laporan) }}">Unduh Excel</a>
                      </div>
                    </details>
                  </td>
                </tr>
              @endif
            @empty
              <tr><td colspan="6" class="inventory-empty-cell">Belum ada riwayat persetujuan laporan alat.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div class="pagination-wrap">{{ $keputusanInventaris->links() }}</div>
    </section>

    <section class="card">
      <h2 class="card-title">Riwayat Persetujuan Kerusakan &amp; Perbaikan ({{ $keputusanKerusakan->total() }} pengajuan)</h2>
      <div class="table-wrap" style="margin-top:12px;">
        <table>
          <thead><tr><th>ID</th><th>Alat</th><th>Bagian Rusak</th><th>Tindak Lanjut</th><th>Keputusan Kalab</th><th>Status Saat Ini</th><th>Waktu</th><th>Aksi</th></tr></thead>
          <tbody>
            @forelse ($keputusanKerusakan as $keputusan)
              @php $laporan = $keputusan->laporanKerusakan; @endphp
              @if ($laporan)
                <tr>
                  <td><strong>DMG-{{ str_pad((string) $laporan->getKey(), 2, '0', STR_PAD_LEFT) }}</strong></td><td><strong>{{ $laporan->nama_alat_unit }}</strong></td><td>{{ $laporan->bagian_rusak ?: '—' }}</td><td>{{ $laporan->tindak_lanjut ?: '—' }}</td>
                  <td><span class="badge {{ $keputusan->keputusan === 'Disetujui' ? 'badge-ok' : 'badge-danger' }}">{{ $keputusan->keputusan }}</span></td>
                  <td>{{ $laporan->status }}</td><td>{{ $keputusan->waktu?->format('d/m H:i') ?? '—' }}</td>
                  <td><a class="btn btn-outline btn-sm" href="{{ route('kalab.kerusakan.show', $laporan->getKey()) }}">Lihat</a></td>
                </tr>
              @endif
            @empty
              <tr><td colspan="8" class="inventory-empty-cell">Belum ada riwayat persetujuan kerusakan.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div class="pagination-wrap">{{ $keputusanKerusakan->links() }}</div>
    </section>
  </div>
@endsection
