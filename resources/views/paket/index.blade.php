@extends('layouts.app')

@section('title', 'Paket Praktikum')
@section('page_title', 'Paket Praktikum')

@section('header_actions')
  <a href="{{ route('paket.create') }}" class="btn btn-primary">+ Buat paket</a>
@endsection

@section('content')
  <div class="stack-16">
    <form method="GET" action="{{ route('paket.index') }}" class="card" style="padding:14px 18px;">
      <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <input
          type="text"
          name="q"
          class="input"
          style="flex:1; min-width:220px;"
          value="{{ $query }}"
          placeholder="Cari nama paket, kode, atau keterangan..."
        />
        <button type="submit" class="btn btn-outline btn-sm">Cari</button>
        @if ($query !== '')
          <a href="{{ route('paket.index') }}" class="btn btn-outline btn-sm">Reset</a>
        @endif
      </div>
    </form>

    <section class="card">
      <div class="inventory-card-head">
        <h2 class="card-title">Daftar Paket ({{ $pakets->count() }})</h2>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Paket</th>
              <th>Isi Komponen</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($pakets as $paket)
              <tr>
                <td>
                  <div class="item-media-row">
                    @if ($paket->gambarUrl())
                      <img src="{{ $paket->gambarUrl() }}" alt="{{ $paket->nama }}" class="item-thumb-sm" />
                    @endif
                    <div>
                      <strong>{{ $paket->nama }}</strong>
                      <div class="explorer-subtext">
                        {{ $paket->kode ? $paket->kode . ' · ' : '' }}{{ $paket->keterangan ?: 'Tanpa keterangan singkat' }}
                      </div>
                    </div>
                  </div>
                </td>
                <td>
                  @if ($paket->komponen->isEmpty())
                    <span class="meta-note">Belum ada komponen</span>
                  @else
                    <div style="display:flex; flex-direction:column; gap:4px;">
                      @foreach ($paket->komponen as $komp)
                        @if ($komp->tipe_item === 'alat' && $komp->jenisAlat)
                          <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                            <span>{{ $komp->jenisAlat->nama }}</span>
                            <span class="meta-note">×{{ $komp->jumlah }}</span>
                            <span class="badge badge-info">Alat</span>
                          </div>
                        @elseif ($komp->tipe_item === 'bahan' && $komp->bahanHabisPakai)
                          <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                            <span>{{ $komp->bahanHabisPakai->nama }}</span>
                            <span class="meta-note">×{{ $komp->jumlah }} {{ $komp->bahanHabisPakai->satuan }}</span>
                            <span class="badge {{ $komp->bahanHabisPakai->sifat === 'Pakai ulang' ? 'badge-cyan' : 'badge-warn' }}">
                              {{ $komp->bahanHabisPakai->sifat }}
                            </span>
                          </div>
                        @endif
                      @endforeach
                    </div>
                  @endif
                </td>
                <td>
                  <span class="badge {{ $paket->is_aktif ? 'badge-ok' : 'badge-neutral' }}">
                    {{ $paket->is_aktif ? 'Aktif' : 'Nonaktif' }}
                  </span>
                </td>
                <td>
                  <div class="table-actions">
                    <a href="{{ route('paket.edit', $paket) }}" class="btn btn-outline btn-sm">Ubah</a>
                    <form method="POST" action="{{ route('paket.destroy', $paket) }}" onsubmit="return confirm('Yakin ingin menghapus paket {{ addslashes($paket->nama) }}?');">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                    </form>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="4" class="inventory-empty-cell">
                  {{ $query !== '' ? 'Tidak ada paket praktikum yang cocok dengan pencarian.' : 'Belum ada paket praktikum. Klik "+ Buat paket" untuk menambah.' }}
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </div>
@endsection
