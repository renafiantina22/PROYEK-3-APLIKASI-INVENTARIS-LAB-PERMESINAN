<?php

namespace App\Http\Controllers;

use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Services\PeminjamanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PengembalianController extends Controller
{
    public function __construct(private readonly PeminjamanService $peminjamanService) {}

    public function aktif(Request $request): View
    {
        $this->peminjamanService->syncStatusTerlambat();

        $query = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'Semua');
        $allowedFilters = ['Semua', 'Terlambat', 'Praktikum', 'Dibawa keluar', 'Antar-lab'];
        if (! in_array($filter, $allowedFilters, true)) {
            $filter = 'Semua';
        }

        $baseActive = Peminjaman::whereIn('status', ['Aktif', 'Terlambat']);
        $totalAktif = (clone $baseActive)->count();
        $totalTerlambat = (clone $baseActive)->where('status', 'Terlambat')->count();

        $loans = Peminjaman::whereIn('status', ['Aktif', 'Terlambat'])
            ->with([
                'pilihanPaket.paketPraktikum',
                'rincian.jenisAlat',
                'rincian.bahanHabisPakai',
                'serahUnit.unitAlat.jenisAlat',
            ])
            ->when($filter === 'Terlambat', fn ($q) => $q->where('status', 'Terlambat'))
            ->when($filter === 'Praktikum', fn ($q) => $q->where('jenis_peminjaman', 'Praktikum di Laboratorium'))
            ->when($filter === 'Dibawa keluar', fn ($q) => $q->where('jenis_peminjaman', 'Dibawa Keluar Laboratorium'))
            ->when($filter === 'Antar-lab', fn ($q) => $q->where('jenis_peminjaman', 'Peminjaman Antar-Laboratorium'))
            ->when($query !== '', function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('kode_peminjaman', 'like', "%{$query}%")
                        ->orWhere('nama_peminjam', 'like', "%{$query}%")
                        ->orWhere('nim_nip', 'like', "%{$query}%")
                        ->orWhere('nama_kelompok', 'like', "%{$query}%")
                        ->orWhere('mata_kuliah', 'like', "%{$query}%");
                });
            })
            ->orderBy('tanggal_rencana_kembali')
            ->orderBy('waktu_rencana_kembali')
            ->get();

        return view('peminjaman.aktif', [
            'loans' => $loans,
            'filter' => $filter,
            'query' => $query,
            'totalAktif' => $totalAktif,
            'totalTerlambat' => $totalTerlambat,
        ]);
    }

    public function index(Request $request): View
    {
        $this->peminjamanService->syncStatusTerlambat();

        $query = trim((string) $request->query('q', ''));
        $openId = $request->integer('open') ?: null;

        $loans = Peminjaman::whereIn('status', ['Aktif', 'Terlambat'])
            ->with([
                'pilihanPaket.paketPraktikum',
                'serahUnit.unitAlat.jenisAlat',
                'serahUnit.rincianPeminjaman.pilihanPaket.paketPraktikum',
                'rincian.jenisAlat',
                'rincian.bahanHabisPakai',
                'rincian.pilihanPaket.paketPraktikum',
            ])
            ->when($query !== '', function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('kode_peminjaman', 'like', "%{$query}%")
                        ->orWhere('nama_peminjam', 'like', "%{$query}%")
                        ->orWhere('nim_nip', 'like', "%{$query}%")
                        ->orWhere('nama_kelompok', 'like', "%{$query}%");
                });
            })
            ->orderBy('tanggal_rencana_kembali')
            ->orderBy('waktu_rencana_kembali')
            ->get();

        return view('pengembalian.index', [
            'loans' => $loans,
            'query' => $query,
            'openId' => $openId ?? $loans->first()?->id,
        ]);
    }

    public function store(Request $request, Peminjaman $peminjaman): RedirectResponse
    {
        if (! in_array($peminjaman->status, ['Aktif', 'Terlambat'], true) || $peminjaman->pengembalian()->exists()) {
            return redirect()->route('pengembalian.index')
                ->with('error', "Peminjaman {$peminjaman->kode_peminjaman} sudah selesai atau tidak berstatus aktif.");
        }

        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'unit' => ['nullable', 'array'],
            'unit.*.kondisi_kembali' => ['required_with:unit', Rule::in(['Baik', 'Rusak', 'Hilang'])],
            'unit.*.lengkap' => ['nullable', 'boolean'],
            'unit.*.bersih' => ['nullable', 'boolean'],
            'unit.*.catatan' => ['nullable', 'string', 'max:255'],
            'bahan' => ['nullable', 'array'],
            'bahan.*.jumlah_kembali' => ['required_with:bahan', 'integer', 'min:0'],
            'bahan.*.kondisi_kembali' => [
                'required_with:bahan',
                Rule::in(['Kembali, layak pakai', 'Habis / aus terpakai', 'Rusak / patah']),
            ],
            'bahan.*.catatan' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $gambarPath = Pengembalian::storeUploadedImage($request->file('gambar'), 'pengembalian');
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('pengembalian.index', ['open' => $peminjaman->id])
                ->with('error', 'Foto bukti pengembalian gagal disimpan. Silakan coba unggah ulang.');
        }

        $validated['gambar'] = $gambarPath;

        try {
            [$hasil, $damageReportsCreated] = $this->peminjamanService->completeReturn($peminjaman, $request->user(), $validated);
        } catch (ValidationException $e) {
            Pengembalian::removeStoredFile($gambarPath);
            throw $e;
        } catch (Throwable $e) {
            Pengembalian::removeStoredFile($gambarPath);
            report($e);

            return redirect()->route('pengembalian.index', ['open' => $peminjaman->id])
                ->with('error', 'Terjadi gangguan saat memproses pengembalian. Silakan coba kembali.');
        }

        $pesan = "Pengembalian {$peminjaman->kode_peminjaman} selesai ({$hasil}).";
        if ($damageReportsCreated > 0) {
            $pesan .= " {$damageReportsCreated} laporan kerusakan otomatis dicatat.";
        }

        return redirect()->route('pengembalian.index')
            ->with('success', $pesan);
    }

    public function riwayat(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $jenis = (string) $request->query('jenis', 'Semua');
        $status = (string) $request->query('status', 'Semua');

        $loans = Peminjaman::whereIn('status', ['Selesai', 'Ditolak'])
            ->with([
                'pilihanPaket.paketPraktikum',
                'rincian.jenisAlat',
                'rincian.bahanHabisPakai',
                'pengembalian.penerima.user',
                'pengembalian.rincian.serahUnit.unitAlat.jenisAlat',
                'pengembalian.rincian.rincianPeminjaman.bahanHabisPakai',
            ])
            ->when(in_array($status, ['Selesai', 'Ditolak'], true), fn ($q) => $q->where('status', $status))
            ->when($jenis === 'Praktikum', fn ($q) => $q->where('jenis_peminjaman', 'Praktikum di Laboratorium'))
            ->when($jenis === 'Dibawa keluar', fn ($q) => $q->where('jenis_peminjaman', 'Dibawa Keluar Laboratorium'))
            ->when($jenis === 'Antar-lab', fn ($q) => $q->where('jenis_peminjaman', 'Peminjaman Antar-Laboratorium'))
            ->when($query !== '', function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('kode_peminjaman', 'like', "%{$query}%")
                        ->orWhere('nama_peminjam', 'like', "%{$query}%")
                        ->orWhere('nim_nip', 'like', "%{$query}%")
                        ->orWhere('nama_kelompok', 'like', "%{$query}%")
                        ->orWhere('mata_kuliah', 'like', "%{$query}%");
                });
            })
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('peminjaman.riwayat', [
            'loans' => $loans,
            'query' => $query,
            'jenis' => $jenis,
            'status' => $status,
        ]);
    }
}
