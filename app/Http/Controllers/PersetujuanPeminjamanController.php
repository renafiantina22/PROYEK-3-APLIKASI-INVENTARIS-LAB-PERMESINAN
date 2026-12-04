<?php

namespace App\Http\Controllers;

use App\Models\BahanHabisPakai;
use App\Models\JenisAlat;
use App\Models\Peminjaman;
use App\Models\RincianPeminjaman;
use App\Models\SerahUnit;
use App\Models\UnitAlat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PersetujuanPeminjamanController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $openId = $request->integer('open') ?: null;

        $pengajuanList = Peminjaman::where('status', 'Diajukan')
            ->with([
                'peminjam',
                'pilihanPaket.paketPraktikum',
                'rincian.jenisAlat',
                'rincian.bahanHabisPakai',
                'rincian.pilihanPaket.paketPraktikum',
            ])
            ->when($query !== '', function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('kode_peminjaman', 'like', "%{$query}%")
                        ->orWhere('nama_peminjam', 'like', "%{$query}%")
                        ->orWhere('nim_nip', 'like', "%{$query}%")
                        ->orWhere('nama_kelompok', 'like', "%{$query}%")
                        ->orWhere('jenis_peminjaman', 'like', "%{$query}%")
                        ->orWhere('mata_kuliah', 'like', "%{$query}%");
                });
            })
            ->oldest('created_at')
            ->get();

        $availableUnitsByJenis = UnitAlat::where('status', 'Tersedia')
            ->where('kondisi', 'Baik')
            ->orderBy('kode_inventaris')
            ->get()
            ->groupBy('jenis_alat_id');

        $bahanStockMap = BahanHabisPakai::pluck('stok', 'id');

        $jenisAlatOptions = JenisAlat::withCount([
            'unitAlat as tersedia_count' => fn ($q) => $q
                ->where('status', 'Tersedia')
                ->where('kondisi', 'Baik'),
        ])
            ->orderBy('nama')
            ->get();

        $stockEvaluations = [];
        foreach ($pengajuanList as $loan) {
            $demandAlat = [];
            $demandBahan = [];

            foreach ($loan->rincian as $item) {
                if ($item->tipe_item === 'alat' && $item->jenis_alat_id) {
                    $demandAlat[$item->jenis_alat_id] = ($demandAlat[$item->jenis_alat_id] ?? 0) + $item->jumlah;
                } elseif ($item->tipe_item === 'bahan' && $item->bahan_habis_pakai_id) {
                    $demandBahan[$item->bahan_habis_pakai_id] = ($demandBahan[$item->bahan_habis_pakai_id] ?? 0) + $item->jumlah;
                }
            }

            $itemStatuses = [];
            $hasShortage = false;

            foreach ($loan->rincian as $item) {
                if ($item->tipe_item === 'alat' && $item->jenis_alat_id) {
                    $avail = $availableUnitsByJenis->get($item->jenis_alat_id, collect())->count();
                    $needed = $demandAlat[$item->jenis_alat_id] ?? $item->jumlah;
                    $kurang = $needed > $avail;
                    if ($kurang) {
                        $hasShortage = true;
                    }
                    $itemStatuses[$item->id] = [
                        'tersedia' => $avail,
                        'diminta_total' => $needed,
                        'kurang' => $kurang,
                        'units' => $availableUnitsByJenis->get($item->jenis_alat_id, collect()),
                    ];
                } elseif ($item->tipe_item === 'bahan' && $item->bahan_habis_pakai_id) {
                    $avail = (int) ($bahanStockMap[$item->bahan_habis_pakai_id] ?? 0);
                    $needed = $demandBahan[$item->bahan_habis_pakai_id] ?? $item->jumlah;
                    $kurang = $needed > $avail;
                    if ($kurang) {
                        $hasShortage = true;
                    }
                    $itemStatuses[$item->id] = [
                        'tersedia' => $avail,
                        'diminta_total' => $needed,
                        'kurang' => $kurang,
                        'units' => collect(),
                    ];
                }
            }

            $stockEvaluations[$loan->id] = [
                'has_shortage' => $hasShortage,
                'items' => $itemStatuses,
            ];
        }

        return view('persetujuan.index', [
            'pengajuanList' => $pengajuanList,
            'stockEvaluations' => $stockEvaluations,
            'jenisAlatOptions' => $jenisAlatOptions,
            'query' => $query,
            'openId' => $openId ?? $pengajuanList->first()?->id,
        ]);
    }

    public function approve(Request $request, Peminjaman $peminjaman): RedirectResponse
    {
        if ($peminjaman->status !== 'Diajukan') {
            return redirect()->route('persetujuan.index')
                ->with('error', "Pengajuan {$peminjaman->kode_peminjaman} sudah diproses sebelumnya.");
        }

        $validated = $request->validate([
            'kondisi_awal' => ['nullable', Rule::in(['Baik', 'Rusak'])],
            'lengkap_awal' => ['nullable', 'boolean'],
            'bersih_awal' => ['nullable', 'boolean'],
            'catatan_awal' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user()->load('plpTeknisi');
        $plpId = $user->plpTeknisi?->id;

        $kondisiAwal = $validated['kondisi_awal'] ?? 'Baik';
        $lengkapAwal = $request->has('lengkap_awal') ? $request->boolean('lengkap_awal') : true;
        $bersihAwal = $request->has('bersih_awal') ? $request->boolean('bersih_awal') : true;
        $catatanAwal = filled($validated['catatan_awal'] ?? null) ? trim($validated['catatan_awal']) : null;

        try {
            $jumlahUnitDiserahkan = DB::transaction(function () use (
                $peminjaman,
                $user,
                $plpId,
                $kondisiAwal,
                $lengkapAwal,
                $bersihAwal,
                $catatanAwal
            ) {
                $lockedLoan = Peminjaman::whereKey($peminjaman->id)
                    ->lockForUpdate()
                    ->with(['rincian.jenisAlat', 'rincian.bahanHabisPakai'])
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

                foreach ($lockedLoan->rincian as $rincian) {
                    if ($rincian->tipe_item === 'alat' && $rincian->jenis_alat_id) {
                        $units = UnitAlat::where('jenis_alat_id', $rincian->jenis_alat_id)
                            ->where('status', 'Tersedia')
                            ->where('kondisi', 'Baik')
                            ->orderBy('kode_inventaris')
                            ->limit($rincian->jumlah)
                            ->lockForUpdate()
                            ->get();

                        if ($units->count() < $rincian->jumlah) {
                            $namaAlat = $rincian->jenisAlat?->nama ?? 'Alat';
                            throw ValidationException::withMessages([
                                'stok' => "Stok unit {$namaAlat} tidak mencukupi (dibutuhkan {$rincian->jumlah}, tersedia {$units->count()} unit).",
                            ]);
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
                                $user->id,
                                'Peminjaman',
                                "Dipinjam {$lockedLoan->nama_peminjam} ({$lockedLoan->kode_peminjaman})"
                            );

                            $allocatedCount++;
                        }
                    } elseif ($rincian->tipe_item === 'bahan' && $rincian->bahan_habis_pakai_id) {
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
                }

                $lockedLoan->update([
                    'status' => 'Aktif',
                    'alasan_tolak' => null,
                    'diverifikasi_oleh' => $plpId,
                    'diverifikasi_pada' => $waktuSerah,
                ]);

                return $allocatedCount;
            });
        } catch (ValidationException $e) {
            return redirect()->route('persetujuan.index', ['open' => $peminjaman->id])
                ->with('error', collect($e->errors())->flatten()->first() ?? 'Peminjaman gagal disetujui.');
        }

        return redirect()->route('persetujuan.index')
            ->with('success', "Peminjaman {$peminjaman->kode_peminjaman} disetujui ({$jumlahUnitDiserahkan} unit diserahkan). Status kini Aktif.");
    }

    public function reject(Request $request, Peminjaman $peminjaman): RedirectResponse
    {
        if ($peminjaman->status !== 'Diajukan') {
            return redirect()->route('persetujuan.index')
                ->with('error', "Pengajuan {$peminjaman->kode_peminjaman} sudah diproses sebelumnya.");
        }

        $validated = $request->validate([
            'alasan_tolak' => ['required', 'string', 'max:1000'],
        ], [
            'alasan_tolak.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $plpId = $request->user()->load('plpTeknisi')->plpTeknisi?->id;

        $peminjaman->update([
            'status' => 'Ditolak',
            'alasan_tolak' => trim($validated['alasan_tolak']),
            'diverifikasi_oleh' => $plpId,
            'diverifikasi_pada' => now(),
        ]);

        return redirect()->route('persetujuan.index')
            ->with('success', "Pengajuan {$peminjaman->kode_peminjaman} telah ditolak.");
    }

    public function updateItem(Request $request, Peminjaman $peminjaman, RincianPeminjaman $rincian): RedirectResponse
    {
        if ($peminjaman->status !== 'Diajukan' || $rincian->peminjaman_id !== $peminjaman->id) {
            return redirect()->route('persetujuan.index')
                ->with('error', 'Item tidak dapat diubah karena pengajuan sudah diproses.');
        }

        $rules = [
            'jumlah' => ['required', 'integer', 'min:1'],
        ];

        if ($rincian->tipe_item === 'alat') {
            $rules['jenis_alat_id'] = ['required', 'integer', 'exists:jenis_alat,id'];
        }

        $validated = $request->validate($rules);

        $updateData = ['jumlah' => (int) $validated['jumlah']];
        if ($rincian->tipe_item === 'alat' && isset($validated['jenis_alat_id'])) {
            $updateData['jenis_alat_id'] = (int) $validated['jenis_alat_id'];
        }

        $rincian->update($updateData);

        return redirect()->route('persetujuan.index', ['open' => $peminjaman->id])
            ->with('success', 'Item pengajuan berhasil diperbarui.');
    }

    public function destroyItem(Peminjaman $peminjaman, RincianPeminjaman $rincian): RedirectResponse
    {
        if ($peminjaman->status !== 'Diajukan' || $rincian->peminjaman_id !== $peminjaman->id) {
            return redirect()->route('persetujuan.index')
                ->with('error', 'Item tidak dapat dihapus karena pengajuan sudah diproses.');
        }

        if ($peminjaman->rincian()->count() <= 1) {
            return redirect()->route('persetujuan.index', ['open' => $peminjaman->id])
                ->with('error', 'Minimal harus ada 1 item pada pengajuan. Gunakan tombol Tolak jika ingin membatalkan seluruh pengajuan.');
        }

        $rincian->delete();

        return redirect()->route('persetujuan.index', ['open' => $peminjaman->id])
            ->with('success', 'Item berhasil dihapus dari pengajuan.');
    }
}
