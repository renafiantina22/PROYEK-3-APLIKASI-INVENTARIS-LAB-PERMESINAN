<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatatanPerawatanRequest;
use App\Models\CatatanPerawatan;
use App\Models\JadwalPerawatan;
use App\Services\LogAktivitasService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class CatatanPerawatanController extends Controller
{
    public function __construct(private readonly LogAktivitasService $logAktivitasService) {}

    public function create(Request $request): View
    {
        $jadwals = JadwalPerawatan::with([
            'unitAlat.jenisAlat',
            'unitAlat.area',
            'unitAlat.lemari',
            'unitAlat.rak',
        ])
            ->orderBy('jadwal_berikutnya')
            ->get();

        $jadwalTerpilih = $jadwals->firstWhere('id_jadwal', (int) $request->query('jadwal'))
            ?? $jadwals->first();
        $perkiraanBerikutnya = $jadwalTerpilih
            ? $this->hitungJadwalBerikutnya(CarbonImmutable::now(), $jadwalTerpilih->periode)
            : null;

        return view('perawatan.catatan.form', compact('jadwals', 'jadwalTerpilih', 'perkiraanBerikutnya'));
    }

    public function store(CatatanPerawatanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $jadwal = JadwalPerawatan::with('unitAlat')->findOrFail($data['jadwal_perawatan_id']);
        $waktuPerawatan = CarbonImmutable::parse($data['tanggal_jam']);
        $jadwalBerikutnya = $this->hitungJadwalBerikutnya($waktuPerawatan, $jadwal->periode);
        $fotoPath = null;

        if ($request->hasFile('foto')) {
            $fotoPath = CatatanPerawatan::storeUploadedImage($request->file('foto'), 'catatan-perawatan');

            if (! $fotoPath) {
                return back()
                    ->withInput()
                    ->withErrors(['foto' => 'Foto gagal disimpan. Silakan coba unggah ulang.']);
            }
        }

        $catatan = [
            'unit_alat_id' => $jadwal->unit_alat_id,
            'tanggal_jam' => $waktuPerawatan->format('Y-m-d H:i:s'),
            'jenis_perawatan' => $data['jenis_perawatan'],
            'checklist_kerja' => empty($data['checklist_kerja'])
                ? null
                : json_encode(array_values($data['checklist_kerja']), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'komponen_diganti' => $data['komponen_diganti'] ?? null,
            'perawatan_berikutnya' => $jadwalBerikutnya->toDateString(),
            'kondisi_setelah' => $data['kondisi_setelah'],
            'catatan' => $data['catatan'] ?? null,
            'foto' => $fotoPath,
        ];

        try {
            DB::transaction(function () use ($jadwal, $waktuPerawatan, $jadwalBerikutnya, $catatan, $request): void {
                CatatanPerawatan::create($catatan);

                $jadwal->update([
                    'tanggal_terakhir' => $waktuPerawatan->toDateString(),
                    'jadwal_berikutnya' => $jadwalBerikutnya->toDateString(),
                    'status_jadwal' => 'Terjadwal',
                ]);

                $this->logAktivitasService->catat(
                    $request->user(),
                    'Mencatat perawatan ' . ($jadwal->unitAlat?->kode_inventaris ?? 'unit alat') . ' pada ' . $waktuPerawatan->format('d/m/Y H:i')
                );
            });
        } catch (Throwable $exception) {
            if ($fotoPath) {
                CatatanPerawatan::removeStoredFile($fotoPath);
            }

            throw $exception;
        }

        $pesan = $data['kondisi_setelah'] === 'Baik'
            ? 'Catatan perawatan berhasil disimpan.'
            : 'Catatan tersimpan. Fitur laporan kerusakan belum tersedia.';

        return redirect()
            ->route('perawatan.jadwal.index')
            ->with('success', $pesan);
    }

    private function hitungJadwalBerikutnya(CarbonImmutable $tanggal, string $periode): CarbonImmutable
    {
        $periode = mb_strtolower($periode);

        return match (true) {
            str_contains($periode, 'minggu') => $tanggal->addWeek(),
            str_contains($periode, '3 bulan') => $tanggal->addMonthsNoOverflow(3),
            str_contains($periode, 'semester') => $tanggal->addMonthsNoOverflow(6),
            str_contains($periode, 'tahun') => $tanggal->addMonthsNoOverflow(12),
            str_contains($periode, 'bulan') => $tanggal->addMonthNoOverflow(),
            default => $tanggal->addMonthNoOverflow(),
        };
    }
}
