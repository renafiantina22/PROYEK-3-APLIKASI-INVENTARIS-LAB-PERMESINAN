<?php

namespace App\Http\Controllers;

use App\Http\Requests\JadwalPerawatanRequest;
use App\Models\JadwalPerawatan;
use App\Models\UnitAlat;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;


class JadwalPerawatanController extends Controller
{
    public function index(): View
    {
        $jadwals = JadwalPerawatan::with('unitAlat.jenisAlat')
            ->orderBy('jadwal_berikutnya')
            ->paginate(10);
        return view('perawatan.jadwal.index', compact('jadwals'));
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
        $unitAlats = UnitAlat::with('jenisAlat')
            ->orderBy('kode_inventaris')
            ->get();

        return view('perawatan.jadwal.edit', compact('jadwalPerawatan', 'unitAlats'));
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
