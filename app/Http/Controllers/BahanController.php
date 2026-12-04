<?php

namespace App\Http\Controllers;

use App\Models\AreaPenyimpanan;
use App\Models\BahanHabisPakai;
use App\Models\LemariPenyimpanan;
use App\Models\RakPenyimpanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BahanController extends Controller
{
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

        $gambarPath = BahanHabisPakai::storeUploadedImage($request->file('gambar'), 'barang');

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

        [$areaId, $lemariId, $rakId] = AreaPenyimpanan::resolveHierarchy(
            (int) $validated['area_id'],
            ! empty($validated['lemari_id']) ? (int) $validated['lemari_id'] : null,
            ! empty($validated['rak_id']) ? (int) $validated['rak_id'] : null
        );

        $gambarPath = BahanHabisPakai::storeUploadedImage($request->file('gambar'), 'barang', $bahan->gambar);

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

        $bahan->adjustStock($validated['mode'], (int) $validated['jumlah']);
        $aksi = $validated['mode'] === 'masuk' ? 'ditambah' : 'dikurangi';

        return redirect()->back()
            ->with('success', "Stok {$bahan->nama} {$aksi} {$validated['jumlah']} {$bahan->satuan}.");
    }

    public function destroy(BahanHabisPakai $bahan): RedirectResponse
    {
        $nama = $bahan->nama;
        BahanHabisPakai::removeStoredFile($bahan->gambar);
        $bahan->delete();

        return redirect()->route('bahan.index')
            ->with('success', "Barang {$nama} berhasil dihapus.");
    }
}
