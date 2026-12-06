<?php

namespace App\Http\Controllers;

use App\Models\JenisAlat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JenisAlatController extends Controller
{
    private const KATEGORI_OPTIONS = ['Alat besar', 'Alat kecil'];

    private const JENIS_UKUR_OPTIONS = ['Alat ukur', 'Alat tangan', 'Alat besar'];

    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $kategori = (string) $request->query('kategori', 'Semua');

        $jenisAlats = JenisAlat::withCount('unitAlat')
            ->when($query !== '', function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('nama', 'like', "%{$query}%")
                        ->orWhere('kode', 'like', "%{$query}%")
                        ->orWhere('jenis_ukur', 'like', "%{$query}%")
                        ->orWhere('spesifikasi', 'like', "%{$query}%");
                });
            })
            ->when(in_array($kategori, self::KATEGORI_OPTIONS, true), function ($q) use ($kategori) {
                $q->where('kategori', $kategori);
            })
            ->orderBy('nama')
            ->get();

        return view('jenis-alat.index', [
            'jenisAlats' => $jenisAlats,
            'query' => $query,
            'kategori' => $kategori,
            'showForm' => $request->boolean('tambah'),
            'kategoriOptions' => self::KATEGORI_OPTIONS,
            'jenisUkurOptions' => self::JENIS_UKUR_OPTIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['nullable', 'string', 'max:30', 'unique:jenis_alat,kode'],
            'nama' => ['required', 'string', 'max:120'],
            'kategori' => ['required', Rule::in(self::KATEGORI_OPTIONS)],
            'jenis_ukur' => ['required', 'string', 'max:60'],
            'spesifikasi' => ['nullable', 'string', 'max:1000'],
        ]);

        if (($validated['kode'] ?? '') === '') {
            $validated['kode'] = null;
        }

        $jenisAlat = JenisAlat::create($validated);

        return redirect()->route('jenis-alat.index')
            ->with('success', "Jenis alat {$jenisAlat->nama} berhasil ditambahkan.");
    }

    public function show(JenisAlat $jenisAlat): View
    {
        $this->loadUnitAlat($jenisAlat);

        return view('jenis-alat.show', [
            'jenisAlat' => $jenisAlat,
        ]);
    }

    public function edit(JenisAlat $jenisAlat): View
    {
        $this->loadUnitAlat($jenisAlat);

        return view('jenis-alat.edit', [
            'jenisAlat' => $jenisAlat,
            'kategoriOptions' => self::KATEGORI_OPTIONS,
            'jenisUkurOptions' => self::JENIS_UKUR_OPTIONS,
        ]);
    }

    private function loadUnitAlat(JenisAlat $jenisAlat): void
    {
        $jenisAlat->loadCount('unitAlat');
        $jenisAlat->load([
            'unitAlat' => fn ($q) => $q->with(['area', 'lemari', 'rak'])->orderBy('kode_inventaris'),
        ]);
    }

    public function update(Request $request, JenisAlat $jenisAlat): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['nullable', 'string', 'max:30', Rule::unique('jenis_alat', 'kode')->ignore($jenisAlat->id)],
            'nama' => ['required', 'string', 'max:120'],
            'kategori' => ['required', Rule::in(self::KATEGORI_OPTIONS)],
            'jenis_ukur' => ['required', 'string', 'max:60'],
            'spesifikasi' => ['nullable', 'string', 'max:1000'],
        ]);

        if (($validated['kode'] ?? '') === '') {
            $validated['kode'] = null;
        }

        $jenisAlat->update($validated);

        return redirect()->route('jenis-alat.index')
            ->with('success', "Jenis alat {$jenisAlat->nama} berhasil diperbarui.");
    }

    public function destroy(JenisAlat $jenisAlat): RedirectResponse
    {
        if ($jenisAlat->unitAlat()->exists()) {
            return redirect()->route('jenis-alat.index')
                ->with('error', 'Jenis alat tidak dapat dihapus karena masih memiliki unit alat terdaftar.');
        }

        $nama = $jenisAlat->nama;
        $jenisAlat->delete();

        return redirect()->route('jenis-alat.index')
            ->with('success', "Jenis alat {$nama} berhasil dihapus.");
    }
}
