<?php

namespace App\Http\Controllers;

use App\Http\Requests\JadwalPerawatanRequest;
use App\Models\JadwalPerawatan;
use App\Models\UnitAlat;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;


class JadwalPerawatanController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('filter');

        $query = JadwalPerawatan::with('unitAlat.jenisAlat')
            ->orderBy('jadwal_berikutnya');

        if (in_array($filter, ['jatuh-tempo', 'terjadwal'], true)) {
            $query->where('status_jadwal', $filter === 'jatuh-tempo' ? 'Jatuh tempo' : 'Terjadwal');
        } else {
            $filter = null;
        }

        $jadwals = $query->paginate(10)->withQueryString();

        return view('perawatan.jadwal.index', compact('jadwals', 'filter'));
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
        JadwalPerawatan::create($request->validated());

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
        $jadwalPerawatan->update($request->validated());

        return redirect()
            ->route('perawatan.jadwal.index')
            ->with('success', 'Jadwal perawatan berhasil diperbarui.');
    }

    public function destroy(JadwalPerawatan $jadwalPerawatan): RedirectResponse
    {
        $jadwalPerawatan->delete();

        return redirect()
            ->route('perawatan.jadwal.index')
            ->with('success', 'Jadwal perawatan berhasil dihapus.');
    }
}
