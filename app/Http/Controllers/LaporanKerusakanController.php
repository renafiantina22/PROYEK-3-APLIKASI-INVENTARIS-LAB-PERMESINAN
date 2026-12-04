<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLaporanKerusakanRequest;
use App\Http\Requests\UpdateLaporanKerusakanRequest;
use App\Models\LaporanKerusakan;
use Illuminate\Http\RedirectResponse;

class LaporanKerusakanController extends Controller
{
    public function store(StoreLaporanKerusakanRequest $request): RedirectResponse
    {
        $plp = $request->user()->plpTeknisi;

        abort_unless($plp, 403);

        $data = $request->validated();

        // Penyimpanan foto dikerjakan pada Aktivitas 4.
        unset($data['foto_kerusakan']);

        $data['plp_teknisi_id'] = $plp->getKey();
        $data['status'] = 'Dilaporkan';

        LaporanKerusakan::create($data);

        return redirect()
            ->route('kerusakan.index')
            ->with('success', 'Laporan kerusakan berhasil dibuat.');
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

        $data = $request->validated();

        // Penyimpanan foto dikerjakan pada Aktivitas 4.
        unset($data['foto_kerusakan']);

        $laporanKerusakan->update($data);

        return redirect()
            ->route('kerusakan.index')
            ->with('success', 'Laporan kerusakan berhasil diperbarui.');
    }
}