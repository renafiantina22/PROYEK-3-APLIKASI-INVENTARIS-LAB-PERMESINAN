<?php

namespace App\Http\Controllers;

use App\Models\BahanHabisPakai;
use App\Models\JenisAlat;
use App\Models\KomponenPaket;
use App\Models\PaketPraktikum;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaketPraktikumController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));

        $pakets = PaketPraktikum::with(['komponen.jenisAlat', 'komponen.bahanHabisPakai'])
            ->when($query !== '', function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('nama', 'like', "%{$query}%")
                        ->orWhere('kode', 'like', "%{$query}%")
                        ->orWhere('keterangan', 'like', "%{$query}%");
                });
            })
            ->orderBy('nama')
            ->get();

        return view('paket.index', [
            'pakets' => $pakets,
            'query' => $query,
        ]);
    }

    public function create(): View
    {
        return view('paket.form', $this->formViewData(new PaketPraktikum(['is_aktif' => true])));
    }

    public function store(Request $request): RedirectResponse
    {
        [$paketData, $komponenItems] = $this->validatePayload($request);
        $uploadedPath = PaketPraktikum::storeUploadedImage($request->file('gambar'), 'paket');
        if ($uploadedPath !== null) {
            $paketData['gambar'] = $uploadedPath;
        }

        try {
            $paket = DB::transaction(function () use ($paketData, $komponenItems) {
                $paket = PaketPraktikum::create($paketData);
                $this->syncKomponen($paket, $komponenItems);

                return $paket;
            });
        } catch (\Throwable $e) {
            PaketPraktikum::removeStoredFile($uploadedPath);
            throw $e;
        }

        return redirect()->route('paket.index')
            ->with('success', "Paket \"{$paket->nama}\" berhasil dibuat.");
    }

    public function edit(PaketPraktikum $paket): View
    {
        $paket->load(['komponen.jenisAlat', 'komponen.bahanHabisPakai']);

        return view('paket.form', $this->formViewData($paket));
    }

    public function update(Request $request, PaketPraktikum $paket): RedirectResponse
    {
        [$paketData, $komponenItems] = $this->validatePayload($request, $paket);
        $oldGambar = $paket->gambar;
        $uploadedPath = PaketPraktikum::storeUploadedImage($request->file('gambar'), 'paket');
        if ($uploadedPath !== null) {
            $paketData['gambar'] = $uploadedPath;
        }

        try {
            DB::transaction(function () use ($paket, $paketData, $komponenItems) {
                $paket->update($paketData);
                $this->syncKomponen($paket, $komponenItems);
            });
        } catch (\Throwable $e) {
            PaketPraktikum::removeStoredFile($uploadedPath);
            throw $e;
        }

        if ($uploadedPath !== null && $oldGambar !== $uploadedPath) {
            PaketPraktikum::removeStoredFile($oldGambar);
        }

        return redirect()->route('paket.index')
            ->with('success', "Paket \"{$paket->nama}\" berhasil diperbarui.");
    }

    public function destroy(PaketPraktikum $paket): RedirectResponse
    {
        if ($paket->pilihanPaket()->exists()) {
            return redirect()->route('paket.index')
                ->with('error', "Paket \"{$paket->nama}\" tidak dapat dihapus karena sudah dipakai pada transaksi peminjaman.");
        }

        $nama = $paket->nama;
        $gambar = $paket->gambar;
        $paket->delete();
        PaketPraktikum::removeStoredFile($gambar);

        return redirect()->route('paket.index')
            ->with('success', "Paket \"{$nama}\" berhasil dihapus.");
    }

    private function formViewData(PaketPraktikum $paket): array
    {
        $jenisAlat = JenisAlat::orderBy('nama')->get();
        $bahanList = BahanHabisPakai::orderBy('nama')->get();

        $jenisMap = $jenisAlat->keyBy('id');
        $bahanMap = $bahanList->keyBy('id');

        $oldKomponen = old('komponen');
        $initialItems = [];

        if (is_array($oldKomponen)) {
            foreach ($oldKomponen as $row) {
                $tipe = $row['tipe_item'] ?? '';
                $itemId = (int) ($row['item_id'] ?? 0);
                $jumlah = max(1, (int) ($row['jumlah'] ?? 1));

                if ($tipe === 'alat' && $jenisMap->has($itemId)) {
                    $ja = $jenisMap->get($itemId);
                    $initialItems[] = [
                        'tipe_item' => 'alat',
                        'item_id' => $ja->id,
                        'nama' => $ja->nama,
                        'spesifikasi' => $ja->spesifikasi ?? '-',
                        'sifat' => null,
                        'satuan' => 'unit',
                        'jumlah' => $jumlah,
                    ];
                } elseif ($tipe === 'bahan' && $bahanMap->has($itemId)) {
                    $bh = $bahanMap->get($itemId);
                    $initialItems[] = [
                        'tipe_item' => 'bahan',
                        'item_id' => $bh->id,
                        'nama' => $bh->nama,
                        'spesifikasi' => $bh->spesifikasi ?? '-',
                        'sifat' => $bh->sifat,
                        'satuan' => $bh->satuan,
                        'jumlah' => $jumlah,
                    ];
                }
            }
        } elseif ($paket->exists) {
            foreach ($paket->komponen as $komp) {
                if ($komp->tipe_item === 'alat' && $komp->jenisAlat) {
                    $initialItems[] = [
                        'tipe_item' => 'alat',
                        'item_id' => $komp->jenisAlat->id,
                        'nama' => $komp->jenisAlat->nama,
                        'spesifikasi' => $komp->jenisAlat->spesifikasi ?? '-',
                        'sifat' => null,
                        'satuan' => 'unit',
                        'jumlah' => $komp->jumlah,
                    ];
                } elseif ($komp->tipe_item === 'bahan' && $komp->bahanHabisPakai) {
                    $initialItems[] = [
                        'tipe_item' => 'bahan',
                        'item_id' => $komp->bahanHabisPakai->id,
                        'nama' => $komp->bahanHabisPakai->nama,
                        'spesifikasi' => $komp->bahanHabisPakai->spesifikasi ?? '-',
                        'sifat' => $komp->bahanHabisPakai->sifat,
                        'satuan' => $komp->bahanHabisPakai->satuan,
                        'jumlah' => $komp->jumlah,
                    ];
                }
            }
        }

        return [
            'paket' => $paket,
            'jenisAlat' => $jenisAlat,
            'bahanList' => $bahanList,
            'initialItems' => $initialItems,
        ];
    }

    private function validatePayload(Request $request, ?PaketPraktikum $paket = null): array
    {
        $kodeInput = trim((string) $request->input('kode', ''));
        $request->merge([
            'kode' => $kodeInput !== '' ? strtoupper($kodeInput) : null,
        ]);

        $validated = $request->validate([
            'kode' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('paket_praktikum', 'kode')->ignore($paket?->id),
            ],
            'nama' => ['required', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'is_aktif' => ['nullable', 'boolean'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'komponen' => ['required', 'array', 'min:1'],
            'komponen.*.tipe_item' => ['required', 'in:alat,bahan'],
            'komponen.*.item_id' => ['required', 'integer', 'min:1'],
            'komponen.*.jumlah' => ['required', 'integer', 'min:1'],
        ], [
            'nama.required' => 'Nama paket praktikum wajib diisi.',
            'komponen.required' => 'Tambahkan minimal 1 alat atau bahan ke dalam paket.',
            'komponen.min' => 'Tambahkan minimal 1 alat atau bahan ke dalam paket.',
        ]);

        $alatIds = [];
        $bahanIds = [];
        foreach ($validated['komponen'] as $row) {
            if ($row['tipe_item'] === 'alat') {
                $alatIds[] = (int) $row['item_id'];
            } else {
                $bahanIds[] = (int) $row['item_id'];
            }
        }

        $validAlatIds = $alatIds === [] ? [] : JenisAlat::whereIn('id', $alatIds)->pluck('id')->all();
        $validBahanIds = $bahanIds === [] ? [] : BahanHabisPakai::whereIn('id', $bahanIds)->pluck('id')->all();

        $merged = [];
        foreach ($validated['komponen'] as $row) {
            $tipe = $row['tipe_item'];
            $itemId = (int) $row['item_id'];
            $jumlah = (int) $row['jumlah'];

            $exists = $tipe === 'alat'
                ? in_array($itemId, $validAlatIds, true)
                : in_array($itemId, $validBahanIds, true);

            if (! $exists) {
                throw ValidationException::withMessages([
                    'komponen' => 'Terdapat komponen alat atau bahan yang tidak valid.',
                ]);
            }

            $key = "{$tipe}:{$itemId}";
            if (! isset($merged[$key])) {
                $merged[$key] = [
                    'tipe_item' => $tipe,
                    'jenis_alat_id' => $tipe === 'alat' ? $itemId : null,
                    'bahan_habis_pakai_id' => $tipe === 'bahan' ? $itemId : null,
                    'jumlah' => $jumlah,
                ];
            } else {
                $merged[$key]['jumlah'] += $jumlah;
            }
        }

        $paketData = [
            'kode' => $validated['kode'],
            'nama' => trim($validated['nama']),
            'keterangan' => filled($validated['keterangan'] ?? null) ? trim($validated['keterangan']) : null,
            'deskripsi' => filled($validated['deskripsi'] ?? null) ? trim($validated['deskripsi']) : null,
            'is_aktif' => $request->boolean('is_aktif', true),
        ];

        return [$paketData, array_values($merged)];
    }

    private function syncKomponen(PaketPraktikum $paket, array $items): void
    {
        $paket->komponen()->delete();

        foreach ($items as $item) {
            KomponenPaket::create([
                'paket_praktikum_id' => $paket->id,
                'tipe_item' => $item['tipe_item'],
                'jenis_alat_id' => $item['jenis_alat_id'],
                'bahan_habis_pakai_id' => $item['bahan_habis_pakai_id'],
                'jumlah' => $item['jumlah'],
            ]);
        }
    }
}
