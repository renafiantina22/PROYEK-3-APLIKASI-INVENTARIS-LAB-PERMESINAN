@extends('layouts.app')

@section('title', 'Pengguna')
@section('page_title', 'Pengguna')

@section('header_actions')
  <a href="{{ route('pengguna.create') }}" class="btn btn-primary btn-sm">+ Tambah pengguna</a>
@endsection

@section('content')
  <div class="stack-16">
    <div class="tab-bar" role="tablist" aria-label="Kategori akun pengguna">
      <a href="{{ route('pengguna.index', array_filter(['tab' => 'semua', 'q' => $query, 'status' => $status !== 'Semua' ? $status : null])) }}" role="tab" aria-selected="{{ $tab === 'semua' ? 'true' : 'false' }}" class="tab-btn {{ $tab === 'semua' ? 'active' : '' }}" style="text-decoration:none;">Semua akun ({{ $counts['semua'] }})</a>
      <a href="{{ route('pengguna.index', array_filter(['tab' => 'staf', 'q' => $query, 'status' => $status !== 'Semua' ? $status : null])) }}" role="tab" aria-selected="{{ $tab === 'staf' ? 'true' : 'false' }}" class="tab-btn {{ $tab === 'staf' ? 'active' : '' }}" style="text-decoration:none;">Akun staf ({{ $counts['staf'] }})</a>
      <a href="{{ route('pengguna.index', array_filter(['tab' => 'peminjam', 'q' => $query, 'status' => $status !== 'Semua' ? $status : null])) }}" role="tab" aria-selected="{{ $tab === 'peminjam' ? 'true' : 'false' }}" class="tab-btn {{ $tab === 'peminjam' ? 'active' : '' }}" style="text-decoration:none;">Akun peminjam ({{ $counts['peminjam'] }})</a>
    </div>

    <section class="card">
      <div class="inventory-card-head">
        <div>
          <h2 class="card-title">Daftar pengguna ({{ $users->count() }})</h2>
          <p class="inventory-result-count">Kelola akun admin, PLP/teknisi, kalab, dan terminal peminjam Lab Permesinan.</p>
        </div>
      </div>

      <form method="GET" action="{{ route('pengguna.index') }}" class="inline-filter-bar">
        <input type="hidden" name="tab" value="{{ $tab }}" />
        <div class="field-group">
          <label for="pg-search">Cari</label>
          <input id="pg-search" type="search" name="q" class="input" value="{{ $query }}" placeholder="Nama, username, email, atau identitas terminal" />
        </div>
        <div class="field-group">
          <label for="pg-status">Status</label>
          <select id="pg-status" name="status" class="select">
            <option value="Semua" {{ $status === 'Semua' ? 'selected' : '' }}>Semua</option>
            <option value="Aktif" {{ $status === 'Aktif' ? 'selected' : '' }}>Aktif</option>
            <option value="Nonaktif" {{ $status === 'Nonaktif' ? 'selected' : '' }}>Nonaktif</option>
          </select>
        </div>
        <div class="field-group" style="justify-content:flex-end;">
          <label>&nbsp;</label>
          <div style="display:flex; gap:8px;">
            <button type="submit" class="btn btn-outline btn-sm">Terapkan</button>
            @if ($query !== '' || $status !== 'Semua')
              <a href="{{ route('pengguna.index', ['tab' => $tab]) }}" class="btn btn-outline btn-sm">Reset</a>
            @endif
          </div>
        </div>
      </form>

      <div class="table-wrap inventory-scroll">
        <table>
          <thead>
            <tr>
              <th>Nama</th>
              <th>Username</th>
              <th>Role</th>
              <th>Keterangan</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($users as $item)
              @php
                $isSelf = $item->id === auth()->id();
                $keterangan = $item->tipe_akun === 'peminjam'
                    ? 'Terminal: ' . ($item->peminjam?->identitas_terminal ?? '-') . ($item->peminjam?->keterangan_terminal ? ' · ' . $item->peminjam->keterangan_terminal : '')
                    : 'Lab Permesinan';
              @endphp
              <tr>
                <td>
                  <strong>{{ $item->name }}</strong>
                  @if ($item->email)
                    <div class="explorer-subtext">{{ $item->email }}</div>
                  @endif
                </td>
                <td><span class="inv-tag">{{ $item->username }}</span></td>
                <td><span class="badge badge-role">{{ $item->roleLabel() }}</span></td>
                <td>{{ $keterangan }}</td>
                <td>
                  <span class="badge {{ $item->status === 'Aktif' ? 'badge-ok' : 'badge-danger' }}">{{ $item->status }}</span>
                </td>
                <td>
                  <div class="table-actions">
                    @if ($isSelf)
                      <span class="meta-note">Akun aktif</span>
                    @else
                      <form method="POST" action="{{ route('pengguna.toggle-status', $item) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-outline btn-sm">{{ $item->status === 'Aktif' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                      </form>
                      <form method="POST" action="{{ route('pengguna.destroy', $item) }}" onsubmit="return confirm('Hapus akun pengguna ini?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                      </form>
                    @endif
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="inventory-empty-cell">Belum ada pengguna untuk filter ini.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>

    <section class="card card-flush">
      <div class="card-header-bar">
        <h2 class="card-title">Log aktivitas terbaru</h2>
        <a href="{{ route('log-aktivitas.index') }}" class="btn btn-outline btn-sm">Lihat semua</a>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Waktu</th>
              <th>User</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($logAktivitasTerbaru as $log)
              <tr>
                <td>{{ $log->waktu?->format('d/m/Y H:i') ?? '-' }}</td>
                <td>{{ $log->user_label }}</td>
                <td>{{ $log->aksi }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="3" class="inventory-empty-cell">Belum ada aktivitas yang tercatat.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </div>
@endsection
