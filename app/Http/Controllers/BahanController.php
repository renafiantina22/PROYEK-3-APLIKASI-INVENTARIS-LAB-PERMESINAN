<?php

namespace App\Http\Controllers;

use App\Models\AreaPenyimpanan;
use App\Models\BahanHabisPakai;
use App\Models\LemariPenyimpanan;
use App\Models\RakPenyimpanan;
use App\Services\LogAktivitasService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class BahanController extends Controller
{
    public function __construct(private readonly LogAktivitasService $logAktivitasService) {}

    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $sifat = (string) $request->query('sifat', 'Semua');
        $areaId = $request->query('area_id', 'Semua');
        $status = (string) $request->query('status', 'Semua');

        $barangs = BahanHabisPakai::with(['area', 'lemari', 'rak'])
            ->when($query !== '', function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('kode', 'like', "%{$query}%")
                        ->orWhere('nama', 'like', "%{$query}%")
                        ->orWhere('merek', 'like', "%{$query}%")
                        ->orWhere('spesifikasi', 'like', "%{$query}%");
                });
            })
            ->when(in_array($sifat, ['Sekali habis', 'Pakai ulang'], true), function ($q) use ($sifat) {
                $q->where('sifat', $sifat);
            })
            ->when(is_numeric($areaId), function ($q) use ($areaId) {
                $q->where('area_id', (int) $areaId);
            })
            ->when(in_array($status, ['Tersedia', 'Stok menipis', 'Habis'], true), function ($q) use ($status) {
                $q->where('status', $status);
            })
            ->orderBy('nama')
            ->get();

        $summary = [
            'total' => BahanHabisPakai::count(),
            'tersedia' => BahanHabisPakai::where('status', 'Tersedia')->count(),
            'menipis' => BahanHabisPakai::where('status', 'Stok menipis')->count(),
            'habis' => BahanHabisPakai::where('status', 'Habis')->count(),
        ];

        return view('bahan.index', [
            'barangs' => $barangs,
            'summary' => $summary,
            'areas' => AreaPenyimpanan::orderBy('nama')->get(),
            'query' => $query,
            'sifat' => $sifat,
            'areaId' => $areaId,
            'status' => $status,
            'readOnly' => ! $request->user()?->hasRole('admin'),
        ]);
    }

    public function create(Request $request): View
    {
        return view('bahan.create', [
            'allAreas' => AreaPenyimpanan::orderBy('nama')->get(),
            'allLemaris' => LemariPenyimpanan::orderBy('nama')->get(),
            'allRaks' => RakPenyimpanan::orderBy('nama')->get(),
            'defaultAreaId' => $request->integer('area_id') ?: null,
            'defaultLemariId' => $request->integer('lemari_id') ?: null,
            'defaultRakId' => $request->integer('rak_id') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(BahanHabisPakai::validationRules());

        [$areaId, $lemariId, $rakId] = AreaPenyimpanan::resolveHierarchy(
            (int) $validated['area_id'],
            ! empty($validated['lemari_id']) ? (int) $validated['lemari_id'] : null,
            ! empty($validated['rak_id']) ? (int) $validated['rak_id'] : null
        );

        try {
            $gambarPath = BahanHabisPakai::storeUploadedImage($request->file('gambar'), 'barang');
        } catch (Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->withErrors(['gambar' => 'File gambar barang gagal disimpan. Silakan coba unggah ulang.']);
        }

        $bahan = new BahanHabisPakai([
            'kode' => $validated['kode'],
            'nama' => $validated['nama'],
            'merek' => $validated['merek'] ?? null,
            'spesifikasi' => $validated['spesifikasi'] ?? null,
            'satuan' => $validated['satuan'],
            'sifat' => $validated['sifat'],
            'stok' => (int) $validated['stok'],
            'min_stok' => (int) $validated['min_stok'],
            'area_id' => $areaId,
            'lemari_id' => $lemariId,
            'rak_id' => $rakId,
            'gambar' => $gambarPath,
        ]);
        $bahan->status = $bahan->hitungStatus();
        $bahan->save();
        $this->logAktivitasService->catat(
            $request->user(),
            "Menambahkan barang {$bahan->kode} ({$bahan->nama}) dengan stok awal {$bahan->stok} {$bahan->satuan}"
        );

        if ($request->input('action') === 'more') {
            return redirect()->route('bahan.create', array_filter([
                'area_id' => $areaId,
                'lemari_id' => $lemariId,
                'rak_id' => $rakId,
            ]))->with('success', "Barang {$bahan->nama} berhasil disimpan. Silakan tambah barang berikutnya.");
        }

        return redirect()->route('bahan.index')
            ->with('success', "Barang {$bahan->nama} berhasil disimpan.");
    }

    public function edit(BahanHabisPakai $bahan): View
    {
        return view('bahan.edit', [
            'bahan' => $bahan,
            'allAreas' => AreaPenyimpanan::orderBy('nama')->get(),
            'allLemaris' => LemariPenyimpanan::orderBy('nama')->get(),
            'allRaks' => RakPenyimpanan::orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request, BahanHabisPakai $bahan): RedirectResponse
    {
        $validated = $request->validate(BahanHabisPakai::validationRules($bahan->id));
        $dataSebelumnya = $bahan->only([
            'kode', 'nama', 'merek', 'spesifikasi', 'satuan', 'sifat', 'stok', 'min_stok',
            'area_id', 'lemari_id', 'rak_id', 'gambar',
        ]);
        $lokasiSebelumnya = $bahan->lokasiLabel();

        [$areaId, $lemariId, $rakId] = AreaPenyimpanan::resolveHierarchy(
            (int) $validated['area_id'],
            ! empty($validated['lemari_id']) ? (int) $validated['lemari_id'] : null,
            ! empty($validated['rak_id']) ? (int) $validated['rak_id'] : null
        );

        try {
            $gambarPath = BahanHabisPakai::storeUploadedImage($request->file('gambar'), 'barang', $bahan->gambar);
        } catch (Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->withErrors(['gambar' => 'File gambar barang gagal disimpan. Silakan coba unggah ulang.']);
        }

        $bahan->fill([
            'kode' => $validated['kode'],
            'nama' => $validated['nama'],
            'merek' => $validated['merek'] ?? null,
            'spesifikasi' => $validated['spesifikasi'] ?? null,
            'satuan' => $validated['satuan'],
            'sifat' => $validated['sifat'],
            'stok' => (int) $validated['stok'],
            'min_stok' => (int) $validated['min_stok'],
            'area_id' => $areaId,
            'lemari_id' => $lemariId,
            'rak_id' => $rakId,
            'gambar' => $gambarPath,
        ]);
        $bahan->status = $bahan->hitungStatus();
        $bahan->save();
        $bahan->load(['area', 'lemari', 'rak']);
        $perubahan = [];
        $labelPerubahan = [
            'kode' => 'kode',
            'nama' => 'nama',
            'merek' => 'merek',
            'spesifikasi' => 'spesifikasi',
            'satuan' => 'satuan',
            'sifat' => 'sifat pemakaian',
            'min_stok' => 'batas minimum stok',
        ];
        foreach ($labelPerubahan as $kolom => $label) {
            if ($dataSebelumnya[$kolom] !== $bahan->{$kolom}) {
                $perubahan[] = "{$label} diperbarui";
            }
        }
        if ($lokasiSebelumnya !== $bahan->lokasiLabel()) {
            $perubahan[] = "lokasi dipindah dari {$lokasiSebelumnya} ke {$bahan->lokasiLabel()}";
        }
        if ((int) $dataSebelumnya['stok'] !== $bahan->stok) {
            $perubahan[] = "stok diubah dari {$dataSebelumnya['stok']} menjadi {$bahan->stok} {$bahan->satuan}";
        }
        if ($dataSebelumnya['gambar'] !== $bahan->gambar) {
            $perubahan[] = 'gambar barang diperbarui';
        }
        if ($perubahan !== []) {
            $this->logAktivitasService->catat(
                $request->user(),
                "Memperbarui barang {$dataSebelumnya['kode']} ({$dataSebelumnya['nama']}): " . implode('; ', $perubahan)
            );
        }

        return redirect()->route('bahan.index')
            ->with('success', "Data barang {$bahan->nama} berhasil diperbarui.");
    }

    public function adjustStock(Request $request, BahanHabisPakai $bahan): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['required', Rule::in(['masuk', 'keluar'])],
            'jumlah' => ['required', 'integer', 'min:1'],
        ]);

        if ($validated['mode'] === 'keluar' && (int) $validated['jumlah'] > $bahan->stok) {
            return redirect()->back()
                ->with('error', "Jumlah pengurangan melebihi stok tersedia ({$bahan->stok} {$bahan->satuan}).");
        }

        $stokSebelumnya = $bahan->stok;
        $bahan->adjustStock($validated['mode'], (int) $validated['jumlah']);
        $this->logAktivitasService->catat(
            $request->user(),
            "Mengubah stok barang {$bahan->kode} ({$bahan->nama}): {$stokSebelumnya} menjadi {$bahan->stok} {$bahan->satuan} (" . ($validated['mode'] === 'masuk' ? 'stok masuk' : 'stok keluar') . ' ' . (int) $validated['jumlah'] . ' ' . $bahan->satuan . ')'
        );
        $aksi = $validated['mode'] === 'masuk' ? 'ditambah' : 'dikurangi';

        return redirect()->back()
            ->with('success', "Stok {$bahan->nama} {$aksi} {$validated['jumlah']} {$bahan->satuan}.");
    }

    public function destroy(Request $request, BahanHabisPakai $bahan): RedirectResponse
    {
        $nama = $bahan->nama;
        $kode = $bahan->kode;
        $gambar = $bahan->gambar;

        try {
            $bahan->delete();
        } catch (QueryException) {
            return redirect()->route('bahan.index')
                ->with('error', 'Barang tidak dapat dihapus karena masih terkait dengan paket praktikum, peminjaman, atau laporan.');
        }

        BahanHabisPakai::removeStoredFile($gambar);
        $this->logAktivitasService->catat($request->user(), "Menghapus barang {$kode} ({$nama})");

        return redirect()->route('bahan.index')
            ->with('success', "Barang {$nama} berhasil dihapus.");
    }
}
