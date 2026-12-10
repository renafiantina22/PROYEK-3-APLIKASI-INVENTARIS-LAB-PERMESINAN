<?php

namespace App\Http\Controllers;

use App\Models\AreaPenyimpanan;
use App\Models\BahanHabisPakai;
use App\Models\JenisAlat;
use App\Models\LemariPenyimpanan;
use App\Models\RakPenyimpanan;
use App\Models\UnitAlat;
use App\Services\LogAktivitasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LokasiController extends Controller
{
    public function __construct(private readonly LogAktivitasService $logAktivitasService) {}

    public function index(Request $request): View|RedirectResponse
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

        if ($tambah === 'alat') {
            return redirect()->route('alat.create', array_filter([
                'area_id' => $selectedArea?->id,
                'lemari_id' => $selectedLemari?->id,
                'rak_id' => $selectedRak?->id,
                'from' => 'lokasi',
            ]));
        }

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
            'tambah' => in_array($tambah, ['area', 'lemari', 'rak', 'barang'], true) ? $tambah : null,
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

        $area = AreaPenyimpanan::create($validated);
        $this->logAktivitasService->catat($request->user(), "Menambahkan area penyimpanan {$area->kode}: {$area->nama}");

        return redirect()->route('lokasi.index', $this->returnParams($request))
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

        $lemari = LemariPenyimpanan::create($validated);
        $lemari->load('area');
        $this->logAktivitasService->catat(
            $request->user(),
            "Menambahkan lemari {$lemari->kode}: {$lemari->nama} di area {$lemari->area?->nama}"
        );

        return redirect()->route('lokasi.index', $this->returnParams($request))
            ->with('success', 'Lemari berhasil ditambahkan ke area.');
    }

    public function storeRak(Request $request): RedirectResponse
    {
        $lemariId = $request->integer('lemari_id');
        LemariPenyimpanan::findOrFail($lemariId);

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

        $rak = RakPenyimpanan::create($validated);
        $rak->load('lemari.area');
        $this->logAktivitasService->catat(
            $request->user(),
            "Menambahkan rak {$rak->kode}: {$rak->nama} di {$rak->lemari?->area?->nama} › {$rak->lemari?->nama}"
        );

        return redirect()->route('lokasi.index', $this->returnParams($request))
            ->with('success', 'Rak berhasil ditambahkan ke lemari.');
    }

    public function storeAlat(Request $request): RedirectResponse
    {
        if ($request->filled('return_area_id')) {
            $request->merge([
                'area_id' => $request->input('return_area_id'),
                'lemari_id' => $request->input('return_lemari_id') ?: null,
                'rak_id' => $request->input('return_rak_id') ?: null,
            ]);
        }

        $validated = $request->validate(UnitAlat::creationRules());

        $inlineInput = in_array($validated['jenis_alat_id'] ?? null, [null, '', '__new__'], true);
        $jenisBaru = $inlineInput ? JenisAlat::matchingFromInput($validated) === null : false;
        $jenisAlatId = JenisAlat::resolveOrCreateFromInput($validated);
        if ($jenisBaru) {
            $jenisAlat = JenisAlat::findOrFail($jenisAlatId);
            $this->logAktivitasService->catat(
                $request->user(),
                "Menambahkan jenis alat {$jenisAlat->nama} ({$jenisAlat->kategori})"
            );
        }
        [$areaId, $lemariId, $rakId] = AreaPenyimpanan::resolveHierarchy(
            (int) $validated['area_id'],
            ! empty($validated['lemari_id']) ? (int) $validated['lemari_id'] : null,
            ! empty($validated['rak_id']) ? (int) $validated['rak_id'] : null
        );

        $gambarPath = UnitAlat::storeUploadedImage($request->file('gambar'), 'alat');
        $kondisi = $validated['kondisi'] ?? 'Baik';
        $status = $validated['status'] ?? ($kondisi === 'Baik' ? 'Tersedia' : 'Tidak tersedia');

        $unit = UnitAlat::createWithHistory([
            'kode_inventaris' => $validated['kode_inventaris'],
            'jenis_alat_id' => $jenisAlatId,
            'merek' => $validated['merek'] ?? null,
            'area_id' => $areaId,
            'lemari_id' => $lemariId,
            'rak_id' => $rakId,
            'kondisi' => $kondisi,
            'status' => $status,
            'catatan' => $validated['catatan'] ?? null,
            'gambar' => $gambarPath,
        ], Auth::id());
        $unit->load('jenisAlat');
        $this->logAktivitasService->catat(
            $request->user(),
            "Menambahkan alat {$unit->kode_inventaris} ({$unit->jenisAlat?->nama}) di {$unit->lokasiLabel()}"
        );

        return redirect()->route('lokasi.index', $this->returnParams($request))
            ->with('success', "Unit alat {$unit->kode_inventaris} berhasil ditambahkan.");
    }

    public function storeBarang(Request $request): RedirectResponse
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
        $this->logAktivitasService->catat(
            $request->user(),
            "Menambahkan barang {$bahan->kode} ({$bahan->nama}) dengan stok awal {$bahan->stok} {$bahan->satuan}"
        );

        return redirect()->route('lokasi.index', $this->returnParams($request))
            ->with('success', "Barang {$bahan->nama} berhasil disimpan.");
    }

    private function returnParams(Request $request): array
    {
        return array_filter([
            'area_id' => $request->integer('return_area_id') ?: null,
            'lemari_id' => $request->integer('return_lemari_id') ?: null,
            'rak_id' => $request->integer('return_rak_id') ?: null,
        ]);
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
        if ($area->wasChanged()) {
            $this->logAktivitasService->catat($request->user(), "Memperbarui area penyimpanan {$area->kode}: {$area->nama}");
        }

        return redirect()->route('lokasi.index')
            ->with('success', 'Area penyimpanan berhasil diperbarui.');
    }

    public function destroyArea(Request $request, AreaPenyimpanan $area): RedirectResponse
    {
        if ($area->unitAlat()->exists() || $area->bahanHabisPakai()->exists()) {
            return redirect()->route('lokasi.index')
                ->with('error', 'Area tidak dapat dihapus karena masih memiliki alat atau bahan.');
        }

        $kode = $area->kode;
        $nama = $area->nama;
        $area->delete();
        $this->logAktivitasService->catat($request->user(), "Menghapus area penyimpanan {$kode}: {$nama}");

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
        if ($lemari->wasChanged()) {
            $this->logAktivitasService->catat($request->user(), "Memperbarui lemari {$lemari->kode}: {$lemari->nama}");
        }

        return redirect()->route('lokasi.index', ['area_id' => $lemari->area_id])
            ->with('success', 'Lemari berhasil diperbarui.');
    }

    public function destroyLemari(Request $request, LemariPenyimpanan $lemari): RedirectResponse
    {
        if ($lemari->unitAlat()->exists() || $lemari->bahanHabisPakai()->exists()) {
            return redirect()->route('lokasi.index', ['area_id' => $lemari->area_id])
                ->with('error', 'Lemari tidak dapat dihapus karena masih berisi alat atau bahan.');
        }

        $areaId = $lemari->area_id;
        $kode = $lemari->kode;
        $nama = $lemari->nama;
        $lemari->delete();
        $this->logAktivitasService->catat($request->user(), "Menghapus lemari {$kode}: {$nama}");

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
        if ($rak->wasChanged()) {
            $this->logAktivitasService->catat($request->user(), "Memperbarui rak {$rak->kode}: {$rak->nama}");
        }

        return redirect()->route('lokasi.index', ['area_id' => $rak->lemari?->area_id, 'lemari_id' => $rak->lemari_id])
            ->with('success', 'Rak berhasil diperbarui.');
    }

    public function destroyRak(Request $request, RakPenyimpanan $rak): RedirectResponse
    {
        $rak->load('lemari');

        if ($rak->unitAlat()->exists() || $rak->bahanHabisPakai()->exists()) {
            return redirect()->route('lokasi.index', ['area_id' => $rak->lemari?->area_id, 'lemari_id' => $rak->lemari_id])
                ->with('error', 'Rak tidak dapat dihapus karena masih berisi alat atau bahan.');
        }

        $areaId = $rak->lemari?->area_id;
        $lemariId = $rak->lemari_id;
        $kode = $rak->kode;
        $nama = $rak->nama;
        $rak->delete();
        $this->logAktivitasService->catat($request->user(), "Menghapus rak {$kode}: {$nama}");

        return redirect()->route('lokasi.index', ['area_id' => $areaId, 'lemari_id' => $lemariId])
            ->with('success', 'Rak berhasil dihapus.');
    }
}
