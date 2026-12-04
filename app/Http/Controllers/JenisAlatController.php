<?php

namespace App\Http\Controllers;

use App\Models\JenisAlat;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JenisAlatController extends Controller
{
    private const KATEGORI_OPTIONS = ['Alat besar', 'Alat kecil'];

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
            'kategoriOptions' => self::KATEGORI_OPTIONS,
        ]);
    }
}
