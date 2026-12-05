<?php

namespace App\Http\Controllers;

use App\Models\BahanHabisPakai;
use App\Models\JadwalPerawatan;
use App\Models\JenisAlat;
use App\Models\LaporanKerusakan;
use App\Models\Peminjaman;
use App\Models\RiwayatAlat;
use App\Models\UnitAlat;
use App\Services\PeminjamanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly PeminjamanService $peminjamanService) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user()->load(['peran', 'peminjam', 'plpTeknisi']);

        if ($user->hasRole('peminjam')) {
            return redirect()->route('peminjam.portal');
        }

        $this->peminjamanService->syncStatusTerlambat();

        $plpId = $user->hasRole('plp_teknisi') ? $user->plpTeknisi?->getKey() : null;

        return view('dashboard.index', array_merge(
            ['user' => $user],
            $this->inventorySummary(),
            $this->operationalSummary($plpId),
            $this->dashboardLists($plpId),
        ));
    }

    private function inventorySummary(): array
    {
        return [
            'unitStats' => [
                'total' => UnitAlat::count(),
                'tersedia' => UnitAlat::where('status', 'Tersedia')->count(),
                'dipinjam' => UnitAlat::where('status', 'Dipinjam')->count(),
                'tidakTersedia' => UnitAlat::where('status', 'Tidak tersedia')->count(),
                'rusak' => UnitAlat::where('kondisi', 'Rusak')->count(),
                'jenisAlat' => JenisAlat::count(),
            ],
            'bahanStats' => [
                'total' => BahanHabisPakai::count(),
                'tersedia' => BahanHabisPakai::where('status', 'Tersedia')->count(),
                'menipis' => BahanHabisPakai::where('status', 'Stok menipis')->count(),
                'habis' => BahanHabisPakai::where('status', 'Habis')->count(),
            ],
        ];
    }

    private function operationalSummary(?int $plpId): array
    {
        $kerusakanQuery = LaporanKerusakan::query()
            ->when($plpId !== null, fn ($query) => $query->where('plp_teknisi_id', $plpId));

        return [
            'perawatanStats' => [
                'jatuhTempo' => JadwalPerawatan::whereIn('status_jadwal', ['Jatuh tempo', 'Segera'])->count(),
                'terjadwal' => JadwalPerawatan::where('status_jadwal', 'Terjadwal')->count(),
            ],
            'kerusakanStats' => [
                'aktif' => (clone $kerusakanQuery)->whereNotIn('status', ['Selesai', 'Diperbaiki', 'Dihapuskan'])->count(),
                'total' => (clone $kerusakanQuery)->count(),
            ],
            'peminjamanStats' => [
                'diajukan' => Peminjaman::where('status', 'Diajukan')->count(),
                'aktif' => Peminjaman::whereIn('status', ['Aktif', 'Terlambat'])->count(),
                'terlambat' => Peminjaman::where('status', 'Terlambat')->count(),
            ],
        ];
    }

    private function dashboardLists(?int $plpId): array
    {
        return [
            'stokMenipisItems' => $this->lowStockItems(),
            'alatBermasalah' => $this->problematicUnits(),
            'jadwalPerawatanDekat' => $this->upcomingSchedules(),
            'kerusakanTerbaru' => $this->recentDamages($plpId),
            'riwayatTerbaru' => $this->recentHistories(),
            'pengajuanMenunggu' => $this->pendingLoans(),
            'peminjamanAktifDekat' => $this->activeLoansDueSoon(),
        ];
    }

    private function pendingLoans(): Collection
    {
        return Peminjaman::where('status', 'Diajukan')
            ->withCount('rincian')
            ->oldest('created_at')
            ->limit(5)
            ->get();
    }

    private function activeLoansDueSoon(): Collection
    {
        return Peminjaman::whereIn('status', ['Aktif', 'Terlambat'])
            ->withCount('serahUnit')
            ->orderBy('tanggal_rencana_kembali')
            ->orderBy('waktu_rencana_kembali')
            ->limit(5)
            ->get();
    }

    private function lowStockItems(): Collection
    {
        return BahanHabisPakai::with(['area', 'lemari', 'rak'])
            ->whereIn('status', ['Stok menipis', 'Habis'])
            ->orderByRaw("CASE WHEN status = 'Habis' THEN 0 ELSE 1 END")
            ->orderBy('stok')
            ->limit(5)
            ->get();
    }

    private function problematicUnits(): Collection
    {
        return UnitAlat::with(['jenisAlat', 'area', 'lemari', 'rak'])
            ->where(function ($query) {
                $query->where('kondisi', 'Rusak')
                    ->orWhere('status', 'Tidak tersedia');
            })
            ->latest('updated_at')
            ->limit(5)
            ->get();
    }

    private function upcomingSchedules(): Collection
    {
        return JadwalPerawatan::with('unitAlat.jenisAlat')
            ->orderByRaw("CASE WHEN status_jadwal IN ('Jatuh tempo', 'Segera') THEN 0 ELSE 1 END")
            ->orderBy('jadwal_berikutnya')
            ->limit(5)
            ->get();
    }

    private function recentDamages(?int $plpId): Collection
    {
        return LaporanKerusakan::with(['unitAlat.jenisAlat', 'bahanHabisPakai', 'plpTeknisi.user'])
            ->when($plpId !== null, fn ($query) => $query->where('plp_teknisi_id', $plpId))
            ->latest()
            ->limit(5)
            ->get();
    }

    private function recentHistories(): Collection
    {
        return RiwayatAlat::with(['unitAlat.jenisAlat', 'user'])
            ->latest('tanggal_kejadian')
            ->latest('id')
            ->limit(5)
            ->get();
    }
}
