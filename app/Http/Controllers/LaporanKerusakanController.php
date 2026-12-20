<?php

namespace App\Http\Controllers;

use App\Http\Requests\SelesaikanKerusakanRequest;
use App\Http\Requests\StoreLaporanKerusakanRequest;
use App\Http\Requests\TindakLanjutKerusakanRequest;
use App\Http\Requests\UpdateLaporanKerusakanRequest;
use App\Models\BahanHabisPakai;
use App\Models\LaporanKerusakan;
use App\Models\UnitAlat;
use App\Services\LogAktivitasService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class LaporanKerusakanController extends Controller
{
    public function __construct(private readonly LogAktivitasService $logAktivitasService) {}

    public function index(Request $request): View
    {
        $statusOptions = [
            'Semua',
            'Dilaporkan',
            'Ditinjau Kalab',
            'Disetujui Kalab',
            'Ditolak Kalab',
            'Selesai',
        ];
        $statusFilter = (string) $request->query('status', 'Semua');

        if (! in_array($statusFilter, $statusOptions, true)) {
            $statusFilter = 'Semua';
        }

        $relations = [
            'unitAlat.jenisAlat',
            'unitAlat.area',
            'unitAlat.lemari',
            'unitAlat.rak',
            'bahanHabisPakai.area',
            'bahanHabisPakai.lemari',
            'bahanHabisPakai.rak',
            'plpTeknisi.user',
            'rincianPengembalian.pengembalian.peminjaman',
            'rincianPengembalian.rincianPeminjaman',
        ];

        $query = LaporanKerusakan::with($relations)->latest();

        if ($request->user()->hasRole('plp_teknisi')) {
            $plpId = $request->user()->plpTeknisi?->getKey();
            abort_unless($plpId, 403);
            $query->where('plp_teknisi_id', $plpId);
        }

        if ($statusFilter === 'Dilaporkan') {
            $query->whereIn('status', ['Dilaporkan', 'Diperiksa', 'Perlu Revisi']);
        } elseif ($statusFilter === 'Selesai') {
            $query->whereIn('status', ['Selesai', 'Diperbaiki', 'Dihapuskan']);
        } elseif ($statusFilter !== 'Semua') {
            $query->where('status', $statusFilter);
        }

        $laporans = $query->paginate(10)->withQueryString();

        $modalType = $request->query('detail') ? 'detail' : ($request->query('tracking') ? 'tracking' : null);
        $laporanAktif = null;

        if ($modalType !== null) {
            $laporanId = $request->query($modalType);
            abort_unless(is_numeric($laporanId), 404);

            $laporanQuery = LaporanKerusakan::with($relations)->whereKey($laporanId);
            if ($request->user()->hasRole('plp_teknisi')) {
                $laporanQuery->where('plp_teknisi_id', $request->user()->plpTeknisi?->getKey());
            }
            $laporanAktif = $laporanQuery->firstOrFail();
        }

        return view('laporan-kerusakan.index', compact('laporans', 'statusOptions', 'statusFilter', 'modalType', 'laporanAktif'));
    }

    public function create(Request $request): View
    {
        $unitAlats = UnitAlat::with(['jenisAlat', 'area', 'lemari', 'rak'])
            ->whereDoesntHave('laporanKerusakan', static function ($query): void {
                $query->whereNotIn('status', LaporanKerusakan::STATUS_TIDAK_MEMBLOKIR);
            })
            ->orderBy('kode_inventaris')
            ->get();
        $selectedUnitAlatId = (int) old('unit_alat_id', $request->query('unit_alat_id', 0));
        $selectedUnitAlat = $unitAlats->firstWhere('id', $selectedUnitAlatId) ?? $unitAlats->first();

        return view('laporan-kerusakan.create', compact('unitAlats', 'selectedUnitAlat'));
    }

    public function store(StoreLaporanKerusakanRequest $request): RedirectResponse
    {
        $plp = $request->user()->plpTeknisi;

        abort_unless($plp, 403);

        $data = $this->prepareReportData($request->validated());
        $unitAlat = null;

        if (! empty($data['unit_alat_id'])) {
            $unitAlat = UnitAlat::with('jenisAlat')->findOrFail($data['unit_alat_id']);
            $data['nama_alat_unit'] = trim(($unitAlat->jenisAlat?->nama ?? 'Unit alat') . ' ' . $unitAlat->kode_inventaris);
        } else {
            $bahan = BahanHabisPakai::findOrFail($data['bahan_habis_pakai_id']);
            $data['nama_alat_unit'] = trim($bahan->nama . ' ' . $bahan->kode);
        }

        $foto = $data['foto_kerusakan'] ?? null;
        unset($data['foto_kerusakan']);
        $fotoPath = LaporanKerusakan::storeUploadedImage($foto, 'laporan-kerusakan');

        if ($foto && ! $fotoPath) {
            return back()
                ->withInput()
                ->withErrors(['foto_kerusakan' => 'Foto gagal disimpan. Silakan coba unggah ulang.']);
        }

        $data['plp_teknisi_id'] = $plp->getKey();
        $data['status'] = 'Dilaporkan';
        $data['status_kalab'] = 'Belum Ditinjau';
        $data['foto_kerusakan'] = $fotoPath;

        try {
            DB::transaction(function () use ($data, $unitAlat, $request): void {
                if ($unitAlat) {
                    $lockedUnit = UnitAlat::query()
                        ->whereKey($unitAlat->getKey())
                        ->lockForUpdate()
                        ->firstOrFail();

                    $laporanMemblokir = LaporanKerusakan::laporanMemblokirUntukUnit($lockedUnit->getKey());

                    if ($laporanMemblokir) {
                        $pesan = $laporanMemblokir->status === 'Dihapuskan'
                            ? 'Unit alat ini sudah dihapuskan dari inventaris dan tidak dapat dilaporkan lagi.'
                            : 'Unit alat ini masih memiliki laporan kerusakan aktif (' . $laporanMemblokir->status . ') yang belum diselesaikan.';

                        throw ValidationException::withMessages([
                            'unit_alat_id' => $pesan,
                        ]);
                    }
                }

                LaporanKerusakan::create($data);

                if ($unitAlat) {
                    $unitAlat->update([
                        'kondisi' => 'Rusak',
                        'status' => 'Tidak tersedia',
                    ]);
                    $unitAlat->recordHistory(
                        $request->user()->getKey(),
                        'Laporan Kerusakan',
                        'Dilaporkan rusak: ' . $data['deskripsi_kerusakan']
                    );
                }

                $this->logAktivitasService->catat(
                    $request->user(),
                    'Melaporkan kerusakan ' . $data['nama_alat_unit'] . ' dengan usulan ' . $data['tindak_lanjut']
                );
            });
        } catch (Throwable $exception) {
            if ($fotoPath) {
                LaporanKerusakan::removeStoredFile($fotoPath);
            }

            throw $exception;
        }

        return redirect()
            ->route('kerusakan.index')
            ->with('success', 'Laporan kerusakan berhasil dikirim. Status alat menjadi Tidak tersedia.');
    }

    public function update(
        UpdateLaporanKerusakanRequest $request,
        LaporanKerusakan $laporanKerusakan
    ): RedirectResponse {
        $plp = $request->user()->plpTeknisi;

        abort_unless($plp, 403);

        $laporanKerusakan = LaporanKerusakan::query()
            ->whereKey($laporanKerusakan->getKey())
            ->where('plp_teknisi_id', $plp->getKey())
            ->firstOrFail();

        $data = $this->prepareReportData($request->validated());
        unset($data['foto_kerusakan']);

        if (! empty($data['unit_alat_id'])) {
            $unitAlat = UnitAlat::with('jenisAlat')->findOrFail($data['unit_alat_id']);
            $data['nama_alat_unit'] = trim(($unitAlat->jenisAlat?->nama ?? 'Unit alat') . ' ' . $unitAlat->kode_inventaris);
        } elseif (! empty($data['bahan_habis_pakai_id'])) {
            $bahan = BahanHabisPakai::findOrFail($data['bahan_habis_pakai_id']);
            $data['nama_alat_unit'] = trim($bahan->nama . ' ' . $bahan->kode);
        }

        $namaAlat = $data['nama_alat_unit'] ?? $laporanKerusakan->nama_alat_unit;
        DB::transaction(function () use ($laporanKerusakan, $data, $namaAlat, $request): void {
            $laporanKerusakan->update($data);
            $this->logAktivitasService->catat($request->user(), 'Memperbarui laporan kerusakan ' . $namaAlat);
        });

        return redirect()
            ->route('kerusakan.index')
            ->with('success', 'Laporan kerusakan berhasil diperbarui.');
    }

    public function show(Request $request, LaporanKerusakan $laporanKerusakan): RedirectResponse
    {
        if ($request->user()->hasRole('plp_teknisi')) {
            $plpId = $request->user()->plpTeknisi?->getKey();
            abort_unless($plpId, 403);

            $laporanKerusakan = LaporanKerusakan::query()
                ->whereKey($laporanKerusakan->getKey())
                ->where('plp_teknisi_id', $plpId)
                ->firstOrFail();
        }

        return redirect()->route('kerusakan.index', ['detail' => $laporanKerusakan->getKey()]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
        public function editTindakLanjut(LaporanKerusakan $laporanKerusakan): View
    {
        abort_unless(in_array($laporanKerusakan->status, ['Dilaporkan', 'Diperiksa', 'Perlu Revisi'], true), 403);

        $laporanKerusakan->load([
            'unitAlat.jenisAlat',
            'bahanHabisPakai',
            'plpTeknisi.user',
            'rincianPengembalian.pengembalian',
        ]);

        return view('laporan-kerusakan.tindak-lanjut', compact('laporanKerusakan'));
    }

    public function updateTindakLanjut(
        TindakLanjutKerusakanRequest $request,
        LaporanKerusakan $laporanKerusakan
    ): RedirectResponse {
        $data = $request->validated();
        $foto = $data['foto_tindak_lanjut'] ?? null;
        unset($data['foto_tindak_lanjut']);

        $fotoLama = $laporanKerusakan->foto_tindak_lanjut;
        $fotoBaru = $foto
            ? LaporanKerusakan::storeUploadedImage($foto, 'laporan-kerusakan/tindak-lanjut')
            : null;

        if ($foto && ! $fotoBaru) {
            return back()
                ->withInput()
                ->withErrors(['foto_tindak_lanjut' => 'Foto bukti gagal disimpan. Silakan coba unggah ulang.']);
        }

        try {
            DB::transaction(function () use ($laporanKerusakan, $data, $fotoBaru, $request): void {
                $laporanTerkini = LaporanKerusakan::query()
                    ->whereKey($laporanKerusakan->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless(in_array($laporanTerkini->status, ['Dilaporkan', 'Diperiksa', 'Perlu Revisi'], true), 403);

                $laporanTerkini->update([
                    'tindak_lanjut' => $data['tindak_lanjut'],
                    'catatan_pemeriksaan' => $data['catatan_pemeriksaan'],
                    'foto_tindak_lanjut' => $fotoBaru ?? $laporanTerkini->foto_tindak_lanjut,
                    'status' => 'Ditinjau Kalab',
                    'status_kalab' => 'Belum Ditinjau',
                    'waktu_kalab' => null,
                    'catatan_revisi' => null,
                ]);

                $this->logAktivitasService->catat(
                    $request->user(),
                    'Mengirim hasil pemeriksaan dan tindak lanjut kerusakan ' . $laporanTerkini->nama_alat_unit . ' untuk ditinjau Kalab'
                );
            });
        } catch (Throwable $exception) {
            if ($fotoBaru) {
                LaporanKerusakan::removeStoredFile($fotoBaru);
            }

            throw $exception;
        }

        if ($fotoBaru && $fotoLama) {
            LaporanKerusakan::removeStoredFile($fotoLama);
        }

        return redirect()
            ->route('kerusakan.index')
            ->with('success', 'Hasil pemeriksaan dan tindak lanjut berhasil diajukan kepada Kalab.');
    }

    public function editPenyelesaian(LaporanKerusakan $laporanKerusakan): View
    {
        abort_unless($laporanKerusakan->status === 'Disetujui Kalab', 403);

        $laporanKerusakan->load([
            'unitAlat.jenisAlat',
            'unitAlat.area',
            'unitAlat.lemari',
            'unitAlat.rak',
            'bahanHabisPakai',
            'plpTeknisi.user',
            'rincianPengembalian.pengembalian',
            'keputusanPersetujuan.kalab.user',
        ]);

        return view('laporan-kerusakan.selesaikan', compact('laporanKerusakan'));
    }

    public function storePenyelesaian(
        SelesaikanKerusakanRequest $request,
        LaporanKerusakan $laporanKerusakan
    ): RedirectResponse {
        $data = $request->validated();
        $foto = $request->file('foto_penyelesaian');
        $fotoBaru = $foto
            ? LaporanKerusakan::storeUploadedImage($foto, 'laporan-kerusakan/penyelesaian')
            : null;

        if ($foto && ! $fotoBaru) {
            return back()
                ->withInput()
                ->withErrors(['foto_penyelesaian' => 'Foto bukti penyelesaian gagal disimpan. Silakan coba unggah ulang.']);
        }

        $statusAkhir = 'Diperbaiki';
        $unitDipulihkan = false;
        $fotoLama = $laporanKerusakan->foto_penyelesaian;

        try {
            DB::transaction(function () use (
                $laporanKerusakan,
                $data,
                $fotoBaru,
                $request,
                &$statusAkhir,
                &$unitDipulihkan
            ): void {
                $laporanTerkini = LaporanKerusakan::query()
                    ->whereKey($laporanKerusakan->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless($laporanTerkini->status === 'Disetujui Kalab', 403);

                $isPenghapusan = $laporanTerkini->tindak_lanjut === 'Ajukan penghapusan';
                $statusAkhir = $isPenghapusan ? 'Dihapuskan' : 'Diperbaiki';
                $catatanPenyelesaian = trim((string) $data['catatan_penyelesaian']);
                $kodeLaporan = 'DMG-' . str_pad((string) $laporanTerkini->getKey(), 2, '0', STR_PAD_LEFT);

                $laporanTerkini->update([
                    'status' => $statusAkhir,
                    'catatan_penyelesaian' => $catatanPenyelesaian,
                    'foto_penyelesaian' => $fotoBaru ?? $laporanTerkini->foto_penyelesaian,
                    'waktu_selesai' => now(),
                ]);

                if ($laporanTerkini->unit_alat_id) {
                    $unitAlat = UnitAlat::query()
                        ->whereKey($laporanTerkini->unit_alat_id)
                        ->lockForUpdate()
                        ->first();

                    if ($unitAlat) {
                        if ($isPenghapusan) {
                            $unitAlat->update([
                                'kondisi' => 'Rusak',
                                'status' => 'Tidak tersedia',
                                'catatan' => Str::limit('Dihapuskan (' . $kodeLaporan . '): ' . $catatanPenyelesaian, 500, '...'),
                            ]);
                            $unitAlat->recordHistory(
                                $request->user()->getKey(),
                                'Penghapusan Alat',
                                'Penghapusan selesai (' . $kodeLaporan . '): ' . $catatanPenyelesaian
                            );
                        } else {
                            $masihAdaKerusakanAktif = LaporanKerusakan::query()
                                ->where('unit_alat_id', $unitAlat->getKey())
                                ->where('id_kerusakan', '!=', $laporanTerkini->getKey())
                                ->whereNotIn('status', ['Selesai', 'Diperbaiki', 'Dihapuskan', 'Ditolak Kalab'])
                                ->exists();

                            if (! $masihAdaKerusakanAktif) {
                                $unitAlat->update([
                                    'kondisi' => 'Baik',
                                    'status' => 'Tersedia',
                                ]);
                                $unitDipulihkan = true;
                            }

                            $unitAlat->recordHistory(
                                $request->user()->getKey(),
                                'Perbaikan Selesai',
                                'Perbaikan selesai (' . $kodeLaporan . '): ' . $catatanPenyelesaian
                            );
                        }
                    }
                }

                $aksiLog = $isPenghapusan
                    ? 'Menyelesaikan penghapusan aset untuk '
                    : 'Menyelesaikan perbaikan kerusakan untuk ';
                $this->logAktivitasService->catat(
                    $request->user(),
                    $aksiLog . $laporanTerkini->nama_alat_unit . ' (' . $kodeLaporan . ')'
                );
            });
        } catch (Throwable $exception) {
            if ($fotoBaru) {
                LaporanKerusakan::removeStoredFile($fotoBaru);
            }

            throw $exception;
        }

        if ($fotoBaru && $fotoLama) {
            LaporanKerusakan::removeStoredFile($fotoLama);
        }

        $pesan = $statusAkhir === 'Dihapuskan'
            ? 'Penghapusan aset telah diselesaikan. Unit alat tetap berstatus Tidak tersedia untuk jejak audit.'
            : ($unitDipulihkan
                ? 'Perbaikan telah diselesaikan. Kondisi unit alat kembali Baik dan berstatus Tersedia.'
                : 'Perbaikan telah diselesaikan.');

        return redirect()
            ->route('kerusakan.index')
            ->with('success', $pesan);
    }

    private function prepareReportData(array $data): array
    {
        $bagianRusak = $data['bagian_rusak'];
        $bagianLainnya = trim((string) ($data['bagian_rusak_lainnya'] ?? ''));

        $data['bagian_rusak'] = implode(', ', array_map(
            static function (string $bagian) use ($bagianLainnya): string {
                return $bagian === 'Lainnya' && $bagianLainnya !== ''
                    ? 'Lainnya: ' . $bagianLainnya
                    : $bagian;
            },
            $bagianRusak
        ));

        unset($data['bagian_rusak_lainnya']);

        return $data;
    }
}
