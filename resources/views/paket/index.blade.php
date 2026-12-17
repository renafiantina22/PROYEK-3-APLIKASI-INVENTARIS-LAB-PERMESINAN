@extends('layouts.app')

@section('title', 'Paket Praktikum')
@section('page_title', 'Paket Praktikum')

@section('header_actions')
  <a href="{{ route('paket.create') }}" class="btn btn-primary">+ Buat paket</a>
@endsection

@section('content')
  <div class="stack-16">
    <form method="GET" action="{{ route('paket.index') }}" class="card" style="padding:12px 14px;">
      <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
        <input
          type="text"
          name="q"
          class="input"
          style="flex:1; min-width:0;"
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

      @if ($pakets->isEmpty())
        <div class="paket-empty-box">
          {{ $query !== '' ? 'Tidak ada paket praktikum yang cocok dengan pencarian.' : 'Belum ada paket praktikum. Klik "+ Buat paket" untuk menambah.' }}
        </div>
      @else
        <div class="paket-grid">
          @foreach ($pakets as $paket)
            @php
              $komponenRows = $paket->komponen->map(function ($k) {
                  if ($k->tipe_item === 'alat' && $k->jenisAlat) {
                      return [
                          'nama' => $k->jenisAlat->nama,
                          'qty' => '×' . $k->jumlah,
                          'tag' => 'Alat',
                          'badge' => 'badge-info',
                      ];
                  }
                  if ($k->tipe_item === 'bahan' && $k->bahanHabisPakai) {
                      return [
                          'nama' => $k->bahanHabisPakai->nama,
                          'qty' => '×' . $k->jumlah . ' ' . $k->bahanHabisPakai->satuan,
                          'tag' => $k->bahanHabisPakai->sifat,
                          'badge' => $k->bahanHabisPakai->sifat === 'Pakai ulang' ? 'badge-cyan' : 'badge-warn',
                      ];
                  }
                  return null;
              })->filter()->values();
              $alatCount = $komponenRows->where('tag', 'Alat')->count();
              $bahanCount = $komponenRows->count() - $alatCount;
              $komponenGroups = array_filter([
                  'main' => $komponenRows->take(4),
                  'extra' => $komponenRows->slice(4),
              ], fn ($g) => $g->isNotEmpty());
            @endphp

            <article class="paket-card">
              <div class="paket-card-head">
                <div class="paket-card-head-main">
                  @if ($paket->gambarUrl())
                    <img src="{{ $paket->gambarUrl() }}" alt="{{ $paket->nama }}" class="item-thumb-sm" />
                  @endif
                  <div class="paket-card-title-wrap">
                    @if ($paket->kode)
                      <div class="paket-card-code-row">
                        <span class="inv-code">{{ $paket->kode }}</span>
                      </div>
                    @endif
                    <h3 class="paket-card-title">{{ $paket->nama }}</h3>
                    <p class="paket-card-desc">{{ $paket->keterangan ?: 'Tanpa keterangan singkat' }}</p>
                  </div>
                </div>
                <span class="badge {{ $paket->is_aktif ? 'badge-ok' : 'badge-neutral' }}" style="flex-shrink:0;">
                  {{ $paket->is_aktif ? 'Aktif' : 'Nonaktif' }}
                </span>
              </div>

              <div class="paket-card-body">
                <div class="paket-card-meta">
                  <span>{{ $alatCount }} alat</span>
                  <span aria-hidden="true">·</span>
                  <span>{{ $bahanCount }} bahan</span>
                </div>

                @if ($komponenRows->isEmpty())
                  <p class="meta-note" style="margin:0;">Belum ada komponen di dalam paket ini.</p>
                @else
                  @foreach ($komponenGroups as $groupKey => $rows)
                    @if ($groupKey === 'extra')
                      <details class="paket-more-wrap">
                        <summary class="paket-more-toggle">+ {{ $rows->count() }} komponen lainnya ▾</summary>
                    @endif
                    <div class="paket-comp-list">
                      @foreach ($rows as $row)
                        <div class="paket-comp-row">
                          <div class="paket-comp-left">
                            <span class="paket-comp-name" title="{{ $row['nama'] }}">{{ $row['nama'] }}</span>
                          </div>
                          <div class="paket-comp-right">
                            <span class="paket-comp-qty">{{ $row['qty'] }}</span>
                            <span class="badge {{ $row['badge'] }}">{{ $row['tag'] }}</span>
                          </div>
                        </div>
                      @endforeach
                    </div>
                    @if ($groupKey === 'extra')
                      </details>
                    @endif
                  @endforeach
                @endif
              </div>

              <div class="paket-card-foot">
                <span class="paket-card-foot-note">Total {{ $komponenRows->count() }} komponen</span>
                <div class="table-actions">
                  <a href="{{ route('paket.edit', $paket) }}" class="btn btn-outline btn-sm">Ubah</a>
                  <form method="POST" action="{{ route('paket.destroy', $paket) }}" onsubmit="return confirm('Yakin ingin menghapus paket {{ addslashes($paket->nama) }}?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                  </form>
                </div>
              </div>
            </article>
          @endforeach
        </div>
      @endif
    </section>
  </div>
@endsection
