<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLaporanInventarisRequest;
use App\Models\LaporanInventaris;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LaporanInventarisController extends Controller
{
    private const LAPORAN_OPTIONS = [
        'Inventaris seluruh alat dan bahan laboratorium',
        'Inventaris dan kondisi alat',
        'Alat rusak, perbaikan, dan peminjaman',
        'Stok bahan dan barang habis pakai',
    ];

    private const KATEGORI_PERIODE_OPTIONS = [
        'Bulanan',
        'Triwulan',
        'Semester',
        'Tahunan',
    ];

    public function index(Request $request): View
    {
        $laporans = LaporanInventaris::with('admin.user')
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('laporan-inventaris.index', compact('laporans'));
    }

    public function create(): View
    {
        return view('laporan-inventaris.create', [
            'laporanOptions' => self::LAPORAN_OPTIONS,
            'kategoriPeriodeOptions' => self::KATEGORI_PERIODE_OPTIONS,
            'periodeOptionsByKategori' => $this->periodeOptionsByKategori(),
        ]);
    }

    public function store(StoreLaporanInventarisRequest $request): RedirectResponse
    {
        $adminId = $request->user()->admin?->getKey();
        abort_unless($adminId, 403, 'Akun Admin belum memiliki data profil Admin.');

        $validated = $request->validated();
        $laporan = DB::transaction(function () use ($adminId, $validated): LaporanInventaris {
            return LaporanInventaris::create([
                'admin_id' => $adminId,
                'nomor_dokumen' => $this->nomorDokumenBerikutnya(),
                'isi_laporan' => trim($validated['isi_laporan']),
                'kategori_periode' => $validated['kategori_periode'],
                'periode' => trim($validated['periode']),
                'catatan_pengantar' => filled($validated['catatan_pengantar'] ?? null)
                    ? trim($validated['catatan_pengantar'])
                    : null,
                'status_laporan' => 'Ditinjau Kalab',
                'status_kalab' => 'Belum Ditinjau',
            ]);
        });

        return redirect()
            ->route('laporan-inventaris.index')
            ->with('success', "Laporan {$laporan->nomor_dokumen} berhasil dibuat dan diajukan untuk ditinjau.");
    }

    public function show(LaporanInventaris $laporanInventaris): View
    {
        $laporanInventaris->load([
            'admin.user',
            'rincianLaporan.bahanHabisPakai',
        ]);

        return view('laporan-inventaris.show', compact('laporanInventaris'));
    }

    /**
     * @return array<string, list<string>>
     */
    private function periodeOptionsByKategori(): array
    {
        $today = Carbon::today();
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $bulanSingkat = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $bulanan = [];
        for ($offset = 0; $offset < 12; $offset++) {
            $periode = $today->copy()->subMonthsNoOverflow($offset);
            $bulanan[] = $bulan[(int) $periode->month] . ' ' . $periode->year;
        }

        $triwulan = [];
        for ($offset = 0; $offset < 8; $offset++) {
            $periode = $today->copy()->subMonthsNoOverflow($offset * 3);
            $quarter = (int) ceil($periode->month / 3);
            $awalBulan = (($quarter - 1) * 3) + 1;
            $akhirBulan = $awalBulan + 2;
            $romawi = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'];
            $triwulan[] = sprintf(
                'Triwulan %s %d (%s–%s)',
                $romawi[$quarter],
                $periode->year,
                $bulanSingkat[$awalBulan],
                $bulanSingkat[$akhirBulan]
            );
        }

        $semester = [];
        for ($offset = 0; $offset < 6; $offset++) {
            $periode = $today->copy()->subMonthsNoOverflow($offset * 6);
            if ((int) $periode->month >= 7) {
                $semester[] = 'Semester Ganjil ' . $periode->year . '/' . ($periode->year + 1);
            } else {
                $semester[] = 'Semester Genap ' . ($periode->year - 1) . '/' . $periode->year;
            }
        }

        $tahunan = [];
        for ($offset = 0; $offset < 5; $offset++) {
            $tahunan[] = 'Tahunan ' . ($today->year - $offset);
        }

        return [
            'Bulanan' => array_values(array_unique($bulanan)),
            'Triwulan' => array_values(array_unique($triwulan)),
            'Semester' => array_values(array_unique($semester)),
            'Tahunan' => array_values(array_unique($tahunan)),
        ];
    }

    private function nomorDokumenBerikutnya(): string
    {
        $prefix = 'LAP-LAB-' . now()->format('Y') . '/';
        $nomorTersimpan = LaporanInventaris::query()
            ->where('nomor_dokumen', 'like', $prefix . '%')
            ->pluck('nomor_dokumen');

        $nomorBerikutnya = 1;
        foreach ($nomorTersimpan as $nomor) {
            if (preg_match('/^' . preg_quote($prefix, '/') . '(\d+)$/', $nomor, $matches) === 1) {
                $nomorBerikutnya = max($nomorBerikutnya, ((int) $matches[1]) + 1);
            }
        }

        $nomorDokumen = $prefix . $nomorBerikutnya;
        while (LaporanInventaris::query()->where('nomor_dokumen', $nomorDokumen)->exists()) {
            $nomorBerikutnya++;
            $nomorDokumen = $prefix . $nomorBerikutnya;
        }

        return $nomorDokumen;
    }
}
