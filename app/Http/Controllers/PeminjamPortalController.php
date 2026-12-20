<?php

namespace App\Http\Controllers;

use App\Models\BahanHabisPakai;
use App\Models\JenisAlat;
use App\Models\PaketPraktikum;
use App\Models\Peminjaman;
use App\Models\PilihanPaket;
use App\Models\RincianPeminjaman;
use App\Models\UnitAlat;
use App\Services\PeminjamanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PeminjamPortalController extends Controller
{
    public function __construct(private readonly PeminjamanService $peminjamanService) {}

    private const JENIS_OPTIONS = [
        'Praktikum di Laboratorium',
        'Dibawa Keluar Laboratorium',
        'Peminjaman Antar-Laboratorium',
    ];

    private const SESI_OPTIONS = [
        'Sesi Pagi (07.00-12.00)',
        'Sesi Siang (13.00-17.00)',
    ];

    public function index(Request $request): View
    {
        $user = $request->user()->load(['peran', 'peminjam']);

        $pakets = PaketPraktikum::where('is_aktif', true)
            ->with([
                'komponen.jenisAlat',
                'komponen.bahanHabisPakai',
            ])
            ->orderBy('nama')
            ->get();

        $jenisAlats = JenisAlat::with([
            'unitAlat' => fn ($q) => $q
                ->with(['area', 'lemari', 'rak'])
                ->orderBy('kode_inventaris'),
        ])
            ->withCount([
                'unitAlat as tersedia_count' => fn ($q) => $q
                    ->where('status', 'Tersedia')
                    ->where('kondisi', 'Baik'),
            ])
            ->orderBy('nama')
            ->get();

        $bahanList = BahanHabisPakai::orderBy('nama')->get();

        $dosenList = collect(['Ir. Hendra Wijaya, M.T.', 'Siti Aminah, S.T., M.Eng.'])
            ->merge(Peminjaman::whereNotNull('dosen_pengampu')->distinct()->pluck('dosen_pengampu'))
            ->filter()
            ->unique()
            ->values();

        $matkulList = collect([
            'Praktikum Proses Manufaktur I',
            'Praktikum Pemesinan Lanjut',
            'Metrologi Industri',
            'Tugas Akhir / Riset',
        ])
            ->merge(Peminjaman::whereNotNull('mata_kuliah')->distinct()->pluck('mata_kuliah'))
            ->filter()
            ->unique()
            ->values();

        $paketCatalog = $pakets->map(function (PaketPraktikum $paket) {
            $komponen = $paket->komponen->map(function ($k) {
                if ($k->tipe_item === 'alat' && $k->jenisAlat) {
                    return [
                        'tipe_item' => 'alat',
                        'item_id' => $k->jenisAlat->id,
                        'nama' => $k->jenisAlat->nama,
                        'spesifikasi' => $k->jenisAlat->spesifikasi ?: '-',
                        'sifat' => null,
                        'satuan' => 'unit',
                        'jumlah' => $k->jumlah,
                        'gambar_url' => $this->peminjamanService->resolveJenisAlatGambarUrl($k->jenisAlat),
                    ];
                }

                if ($k->tipe_item === 'bahan' && $k->bahanHabisPakai) {
                    return [
                        'tipe_item' => 'bahan',
                        'item_id' => $k->bahanHabisPakai->id,
                        'nama' => $k->bahanHabisPakai->nama,
                        'spesifikasi' => $k->bahanHabisPakai->spesifikasi ?: '-',
                        'sifat' => $k->bahanHabisPakai->sifat,
                        'satuan' => $k->bahanHabisPakai->satuan,
                        'jumlah' => $k->jumlah,
                        'gambar_url' => $this->peminjamanService->resolveBahanGambarUrl($k->bahanHabisPakai),
                    ];
                }

                return null;
            })->filter()->values();

            $alatCount = $komponen->where('tipe_item', 'alat')->count();
            $bahanCount = $komponen->where('tipe_item', 'bahan')->count();

            $parts = [];
            if ($alatCount > 0) {
                $parts[] = "{$alatCount} alat";
            }
            if ($bahanCount > 0) {
                $parts[] = "{$bahanCount} bahan";
            }

            return [
                'id' => $paket->id,
                'kode' => $paket->kode,
                'nama' => $paket->nama,
                'keterangan' => $paket->keterangan ?: 'Paket praktikum laboratorium',
                'deskripsi' => $paket->deskripsi ?: ($paket->keterangan ?: ''),
                'info_label' => $parts !== [] ? implode(', ', $parts) : '0 komponen',
                'gambar_url' => $this->peminjamanService->resolvePaketGambarUrl($paket),
                'komponen' => $komponen,
            ];
        })->values();

        $alatCatalog = $jenisAlats->map(function (JenisAlat $ja) {
            $fallbackUrl = $this->peminjamanService->resolveJenisAlatGambarUrl($ja);
            $units = $ja->unitAlat
                ->sortBy(fn (UnitAlat $u) => ($u->status === 'Tersedia' && $u->kondisi === 'Baik' ? '0_' : '1_').$u->kode_inventaris)
                ->map(fn (UnitAlat $u) => [
                    'id' => $u->id,
                    'kode_inventaris' => $u->kode_inventaris,
                    'merek' => $u->merek ?: '-',
                    'lokasi' => $u->lokasiLabel() ?: '-',
                    'kondisi' => $u->kondisi,
                    'status' => $u->status,
                    'catatan' => $u->catatan ?: '',
                    'tersedia' => $u->status === 'Tersedia' && $u->kondisi === 'Baik',
                    'gambar_url' => $fallbackUrl,
                ])
                ->values();

            $merekRingkas = $ja->unitAlat
                ->pluck('merek')
                ->filter(fn ($m) => filled($m))
                ->unique()
                ->values()
                ->implode(', ');

            $dipinjamCount = $ja->unitAlat
                ->where('status', 'Dipinjam')
                ->count();

            return [
                'id' => $ja->id,
                'kode' => $ja->kode,
                'nama' => $ja->nama,
                'kategori' => $ja->kategori,
                'jenis_ukur' => $ja->jenis_ukur,
                'spesifikasi' => $ja->spesifikasi ?: '-',
                'merek_ringkas' => $merekRingkas,
                'stok' => (int) $ja->tersedia_count,
                'dipinjam_count' => $dipinjamCount,
                'satuan' => 'unit',
                'gambar_url' => $fallbackUrl,
                'units' => $units,
            ];
        })->values();

        $bahanCatalog = $bahanList->map(fn (BahanHabisPakai $bh) => [
            'id' => $bh->id,
            'kode' => $bh->kode,
            'nama' => $bh->nama,
            'spesifikasi' => $bh->spesifikasi ?: '-',
            'sifat' => $bh->sifat,
            'stok' => (int) $bh->stok,
            'satuan' => $bh->satuan,
            'gambar_url' => $this->peminjamanService->resolveBahanGambarUrl($bh),
        ])->values();

        return view('peminjam.portal', [
            'user' => $user,
            'jenisOptions' => self::JENIS_OPTIONS,
            'sesiOptions' => self::SESI_OPTIONS,
            'dosenList' => $dosenList,
            'matkulList' => $matkulList,
            'paketCatalog' => $paketCatalog,
            'alatCatalog' => $alatCatalog,
            'bahanCatalog' => $bahanCatalog,
            'lookupNimUrl' => route('peminjam.lookup-nim'),
            'oldInput' => $request->session()->getOldInput(),
            'today' => now()->toDateString(),
        ]);
    }

    public function lookupNim(Request $request): JsonResponse
    {
        $nim = trim((string) $request->query('nim', ''));
        if ($nim === '') {
            return response()->json(['found' => false]);
        }

        $record = Peminjaman::whereRaw('LOWER(nim_nip) = ?', [mb_strtolower($nim, 'UTF-8')])
            ->latest('id')
            ->first(['nim_nip', 'nama_peminjam', 'kelas_prodi']);

        if (! $record) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found' => true,
            'nim_nip' => $record->nim_nip,
            'nama_peminjam' => $record->nama_peminjam,
            'kelas_prodi' => mb_strtoupper((string) $record->kelas_prodi, 'UTF-8'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePengajuan($request);
        [$selectedPakets, $selectedAlats, $selectedBahans] = $this->validateStockAndNormalize($validated);

        $user = $request->user()->load('peminjam');
        $tanggalKembali = $validated['jenis_peminjaman'] === self::JENIS_OPTIONS[0]
            ? $validated['tanggal_pinjam']
            : $validated['tanggal_rencana_kembali'];

        try {
            $peminjaman = DB::transaction(function () use (
                $validated,
                $selectedPakets,
                $selectedAlats,
                $selectedBahans,
                $user,
                $tanggalKembali
            ) {
                $peminjaman = Peminjaman::create([
                    'kode_peminjaman' => $this->generateKodePeminjaman(),
                    'peminjam_id' => $user->peminjam?->id,
                    'user_id' => $user->id,
                    'nama_peminjam' => trim($validated['nama_peminjam']),
                    'nim_nip' => trim($validated['nim_nip']),
                    'kelas_prodi' => mb_strtoupper(trim($validated['kelas_prodi']), 'UTF-8'),
                    'nama_kelompok' => filled($validated['nama_kelompok'] ?? null) ? trim($validated['nama_kelompok']) : null,
                    'jumlah_anggota' => $validated['jumlah_anggota'] ?? null,
                    'dosen_pengampu' => filled($validated['dosen_pengampu'] ?? null) ? trim($validated['dosen_pengampu']) : null,
                    'mata_kuliah' => filled($validated['mata_kuliah'] ?? null) ? trim($validated['mata_kuliah']) : null,
                    'jenis_peminjaman' => $validated['jenis_peminjaman'],
                    'tanggal_pinjam' => $validated['tanggal_pinjam'],
                    'waktu_mulai' => $validated['waktu_mulai'],
                    'tanggal_rencana_kembali' => $tanggalKembali,
                    'waktu_rencana_kembali' => $validated['waktu_rencana_kembali'],
                    'sesi' => $validated['jenis_peminjaman'] === self::JENIS_OPTIONS[0] ? ($validated['sesi'] ?? null) : null,
                    'tujuan_lokasi' => filled($validated['tujuan_lokasi'] ?? null) ? trim($validated['tujuan_lokasi']) : null,
                    'penanggung_jawab' => filled($validated['penanggung_jawab'] ?? null) ? trim($validated['penanggung_jawab']) : null,
                    'laboratorium_peminjam' => filled($validated['laboratorium_peminjam'] ?? null) ? trim($validated['laboratorium_peminjam']) : null,
                    'info_surat' => filled($validated['info_surat'] ?? null) ? trim($validated['info_surat']) : null,
                    'jaminan' => filled($validated['jaminan'] ?? null) ? trim($validated['jaminan']) : null,
                    'catatan' => filled($validated['catatan'] ?? null) ? trim($validated['catatan']) : null,
                    'status' => 'Diajukan',
                ]);

                foreach ($selectedPakets as $pkgEntry) {
                    $paket = $pkgEntry['model'];
                    $qtyPaket = $pkgEntry['jumlah_paket'];

                    $pilihan = PilihanPaket::create([
                        'peminjaman_id' => $peminjaman->id,
                        'paket_praktikum_id' => $paket->id,
                        'jumlah_paket' => $qtyPaket,
                    ]);

                    foreach ($paket->komponen as $komp) {
                        RincianPeminjaman::create([
                            'peminjaman_id' => $peminjaman->id,
                            'pilihan_paket_id' => $pilihan->id,
                            'tipe_item' => $komp->tipe_item,
                            'jenis_alat_id' => $komp->jenis_alat_id,
                            'bahan_habis_pakai_id' => $komp->bahan_habis_pakai_id,
                            'jumlah' => $komp->jumlah * $qtyPaket,
                        ]);
                    }
                }

                foreach ($selectedAlats as $alatEntry) {
                    RincianPeminjaman::create([
                        'peminjaman_id' => $peminjaman->id,
                        'pilihan_paket_id' => null,
                        'tipe_item' => 'alat',
                        'jenis_alat_id' => $alatEntry['jenis_alat_id'],
                        'unit_alat_id' => $alatEntry['unit_alat_id'],
                        'bahan_habis_pakai_id' => null,
                        'jumlah' => $alatEntry['jumlah'],
                    ]);
                }

                foreach ($selectedBahans as $bahanId => $jumlah) {
                    RincianPeminjaman::create([
                        'peminjaman_id' => $peminjaman->id,
                        'pilihan_paket_id' => null,
                        'tipe_item' => 'bahan',
                        'jenis_alat_id' => null,
                        'bahan_habis_pakai_id' => $bahanId,
                        'jumlah' => $jumlah,
                    ]);
                }

                return $peminjaman;
            });
        } catch (Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->withErrors(['items' => 'Terjadi gangguan saat menyimpan pengajuan. Silakan coba kembali.']);
        }

        return redirect()->route('peminjam.success', $peminjaman)
            ->with('success', "Pengajuan {$peminjaman->kode_peminjaman} berhasil dikirim.");
    }

    public function success(Request $request, Peminjaman $peminjaman): View
    {
        if ($peminjaman->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke ringkasan pengajuan ini.');
        }

        $peminjaman->load([
            'pilihanPaket.paketPraktikum',
            'rincian.unitAlat.jenisAlat',
            'rincian.jenisAlat',
            'rincian.bahanHabisPakai',
        ]);

        $itemGambarMap = [];
        foreach ($peminjaman->rincian as $rincian) {
            $itemGambarMap[$rincian->id] = $rincian->tipe_item === 'alat'
                ? $this->peminjamanService->resolveJenisAlatGambarUrl($rincian->jenisAlat ?? $rincian->unitAlat?->jenisAlat)
                : $this->peminjamanService->resolveBahanGambarUrl($rincian->bahanHabisPakai);
        }

        return view('peminjam.success', [
            'user' => $request->user()->load('peminjam'),
            'peminjaman' => $peminjaman,
            'itemGambarMap' => $itemGambarMap,
        ]);
    }

    private function validatePengajuan(Request $request): array
    {
        $jenis = (string) $request->input('jenis_peminjaman', '');
        $isPraktikum = $jenis === self::JENIS_OPTIONS[0];
        $isKeluar = $jenis === self::JENIS_OPTIONS[1];
        $isAntarLab = $jenis === self::JENIS_OPTIONS[2];

        $validated = $request->validate([
            'nama_peminjam' => ['required', 'string', 'max:120'],
            'nim_nip' => ['required', 'string', 'max:50'],
            'kelas_prodi' => ['required', 'string', 'max:120'],
            'nama_kelompok' => ['nullable', 'string', 'max:100'],
            'jumlah_anggota' => ['nullable', 'integer', 'min:1', 'max:200'],
            'dosen_pengampu' => ['nullable', 'string', 'max:120'],
            'mata_kuliah' => ['nullable', 'string', 'max:150'],
            'jenis_peminjaman' => ['required', Rule::in(self::JENIS_OPTIONS)],
            'tanggal_pinjam' => ['required', 'date', 'after_or_equal:today'],
            'waktu_mulai' => ['required', 'date_format:H:i'],
            'tanggal_rencana_kembali' => [$isPraktikum ? 'nullable' : 'required', 'date', 'after_or_equal:tanggal_pinjam'],
            'waktu_rencana_kembali' => ['required', 'date_format:H:i'],
            'sesi' => [$isPraktikum ? 'required' : 'nullable', Rule::in(self::SESI_OPTIONS)],
            'tujuan_lokasi' => [($isKeluar || $isAntarLab) ? 'required' : 'nullable', 'string', 'max:200'],
            'penanggung_jawab' => [($isKeluar || $isAntarLab) ? 'required' : 'nullable', 'string', 'max:120'],
            'laboratorium_peminjam' => [$isAntarLab ? 'required' : 'nullable', 'string', 'max:120'],
            'info_surat' => ['nullable', 'string', 'max:150'],
            'jaminan' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'paket' => ['nullable', 'array'],
            'paket.*.paket_praktikum_id' => ['required_with:paket', 'integer', 'min:1'],
            'paket.*.jumlah_paket' => ['required_with:paket', 'integer', 'min:1'],
            'alat' => ['nullable', 'array'],
            'alat.*.jenis_alat_id' => ['required_with:alat', 'integer', 'min:1'],
            'alat.*.unit_alat_id' => ['nullable', 'integer', 'min:1'],
            'alat.*.jumlah' => ['required_with:alat', 'integer', 'min:1'],
            'bahan' => ['nullable', 'array'],
            'bahan.*.bahan_habis_pakai_id' => ['required_with:bahan', 'integer', 'min:1'],
            'bahan.*.jumlah' => ['required_with:bahan', 'integer', 'min:1'],
        ], [
            'nama_peminjam.required' => 'Nama peminjam wajib diisi.',
            'nim_nip.required' => 'NIM / NIP wajib diisi.',
            'kelas_prodi.required' => 'Kelas / Program Studi wajib diisi.',
            'jenis_peminjaman.required' => 'Pilih jenis peminjaman terlebih dahulu.',
            'tanggal_pinjam.after_or_equal' => 'Tanggal peminjaman tidak boleh sebelum hari ini.',
            'tanggal_rencana_kembali.after_or_equal' => 'Tanggal pengembalian tidak boleh sebelum tanggal peminjaman.',
        ]);

        $sameDay = $isPraktikum || (($validated['tanggal_rencana_kembali'] ?? '') === $validated['tanggal_pinjam']);
        if ($sameDay && $validated['waktu_rencana_kembali'] <= $validated['waktu_mulai']) {
            throw ValidationException::withMessages([
                'waktu_rencana_kembali' => 'Waktu pengembalian harus setelah waktu peminjaman.',
            ]);
        }

        return $validated;
    }

    private function validateStockAndNormalize(array $validated): array
    {
        $paketCounts = [];
        foreach ($validated['paket'] ?? [] as $row) {
            $id = (int) $row['paket_praktikum_id'];
            $qty = (int) $row['jumlah_paket'];
            $paketCounts[$id] = ($paketCounts[$id] ?? 0) + $qty;
        }

        $specificUnits = [];
        $genericAlatCounts = [];
        foreach ($validated['alat'] ?? [] as $row) {
            $jenisId = (int) $row['jenis_alat_id'];
            $unitId = ! empty($row['unit_alat_id']) ? (int) $row['unit_alat_id'] : null;

            if ($unitId !== null) {
                $specificUnits[$unitId] = $jenisId;
            } else {
                $qty = (int) $row['jumlah'];
                $genericAlatCounts[$jenisId] = ($genericAlatCounts[$jenisId] ?? 0) + $qty;
            }
        }

        $bahanCounts = [];
        foreach ($validated['bahan'] ?? [] as $row) {
            $id = (int) $row['bahan_habis_pakai_id'];
            $qty = (int) $row['jumlah'];
            $bahanCounts[$id] = ($bahanCounts[$id] ?? 0) + $qty;
        }

        if ($paketCounts === [] && $specificUnits === [] && $genericAlatCounts === [] && $bahanCounts === []) {
            throw ValidationException::withMessages([
                'items' => 'Pilih minimal 1 paket praktikum, alat, atau bahan sebelum mengirim pengajuan.',
            ]);
        }

        $selectedPakets = [];
        $demandAlat = $genericAlatCounts;
        $demandBahan = $bahanCounts;
        $selectedAlats = [];

        if ($specificUnits !== []) {
            $unitModels = UnitAlat::whereIn('id', array_keys($specificUnits))->get()->keyBy('id');

            foreach ($specificUnits as $unitId => $expectedJenisId) {
                $unit = $unitModels->get($unitId);
                if (! $unit || (int) $unit->jenis_alat_id !== $expectedJenisId) {
                    throw ValidationException::withMessages([
                        'items' => 'Unit alat yang dipilih tidak sesuai dengan jenis alatnya.',
                    ]);
                }

                if ($unit->status !== 'Tersedia' || $unit->kondisi !== 'Baik') {
                    throw ValidationException::withMessages([
                        'items' => "Unit alat {$unit->kode_inventaris} sedang tidak tersedia untuk dipinjam.",
                    ]);
                }

                $demandAlat[$expectedJenisId] = ($demandAlat[$expectedJenisId] ?? 0) + 1;
                $selectedAlats[] = [
                    'jenis_alat_id' => $expectedJenisId,
                    'unit_alat_id' => $unitId,
                    'jumlah' => 1,
                ];
            }
        }

        foreach ($genericAlatCounts as $jenisId => $qty) {
            $selectedAlats[] = [
                'jenis_alat_id' => $jenisId,
                'unit_alat_id' => null,
                'jumlah' => $qty,
            ];
        }

        if ($paketCounts !== []) {
            $paketModels = PaketPraktikum::where('is_aktif', true)
                ->whereIn('id', array_keys($paketCounts))
                ->with('komponen')
                ->get()
                ->keyBy('id');

            foreach ($paketCounts as $paketId => $qtyPaket) {
                $paket = $paketModels->get($paketId);
                if (! $paket) {
                    throw ValidationException::withMessages([
                        'items' => 'Paket praktikum yang dipilih tidak ditemukan atau sedang nonaktif.',
                    ]);
                }

                $selectedPakets[] = [
                    'model' => $paket,
                    'jumlah_paket' => $qtyPaket,
                ];

                foreach ($paket->komponen as $komp) {
                    if ($komp->tipe_item === 'alat' && $komp->jenis_alat_id) {
                        $demandAlat[$komp->jenis_alat_id] = ($demandAlat[$komp->jenis_alat_id] ?? 0) + ($komp->jumlah * $qtyPaket);
                    } elseif ($komp->tipe_item === 'bahan' && $komp->bahan_habis_pakai_id) {
                        $demandBahan[$komp->bahan_habis_pakai_id] = ($demandBahan[$komp->bahan_habis_pakai_id] ?? 0) + ($komp->jumlah * $qtyPaket);
                    }
                }
            }
        }

        if ($demandAlat !== []) {
            $jenisModels = JenisAlat::whereIn('id', array_keys($demandAlat))->get()->keyBy('id');
            $availableMap = UnitAlat::whereIn('jenis_alat_id', array_keys($demandAlat))
                ->where('status', 'Tersedia')
                ->where('kondisi', 'Baik')
                ->selectRaw('jenis_alat_id, COUNT(*) as total')
                ->groupBy('jenis_alat_id')
                ->pluck('total', 'jenis_alat_id');

            foreach ($demandAlat as $jenisId => $needed) {
                $jenis = $jenisModels->get($jenisId);
                if (! $jenis) {
                    throw ValidationException::withMessages([
                        'items' => 'Terdapat jenis alat yang tidak valid pada pengajuan.',
                    ]);
                }

                $avail = (int) ($availableMap[$jenisId] ?? 0);
                if ($needed > $avail) {
                    throw ValidationException::withMessages([
                        'items' => "Stok alat {$jenis->nama} tidak mencukupi (diminta {$needed}, tersedia {$avail} unit).",
                    ]);
                }
            }
        }

        if ($demandBahan !== []) {
            $bahanModels = BahanHabisPakai::whereIn('id', array_keys($demandBahan))->get()->keyBy('id');

            foreach ($demandBahan as $bahanId => $needed) {
                $bahan = $bahanModels->get($bahanId);
                if (! $bahan) {
                    throw ValidationException::withMessages([
                        'items' => 'Terdapat barang/bahan yang tidak valid pada pengajuan.',
                    ]);
                }

                if ($needed > $bahan->stok) {
                    throw ValidationException::withMessages([
                        'items' => "Stok bahan {$bahan->nama} tidak mencukupi (diminta {$needed}, tersedia {$bahan->stok} {$bahan->satuan}).",
                    ]);
                }
            }
        }

        return [$selectedPakets, $selectedAlats, $bahanCounts];
    }

    private function generateKodePeminjaman(): string
    {
        $prefix = 'LN-'.now()->format('Y').'-';
        $latest = Peminjaman::where('kode_peminjaman', 'like', "{$prefix}%")
            ->orderByDesc('kode_peminjaman')
            ->value('kode_peminjaman');

        $nextNum = 1;
        if (is_string($latest) && preg_match('/(\d+)$/', $latest, $matches)) {
            $nextNum = ((int) $matches[1]) + 1;
        }

        $kode = $prefix.str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
        while (Peminjaman::where('kode_peminjaman', $kode)->exists()) {
            $nextNum++;
            $kode = $prefix.str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
        }

        return $kode;
    }
}
