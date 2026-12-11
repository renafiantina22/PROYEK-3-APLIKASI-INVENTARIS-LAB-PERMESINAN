<?php

namespace App\Http\Controllers;

use App\Models\AreaPenyimpanan;
use App\Models\JenisAlat;
use App\Models\LemariPenyimpanan;
use App\Models\RakPenyimpanan;
use App\Models\UnitAlat;
use App\Services\LogAktivitasService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AlatController extends Controller
{
    public function __construct(private readonly LogAktivitasService $logAktivitasService) {}

    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $kategori = (string) $request->query('kategori', 'Semua');
        $areaId = $request->query('area_id', 'Semua');
        $status = (string) $request->query('status', 'Semua');

        $units = UnitAlat::with(['jenisAlat', 'area', 'lemari', 'rak'])
            ->when($query !== '', function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('kode_inventaris', 'like', "%{$query}%")
                        ->orWhere('merek', 'like', "%{$query}%")
                        ->orWhere('catatan', 'like', "%{$query}%")
                        ->orWhereHas('jenisAlat', function ($jq) use ($query) {
                            $jq->where('nama', 'like', "%{$query}%")
                                ->orWhere('spesifikasi', 'like', "%{$query}%");
                        });
                });
            })
            ->when(in_array($kategori, ['Alat besar', 'Alat kecil'], true), function ($q) use ($kategori) {
                $q->whereHas('jenisAlat', fn ($jq) => $jq->where('kategori', $kategori));
            })
            ->when(is_numeric($areaId), function ($q) use ($areaId) {
                $q->where('area_id', (int) $areaId);
            })
            ->when(in_array($status, ['Tersedia', 'Dipinjam', 'Tidak tersedia'], true), function ($q) use ($status) {
                $q->where('status', $status);
            })
            ->orderBy('kode_inventaris')
            ->get();

        $totalUnits = UnitAlat::count();
        $areas = AreaPenyimpanan::orderBy('nama')->get();
        $readOnly = ! $request->user()?->hasRole('admin');

        return view('alat.index', [
            'units' => $units,
            'totalUnits' => $totalUnits,
            'areas' => $areas,
            'query' => $query,
            'kategori' => $kategori,
            'areaId' => $areaId,
            'status' => $status,
            'readOnly' => $readOnly,
        ]);
    }

    public function create(Request $request): View
    {
        $fromLokasi = $request->query('from') === 'lokasi';
        $areaId = $request->integer('area_id') ?: null;
        $lemariId = $request->integer('lemari_id') ?: null;
        $rakId = $request->integer('rak_id') ?: null;

        $lockedRak = $fromLokasi && $rakId ? RakPenyimpanan::with('lemari.area')->find($rakId) : null;
        if ($lockedRak) {
            $lemariId = $lockedRak->lemari_id;
            $areaId = $lockedRak->lemari?->area_id;
        }

        $lockedLemari = $fromLokasi && $lemariId ? LemariPenyimpanan::with('area')->find($lemariId) : null;
        if ($lockedLemari) {
            $areaId = $lockedLemari->area_id;
        }

        $lockedArea = $fromLokasi && $areaId ? AreaPenyimpanan::find($areaId) : null;

        return view('alat.create', array_merge($this->formDependencies(), [
            'defaultAreaId' => $areaId,
            'defaultLemariId' => $lemariId,
            'defaultRakId' => $rakId,
            'defaultJenisAlatId' => $request->integer('jenis_alat_id') ?: null,
            'fromLokasi' => $fromLokasi,
            'lockedArea' => $lockedArea,
            'lockedLemari' => $lockedLemari,
            'lockedRak' => $lockedRak,
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $fromLokasi = $request->input('from') === 'lokasi';
        if ($fromLokasi && $request->filled('locked_area_id')) {
            $request->merge([
                'area_id' => $request->input('locked_area_id'),
                'lemari_id' => $request->input('locked_lemari_id') ?: null,
                'rak_id' => $request->input('locked_rak_id') ?: null,
            ]);
        }

        $validated = $request->validate(UnitAlat::creationRules());

        $jenisAlatId = $this->resolveJenisAlat($validated, $request);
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

        $lokasiParams = array_filter([
            'area_id' => $areaId,
            'lemari_id' => $lemariId,
            'rak_id' => $rakId,
        ]);

        if ($request->input('action') === 'more') {
            return redirect()->route('alat.create', array_merge($lokasiParams, array_filter([
                'from' => $fromLokasi ? 'lokasi' : null,
            ])))->with('success', "Unit alat {$unit->kode_inventaris} berhasil disimpan. Silakan tambah unit berikutnya.");
        }

        if ($fromLokasi) {
            return redirect()->route('lokasi.index', $lokasiParams)
                ->with('success', "Unit alat {$unit->kode_inventaris} berhasil disimpan ke lokasi.");
        }

        return redirect()->route('alat.index')
            ->with('success', "Unit alat {$unit->kode_inventaris} berhasil disimpan.");
    }

    public function show(Request $request, UnitAlat $unitAlat): View
    {
        $unitAlat->load([
            'jenisAlat',
            'area',
            'lemari',
            'rak',
            'riwayat.user',
            'jadwalPerawatan',
            'laporanKerusakan.plpTeknisi.user',
        ]);

        $isAdmin = $request->user()?->hasRole('admin') ?? false;
        $canManage = $isAdmin && $request->boolean('kelola');

        return view('alat.show', array_merge($this->formDependencies(), [
            'unit' => $unitAlat,
            'readOnly' => ! $isAdmin,
            'canManage' => $canManage,
            'canAddRiwayat' => $request->user()?->hasRole('admin', 'plp_teknisi') ?? false,
        ]));
    }

    public function update(Request $request, UnitAlat $unitAlat): RedirectResponse
    {
        $validated = $request->validate(UnitAlat::updateRules($unitAlat->id));

        $unitAlat->load(['jenisAlat', 'area', 'lemari', 'rak']);
        $oldKode = $unitAlat->kode_inventaris;
        $oldNama = $unitAlat->jenisAlat?->nama;
        $oldSpesifikasi = $unitAlat->jenisAlat?->spesifikasi;
        $oldMerek = $unitAlat->merek;
        $oldLocation = $unitAlat->lokasiLabel();
        $oldStatus = $unitAlat->status;
        $oldKondisi = $unitAlat->kondisi;
        $oldCatatan = $unitAlat->catatan;
        $oldGambar = $unitAlat->gambar;

        $jenisAlatId = $this->resolveJenisAlat($validated, $request);
        [$areaId, $lemariId, $rakId] = AreaPenyimpanan::resolveHierarchy(
            (int) $validated['area_id'],
            ! empty($validated['lemari_id']) ? (int) $validated['lemari_id'] : null,
            ! empty($validated['rak_id']) ? (int) $validated['rak_id'] : null
        );

        $gambarPath = UnitAlat::storeUploadedImage($request->file('gambar'), 'alat', $unitAlat->gambar);
        $status = $validated['status'] ?? $unitAlat->status;

        $unitAlat->update([
            'kode_inventaris' => $validated['kode_inventaris'],
            'jenis_alat_id' => $jenisAlatId,
            'merek' => $validated['merek'] ?? null,
            'area_id' => $areaId,
            'lemari_id' => $lemariId,
            'rak_id' => $rakId,
            'kondisi' => $validated['kondisi'],
            'status' => $status,
            'catatan' => $validated['catatan'] ?? null,
            'gambar' => $gambarPath,
        ]);

        $unitAlat->load(['jenisAlat', 'area', 'lemari', 'rak']);
        $newLocation = $unitAlat->lokasiLabel();
        $changes = [];
        if ($oldKode !== $unitAlat->kode_inventaris) {
            $changes[] = "kode diubah menjadi {$unitAlat->kode_inventaris}";
        }
        if ($oldNama !== $unitAlat->jenisAlat?->nama || $oldMerek !== $unitAlat->merek) {
            $changes[] = 'informasi alat diperbarui';
        }
        if ($oldSpesifikasi !== $unitAlat->jenisAlat?->spesifikasi) {
            $changes[] = 'spesifikasi alat diperbarui';
        }
        if ($oldLocation !== $newLocation) {
            $changes[] = "lokasi dipindah dari {$oldLocation} ke {$newLocation}";
        }
        if ($oldKondisi !== $unitAlat->kondisi) {
            $changes[] = "kondisi diubah ke {$unitAlat->kondisi}";
        }
        if ($oldStatus !== $unitAlat->status) {
            $changes[] = "status diubah ke {$unitAlat->status}";
        }
        if ($oldCatatan !== $unitAlat->catatan) {
            $changes[] = 'catatan alat diperbarui';
        }
        if ($oldGambar !== $unitAlat->gambar) {
            $changes[] = 'gambar alat diperbarui';
        }
        if ($changes !== []) {
            $unitAlat->recordHistory(
                Auth::id(),
                $oldLocation !== $newLocation ? 'Perubahan Lokasi' : 'Pembaruan Data',
                ucfirst(implode(', ', $changes))
            );
            $this->logAktivitasService->catat(
                $request->user(),
                "Memperbarui alat {$oldKode}: " . implode('; ', $changes)
            );
        }

        return redirect()->route('alat.show', ['unitAlat' => $unitAlat, 'kelola' => 1])
            ->with('success', "Data unit {$unitAlat->kode_inventaris} berhasil diperbarui.");
    }

    public function storeRiwayat(Request $request, UnitAlat $unitAlat): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal_kejadian' => ['required', 'date'],
            'jenis_kejadian' => ['required', Rule::in(['Catatan', 'Pengecekan', 'Kalibrasi', 'Pemeliharaan'])],
            'kejadian' => ['required', 'string', 'max:1000'],
        ]);

        $unitAlat->riwayat()->create([
            'user_id' => Auth::id(),
            'tanggal_kejadian' => $validated['tanggal_kejadian'],
            'jenis_kejadian' => $validated['jenis_kejadian'],
            'kejadian' => $validated['kejadian'],
        ]);

        return redirect()->route('alat.show', $request->boolean('kelola') ? ['unitAlat' => $unitAlat, 'kelola' => 1] : $unitAlat)
            ->with('success', 'Catatan riwayat unit alat berhasil ditambahkan.');
    }

    public function destroy(UnitAlat $unitAlat): RedirectResponse
    {
        if ($unitAlat->status === 'Dipinjam') {
            return redirect()->route('alat.show', ['unitAlat' => $unitAlat, 'kelola' => 1])
                ->with('error', 'Unit yang sedang dipinjam tidak dapat dihapus.');
        }

        if ($unitAlat->jadwalPerawatan()->exists() || $unitAlat->laporanKerusakan()->exists()) {
            return redirect()->route('alat.show', ['unitAlat' => $unitAlat, 'kelola' => 1])
                ->with('error', 'Unit alat tidak dapat dihapus karena masih terkait dengan jadwal perawatan atau laporan kerusakan.');
        }

        $kode = $unitAlat->kode_inventaris;
        $gambar = $unitAlat->gambar;
        $nama = $unitAlat->jenisAlat?->nama;
        $lokasiParams = array_filter([
            'area_id' => $unitAlat->area_id,
            'lemari_id' => $unitAlat->lemari_id,
            'rak_id' => $unitAlat->rak_id,
        ]);

        try {
            $unitAlat->delete();
        } catch (QueryException) {
            return redirect()->route('alat.show', ['unitAlat' => $unitAlat, 'kelola' => 1])
                ->with('error', 'Unit alat tidak dapat dihapus karena masih digunakan pada data peminjaman.');
        }

        UnitAlat::removeStoredFile($gambar);
        $this->logAktivitasService->catat(
            Auth::user(),
            "Menghapus alat {$kode}" . ($nama ? " ({$nama})" : '')
        );

        return redirect()->route('lokasi.index', $lokasiParams)
            ->with('success', "Unit alat {$kode} berhasil dihapus.");
    }

    private function formDependencies(): array
    {
        return [
            'allAreas' => AreaPenyimpanan::orderBy('nama')->get(),
            'allLemaris' => LemariPenyimpanan::orderBy('nama')->get(),
            'allRaks' => RakPenyimpanan::orderBy('nama')->get(),
            'jenisAlats' => JenisAlat::withCount('unitAlat')->orderBy('nama')->get(),
        ];
    }

    private function resolveJenisAlat(array $validated, Request $request): int
    {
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

        return $jenisAlatId;
    }
}
