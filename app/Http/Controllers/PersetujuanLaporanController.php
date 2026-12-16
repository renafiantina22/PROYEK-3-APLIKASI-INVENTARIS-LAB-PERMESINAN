<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreKeputusanLaporanRequest;
use App\Http\Requests\StoreTinjauanRincianLaporanRequest;
use App\Models\KeputusanPersetujuan;
use App\Models\LaporanInventaris;
use App\Models\LaporanKerusakan;
use App\Models\RincianLaporan;
use App\Services\LogAktivitasService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PersetujuanLaporanController extends Controller
{
    public function __construct(private readonly LogAktivitasService $logAktivitasService) {}

    public function index(): View
    {
        $laporanInventaris = LaporanInventaris::query()
            ->where('status_laporan', 'Ditinjau Kalab')
            ->where('status_kalab', 'Belum Ditinjau')
            ->with('admin.user')
            ->withCount([
                'rincianLaporan as jumlah_alat' => fn ($query) => $query->where('kategori_salinan', 'not like', 'Bahan habis pakai%'),
                'rincianLaporan as jumlah_bahan' => fn ($query) => $query->where('kategori_salinan', 'like', 'Bahan habis pakai%'),
                'rincianLaporan as alat_ditinjau' => fn ($query) => $query
                    ->where('kategori_salinan', 'not like', 'Bahan habis pakai%')
                    ->whereNotNull('tinjauan_kalab'),
            ])
            ->oldest('created_at')
            ->get();

        return view('kalab.persetujuan.index', compact('laporanInventaris'));
    }

    public function damageQueue(): View
    {
        $laporanKerusakan = LaporanKerusakan::query()
            ->where('status', 'Ditinjau Kalab')
            ->where('status_kalab', 'Belum Ditinjau')
            ->with(['plpTeknisi.user', 'unitAlat.jenisAlat', 'bahanHabisPakai'])
            ->oldest('created_at')
            ->get();

        return view('kalab.persetujuan.kerusakan', compact('laporanKerusakan'));
    }

    public function history(): View
    {
        $keputusanInventaris = KeputusanPersetujuan::query()
            ->whereNotNull('laporan_id')
            ->with(['kalab.user', 'laporanInventaris'])
            ->latest('waktu')
            ->paginate(10, ['*'], 'inventaris_page');

        $keputusanKerusakan = KeputusanPersetujuan::query()
            ->whereNotNull('laporan_kerusakan_id')
            ->with(['kalab.user', 'laporanKerusakan'])
            ->latest('waktu')
            ->paginate(10, ['*'], 'kerusakan_page');

        return view('kalab.persetujuan.riwayat', compact('keputusanInventaris', 'keputusanKerusakan'));
    }

    public function show(string $jenis, int $id): View
    {
        $laporan = $this->findLaporan($jenis, $id);
        $alatItems = null;
        $bahanItems = null;
        $approvedCount = 0;
        $needsCheck = false;

        if ($jenis === 'inventaris') {
            $alatQuery = $laporan->rincianLaporan()
                ->where('kategori_salinan', 'not like', 'Bahan habis pakai%');
            $approvedCount = (clone $alatQuery)->where('tinjauan_kalab', 'Disetujui')->count();
            $needsCheck = (clone $alatQuery)->where('tinjauan_kalab', 'Perlu Cek')->exists();
            $alatItems = $alatQuery->orderBy('id_rincian_lap')->paginate(25, ['*'], 'alat_page')->withQueryString();
            $bahanItems = $laporan->rincianLaporan()
                ->where('kategori_salinan', 'like', 'Bahan habis pakai%')
                ->orderBy('id_rincian_lap')->paginate(25, ['*'], 'bahan_page')->withQueryString();
        }

        $riwayat = $laporan->keputusanPersetujuan()
            ->with('kalab.user')
            ->latest('waktu')
            ->get();

        return view('kalab.persetujuan.show', compact('jenis', 'laporan', 'riwayat', 'alatItems', 'bahanItems', 'approvedCount', 'needsCheck'));
    }

    public function showInventaris(int $id): View
    {
        return $this->show('inventaris', $id);
    }

    public function trackingInventaris(LaporanInventaris $laporanInventaris): View
    {
        $laporanInventaris->load([
            'admin.user',
            'rincianLaporan.bahanHabisPakai',
            'keputusanPersetujuan.kalab.user',
        ]);

        return view('laporan-inventaris.tracking', compact('laporanInventaris'));
    }

    public function showKerusakan(int $id): View
    {
        return $this->show('kerusakan', $id);
    }

    public function reviewItem(
        StoreTinjauanRincianLaporanRequest $request,
        int $laporanId,
        int $rincianId
    ): RedirectResponse|JsonResponse {
        $laporan = LaporanInventaris::query()
            ->where('status_laporan', 'Ditinjau Kalab')
            ->where('status_kalab', 'Belum Ditinjau')
            ->findOrFail($laporanId);

        $rincian = $laporan->rincianLaporan()
            ->where('kategori_salinan', 'not like', 'Bahan habis pakai%')
            ->findOrFail($rincianId);
        $namaItem = $rincian->nama_item_salinan;
        $rincian->update($request->validated());
        $this->logAktivitasService->catat(
            $request->user(),
            'Meninjau item ' . $namaItem . ' pada laporan ' . $laporan->nomor_dokumen . ': ' . $request->validated('tinjauan_kalab')
        );

        if ($request->expectsJson()) {
            $alat = $laporan->rincianLaporan()->where('kategori_salinan', 'not like', 'Bahan habis pakai%');

            return response()->json([
                'tinjauan' => $rincian->tinjauan_kalab,
                'approvedCount' => (clone $alat)->where('tinjauan_kalab', 'Disetujui')->count(),
                'totalCount' => (clone $alat)->count(),
                'needsCheck' => (clone $alat)->where('tinjauan_kalab', 'Perlu Cek')->exists(),
            ]);
        }

        $url = route('kalab.persetujuan.show', [
            'id' => $laporan->getKey(),
            'alat_page' => $request->query('alat_page', 1),
            'bahan_page' => $request->query('bahan_page', 1),
        ]);

        return redirect()->to($url . '#alat-' . $rincianId);
    }

    public function approveAllItems(Request $request, int $laporanId): RedirectResponse
    {
        $laporan = LaporanInventaris::query()
            ->where('status_laporan', 'Ditinjau Kalab')
            ->where('status_kalab', 'Belum Ditinjau')
            ->findOrFail($laporanId);

        $jumlahAlat = $laporan->rincianLaporan()->where('kategori_salinan', 'not like', 'Bahan habis pakai%')->count();
        if ($jumlahAlat === 0) {
            throw ValidationException::withMessages([
                'tinjauan_kalab' => 'Tidak ada snapshot alat yang dapat ditinjau pada laporan ini.',
            ]);
        }

        $laporan->rincianLaporan()
            ->where('kategori_salinan', 'not like', 'Bahan habis pakai%')
            ->update(['tinjauan_kalab' => 'Disetujui']);
        $this->logAktivitasService->catat(
            $request->user(),
            'Menyetujui seluruh item alat pada laporan ' . $laporan->nomor_dokumen
        );

        return redirect()
            ->route('kalab.persetujuan.show', $laporan->getKey())
            ->with('success', 'Semua snapshot alat ditandai Disetujui. Kalab masih perlu mengirim keputusan akhir dokumen.');
    }

    public function decide(StoreKeputusanLaporanRequest $request, string $jenis, int $id): RedirectResponse
    {
        $kalabId = $request->user()->kalab?->getKey();
        abort_unless($kalabId, 403, 'Akun Kalab belum memiliki profil Kalab.');

        $validated = $request->validated();
        $keputusan = $validated['keputusan'];
        $catatanRevisi = $keputusan === 'Perlu Revisi'
            ? trim((string) $validated['catatan_revisi'])
            : null;

        DB::transaction(function () use ($jenis, $id, $kalabId, $keputusan, $catatanRevisi, $request): void {
            $laporan = $this->findLaporan($jenis, $id, lock: true);
            $isPending = $jenis === 'inventaris'
                ? $laporan->status_laporan === 'Ditinjau Kalab' && $laporan->status_kalab === 'Belum Ditinjau'
                : $laporan->status === 'Ditinjau Kalab' && $laporan->status_kalab === 'Belum Ditinjau';

            if (! $isPending) {
                throw ValidationException::withMessages([
                    'keputusan' => 'Laporan ini sudah tidak menunggu keputusan Kalab.',
                ]);
            }

            if ($jenis === 'inventaris' && $keputusan === 'Disetujui') {
                $alat = $laporan->rincianLaporan()->where('kategori_salinan', 'not like', 'Bahan habis pakai%');
                $totalAlat = (clone $alat)->count();
                $belumDisetujui = (clone $alat)->where(function ($query) {
                    $query->whereNull('tinjauan_kalab')
                        ->orWhere('tinjauan_kalab', '<>', 'Disetujui');
                })->count();

                if ($totalAlat === 0 || $belumDisetujui > 0) {
                    throw ValidationException::withMessages([
                        'keputusan' => 'Tinjau dan setujui seluruh alat pada laporan sebelum menyetujui dokumen.',
                    ]);
                }
            }

            if ($jenis === 'inventaris') {
                $laporan->update([
                    'status_laporan' => $keputusan === 'Disetujui' ? 'Disetujui Kalab' : 'Perlu Revisi',
                    'status_kalab' => $keputusan,
                    'keputusan_kalab' => $keputusan,
                    'catatan_revisi' => $catatanRevisi,
                ]);
            } else {
                $laporan->update([
                    'status' => $keputusan === 'Disetujui' ? 'Disetujui Kalab' : 'Perlu Revisi',
                    'status_kalab' => $keputusan,
                    'waktu_kalab' => now(),
                    'catatan_revisi' => $catatanRevisi,
                ]);
            }

            KeputusanPersetujuan::create([
                'kalab_id' => $kalabId,
                'laporan_id' => $jenis === 'inventaris' ? $laporan->getKey() : null,
                'laporan_kerusakan_id' => $jenis === 'kerusakan' ? $laporan->getKey() : null,
                'keputusan' => $keputusan,
                'waktu' => now(),
                'catatan_revisi' => $catatanRevisi,
            ]);

            $labelLaporan = $jenis === 'inventaris'
                ? $laporan->nomor_dokumen
                : 'kerusakan ' . $laporan->nama_alat_unit;
            $aksi = $keputusan === 'Disetujui' ? 'Menyetujui' : 'Meminta revisi untuk';
            $this->logAktivitasService->catat($request->user(), $aksi . ' ' . $labelLaporan . ' sebagai Kalab');
        });

        return redirect()
            ->route($jenis === 'inventaris' ? 'kalab.persetujuan.index' : 'kalab.kerusakan.index')
            ->with('success', $keputusan === 'Disetujui'
                ? 'Laporan berhasil disetujui Kalab.'
                : 'Laporan dikembalikan ke Admin dengan catatan revisi.');
    }

    public function decideInventaris(StoreKeputusanLaporanRequest $request, int $id): RedirectResponse
    {
        return $this->decide($request, 'inventaris', $id);
    }

    public function decideKerusakan(StoreKeputusanLaporanRequest $request, int $id): RedirectResponse
    {
        return $this->decide($request, 'kerusakan', $id);
    }

    private function findLaporan(string $jenis, int $id, bool $lock = false): Model
    {
        if ($jenis === 'inventaris') {
            $query = LaporanInventaris::query()
                ->with(['admin.user', 'keputusanPersetujuan.kalab.user'])
                ->whereKey($id);
        } elseif ($jenis === 'kerusakan') {
            $query = LaporanKerusakan::query()
                ->with([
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
                ])
                ->whereKey($id);
        } else {
            abort(404);
        }

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->firstOrFail();
    }
}
