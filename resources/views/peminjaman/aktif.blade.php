@extends('layouts.app')

@section('title', 'Peminjaman Aktif')
@section('page_title', 'Peminjaman Aktif')

@section('content')
  <div class="stack-16">
    <section class="card">
      <div class="inventory-card-head">
        <h2 class="card-title">Belum Dikembalikan ({{ $loans->count() }})</h2>
      </div>

      <div class="chip-row" style="margin-top:0; margin-bottom:14px;">
        @foreach ([
            'Semua' => "Semua ({$totalAktif})",
            'Terlambat' => "Terlambat ({$totalTerlambat})",
            'Praktikum' => 'Praktikum',
            'Dibawa keluar' => 'Dibawa keluar',
            'Antar-lab' => 'Antar-lab',
        ] as $key => $label)
          <a
            href="{{ route('peminjaman.aktif', array_filter(['filter' => $key === 'Semua' ? null : $key, 'q' => $query])) }}"
            class="filter-chip {{ $filter === $key ? 'active' : '' }}"
          >
            {{ $label }}
          </a>
        @endforeach
      </div>

      <form method="GET" action="{{ route('peminjaman.aktif') }}" style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:14px;">
        @if ($filter !== 'Semua')
          <input type="hidden" name="filter" value="{{ $filter }}" />
        @endif
        <input
          type="text"
          name="q"
          class="input"
          style="flex:1; min-width:220px;"
          value="{{ $query }}"
          placeholder="Cari kode peminjaman, nama peminjam, NIM/NIP, kelompok, atau mata kuliah..."
        />
        <button type="submit" class="btn btn-outline btn-sm">Cari</button>
        @if ($query !== '')
          <a href="{{ route('peminjaman.aktif', array_filter(['filter' => $filter === 'Semua' ? null : $filter])) }}" class="btn btn-outline btn-sm">Reset</a>
        @endif
      </form>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Peminjam</th>
              <th>Jenis</th>
              <th>Isi &amp; Unit Diserahkan</th>
              <th>Jadwal Pinjam</th>
              <th>Batas Kembali</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($loans as $loan)
              <tr class="{{ $loan->status === 'Terlambat' ? 'row-late' : '' }}">
                <td>
                  <strong>{{ $loan->nama_peminjam }}</strong>
                  <div class="explorer-subtext">{{ $loan->kode_peminjaman }} · {{ $loan->nim_nip }}</div>
                </td>
                <td>{{ $loan->jenis_peminjaman }}</td>
                <td>
                  @if ($loan->pilihanPaket->isNotEmpty())
                    <div style="display:flex; gap:4px; flex-wrap:wrap; margin-bottom:4px;">
                      @foreach ($loan->pilihanPaket as $pp)
                        <span class="badge badge-info">{{ $pp->paketPraktikum?->nama }} ×{{ $pp->jumlah_paket }}</span>
                      @endforeach
                    </div>
                  @endif
                  <div class="explorer-subtext">
                    {{ $loan->serahUnit->count() }} unit alat
                    @if ($loan->serahUnit->isNotEmpty())
                      ({{ $loan->serahUnit->pluck('unitAlat.kode_inventaris')->filter()->implode(', ') }})
                    @endif
                  </div>
                  @if ($loan->gambarSerahUrl())
                    <div class="item-media-row" style="margin-top:6px;">
                      <a href="{{ $loan->gambarSerahUrl() }}" target="_blank" rel="noopener">
                        <img src="{{ $loan->gambarSerahUrl() }}" alt="Bukti serah {{ $loan->kode_peminjaman }}" class="item-thumb-sm" />
                      </a>
                      <a href="{{ $loan->gambarSerahUrl() }}" target="_blank" rel="noopener" class="meta-note">Foto serah terima</a>
                    </div>
                  @endif
                </td>
                <td style="white-space:nowrap;">{{ $loan->tanggal_pinjam->format('d/m/Y') }} {{ substr($loan->waktu_mulai, 0, 5) }}</td>
                <td style="white-space:nowrap;">{{ $loan->tanggal_rencana_kembali->format('d/m/Y') }} {{ substr($loan->waktu_rencana_kembali, 0, 5) }}</td>
                <td>
                  <span class="badge {{ $loan->status === 'Terlambat' ? 'badge-danger' : 'badge-info' }}">{{ $loan->status }}</span>
                </td>
                <td>
                  <a href="{{ route('pengembalian.index', ['open' => $loan->id]) }}" class="btn btn-primary btn-sm">Proses Kembali</a>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="7" class="inventory-empty-cell">Tidak ada peminjaman aktif untuk filter ini.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </div>
@endsection
