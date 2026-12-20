@extends('layouts.app')

@section('title', 'Tinjau Kerusakan dan Perbaikan')
@section('page_title', 'Tinjau Kerusakan dan Perbaikan')

@section('content')
  <section class="card">
    @if (session('success'))
      <div class="inline-alert inline-alert-ok" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
      <div class="inline-alert inline-alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <h2 class="card-title">Peninjauan Pengajuan Kerusakan per Alat ({{ $laporanKerusakan->count() }} antrean)</h2>
    <div class="inline-alert inline-alert-info" style="margin:12px 0 14px;">
      <strong>Petunjuk Kalab:</strong> Tinjau setiap usulan kerusakan. Jika disetujui, Kalab menjadi pihak terakhir yang menyetujui; Admin melanjutkan tindak perbaikan atau penghapusan. Jika tidak sesuai, kembalikan kepada Admin dengan catatan revisi.
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>ID</th><th>Alat</th><th>Bagian Rusak</th><th>Usulan</th><th>Detail</th><th>Aksi</th></tr></thead>
        <tbody>
          @forelse ($laporanKerusakan as $laporan)
            <tr>
              <td><strong>DMG-{{ str_pad((string) $laporan->getKey(), 2, '0', STR_PAD_LEFT) }}</strong></td>
              <td><strong>{{ $laporan->nama_alat_unit }}</strong></td>
              <td>{{ $laporan->bagian_rusak ?: '—' }}</td>
              <td>{{ $laporan->tindak_lanjut ?: '—' }}</td>
              <td><a href="{{ route('kalab.kerusakan.show', $laporan->getKey()) }}" class="btn btn-outline btn-sm">Detail</a></td>
              <td>
                <div class="table-actions">
                  <form method="POST" action="{{ route('kalab.kerusakan.decide', $laporan->getKey()) }}">
                    @csrf <input type="hidden" name="keputusan" value="Disetujui" />
                    <button class="btn btn-primary btn-sm" type="submit">Setujui</button>
                  </form>
                  <a href="{{ route('kalab.kerusakan.show', $laporan->getKey()) }}" class="btn btn-outline btn-sm">Tolak / Revisi</a>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="inventory-empty-cell">Tidak ada pengajuan kerusakan dengan status Ditinjau Kalab saat ini.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
@endsection
