@extends('layouts.app')

@section('title', 'Log Aktivitas')
@section('page_title', 'Log Aktivitas')

@section('content')
  <div class="stack-16">
    <section class="card">
      <form method="GET" action="{{ route('log-aktivitas.index') }}" class="stack-16">
        <div class="grid-4">
          <div class="field-group">
            <label for="log-q">Cari aktivitas</label>
            <input id="log-q" name="q" type="search" class="input" value="{{ $filters['q'] ?? '' }}" placeholder="Nama pengguna atau uraian aksi">
          </div>
          <div class="field-group">
            <label for="log-user">Pengguna</label>
            <select id="log-user" name="pengguna" class="select">
              <option value="">Semua pengguna</option>
              @foreach ($daftarPengguna as $pengguna)
                <option value="{{ $pengguna }}" @selected(($filters['pengguna'] ?? '') === $pengguna)>{{ $pengguna }}</option>
              @endforeach
            </select>
          </div>
          <div class="field-group">
            <label for="log-dari">Dari tanggal</label>
            <input id="log-dari" name="dari" type="date" class="input" value="{{ $filters['dari'] ?? '' }}">
          </div>
          <div class="field-group">
            <label for="log-sampai">Sampai tanggal</label>
            <input id="log-sampai" name="sampai" type="date" class="input" value="{{ $filters['sampai'] ?? '' }}">
          </div>
        </div>
        <div class="table-actions">
          <button type="submit" class="btn btn-primary btn-sm">Terapkan filter</button>
          <a href="{{ route('log-aktivitas.index') }}" class="btn btn-outline btn-sm">Reset</a>
        </div>
      </form>
    </section>

    <section class="card card-flush">
      <div class="card-header-bar">
        <h2 class="card-title">Riwayat aktivitas ({{ $logs->total() }})</h2>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Waktu</th>
              <th>Pengguna</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($logs as $log)
              <tr>
                <td>{{ $log->waktu?->format('d/m/Y H:i') ?? '-' }}</td>
                <td>{{ $log->user_label }}</td>
                <td>{{ $log->aksi }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="3" class="inventory-empty-cell">Belum ada aktivitas yang cocok dengan filter.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @if ($logs->hasPages())
        <div class="card-body-pad">{{ $logs->links('vendor.pagination.inventaris', ['label' => 'aktivitas']) }}</div>
      @endif
    </section>
  </div>
@endsection
