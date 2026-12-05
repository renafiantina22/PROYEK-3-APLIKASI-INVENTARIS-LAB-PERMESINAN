<?php

namespace App\Http\Controllers;

use App\Http\Requests\JadwalPerawatanRequest;
use App\Models\CatatanPerawatan;
use App\Models\JadwalPerawatan;
use App\Models\UnitAlat;
use App\Services\LogAktivitasService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class JadwalPerawatanController extends Controller
{
    public function __construct(private readonly LogAktivitasService $logAktivitasService) {}

    public function index(Request $request): View
    {
        $filter = $request->query('filter');
        $dueCount = JadwalPerawatan::whereIn('status_jadwal', ['Jatuh tempo', 'Segera'])->count();

        $query = JadwalPerawatan::with('unitAlat.jenisAlat')
            ->orderBy('jadwal_berikutnya');

        if (in_array($filter, ['jatuh-tempo', 'terjadwal'], true)) {
            if ($filter === 'jatuh-tempo') {
                $query->whereIn('status_jadwal', ['Jatuh tempo', 'Segera']);
            } else {
                $query->where('status_jadwal', 'Terjadwal');
            }
        } else {
            $filter = null;
        }

        $jadwals = $query->paginate(10)->withQueryString();
        $catatanTerakhir = CatatanPerawatan::with('unitAlat.jenisAlat')
            ->latest('tanggal_jam')
            ->limit(5)
            ->get();

        return view('perawatan.jadwal.index', compact('jadwals', 'filter', 'dueCount', 'catatanTerakhir'));
    }

    public function create(): View
    {
        $jadwalPerawatan = new JadwalPerawatan();

        $unitAlats = UnitAlat::with(['jenisAlat', 'area', 'lemari', 'rak'])
            ->orderBy('kode_inventaris')
            ->get();

        return view('perawatan.jadwal.form', compact('jadwalPerawatan', 'unitAlats'));
    }

    public function store(JadwalPerawatanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        DB::transaction(function () use ($data, $request): void {
            $jadwal = JadwalPerawatan::create($data);
            $this->logAktivitasService->catat(
                $request->user(),
                'Membuat jadwal perawatan untuk ' . $this->labelUnitAlat($jadwal)
            );
        });

        return redirect()
            ->route('perawatan.jadwal.index')
            ->with('success', 'Jadwal perawatan berhasil ditambahkan.');
    }

    public function edit(JadwalPerawatan $jadwalPerawatan): View
    {
        $unitAlats = UnitAlat::with(['jenisAlat', 'area', 'lemari', 'rak'])
            ->orderBy('kode_inventaris')
            ->get();

        return view('perawatan.jadwal.form', compact('jadwalPerawatan', 'unitAlats'));
    }

    public function update(
        JadwalPerawatanRequest $request,
        JadwalPerawatan $jadwalPerawatan
    ): RedirectResponse {
        $labelUnit = $this->labelUnitAlat($jadwalPerawatan);
        $data = $request->validated();
        DB::transaction(function () use ($jadwalPerawatan, $data, $labelUnit, $request): void {
            $jadwalPerawatan->update($data);
            $this->logAktivitasService->catat($request->user(), 'Memperbarui jadwal perawatan untuk ' . $labelUnit);
        });

        return redirect()
            ->route('perawatan.jadwal.index')
            ->with('success', 'Jadwal perawatan berhasil diperbarui.');
    }

    public function destroy(Request $request, JadwalPerawatan $jadwalPerawatan): RedirectResponse
    {
        $labelUnit = $this->labelUnitAlat($jadwalPerawatan);
        DB::transaction(function () use ($jadwalPerawatan, $labelUnit, $request): void {
            $jadwalPerawatan->delete();
            $this->logAktivitasService->catat($request->user(), 'Menghapus jadwal perawatan untuk ' . $labelUnit);
        });

        return redirect()
            ->route('perawatan.jadwal.index')
            ->with('success', 'Jadwal perawatan berhasil dihapus.');
    }

    private function labelUnitAlat(JadwalPerawatan $jadwalPerawatan): string
    {
        $unitAlat = $jadwalPerawatan->unitAlat()->with('jenisAlat')->first();

        return trim(($unitAlat?->jenisAlat?->nama ?? 'Unit alat') . ' ' . ($unitAlat?->kode_inventaris ?? '#' . $jadwalPerawatan->unit_alat_id));
    }

}
