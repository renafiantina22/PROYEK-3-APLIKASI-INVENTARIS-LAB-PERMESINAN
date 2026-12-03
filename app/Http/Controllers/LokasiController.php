<?php

namespace App\Http\Controllers;

use App\Models\AreaPenyimpanan;
use App\Models\BahanHabisPakai;
use App\Models\JenisAlat;
use App\Models\LemariPenyimpanan;
use App\Models\RakPenyimpanan;
use App\Models\RiwayatAlat;
use App\Models\UnitAlat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LokasiController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $tambah = $request->query('tambah');
        $areaId = $request->integer('area_id') ?: null;
        $lemariId = $request->integer('lemari_id') ?: null;
        $rakId = $request->integer('rak_id') ?: null;

        $selectedRak = $rakId ? RakPenyimpanan::with('lemari.area')->find($rakId) : null;
        if ($selectedRak) {
            $lemariId = $selectedRak->lemari_id;
            $areaId = $selectedRak->lemari?->area_id;
        }

        $selectedLemari = $lemariId ? LemariPenyimpanan::with('area')->find($lemariId) : null;
        if ($selectedLemari) {
            $areaId = $selectedLemari->area_id;
        }

        $selectedArea = $areaId ? AreaPenyimpanan::find($areaId) : null;

        $areas = collect();
        $lemaris = collect();
        $raks = collect();
        $directTools = collect();
        $directBahan = collect();

        if (! $selectedArea) {
            $areas = AreaPenyimpanan::withCount(['lemari', 'unitAlat', 'bahanHabisPakai'])
                ->with('lemari:id,area_id,nama')
                ->when($query !== '', function ($q) use ($query) {
                    $q->where(function ($sub) use ($query) {
                        $sub->where('nama', 'like', "%{$query}%")
                            ->orWhere('kode', 'like', "%{$query}%")
                            ->orWhere('keterangan', 'like', "%{$query}%");
                    });
                })
                ->orderBy('nama')
                ->get();
        } elseif (! $selectedLemari) {
            $lemaris = LemariPenyimpanan::where('area_id', $selectedArea->id)
                ->withCount(['rak', 'unitAlat', 'bahanHabisPakai'])
                ->with('rak:id,lemari_id,nama')
                ->when($query !== '', function ($q) use ($query) {
                    $q->where(function ($sub) use ($query) {
                        $sub->where('nama', 'like', "%{$query}%")
                            ->orWhere('kode', 'like', "%{$query}%")
                            ->orWhere('keterangan', 'like', "%{$query}%");
                    });
                })
                ->orderBy('nama')
                ->get();

            $directTools = UnitAlat::with('jenisAlat')
                ->where('area_id', $selectedArea->id)
                ->whereNull('lemari_id')
                ->when($query !== '', function ($q) use ($query) {
                    $q->where(function ($sub) use ($query) {
                        $sub->where('kode_inventaris', 'like', "%{$query}%")
                            ->orWhere('merek', 'like', "%{$query}%")
                            ->orWhereHas('jenisAlat', fn ($jq) => $jq->where('nama', 'like', "%{$query}%"));
                    });
                })
                ->orderBy('kode_inventaris')
                ->get();

            $directBahan = BahanHabisPakai::where('area_id', $selectedArea->id)
                ->whereNull('lemari_id')
                ->when($query !== '', function ($q) use ($query) {
                    $q->where(function ($sub) use ($query) {
                        $sub->where('nama', 'like', "%{$query}%")
                            ->orWhere('kode', 'like', "%{$query}%")
                            ->orWhere('merek', 'like', "%{$query}%");
                    });
                })
                ->orderBy('nama')
                ->get();
        } elseif (! $selectedRak) {
            $raks = RakPenyimpanan::where('lemari_id', $selectedLemari->id)
                ->withCount(['unitAlat', 'bahanHabisPakai'])
                ->when($query !== '', function ($q) use ($query) {
                    $q->where(function ($sub) use ($query) {
                        $sub->where('nama', 'like', "%{$query}%")
                            ->orWhere('kode', 'like', "%{$query}%")
                            ->orWhere('keterangan', 'like', "%{$query}%");
                    });
                })
                ->orderBy('nama')
                ->get();

            $directTools = UnitAlat::with('jenisAlat')
                ->where('lemari_id', $selectedLemari->id)
                ->whereNull('rak_id')
                ->when($query !== '', function ($q) use ($query) {
                    $q->where(function ($sub) use ($query) {
                        $sub->where('kode_inventaris', 'like', "%{$query}%")
                            ->orWhere('merek', 'like', "%{$query}%")
                            ->orWhereHas('jenisAlat', fn ($jq) => $jq->where('nama', 'like', "%{$query}%"));
                    });
                })
                ->orderBy('kode_inventaris')
                ->get();

            $directBahan = BahanHabisPakai::where('lemari_id', $selectedLemari->id)
                ->whereNull('rak_id')
                ->when($query !== '', function ($q) use ($query) {
                    $q->where(function ($sub) use ($query) {
                        $sub->where('nama', 'like', "%{$query}%")
                            ->orWhere('kode', 'like', "%{$query}%")
                            ->orWhere('merek', 'like', "%{$query}%");
                    });
                })
                ->orderBy('nama')
                ->get();
        } else {
            $directTools = UnitAlat::with('jenisAlat')
                ->where('rak_id', $selectedRak->id)
                ->when($query !== '', function ($q) use ($query) {
                    $q->where(function ($sub) use ($query) {
                        $sub->where('kode_inventaris', 'like', "%{$query}%")
                            ->orWhere('merek', 'like', "%{$query}%")
                            ->orWhereHas('jenisAlat', fn ($jq) => $jq->where('nama', 'like', "%{$query}%"));
                    });
                })
                ->orderBy('kode_inventaris')
                ->get();

            $directBahan = BahanHabisPakai::where('rak_id', $selectedRak->id)
                ->when($query !== '', function ($q) use ($query) {
                    $q->where(function ($sub) use ($query) {
                        $sub->where('nama', 'like', "%{$query}%")
                            ->orWhere('kode', 'like', "%{$query}%")
                            ->orWhere('merek', 'like', "%{$query}%");
                    });
                })
                ->orderBy('nama')
                ->get();
        }

        $allAreas = AreaPenyimpanan::orderBy('nama')->get();
        $allLemaris = LemariPenyimpanan::orderBy('nama')->get();
        $allRaks = RakPenyimpanan::orderBy('nama')->get();
        $jenisAlats = JenisAlat::orderBy('nama')->get();

        return view('lokasi.index', [
            'query' => $query,
            'tambah' => in_array($tambah, ['area', 'lemari', 'rak', 'alat', 'barang'], true) ? $tambah : null,
            'selectedArea' => $selectedArea,
            'selectedLemari' => $selectedLemari,
            'selectedRak' => $selectedRak,
            'areas' => $areas,
            'lemaris' => $lemaris,
            'raks' => $raks,
            'directTools' => $directTools,
            'directBahan' => $directBahan,
            'allAreas' => $allAreas,
            'allLemaris' => $allLemaris,
            'allRaks' => $allRaks,
            'jenisAlats' => $jenisAlats,
        ]);
    }

    public function storeArea(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', 'unique:area_penyimpanan,kode'],
            'nama' => ['required', 'string', 'max:100', 'unique:area_penyimpanan,nama'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        AreaPenyimpanan::create($validated);

        return redirect()->route('lokasi.index')
            ->with('success', 'Area penyimpanan berhasil ditambahkan.');
    }

    public function storeLemari(Request $request): RedirectResponse
    {
        $areaId = $request->integer('area_id');

        $validated = $request->validate([
            'area_id' => ['required', 'exists:area_penyimpanan,id'],
            'kode' => [
                'required',
                'string',
                'max:30',
                Rule::unique('lemari_penyimpanan', 'kode')->where('area_id', $areaId),
            ],
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('lemari_penyimpanan', 'nama')->where('area_id', $areaId),
            ],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        LemariPenyimpanan::create($validated);

        return redirect()->route('lokasi.index', ['area_id' => $areaId])
            ->with('success', 'Lemari berhasil ditambahkan ke area.');
    }

    public function storeRak(Request $request): RedirectResponse
    {
        $lemariId = $request->integer('lemari_id');
        $lemari = LemariPenyimpanan::findOrFail($lemariId);

        $validated = $request->validate([
            'lemari_id' => ['required', 'exists:lemari_penyimpanan,id'],
            'kode' => [
                'required',
                'string',
                'max:30',
                Rule::unique('rak_penyimpanan', 'kode')->where('lemari_id', $lemariId),
            ],
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('rak_penyimpanan', 'nama')->where('lemari_id', $lemariId),
            ],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        RakPenyimpanan::create($validated);

        return redirect()->route('lokasi.index', ['area_id' => $lemari->area_id, 'lemari_id' => $lemariId])
            ->with('success', 'Rak berhasil ditambahkan ke lemari.');
    }

    public function storeAlat(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_inventaris' => ['required', 'string', 'max:30', 'unique:unit_alat,kode_inventaris'],
            'jenis_alat_id' => ['required', 'exists:jenis_alat,id'],
            'merek' => ['nullable', 'string', 'max:100'],
            'area_id' => ['required', 'exists:area_penyimpanan,id'],
            'lemari_id' => ['nullable', 'exists:lemari_penyimpanan,id'],
            'rak_id' => ['nullable', 'exists:rak_penyimpanan,id'],
            'kondisi' => ['required', Rule::in(['Baik', 'Rusak'])],
            'status' => ['required', Rule::in(['Tersedia', 'Dipinjam', 'Tidak tersedia'])],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        [$areaId, $lemariId, $rakId] = $this->resolveLocationIds($validated);

        $unit = UnitAlat::create([
            'kode_inventaris' => $validated['kode_inventaris'],
            'jenis_alat_id' => $validated['jenis_alat_id'],
            'merek' => $validated['merek'] ?? null,
            'area_id' => $areaId,
            'lemari_id' => $lemariId,
            'rak_id' => $rakId,
            'kondisi' => $validated['kondisi'],
            'status' => $validated['status'],
            'catatan' => $validated['catatan'] ?? null,
        ]);

        $unit->load(['area', 'lemari', 'rak']);
        RiwayatAlat::create([
            'unit_alat_id' => $unit->id,
            'user_id' => Auth::id(),
            'tanggal_kejadian' => now()->toDateString(),
            'jenis_kejadian' => 'Penambahan Unit',
            'kejadian' => 'Unit ditambahkan di ' . $unit->lokasiLabel(),
        ]);

        return redirect()->route('lokasi.index', array_filter([
            'area_id' => $areaId,
            'lemari_id' => $lemariId,
            'rak_id' => $rakId,
        ]))->with('success', "Unit alat {$unit->kode_inventaris} berhasil ditambahkan.");
    }

    public function storeBarang(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', 'unique:bahan_habis_pakai,kode'],
            'nama' => ['required', 'string', 'max:120'],
            'merek' => ['nullable', 'string', 'max:100'],
            'spesifikasi' => ['nullable', 'string', 'max:500'],
            'satuan' => ['required', 'string', 'max:30'],
            'sifat' => ['required', Rule::in(['Sekali habis', 'Pakai ulang'])],
            'stok' => ['required', 'integer', 'min:0'],
            'min_stok' => ['required', 'integer', 'min:0'],
            'area_id' => ['required', 'exists:area_penyimpanan,id'],
            'lemari_id' => ['nullable', 'exists:lemari_penyimpanan,id'],
            'rak_id' => ['nullable', 'exists:rak_penyimpanan,id'],
        ]);

        [$areaId, $lemariId, $rakId] = $this->resolveLocationIds($validated);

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
        ]);
        $bahan->status = $bahan->hitungStatus();
        $bahan->save();

        return redirect()->route('lokasi.index', array_filter([
            'area_id' => $areaId,
            'lemari_id' => $lemariId,
            'rak_id' => $rakId,
        ]))->with('success', "Barang {$bahan->nama} berhasil disimpan.");
    }

    private function resolveLocationIds(array $validated): array
    {
        $areaId = (int) $validated['area_id'];
        $lemariId = ! empty($validated['lemari_id']) ? (int) $validated['lemari_id'] : null;
        $rakId = ! empty($validated['rak_id']) ? (int) $validated['rak_id'] : null;

        if ($rakId !== null) {
            $rak = RakPenyimpanan::with('lemari')->findOrFail($rakId);
            $lemariId = $rak->lemari_id;
            $areaId = $rak->lemari->area_id;
        } elseif ($lemariId !== null) {
            $lemari = LemariPenyimpanan::findOrFail($lemariId);
            $areaId = $lemari->area_id;
        }

        return [$areaId, $lemariId, $rakId];
    }

    public function editArea(AreaPenyimpanan $area): View
    {
        return view('lokasi.edit', [
            'level' => 'area',
            'record' => $area,
            'backUrl' => route('lokasi.index'),
        ]);
    }

    public function updateArea(Request $request, AreaPenyimpanan $area): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('area_penyimpanan', 'kode')->ignore($area->id)],
            'nama' => ['required', 'string', 'max:100', Rule::unique('area_penyimpanan', 'nama')->ignore($area->id)],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $area->update($validated);

        return redirect()->route('lokasi.index')
            ->with('success', 'Area penyimpanan berhasil diperbarui.');
    }

    public function destroyArea(AreaPenyimpanan $area): RedirectResponse
    {
        if ($area->unitAlat()->exists() || $area->bahanHabisPakai()->exists()) {
            return redirect()->route('lokasi.index')
                ->with('error', 'Area tidak dapat dihapus karena masih memiliki alat atau bahan.');
        }

        $area->delete();

        return redirect()->route('lokasi.index')
            ->with('success', 'Area penyimpanan berhasil dihapus.');
    }

    public function editLemari(LemariPenyimpanan $lemari): View
    {
        $lemari->load('area');

        return view('lokasi.edit', [
            'level' => 'lemari',
            'record' => $lemari,
            'backUrl' => route('lokasi.index', ['area_id' => $lemari->area_id]),
        ]);
    }

    public function updateLemari(Request $request, LemariPenyimpanan $lemari): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => [
                'required',
                'string',
                'max:30',
                Rule::unique('lemari_penyimpanan', 'kode')->where('area_id', $lemari->area_id)->ignore($lemari->id),
            ],
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('lemari_penyimpanan', 'nama')->where('area_id', $lemari->area_id)->ignore($lemari->id),
            ],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $lemari->update($validated);

        return redirect()->route('lokasi.index', ['area_id' => $lemari->area_id])
            ->with('success', 'Lemari berhasil diperbarui.');
    }

    public function destroyLemari(LemariPenyimpanan $lemari): RedirectResponse
    {
        if ($lemari->unitAlat()->exists() || $lemari->bahanHabisPakai()->exists()) {
            return redirect()->route('lokasi.index', ['area_id' => $lemari->area_id])
                ->with('error', 'Lemari tidak dapat dihapus karena masih berisi alat atau bahan.');
        }

        $areaId = $lemari->area_id;
        $lemari->delete();

        return redirect()->route('lokasi.index', ['area_id' => $areaId])
            ->with('success', 'Lemari berhasil dihapus.');
    }

    public function editRak(RakPenyimpanan $rak): View
    {
        $rak->load('lemari.area');

        return view('lokasi.edit', [
            'level' => 'rak',
            'record' => $rak,
            'backUrl' => route('lokasi.index', ['area_id' => $rak->lemari?->area_id, 'lemari_id' => $rak->lemari_id]),
        ]);
    }

    public function updateRak(Request $request, RakPenyimpanan $rak): RedirectResponse
    {
        $rak->load('lemari');

        $validated = $request->validate([
            'kode' => [
                'required',
                'string',
                'max:30',
                Rule::unique('rak_penyimpanan', 'kode')->where('lemari_id', $rak->lemari_id)->ignore($rak->id),
            ],
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('rak_penyimpanan', 'nama')->where('lemari_id', $rak->lemari_id)->ignore($rak->id),
            ],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $rak->update($validated);

        return redirect()->route('lokasi.index', ['area_id' => $rak->lemari?->area_id, 'lemari_id' => $rak->lemari_id])
            ->with('success', 'Rak berhasil diperbarui.');
    }

    public function destroyRak(RakPenyimpanan $rak): RedirectResponse
    {
        $rak->load('lemari');

        if ($rak->unitAlat()->exists() || $rak->bahanHabisPakai()->exists()) {
            return redirect()->route('lokasi.index', ['area_id' => $rak->lemari?->area_id, 'lemari_id' => $rak->lemari_id])
                ->with('error', 'Rak tidak dapat dihapus karena masih berisi alat atau bahan.');
        }

        $areaId = $rak->lemari?->area_id;
        $lemariId = $rak->lemari_id;
        $rak->delete();

        return redirect()->route('lokasi.index', ['area_id' => $areaId, 'lemari_id' => $lemariId])
            ->with('success', 'Rak berhasil dihapus.');
    }
}
