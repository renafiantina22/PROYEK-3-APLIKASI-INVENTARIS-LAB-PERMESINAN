<?php

namespace App\Services;

use App\Models\BahanHabisPakai;
use App\Models\JenisAlat;
use App\Models\LaporanKerusakan;
use App\Models\PaketPraktikum;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\RincianPengembalian;
use App\Models\SerahUnit;
use App\Models\UnitAlat;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeminjamanService
{
    public function resolvePaketGambarUrl(?PaketPraktikum $paket): string
    {
        return $paket?->gambarUrl() ?? asset('images/dummy/paket-praktikum.svg');
    }

    public function resolveJenisAlatGambarUrl(?JenisAlat $jenisAlat): ?string
    {
        if (! $jenisAlat) {
            return null;
        }

        $units = $jenisAlat->relationLoaded('unitAlat')
            ? $jenisAlat->unitAlat
            : $jenisAlat->unitAlat()->whereNotNull('gambar')->get(['id', 'jenis_alat_id', 'gambar', 'updated_at']);

        $unitsWithImage = $units->filter(fn (UnitAlat $u) => filled($u->gambar));

        $uploaded = $unitsWithImage
            ->filter(fn (UnitAlat $u) => str_starts_with((string) $u->gambar, 'uploads/'))
            ->sortByDesc('updated_at')
            ->first();

        if ($uploaded) {
            return $uploaded->gambarUrl();
        }

        $firstUnit = $unitsWithImage->first();
        if ($firstUnit) {
            return $firstUnit->gambarUrl();
        }

        $fallback = match ($jenisAlat->jenis_ukur) {
            'Alat besar' => 'images/dummy/mesin-besar.svg',
            'Alat ukur' => 'images/dummy/alat-ukur.svg',
            default => 'images/dummy/perkakas-tangan.svg',
        };

        return asset($fallback);
    }

    public function resolveBahanGambarUrl(?BahanHabisPakai $bahan): ?string
    {
        if (! $bahan) {
            return null;
        }

        if ($bahan->gambarUrl()) {
            return $bahan->gambarUrl();
        }

        $fallback = str_starts_with((string) $bahan->kode, 'BHN-')
            ? 'images/dummy/bahan-logam.svg'
            : 'images/dummy/bahan-konsumsi.svg';

        return asset($fallback);
    }

    public function syncStatusTerlambat(): int
    {
        $now = now();
        $today = $now->toDateString();
        $currentTime = $now->format('H:i:s');

        return Peminjaman::where('status', 'Aktif')
            ->where(function ($q) use ($today, $currentTime) {
                $q->whereDate('tanggal_rencana_kembali', '<', $today)
                    ->orWhere(function ($sameDay) use ($today, $currentTime) {
                        $sameDay->whereDate('tanggal_rencana_kembali', '=', $today)
                            ->where('waktu_rencana_kembali', '<', $currentTime);
                    });
            })
            ->update(['status' => 'Terlambat']);
    }

    public function approveAndHandover(Peminjaman $peminjaman, User $petugas, array $pemeriksaanAwal): int
    {
        $plpId = $petugas->loadMissing('plpTeknisi')->plpTeknisi?->id;
        $kondisiAwal = $pemeriksaanAwal['kondisi_awal'] ?? 'Baik';
        $lengkapAwal = (bool) ($pemeriksaanAwal['lengkap_awal'] ?? true);
        $bersihAwal = (bool) ($pemeriksaanAwal['bersih_awal'] ?? true);
        $catatanAwal = filled($pemeriksaanAwal['catatan_awal'] ?? null)
            ? trim((string) $pemeriksaanAwal['catatan_awal'])
            : null;
        $gambarSerah = filled($pemeriksaanAwal['gambar_serah'] ?? null)
            ? (string) $pemeriksaanAwal['gambar_serah']
            : null;
        $unitPilihanMap = is_array($pemeriksaanAwal['unit_pilihan'] ?? null)
            ? $pemeriksaanAwal['unit_pilihan']
            : [];

        return DB::transaction(function () use (
            $peminjaman,
            $petugas,
            $plpId,
            $kondisiAwal,
            $lengkapAwal,
            $bersihAwal,
            $catatanAwal,
            $gambarSerah,
            $unitPilihanMap
        ) {
            $lockedLoan = Peminjaman::whereKey($peminjaman->id)
                ->lockForUpdate()
                ->with(['rincian.jenisAlat', 'rincian.unitAlat', 'rincian.bahanHabisPakai'])
                ->firstOrFail();

            if ($lockedLoan->status !== 'Diajukan') {
                throw ValidationException::withMessages([
                    'status' => "Pengajuan {$lockedLoan->kode_peminjaman} sudah tidak berstatus Diajukan.",
                ]);
            }

            if ($lockedLoan->rincian->isEmpty()) {
                throw ValidationException::withMessages([
                    'rincian' => 'Tidak ada item alat atau bahan pada pengajuan ini.',
                ]);
            }

            $allocatedCount = 0;
            $waktuSerah = now();

            $alatRincians = $lockedLoan->rincian
                ->where('tipe_item', 'alat')
                ->filter(fn ($r) => (bool) $r->jenis_alat_id)
                ->sortBy(function ($r) use ($unitPilihanMap) {
                    $picked = array_values(array_filter(
                        (array) ($unitPilihanMap[$r->id] ?? []),
                        fn ($v) => $v !== null && $v !== ''
                    ));
                    if ($picked !== []) {
                        return 0;
                    }

                    return $r->unit_alat_id ? 1 : 2;
                });

            foreach ($alatRincians as $rincian) {
                $pickedIds = array_values(array_map(
                    'intval',
                    array_filter(
                        (array) ($unitPilihanMap[$rincian->id] ?? []),
                        fn ($v) => $v !== null && $v !== ''
                    )
                ));

                $namaAlat = $rincian->jenisAlat?->nama ?? 'Alat';

                if ($pickedIds !== []) {
                    if (count($pickedIds) !== (int) $rincian->jumlah) {
                        throw ValidationException::withMessages([
                            'stok' => "Jumlah unit yang dipilih untuk {$namaAlat} harus {$rincian->jumlah} unit.",
                        ]);
                    }

                    if (count(array_unique($pickedIds)) !== count($pickedIds)) {
                        throw ValidationException::withMessages([
                            'stok' => "Unit alat yang dipilih untuk {$namaAlat} tidak boleh ganda.",
                        ]);
                    }

                    $lockedUnits = UnitAlat::whereIn('id', $pickedIds)
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id');

                    $units = collect();
                    foreach ($pickedIds as $uid) {
                        $unit = $lockedUnits->get($uid);
                        if (! $unit || (int) $unit->jenis_alat_id !== (int) $rincian->jenis_alat_id) {
                            throw ValidationException::withMessages([
                                'stok' => "Unit alat yang dipilih untuk {$namaAlat} tidak sesuai dengan jenis alatnya.",
                            ]);
                        }

                        if ($unit->status !== 'Tersedia' || $unit->kondisi !== 'Baik') {
                            throw ValidationException::withMessages([
                                'stok' => "Unit {$unit->kode_inventaris} sudah dipilih pada item lain atau sedang tidak tersedia.",
                            ]);
                        }

                        $units->push($unit);
                    }
                } elseif ($rincian->unit_alat_id && (int) $rincian->jumlah === 1) {
                    $unit = UnitAlat::whereKey($rincian->unit_alat_id)
                        ->lockForUpdate()
                        ->first();

                    if (! $unit || (int) $unit->jenis_alat_id !== (int) $rincian->jenis_alat_id) {
                        throw ValidationException::withMessages([
                            'stok' => "Unit alat yang diminta untuk {$namaAlat} tidak ditemukan.",
                        ]);
                    }

                    if ($unit->status !== 'Tersedia' || $unit->kondisi !== 'Baik') {
                        throw ValidationException::withMessages([
                            'stok' => "Unit {$unit->kode_inventaris} yang diminta peminjam sedang tidak tersedia. Silakan pilih unit pengganti.",
                        ]);
                    }

                    $units = collect([$unit]);
                } else {
                    $units = UnitAlat::where('jenis_alat_id', $rincian->jenis_alat_id)
                        ->where('status', 'Tersedia')
                        ->where('kondisi', 'Baik')
                        ->orderBy('kode_inventaris')
                        ->limit($rincian->jumlah)
                        ->lockForUpdate()
                        ->get();

                    if ($units->count() < $rincian->jumlah) {
                        throw ValidationException::withMessages([
                            'stok' => "Stok unit {$namaAlat} tidak mencukupi (dibutuhkan {$rincian->jumlah}, tersedia {$units->count()} unit).",
                        ]);
                    }
                }

                foreach ($units as $unit) {
                    $unit->update(['status' => 'Dipinjam']);

                    SerahUnit::create([
                        'peminjaman_id' => $lockedLoan->id,
                        'rincian_peminjaman_id' => $rincian->id,
                        'unit_alat_id' => $unit->id,
                        'diserahkan_oleh' => $plpId,
                        'waktu_serah' => $waktuSerah,
                        'kondisi_awal' => $kondisiAwal,
                        'lengkap_awal' => $lengkapAwal,
                        'bersih_awal' => $bersihAwal,
                        'catatan_awal' => $catatanAwal,
                    ]);

                    $unit->recordHistory(
                        $petugas->id,
                        'Peminjaman',
                        "Dipinjam {$lockedLoan->nama_peminjam} ({$lockedLoan->kode_peminjaman})"
                    );

                    $allocatedCount++;
                }
            }

            foreach ($lockedLoan->rincian->where('tipe_item', 'bahan') as $rincian) {
                if (! $rincian->bahan_habis_pakai_id) {
                    continue;
                }

                $bahan = BahanHabisPakai::whereKey($rincian->bahan_habis_pakai_id)
                    ->lockForUpdate()
                    ->first();

                if (! $bahan || $bahan->stok < $rincian->jumlah) {
                    $namaBahan = $bahan?->nama ?? 'Bahan';
                    $stokAda = $bahan?->stok ?? 0;
                    throw ValidationException::withMessages([
                        'stok' => "Stok bahan {$namaBahan} tidak mencukupi (dibutuhkan {$rincian->jumlah}, tersedia {$stokAda}).",
                    ]);
                }

                $bahan->adjustStock('keluar', $rincian->jumlah);
            }

            $updateLoan = [
                'status' => 'Aktif',
                'alasan_tolak' => null,
                'diverifikasi_oleh' => $plpId,
                'diverifikasi_pada' => $waktuSerah,
            ];
            if ($gambarSerah !== null) {
                $updateLoan['gambar_serah'] = $gambarSerah;
            }
            $lockedLoan->update($updateLoan);

            return $allocatedCount;
        });
    }

    public function completeReturn(Peminjaman $peminjaman, User $petugas, array $validated): array
    {
        $plpId = $petugas->loadMissing('plpTeknisi')->plpTeknisi?->id;

        return DB::transaction(function () use ($peminjaman, $validated, $petugas, $plpId) {
            $lockedLoan = Peminjaman::whereKey($peminjaman->id)
                ->lockForUpdate()
                ->with([
                    'serahUnit.unitAlat.jenisAlat',
                    'rincian.bahanHabisPakai',
                ])
                ->firstOrFail();

            $pengembalian = Pengembalian::create([
                'peminjaman_id' => $lockedLoan->id,
                'diterima_oleh' => $plpId,
                'waktu_kembali' => now(),
                'hasil' => 'Lengkap, baik',
                'catatan' => filled($validated['catatan'] ?? null) ? trim((string) $validated['catatan']) : null,
                'gambar' => filled($validated['gambar'] ?? null) ? (string) $validated['gambar'] : null,
            ]);

            $hasDamage = false;
            $hasLoss = false;
            $damageCount = 0;

            $unitInputs = $validated['unit'] ?? [];
            foreach ($lockedLoan->serahUnit as $serah) {
                $input = $unitInputs[$serah->id] ?? [];
                $kondisi = $input['kondisi_kembali'] ?? 'Baik';
                $lengkap = $kondisi === 'Hilang' ? false : (bool) ($input['lengkap'] ?? true);
                $bersih = $kondisi === 'Hilang' ? false : (bool) ($input['bersih'] ?? true);
                $itemCatatan = filled($input['catatan'] ?? null) ? trim((string) $input['catatan']) : null;

                $rincianPengembalian = RincianPengembalian::create([
                    'pengembalian_id' => $pengembalian->id,
                    'serah_unit_id' => $serah->id,
                    'rincian_peminjaman_id' => $serah->rincian_peminjaman_id,
                    'jumlah_kembali' => $kondisi === 'Hilang' ? 0 : 1,
                    'kondisi_kembali' => $kondisi,
                    'lengkap' => $lengkap,
                    'bersih' => $bersih,
                    'catatan' => $itemCatatan,
                ]);

                $unit = UnitAlat::whereKey($serah->unit_alat_id)->lockForUpdate()->with('jenisAlat')->first();
                if (! $unit) {
                    continue;
                }

                if ($kondisi === 'Baik') {
                    $unit->update([
                        'kondisi' => 'Baik',
                        'status' => 'Tersedia',
                    ]);
                    $unit->recordHistory(
                        $petugas->id,
                        'Pengembalian',
                        "Dikembalikan {$lockedLoan->nama_peminjam} ({$lockedLoan->kode_peminjaman}), kondisi baik"
                    );
                } elseif ($kondisi === 'Rusak') {
                    $hasDamage = true;
                    $unit->update([
                        'kondisi' => 'Rusak',
                        'status' => 'Tidak tersedia',
                    ]);
                    $deskripsi = $itemCatatan
                        ?: "Ditemukan rusak saat pengembalian {$lockedLoan->kode_peminjaman} oleh {$lockedLoan->nama_peminjam}";
                    $unit->recordHistory(
                        $petugas->id,
                        'Pengembalian',
                        "Dikembalikan rusak ({$lockedLoan->kode_peminjaman}): {$deskripsi}"
                    );

                    LaporanKerusakan::create([
                        'unit_alat_id' => $unit->id,
                        'bahan_habis_pakai_id' => null,
                        'rincian_pengembalian_id' => $rincianPengembalian->getKey(),
                        'plp_teknisi_id' => $plpId,
                        'nama_alat_unit' => trim(($unit->jenisAlat?->nama ?? 'Unit alat').' '.$unit->kode_inventaris),
                        'bagian_rusak' => 'Kerusakan saat pengembalian',
                        'tingkat_kerusakan' => 'Minor',
                        'ditemukan_saat' => 'Pengembalian',
                        'deskripsi_kerusakan' => $deskripsi,
                        'tindak_lanjut' => 'Ajukan perbaikan',
                        'status' => 'Dilaporkan',
                        'status_kalab' => 'Belum Ditinjau',
                    ]);
                    $damageCount++;
                } else {
                    $hasLoss = true;
                    $unit->update([
                        'status' => 'Tidak tersedia',
                        'catatan' => $itemCatatan ?: "Dilaporkan hilang pada {$lockedLoan->kode_peminjaman}",
                    ]);
                    $unit->recordHistory(
                        $petugas->id,
                        'Pengembalian',
                        "Dilaporkan hilang pada pengembalian {$lockedLoan->kode_peminjaman} ({$lockedLoan->nama_peminjam})"
                    );
                }
            }

            $bahanInputs = $validated['bahan'] ?? [];
            foreach ($lockedLoan->rincian->where('tipe_item', 'bahan') as $rincian) {
                $bahan = $rincian->bahan_habis_pakai_id
                    ? BahanHabisPakai::whereKey($rincian->bahan_habis_pakai_id)->lockForUpdate()->first()
                    : null;

                if (! $bahan) {
                    continue;
                }

                if ($bahan->sifat !== 'Pakai ulang') {
                    RincianPengembalian::create([
                        'pengembalian_id' => $pengembalian->id,
                        'serah_unit_id' => null,
                        'rincian_peminjaman_id' => $rincian->id,
                        'jumlah_kembali' => 0,
                        'kondisi_kembali' => 'Habis terpakai',
                        'lengkap' => true,
                        'bersih' => true,
                        'catatan' => null,
                    ]);

                    continue;
                }

                $input = $bahanInputs[$rincian->id] ?? [];
                $kondisiBahan = $input['kondisi_kembali'] ?? 'Kembali, layak pakai';
                $jumlahKembali = min($rincian->jumlah, max(0, (int) ($input['jumlah_kembali'] ?? $rincian->jumlah)));
                $catatanBahan = filled($input['catatan'] ?? null) ? trim((string) $input['catatan']) : null;

                $rincianPengembalian = RincianPengembalian::create([
                    'pengembalian_id' => $pengembalian->id,
                    'serah_unit_id' => null,
                    'rincian_peminjaman_id' => $rincian->id,
                    'jumlah_kembali' => $jumlahKembali,
                    'kondisi_kembali' => $kondisiBahan,
                    'lengkap' => $jumlahKembali >= $rincian->jumlah,
                    'bersih' => $kondisiBahan === 'Kembali, layak pakai',
                    'catatan' => $catatanBahan,
                ]);

                if ($kondisiBahan === 'Kembali, layak pakai' && $jumlahKembali > 0) {
                    $bahan->adjustStock('masuk', $jumlahKembali);
                }

                if ($kondisiBahan === 'Rusak / patah') {
                    $hasDamage = true;
                    $deskripsi = $catatanBahan
                        ?: "Bahan pakai ulang rusak/patah saat pengembalian {$lockedLoan->kode_peminjaman} oleh {$lockedLoan->nama_peminjam}";

                    LaporanKerusakan::create([
                        'unit_alat_id' => null,
                        'bahan_habis_pakai_id' => $bahan->id,
                        'rincian_pengembalian_id' => $rincianPengembalian->getKey(),
                        'plp_teknisi_id' => $plpId,
                        'nama_alat_unit' => trim($bahan->nama.' '.$bahan->kode),
                        'bagian_rusak' => 'Rusak / patah saat pengembalian',
                        'tingkat_kerusakan' => 'Minor',
                        'ditemukan_saat' => 'Pengembalian',
                        'deskripsi_kerusakan' => $deskripsi,
                        'tindak_lanjut' => 'Ajukan perbaikan',
                        'status' => 'Dilaporkan',
                        'status_kalab' => 'Belum Ditinjau',
                    ]);
                    $damageCount++;
                }
            }

            $hasilAkhir = match (true) {
                $hasDamage && $hasLoss => 'Rusak & Hilang',
                $hasDamage => 'Rusak',
                $hasLoss => 'Hilang',
                default => 'Lengkap, baik',
            };

            $pengembalian->update(['hasil' => $hasilAkhir]);
            $lockedLoan->update(['status' => 'Selesai']);

            return [$hasilAkhir, $damageCount];
        });
    }
}
