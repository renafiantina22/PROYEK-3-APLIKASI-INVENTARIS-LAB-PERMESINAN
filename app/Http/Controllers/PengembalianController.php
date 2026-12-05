<?php

namespace App\Http\Controllers;

use App\Models\BahanHabisPakai;
use App\Models\LaporanKerusakan;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\RincianPengembalian;
use App\Models\UnitAlat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengembalianController extends Controller
{
    public function aktif(Request $request): View
    {
        $this->syncStatusTerlambat();

        $query = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'Semua');
        $allowedFilters = ['Semua', 'Terlambat', 'Praktikum', 'Dibawa keluar', 'Antar-lab'];
        if (! in_array($filter, $allowedFilters, true)) {
            $filter = 'Semua';
        }

        $baseActive = Peminjaman::whereIn('status', ['Aktif', 'Terlambat']);
        $totalAktif = (clone $baseActive)->count();
        $totalTerlambat = (clone $baseActive)->where('status', 'Terlambat')->count();

        $loans = Peminjaman::whereIn('status', ['Aktif', 'Terlambat'])
            ->with([
                'pilihanPaket.paketPraktikum',
                'rincian.jenisAlat',
                'rincian.bahanHabisPakai',
                'serahUnit.unitAlat.jenisAlat',
            ])
            ->when($filter === 'Terlambat', fn ($q) => $q->where('status', 'Terlambat'))
            ->when($filter === 'Praktikum', fn ($q) => $q->where('jenis_peminjaman', 'Praktikum di Laboratorium'))
            ->when($filter === 'Dibawa keluar', fn ($q) => $q->where('jenis_peminjaman', 'Dibawa Keluar Laboratorium'))
            ->when($filter === 'Antar-lab', fn ($q) => $q->where('jenis_peminjaman', 'Peminjaman Antar-Laboratorium'))
            ->when($query !== '', function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('kode_peminjaman', 'like', "%{$query}%")
                        ->orWhere('nama_peminjam', 'like', "%{$query}%")
                        ->orWhere('nim_nip', 'like', "%{$query}%")
                        ->orWhere('nama_kelompok', 'like', "%{$query}%")
                        ->orWhere('mata_kuliah', 'like', "%{$query}%");
                });
            })
            ->orderBy('tanggal_rencana_kembali')
            ->orderBy('waktu_rencana_kembali')
            ->get();

        return view('peminjaman.aktif', [
            'loans' => $loans,
            'filter' => $filter,
            'query' => $query,
            'totalAktif' => $totalAktif,
            'totalTerlambat' => $totalTerlambat,
        ]);
    }

    public function index(Request $request): View
    {
        $this->syncStatusTerlambat();

        $query = trim((string) $request->query('q', ''));
        $openId = $request->integer('open') ?: null;

        $loans = Peminjaman::whereIn('status', ['Aktif', 'Terlambat'])
            ->with([
                'pilihanPaket.paketPraktikum',
                'serahUnit.unitAlat.jenisAlat',
                'serahUnit.rincianPeminjaman.pilihanPaket.paketPraktikum',
                'rincian.jenisAlat',
                'rincian.bahanHabisPakai',
                'rincian.pilihanPaket.paketPraktikum',
            ])
            ->when($query !== '', function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('kode_peminjaman', 'like', "%{$query}%")
                        ->orWhere('nama_peminjam', 'like', "%{$query}%")
                        ->orWhere('nim_nip', 'like', "%{$query}%")
                        ->orWhere('nama_kelompok', 'like', "%{$query}%");
                });
            })
            ->orderBy('tanggal_rencana_kembali')
            ->orderBy('waktu_rencana_kembali')
            ->get();

        return view('pengembalian.index', [
            'loans' => $loans,
            'query' => $query,
            'openId' => $openId ?? $loans->first()?->id,
        ]);
    }

    public function store(Request $request, Peminjaman $peminjaman): RedirectResponse
    {
        if (! in_array($peminjaman->status, ['Aktif', 'Terlambat'], true) || $peminjaman->pengembalian()->exists()) {
            return redirect()->route('pengembalian.index')
                ->with('error', "Peminjaman {$peminjaman->kode_peminjaman} sudah selesai atau tidak berstatus aktif.");
        }

        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
            'unit' => ['nullable', 'array'],
            'unit.*.kondisi_kembali' => ['required_with:unit', Rule::in(['Baik', 'Rusak', 'Hilang'])],
            'unit.*.lengkap' => ['nullable', 'boolean'],
            'unit.*.bersih' => ['nullable', 'boolean'],
            'unit.*.catatan' => ['nullable', 'string', 'max:255'],
            'bahan' => ['nullable', 'array'],
            'bahan.*.jumlah_kembali' => ['required_with:bahan', 'integer', 'min:0'],
            'bahan.*.kondisi_kembali' => [
                'required_with:bahan',
                Rule::in(['Kembali, layak pakai', 'Habis / aus terpakai', 'Rusak / patah']),
            ],
            'bahan.*.catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user()->load('plpTeknisi');
        $plpId = $user->plpTeknisi?->id;

        [$hasil, $damageReportsCreated] = DB::transaction(function () use ($peminjaman, $validated, $user, $plpId) {
            $lockedLoan = Peminjaman::whereKey($peminjaman->id)
                ->lockForUpdate()
                ->with([
                    'serahUnit.unitAlat.jenisAlat',
                    'rincian.bahanHabisPakai',
                ])
                ->firstOrFail();

            $waktuKembali = now();

            $pengembalian = Pengembalian::create([
                'peminjaman_id' => $lockedLoan->id,
                'diterima_oleh' => $plpId,
                'waktu_kembali' => $waktuKembali,
                'hasil' => 'Lengkap, baik',
                'catatan' => filled($validated['catatan'] ?? null) ? trim($validated['catatan']) : null,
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
                $itemCatatan = filled($input['catatan'] ?? null) ? trim($input['catatan']) : null;

                RincianPengembalian::create([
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
                        $user->id,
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
                        $user->id,
                        'Pengembalian',
                        "Dikembalikan rusak ({$lockedLoan->kode_peminjaman}): {$deskripsi}"
                    );

                    LaporanKerusakan::create([
                        'unit_alat_id' => $unit->id,
                        'bahan_habis_pakai_id' => null,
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
                        $user->id,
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
                $catatanBahan = filled($input['catatan'] ?? null) ? trim($input['catatan']) : null;

                RincianPengembalian::create([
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

        $pesan = "Pengembalian {$peminjaman->kode_peminjaman} selesai ({$hasil}).";
        if ($damageReportsCreated > 0) {
            $pesan .= " {$damageReportsCreated} laporan kerusakan otomatis dicatat.";
        }

        return redirect()->route('pengembalian.index')
            ->with('success', $pesan);
    }

    public function riwayat(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $jenis = (string) $request->query('jenis', 'Semua');
        $status = (string) $request->query('status', 'Semua');

        $loans = Peminjaman::whereIn('status', ['Selesai', 'Ditolak'])
            ->with([
                'pilihanPaket.paketPraktikum',
                'rincian.jenisAlat',
                'rincian.bahanHabisPakai',
                'pengembalian.penerima.user',
                'pengembalian.rincian.serahUnit.unitAlat.jenisAlat',
                'pengembalian.rincian.rincianPeminjaman.bahanHabisPakai',
            ])
            ->when(in_array($status, ['Selesai', 'Ditolak'], true), fn ($q) => $q->where('status', $status))
            ->when($jenis === 'Praktikum', fn ($q) => $q->where('jenis_peminjaman', 'Praktikum di Laboratorium'))
            ->when($jenis === 'Dibawa keluar', fn ($q) => $q->where('jenis_peminjaman', 'Dibawa Keluar Laboratorium'))
            ->when($jenis === 'Antar-lab', fn ($q) => $q->where('jenis_peminjaman', 'Peminjaman Antar-Laboratorium'))
            ->when($query !== '', function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('kode_peminjaman', 'like', "%{$query}%")
                        ->orWhere('nama_peminjam', 'like', "%{$query}%")
                        ->orWhere('nim_nip', 'like', "%{$query}%")
                        ->orWhere('nama_kelompok', 'like', "%{$query}%")
                        ->orWhere('mata_kuliah', 'like', "%{$query}%");
                });
            })
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('peminjaman.riwayat', [
            'loans' => $loans,
            'query' => $query,
            'jenis' => $jenis,
            'status' => $status,
        ]);
    }

    private function syncStatusTerlambat(): void
    {
        $now = now();
        $today = $now->toDateString();
        $currentTime = $now->format('H:i:s');

        Peminjaman::where('status', 'Aktif')
            ->where(function ($q) use ($today, $currentTime) {
                $q->whereDate('tanggal_rencana_kembali', '<', $today)
                    ->orWhere(function ($sameDay) use ($today, $currentTime) {
                        $sameDay->whereDate('tanggal_rencana_kembali', '=', $today)
                            ->where('waktu_rencana_kembali', '<', $currentTime);
                    });
            })
            ->update(['status' => 'Terlambat']);
    }
}
