<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class LogAktivitasController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'pengguna' => ['nullable', 'string', 'max:255'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        $logs = LogAktivitas::query()
            ->when(($filters['q'] ?? '') !== '', function ($query) use ($filters): void {
                $kataKunci = trim($filters['q']);
                $query->where(function ($subQuery) use ($kataKunci): void {
                    $subQuery->where('user_label', 'like', '%' . $kataKunci . '%')
                        ->orWhere('aksi', 'like', '%' . $kataKunci . '%');
                });
            })
            ->when(($filters['pengguna'] ?? '') !== '', fn ($query) => $query->where('user_label', $filters['pengguna']))
            ->when(($filters['dari'] ?? '') !== '', fn ($query) => $query->whereDate('waktu', '>=', $filters['dari']))
            ->when(($filters['sampai'] ?? '') !== '', fn ($query) => $query->whereDate('waktu', '<=', $filters['sampai']))
            ->latest('waktu')
            ->paginate(20)
            ->withQueryString();

        $daftarPengguna = LogAktivitas::query()
            ->select('user_label')
            ->distinct()
            ->orderBy('user_label')
            ->pluck('user_label');

        return view('log-aktivitas.index', compact('logs', 'daftarPengguna', 'filters'));
    }
}
