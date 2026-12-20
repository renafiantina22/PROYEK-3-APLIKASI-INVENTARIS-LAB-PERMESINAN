@extends('layouts.peminjam')

@section('title', 'Pengajuan Berhasil')

@section('content')
  <header class="pm-top">
    <div class="pm-brand-wrap">
      <img src="{{ asset('images/logo-polban.png') }}" alt="Logo POLBAN" class="brand-logo brand-logo-sm" />
      <span class="pm-brand">Inventaris Lab</span>
    </div>
    <span class="pm-lab">Lab Permesinan · {{ $user->name }}</span>

    <div class="pm-top-actions">
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="pm-btn sm pm-btn-logout">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
          <span>Keluar</span>
        </button>
      </form>
    </div>
  </header>

  <main class="pm-wrap compact">
    <div class="pm-card">
      <div class="pm-row" style="justify-content:space-between; margin-bottom:6px;">
        <h1>Pengajuan Berhasil Dikirim</h1>
        <span class="pm-badge pm-b-warn">{{ $peminjaman->status }}</span>
      </div>
      <p class="pm-muted" style="margin:0;">Pengajuan Anda menunggu verifikasi petugas laboratorium (PLP / Teknisi).</p>

      <h2 style="margin-top:16px;">Ringkasan Pengajuan</h2>
      <div class="pm-scroll">
        <table class="pm-tbl">
          <tbody>
            <tr>
              <th scope="row" style="width:36%;">Kode Peminjaman</th>
              <td><strong>{{ $peminjaman->kode_peminjaman }}</strong></td>
            </tr>
            <tr>
              <th scope="row">Peminjam</th>
              <td>{{ $peminjaman->nama_peminjam }} · {{ $peminjaman->nim_nip }}</td>
            </tr>
            <tr>
              <th scope="row">Kelas / Prodi</th>
              <td>{{ $peminjaman->kelas_prodi }}</td>
            </tr>
            <tr>
              <th scope="row">Jenis Peminjaman</th>
              <td>{{ $peminjaman->jenis_peminjaman }}</td>
            </tr>
            <tr>
              <th scope="row">Jadwal Peminjaman</th>
              <td>{{ $peminjaman->tanggal_pinjam->format('d/m/Y') }} {{ substr($peminjaman->waktu_mulai, 0, 5) }}</td>
            </tr>
            <tr>
              <th scope="row">Rencana Pengembalian</th>
              <td>{{ $peminjaman->tanggal_rencana_kembali->format('d/m/Y') }} {{ substr($peminjaman->waktu_rencana_kembali, 0, 5) }}</td>
            </tr>
            @if ($peminjaman->pilihanPaket->isNotEmpty())
              <tr>
                <th scope="row">Paket Dipilih</th>
                <td>
                  @foreach ($peminjaman->pilihanPaket as $pp)
                    <div>{{ $pp->paketPraktikum?->nama }} ×{{ $pp->jumlah_paket }}</div>
                  @endforeach
                </td>
              </tr>
            @endif
          </tbody>
        </table>
      </div>

      <h2 style="margin-top:16px;">Rincian Alat &amp; Bahan</h2>
      <div class="pm-scroll">
        <table class="pm-tbl">
          <thead>
            <tr>
              <th>Item</th>
              <th>Jenis</th>
              <th class="r">Jumlah</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($peminjaman->rincian as $item)
              @php
                $thumbUrl = $itemGambarMap[$item->id] ?? null;
                $itemNama = $item->tipe_item === 'alat' ? $item->jenisAlat?->nama : $item->bahanHabisPakai?->nama;
              @endphp
              <tr>
                <td>
                  <div class="item-media-row">
                    @if ($thumbUrl)
                      <img src="{{ $thumbUrl }}" alt="{{ $itemNama }}" class="item-thumb-sm" />
                    @endif
                    <div>
                      <strong>{{ $itemNama }}</strong>
                      @if ($item->unitAlat)
                        <div class="pm-note">
                          Unit {{ $item->unitAlat->kode_inventaris }}{{ $item->unitAlat->merek ? ' · ' . $item->unitAlat->merek : '' }}
                        </div>
                      @endif
                    </div>
                  </div>
                </td>
                <td>
                  @if ($item->tipe_item === 'alat')
                    <span class="pm-badge pm-b-blue">Alat</span>
                  @else
                    <span class="pm-badge {{ $item->bahanHabisPakai?->sifat === 'Pakai ulang' ? 'pm-b-blue' : 'pm-b-warn' }}">
                      {{ $item->bahanHabisPakai?->sifat ?? 'Bahan' }}
                    </span>
                  @endif
                </td>
                <td class="r">
                  {{ $item->jumlah }} {{ $item->tipe_item === 'alat' ? 'unit' : ($item->bahanHabisPakai?->satuan ?? '') }}
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <div class="pm-row" style="margin-top:16px;">
        <a href="{{ route('peminjam.portal') }}" class="pm-btn">Ajukan Peminjaman Baru</a>
      </div>
    </div>
  </main>
@endsection
