@extends('layouts.app')

@section('title', ($canManage ? 'Kelola Unit Alat: ' : 'Rincian Unit Alat: ') . $unit->kode_inventaris)
@section('page_title', ($canManage ? 'Kelola Unit Alat: ' : 'Rincian Unit Alat: ') . $unit->kode_inventaris)

@section('header_actions')
  @php
    $lokasiUrl = route('lokasi.index', array_filter(['area_id' => $unit->area_id, 'lemari_id' => $unit->lemari_id, 'rak_id' => $unit->rak_id]));
    $fromJenis = request()->query('from') === 'jenis-alat' && $unit->jenis_alat_id;
  @endphp
  @if ($canManage)
    @if ($fromJenis)
      <a href="{{ route('jenis-alat.show', $unit->jenis_alat_id) }}" class="btn btn-back btn-sm">← Kembali ke Daftar Unit</a>
    @else
      <a href="{{ $lokasiUrl }}" class="btn btn-back btn-sm">← Kembali ke Lokasi</a>
    @endif
  @else
    @if (! $readOnly)
      <a href="{{ $lokasiUrl }}" class="btn btn-outline btn-sm">Lihat di Lokasi</a>
    @endif
    <a href="{{ route('alat.index') }}" class="btn btn-back btn-sm">← Kembali ke Daftar</a>
  @endif
@endsection

