<?php

namespace App\Http\Controllers;

use App\Models\LaporanInventaris;
use App\Models\LaporanKerusakan;
use App\Services\LaporanInventarisReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KajurLaporanController extends Controller
{
    /**
     * Status laporan kerusakan yang telah disetujui Kalab dan dapat dipantau Kajur.
     *
     * @var list<string>
     */
    public const STATUS_KERUSAKAN_KAJUR = [
        'Disetujui Kalab',
        'Diperbaiki',
        'Dihapuskan',
        'Selesai',
    ];

    public function __construct(
        private readonly LaporanInventarisReportService $reportService,
        private readonly KalabLaporanInventarisExportController $exportController,
    ) {}

    public function laporanIndex(Request $request): View
    {
        $kategoriFilter = (string) $request->query('kategori_periode', 'Semua');
        $kategoriOptions = ['Semua', 'Bulanan', 'Triwulan', 'Semester', 'Tahunan'];

        if (! in_array($kategoriFilter, $kategoriOptions, true)) {
            $kategoriFilter = 'Semua';
        }

        $q = trim((string) $request->query('q', ''));

        $laporans = LaporanInventaris::query()
            ->with(['admin.user', 'keputusanPersetujuan.kalab.user'])
            ->where('status_laporan', 'Disetujui Kalab')
            ->when(
                $kategoriFilter !== 'Semua',
                static fn ($query) => $query->where('kategori_periode', $kategoriFilter)
            )
            ->when($q !== '', static function ($query) use ($q): void {
                $query->where(static function ($sub) use ($q): void {
                    $sub->where('nomor_dokumen', 'like', '%' . $q . '%')
                        ->orWhere('isi_laporan', 'like', '%' . $q . '%')
                        ->orWhere('periode', 'like', '%' . $q . '%');
                });
            })
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString();

        return view('kajur.laporan.index', compact('laporans', 'kategoriOptions', 'kategoriFilter', 'q'));
    }

    public function laporanShow(LaporanInventaris $laporanInventaris): View
    {
        abort_unless($laporanInventaris->status_laporan === 'Disetujui Kalab', 404);

        $laporanInventaris->load([
            'admin.user',
            'rincianLaporan.bahanHabisPakai',
            'keputusanPersetujuan.kalab.user',
        ]);

        $dataLaporan = $this->reportService->siapkanDataLaporan($laporanInventaris);
        $riwayat = $laporanInventaris->keputusanPersetujuan()
            ->with('kalab.user')
            ->latest('waktu')
            ->get();

        return view('kajur.laporan.show', compact('laporanInventaris', 'dataLaporan', 'riwayat'));
    }

    public function laporanTracking(LaporanInventaris $laporanInventaris): View
    {
        abort_unless($laporanInventaris->status_laporan === 'Disetujui Kalab', 404);

        $laporanInventaris->load([
            'admin.user',
            'rincianLaporan.bahanHabisPakai',
            'keputusanPersetujuan.kalab.user',
        ]);

        return view('laporan-inventaris.tracking', compact('laporanInventaris'));
    }

    public function laporanPdf(LaporanInventaris $laporanInventaris): Response
    {
        abort_unless($laporanInventaris->status_laporan === 'Disetujui Kalab', 404);

        return $this->exportController->pdf($laporanInventaris);
    }

    public function laporanExcel(LaporanInventaris $laporanInventaris): StreamedResponse
    {
        abort_unless($laporanInventaris->status_laporan === 'Disetujui Kalab', 404);

        return $this->exportController->excel($laporanInventaris);
    }

    public function kerusakanIndex(Request $request): View
    {
        $usulanOptions = ['Semua', 'Ajukan perbaikan', 'Ajukan penghapusan'];
        $usulanFilter = (string) $request->query('usulan', 'Semua');

        if (! in_array($usulanFilter, $usulanOptions, true)) {
            $usulanFilter = 'Semua';
        }

        $statusOptions = ['Semua', 'Disetujui Kalab', 'Selesai', 'Dihapuskan'];
        $statusFilter = (string) $request->query('status', 'Semua');

        if (! in_array($statusFilter, $statusOptions, true)) {
            $statusFilter = 'Semua';
        }

        $query = LaporanKerusakan::query()
            ->with([
                'unitAlat.jenisAlat',
                'bahanHabisPakai',
                'plpTeknisi.user',
            ])
            ->whereIn('status', self::STATUS_KERUSAKAN_KAJUR)
            ->latest('waktu_kalab')
            ->latest('id_kerusakan');

        if ($usulanFilter !== 'Semua') {
            $query->where('tindak_lanjut', $usulanFilter);
        }

        if ($statusFilter === 'Selesai') {
            $query->whereIn('status', ['Diperbaiki', 'Selesai']);
        } elseif ($statusFilter !== 'Semua') {
            $query->where('status', $statusFilter);
        }

        $laporans = $query->paginate(10)->withQueryString();

        return view('kajur.kerusakan.index', compact(
            'laporans',
            'usulanOptions',
            'usulanFilter',
            'statusOptions',
            'statusFilter'
        ));
    }

    public function kerusakanShow(LaporanKerusakan $laporanKerusakan): View
    {
        abort_unless(in_array($laporanKerusakan->status, self::STATUS_KERUSAKAN_KAJUR, true), 404);

        $laporanKerusakan->load([
            'plpTeknisi.user',
            'unitAlat.jenisAlat',
            'unitAlat.area',
            'unitAlat.lemari',
            'unitAlat.rak',
            'bahanHabisPakai.area',
            'bahanHabisPakai.lemari',
            'bahanHabisPakai.rak',
            'rincianPengembalian.pengembalian.peminjaman',
            'keputusanPersetujuan.kalab.user',
        ]);

        $riwayat = $laporanKerusakan->keputusanPersetujuan()
            ->with('kalab.user')
            ->latest('waktu')
            ->get();

        return view('kajur.kerusakan.show', compact('laporanKerusakan', 'riwayat'));
    }
}
