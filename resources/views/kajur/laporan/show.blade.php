@extends('layouts.app')

@section('title', 'Detail Laporan Inventaris')
@section('page_title', 'Detail Laporan Inventaris')

@section('header_actions')
  <div class="table-actions">
    <a href="{{ route('kajur.laporan.pdf', $laporanInventaris) }}" class="btn btn-outline btn-sm">Unduh PDF</a>
    <a href="{{ route('kajur.laporan.excel', $laporanInventaris) }}" class="btn btn-outline btn-sm">Unduh Excel</a>
    <a href="{{ route('kajur.laporan.tracking', $laporanInventaris) }}" class="btn btn-outline btn-sm">Lihat Tracking</a>
    <a href="{{ route('kajur.laporan.index') }}" class="btn btn-outline btn-sm">Kembali ke daftar</a>
  </div>
@endsection

@section('content')
  <div class="stack-16">
    <section class="card">
      <div class="inventory-card-head">
        <div>
          <h2 class="card-title">{{ $laporanInventaris->nomor_dokumen }}</h2>
          <p class="meta-note">Dibuat {{ $laporanInventaris->created_at?->format('d/m/Y H:i') ?? '—' }}</p>
        </div>
        <span class="badge badge-ok">{{ $laporanInventaris->status_laporan }}</span>
      </div>

      <dl class="approval-meta-grid damage-detail-grid" style="margin-top:12px;">
        <div><dt>Isi laporan</dt><dd>{{ $laporanInventaris->isi_laporan }}</dd></div>
        <div><dt>Periode</dt><dd>{{ $laporanInventaris->kategori_periode }} · {{ $laporanInventaris->periode }}</dd></div>
        <div><dt>Dibuat oleh</dt><dd>{{ $laporanInventaris->admin?->user?->name ?? 'Admin tidak tercatat' }}</dd></div>
        <div><dt>Status tinjauan Kalab</dt><dd>{{ $laporanInventaris->status_kalab ?: 'Disetujui' }}</dd></div>
        <div><dt>Keputusan Kalab</dt><dd>{{ $laporanInventaris->keputusan_kalab ?: 'Disetujui' }}</dd></div>
        <div><dt>{{ $dataLaporan['meta'][2][2] }}</dt><dd>{{ $dataLaporan['meta'][2][3] }}</dd></div>
        <div><dt>{{ $dataLaporan['meta'][3][2] }}</dt><dd>{{ $dataLaporan['meta'][3][3] }}</dd></div>
      </dl>

      @if ($laporanInventaris->catatan_pengantar)
        <div class="field-group" style="margin-top:16px;">
          <label>Catatan pengantar</label>
          <div class="input input-readonly" style="height:auto; min-height:64px; white-space:pre-wrap;">{{ $laporanInventaris->catatan_pengantar }}</div>
        </div>
      @endif
    </section>

    @include('partials.laporan-inventaris-sections', [
      'dataLaporan' => $dataLaporan,
      'laporan' => $laporanInventaris,
      'canReview' => false,
      'menunggu' => false,
    ])

    <section class="card">
      <h2 class="card-title">Riwayat keputusan Kalab</h2>
      <div class="table-wrap" style="margin-top:12px;">
        <table>
          <thead><tr><th>Waktu</th><th>Kalab</th><th>Keputusan</th><th>Catatan</th></tr></thead>
          <tbody>
            @forelse ($riwayat as $keputusan)
              <tr>
                <td>{{ $keputusan->waktu?->format('d/m/Y H:i') ?? '—' }}</td>
                <td>{{ $keputusan->kalab?->user?->name ?? 'Kalab' }}</td>
                <td>{{ $keputusan->keputusan }}</td>
                <td>{{ $keputusan->catatan_revisi ?: '—' }}</td>
              </tr>
            @empty
              <tr><td colspan="4" class="inventory-empty-cell">Belum ada riwayat keputusan untuk laporan ini.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </div>
@endsection