@section('content')
  <div class="stack-16">
    @if ($errors->any())
      <div class="inline-alert inline-alert-danger" role="alert">
        <strong>Periksa input:</strong> <span>{{ $errors->first() }}</span>
      </div>
    @endif

    <section class="card stack-16">
      <div class="card-head-between">
        <div>
          <h2 class="card-title">{{ $unit->jenisAlat?->nama ?? 'Unit Alat' }}</h2>
          <p class="meta-note">No. inventaris <span class="inv-code">{{ $unit->kode_inventaris }}</span> · {{ $unit->jenisAlat?->kategori }} · {{ $unit->jenisAlat?->jenis_ukur }}</p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
          <span class="badge {{ $unit->kondisi === 'Baik' ? 'badge-ok' : 'badge-danger' }}">Kondisi: {{ $unit->kondisi }}</span>
          <span class="badge {{ $unit->status === 'Tersedia' ? 'badge-ok' : ($unit->status === 'Dipinjam' ? 'badge-info' : 'badge-danger') }}">Status: {{ $unit->status }}</span>
        </div>
      </div>

      @if ($unit->gambarUrl())
        <div>
          <img src="{{ $unit->gambarUrl() }}" alt="{{ $unit->jenisAlat?->nama ?? $unit->kode_inventaris }}" class="item-thumb-preview" />
        </div>
      @endif

      <div class="approval-meta-grid">
        <div><span>No. Inventaris</span><strong>{{ $unit->kode_inventaris }}</strong></div>
        <div><span>Nama Alat</span><strong>{{ $unit->jenisAlat?->nama ?? '-' }}</strong></div>
        <div><span>Kategori</span><strong>{{ $unit->jenisAlat?->kategori ?? '-' }}</strong></div>
        <div><span>Merek</span><strong>{{ $unit->merek ?: '-' }}</strong></div>
        <div><span>Spesifikasi</span><strong>{{ $unit->jenisAlat?->spesifikasi ?: '-' }}</strong></div>
        <div><span>Area Penyimpanan</span><strong>{{ $unit->area?->nama ?: '-' }}</strong></div>
        <div><span>Lemari</span><strong>{{ $unit->lemari?->nama ?: 'Langsung di Area' }}</strong></div>
        <div><span>Rak</span><strong>{{ $unit->rak?->nama ?: 'Tanpa sekat rak' }}</strong></div>
        <div><span>Lokasi Lengkap</span><strong>{{ $unit->lokasiLabel() ?: '-' }}</strong></div>
        <div><span>Catatan Unit</span><strong>{{ $unit->catatan ?: '-' }}</strong></div>
      </div>
    </section>

    @if ($canManage)
      <section class="card stack-16">
        <div class="card-head-between">
          <h2 class="card-title">Ubah Data &amp; Lokasi Unit Alat</h2>
          <div class="location-pill">{{ $unit->lokasiLabel() ?: '-' }}</div>
        </div>

        <form method="POST" action="{{ route('alat.update', $unit) }}" enctype="multipart/form-data" class="stack-16">
          @csrf
          @method('PUT')

          <div class="form-grid-4">
            <div class="field-group">
              <label for="det-kode">No. Inventaris <span class="req-star">*</span></label>
              <input id="det-kode" name="kode_inventaris" class="input" value="{{ old('kode_inventaris', $unit->kode_inventaris) }}" required />
            </div>
            <div class="field-group">
              <label for="alat-nama">Nama Alat <span class="req-star">*</span></label>
              <input id="alat-nama" name="nama_alat" class="input" value="{{ old('nama_alat', $unit->jenisAlat?->nama) }}" required />
            </div>
            <div class="field-group">
              <label for="det-merek">Merk</label>
              <input id="det-merek" name="merek" class="input" value="{{ old('merek', $unit->merek) }}" placeholder="Contoh: Mitutoyo / Krisbow" />
            </div>
            <div class="field-group">
              <label for="alat-kat">Kategori <span class="req-star">*</span></label>
              <select id="alat-kat" name="kategori" class="select" required>
                <option value="Alat kecil" {{ old('kategori', $unit->jenisAlat?->kategori ?? 'Alat kecil') === 'Alat kecil' ? 'selected' : '' }}>Alat kecil</option>
                <option value="Alat besar" {{ old('kategori', $unit->jenisAlat?->kategori) === 'Alat besar' ? 'selected' : '' }}>Alat besar</option>
              </select>
            </div>
            <div class="field-group" style="grid-column: span 2;">
              <label for="alat-spek">Spesifikasi <span class="req-star">*</span></label>
              <input id="alat-spek" name="spesifikasi" class="input" value="{{ old('spesifikasi', $unit->jenisAlat?->spesifikasi) }}" required />
            </div>
            @include('partials.jenis-alat-selector', [
              'jenisAlats' => $jenisAlats,
              'selectedJenisAlatId' => $unit->jenis_alat_id,
            ])
            <div class="field-group">
              <label for="det-kondisi">Kondisi <span class="req-star">*</span></label>
              <select id="det-kondisi" name="kondisi" class="select" required>
                <option value="Baik" {{ old('kondisi', $unit->kondisi) === 'Baik' ? 'selected' : '' }}>Baik</option>
                <option value="Rusak" {{ old('kondisi', $unit->kondisi) === 'Rusak' ? 'selected' : '' }}>Rusak</option>
              </select>
            </div>
          </div>

          <div class="grid-3">
            <div class="field-group">
              <label for="det-status">Status <span class="req-star">*</span></label>
              <select id="det-status" name="status" class="select" required>
                <option value="Tersedia" {{ old('status', $unit->status) === 'Tersedia' ? 'selected' : '' }}>Tersedia</option>
                <option value="Dipinjam" {{ old('status', $unit->status) === 'Dipinjam' ? 'selected' : '' }}>Dipinjam</option>
                <option value="Tidak tersedia" {{ old('status', $unit->status) === 'Tidak tersedia' ? 'selected' : '' }}>Tidak tersedia</option>
              </select>
            </div>
            <div class="field-group">
              <label for="det-catatan">Catatan</label>
              <input id="det-catatan" name="catatan" class="input" value="{{ old('catatan', $unit->catatan) }}" placeholder="Opsional" />
            </div>
            <div class="field-group">
              <label for="det-gambar">Ganti Foto / Gambar</label>
              <input id="det-gambar" type="file" name="gambar" class="input" accept="image/*" />
            </div>
          </div>

          <div class="grid-3">
            <div class="field-group">
              <label for="loc-area">Area <span class="req-star">*</span></label>
              <select id="loc-area" name="area_id" class="select" required>
                @foreach ($allAreas as $a)
                  <option value="{{ $a->id }}" {{ (string) old('area_id', $unit->area_id) === (string) $a->id ? 'selected' : '' }}>{{ $a->nama }}</option>
                @endforeach
              </select>
            </div>
            <div class="field-group">
              <label for="loc-lemari">Lemari (opsional)</label>
              <select id="loc-lemari" name="lemari_id" class="select">
                <option value="">— Simpan langsung di Area (tanpa lemari) —</option>
                @foreach ($allLemaris as $lk)
                  <option value="{{ $lk->id }}" data-area="{{ $lk->area_id }}" {{ (string) old('lemari_id', $unit->lemari_id) === (string) $lk->id ? 'selected' : '' }}>{{ $lk->nama }}</option>
                @endforeach
              </select>
            </div>
            <div class="field-group">
              <label for="loc-rak">Rak (opsional)</label>
              <select id="loc-rak" name="rak_id" class="select">
                <option value="">— Tanpa sekat rak —</option>
                @foreach ($allRaks as $rk)
                  <option value="{{ $rk->id }}" data-lemari="{{ $rk->lemari_id }}" {{ (string) old('rak_id', $unit->rak_id) === (string) $rk->id ? 'selected' : '' }}>{{ $rk->nama }}</option>
                @endforeach
              </select>
            </div>
          </div>

          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
          </div>
        </form>

        <div style="border-top:1px solid var(--color-border); padding-top:12px; display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap;">
          <span class="meta-note">Hapus unit alat jika sudah tidak digunakan di laboratorium.</span>
          <form method="POST" action="{{ route('alat.destroy', $unit) }}" onsubmit="return confirm('Hapus unit alat {{ $unit->kode_inventaris }}?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger-outline btn-sm">Hapus Unit</button>
          </form>
        </div>
      </section>
    @endif

    <section class="card stack-16">
      <div class="card-head-between">
        <h2 class="card-title">Riwayat Kejadian</h2>
        <span class="meta-note">{{ $unit->riwayat->count() }} catatan</span>
      </div>

      @if ($canAddRiwayat)
        <form method="POST" action="{{ route('alat.riwayat.store', $canManage ? ['unitAlat' => $unit, 'kelola' => 1] : $unit) }}" class="stack-16" style="gap:10px;">
          @csrf
          <div class="grid-3">
            <div class="field-group">
              <label for="rw-tanggal">Tanggal <span class="req-star">*</span></label>
              <input id="rw-tanggal" type="date" name="tanggal_kejadian" class="input" value="{{ old('tanggal_kejadian', now()->toDateString()) }}" required />
            </div>
            <div class="field-group">
              <label for="rw-jenis">Jenis Kejadian <span class="req-star">*</span></label>
              <select id="rw-jenis" name="jenis_kejadian" class="select" required>
                @foreach (['Catatan', 'Pengecekan', 'Kalibrasi', 'Pemeliharaan'] as $jenis)
                  <option value="{{ $jenis }}" {{ old('jenis_kejadian', 'Catatan') === $jenis ? 'selected' : '' }}>{{ $jenis }}</option>
                @endforeach
              </select>
            </div>
            <div class="field-group">
              <label for="rw-kejadian">Keterangan <span class="req-star">*</span></label>
              <input id="rw-kejadian" name="kejadian" class="input" value="{{ old('kejadian') }}" placeholder="Contoh: Pengecekan berkala / kalibrasi" required />
            </div>
          </div>
          <div>
            <button type="submit" class="btn btn-outline btn-sm">+ Tambah Catatan</button>
          </div>
        </form>
      @endif

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Tanggal</th>
              <th>Jenis</th>
              <th>Keterangan</th>
              <th>Petugas</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($unit->riwayat as $row)
              <tr>
                <td>{{ $row->tanggal_kejadian?->format('d M Y') ?? '-' }}</td>
                <td><span class="badge badge-neutral">{{ $row->jenis_kejadian }}</span></td>
                <td>{{ $row->kejadian }}</td>
                <td>{{ $row->user ? explode(',', $row->user->name)[0] : 'Sistem' }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="4" class="inventory-empty-cell">Belum ada catatan riwayat.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>

    <section class="card card-flush">
      <div class="card-header-bar">
        <h2 class="card-title">Jadwal Perawatan Unit</h2>
        <span class="meta-note">{{ $unit->jadwalPerawatan->count() }} jadwal</span>
      </div>
      <div class="dash-table-scroll">
        <table>
          <thead>
            <tr>
              <th>Jenis Perawatan</th>
              <th>Periode</th>
              <th>Terakhir</th>
              <th>Jadwal Berikutnya</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($unit->jadwalPerawatan as $jadwal)
              <tr>
                <td>{{ $jadwal->jenis_perawatan }}</td>
                <td>{{ $jadwal->periode }}</td>
                <td>{{ $jadwal->tanggal_terakhir?->format('d M Y') ?? '-' }}</td>
                <td>{{ $jadwal->jadwal_berikutnya?->format('d M Y') ?? '-' }}</td>
                <td>
                  <span class="badge {{ $jadwal->status_jadwal === 'Jatuh tempo' ? 'badge-danger' : ($jadwal->status_jadwal === 'Segera' ? 'badge-warn' : 'badge-info') }}">{{ $jadwal->status_jadwal }}</span>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="inventory-empty-cell">Belum ada jadwal perawatan untuk unit alat ini.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>

    <section class="card card-flush">
      <div class="card-header-bar">
        <h2 class="card-title">Riwayat Laporan Kerusakan Unit</h2>
        <span class="meta-note">{{ $unit->laporanKerusakan->count() }} laporan</span>
      </div>
      <div class="dash-table-scroll">
        <table>
          <thead>
            <tr>
              <th>Bagian Rusak</th>
              <th>Tingkat</th>
              <th>Pelapor</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($unit->laporanKerusakan as $laporan)
              <tr>
                <td>{{ $laporan->bagian_rusak }}</td>
                <td><span class="badge {{ $laporan->tingkat_kerusakan === 'Berat' ? 'badge-danger' : 'badge-warn' }}">{{ $laporan->tingkat_kerusakan }}</span></td>
                <td>{{ $laporan->plpTeknisi?->user?->name ?? '-' }}</td>
                <td><span class="badge {{ in_array($laporan->status, ['Selesai', 'Diperbaiki'], true) ? 'badge-ok' : 'badge-info' }}">{{ $laporan->status }}</span></td>
              </tr>
            @empty
              <tr>
                <td colspan="4" class="inventory-empty-cell">Belum ada laporan kerusakan untuk unit alat ini.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </div>
@endsection

@push('scripts')
  @include('partials.lokasi-cascade-script')
  @include('partials.jenis-alat-selector-script')
@endpush
