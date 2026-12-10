<?php

namespace App\Http\Controllers;

use App\Models\BahanHabisPakai;
use App\Models\JenisAlat;
use App\Models\Peminjaman;
use App\Models\RincianPeminjaman;
use App\Models\UnitAlat;
use App\Services\PeminjamanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PersetujuanPeminjamanController extends Controller
{
    public function __construct(private readonly PeminjamanService $peminjamanService) {}

    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $openId = $request->integer('open') ?: null;

        $pengajuanList = Peminjaman::where('status', 'Diajukan')
            ->with([
                'peminjam',
                'pilihanPaket.paketPraktikum',
                'rincian.jenisAlat.unitAlat' => fn ($q) => $q
                    ->whereNotNull('gambar')
                    ->select(['id', 'jenis_alat_id', 'gambar', 'updated_at']),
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
        $itemGambarMap = [];
        foreach ($pengajuanList as $loan) {
            $demandAlat = [];
            $demandBahan = [];

            foreach ($loan->rincian as $item) {
                $itemGambarMap[$item->id] = $item->tipe_item === 'alat'
                    ? $this->peminjamanService->resolveJenisAlatGambarUrl($item->jenisAlat)
                    : $this->peminjamanService->resolveBahanGambarUrl($item->bahanHabisPakai);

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
            'itemGambarMap' => $itemGambarMap,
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
            'gambar_serah' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $gambarSerah = Peminjaman::storeUploadedImage($request->file('gambar_serah'), 'peminjaman');

        try {
            $jumlahUnitDiserahkan = $this->peminjamanService->approveAndHandover($peminjaman, $request->user(), [
                'kondisi_awal' => $validated['kondisi_awal'] ?? 'Baik',
                'lengkap_awal' => $request->has('lengkap_awal') ? $request->boolean('lengkap_awal') : true,
                'bersih_awal' => $request->has('bersih_awal') ? $request->boolean('bersih_awal') : true,
                'catatan_awal' => $validated['catatan_awal'] ?? null,
                'gambar_serah' => $gambarSerah,
            ]);
        } catch (ValidationException $e) {
            Peminjaman::removeStoredFile($gambarSerah);

            return redirect()->route('persetujuan.index', ['open' => $peminjaman->id])
                ->with('error', collect($e->errors())->flatten()->first() ?? 'Peminjaman gagal disetujui.');
        } catch (\Throwable $e) {
            Peminjaman::removeStoredFile($gambarSerah);
            throw $e;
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
