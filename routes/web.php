<?php

use App\Http\Controllers\AlatController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BahanController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CatatanPerawatanController;
use App\Http\Controllers\JenisAlatController;
use App\Http\Controllers\LokasiController;
use App\Http\Controllers\LogAktivitasController;
use App\Http\Controllers\LaporanInventarisController;
use App\Http\Controllers\KalabLaporanInventarisExportController;
use App\Http\Controllers\KajurLaporanController;
use App\Http\Controllers\LaporanKerusakanController;
use App\Http\Controllers\PaketPraktikumController;
use App\Http\Controllers\PeminjamPortalController;
use App\Http\Controllers\PengembalianController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PersetujuanPeminjamanController;
use App\Http\Controllers\PersetujuanLaporanController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\JadwalPerawatanController;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::middleware(['auth', 'role:admin,plp_teknisi,kalab,kajur,peminjam'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::middleware(['auth', 'role:admin'])->prefix('lokasi')->name('lokasi.')->group(function () {
    Route::get('/', [LokasiController::class, 'index'])->name('index');

    Route::post('/area', [LokasiController::class, 'storeArea'])->name('area.store');
    Route::get('/area/{area}/edit', [LokasiController::class, 'editArea'])->name('area.edit');
    Route::put('/area/{area}', [LokasiController::class, 'updateArea'])->name('area.update');
    Route::delete('/area/{area}', [LokasiController::class, 'destroyArea'])->name('area.destroy');

    Route::post('/lemari', [LokasiController::class, 'storeLemari'])->name('lemari.store');
    Route::get('/lemari/{lemari}/edit', [LokasiController::class, 'editLemari'])->name('lemari.edit');
    Route::put('/lemari/{lemari}', [LokasiController::class, 'updateLemari'])->name('lemari.update');
    Route::delete('/lemari/{lemari}', [LokasiController::class, 'destroyLemari'])->name('lemari.destroy');

    Route::post('/rak', [LokasiController::class, 'storeRak'])->name('rak.store');
    Route::get('/rak/{rak}/edit', [LokasiController::class, 'editRak'])->name('rak.edit');
    Route::put('/rak/{rak}', [LokasiController::class, 'updateRak'])->name('rak.update');
    Route::delete('/rak/{rak}', [LokasiController::class, 'destroyRak'])->name('rak.destroy');

    Route::post('/alat', [LokasiController::class, 'storeAlat'])->name('alat.store');
    Route::post('/barang', [LokasiController::class, 'storeBarang'])->name('barang.store');
});

Route::middleware(['auth', 'role:admin'])->prefix('jenis-alat')->name('jenis-alat.')->group(function () {
    Route::get('/', [JenisAlatController::class, 'index'])->name('index');
    Route::post('/', [JenisAlatController::class, 'store'])->name('store');
    Route::get('/{jenisAlat}', [JenisAlatController::class, 'show'])->name('show');
    Route::get('/{jenisAlat}/edit', [JenisAlatController::class, 'edit'])->name('edit');
    Route::put('/{jenisAlat}', [JenisAlatController::class, 'update'])->name('update');
    Route::delete('/{jenisAlat}/gambar', [JenisAlatController::class, 'destroyGambar'])->name('gambar.destroy');
    Route::delete('/{jenisAlat}', [JenisAlatController::class, 'destroy'])->name('destroy');
});

Route::middleware(['auth', 'role:admin'])->prefix('alat')->name('alat.')->group(function () {
    Route::get('/tambah', [AlatController::class, 'create'])->name('create');
    Route::post('/', [AlatController::class, 'store'])->name('store');
    Route::put('/{unitAlat}', [AlatController::class, 'update'])->name('update');
    Route::delete('/{unitAlat}', [AlatController::class, 'destroy'])->name('destroy');
});

Route::middleware(['auth', 'role:admin,plp_teknisi'])->prefix('alat')->name('alat.')->group(function () {
    Route::post('/{unitAlat}/riwayat', [AlatController::class, 'storeRiwayat'])->name('riwayat.store');
});

Route::middleware(['auth', 'role:admin,plp_teknisi,kalab,kajur'])->prefix('alat')->name('alat.')->group(function () {
    Route::get('/', [AlatController::class, 'index'])->name('index');
    Route::get('/{unitAlat}', [AlatController::class, 'show'])->name('show');
});

Route::middleware(['auth', 'role:admin'])->prefix('bahan')->name('bahan.')->group(function () {
    Route::get('/tambah', [BahanController::class, 'create'])->name('create');
    Route::post('/', [BahanController::class, 'store'])->name('store');
    Route::get('/{bahan}/edit', [BahanController::class, 'edit'])->name('edit');
    Route::put('/{bahan}', [BahanController::class, 'update'])->name('update');
    Route::post('/{bahan}/stok', [BahanController::class, 'adjustStock'])->name('stok');
    Route::delete('/{bahan}', [BahanController::class, 'destroy'])->name('destroy');
});

Route::middleware(['auth', 'role:admin,plp_teknisi,kalab,kajur'])->prefix('bahan')->name('bahan.')->group(function () {
    Route::get('/', [BahanController::class, 'index'])->name('index');
});

Route::middleware(['auth', 'role:admin,plp_teknisi'])
    ->prefix('kerusakan')
    ->name('kerusakan.')
    ->group(function () {
        Route::get('/', [LaporanKerusakanController::class, 'index'])
            ->name('index');
    });

Route::middleware(['auth', 'role:plp_teknisi'])
    ->prefix('kerusakan')
    ->name('kerusakan.')
    ->group(function () {
        Route::get('/create', [LaporanKerusakanController::class, 'create'])
            ->name('create');

        Route::post('/', [LaporanKerusakanController::class, 'store'])
            ->name('store');
    });

Route::middleware(['auth', 'role:admin,plp_teknisi'])
    ->prefix('kerusakan')
    ->name('kerusakan.')
    ->group(function () {
        Route::get('/{laporanKerusakan}', [LaporanKerusakanController::class, 'show'])
            ->name('show');
    });


    
    Route::middleware(['auth', 'role:admin'])
    ->prefix('kerusakan')
    ->name('kerusakan.')
    ->group(function () {
        Route::get('/{laporanKerusakan}/tindak-lanjut', [LaporanKerusakanController::class, 'editTindakLanjut'])
            ->name('tindak-lanjut.edit');

        Route::put('/{laporanKerusakan}/tindak-lanjut', [LaporanKerusakanController::class, 'updateTindakLanjut'])
            ->name('tindak-lanjut.update');

        Route::get('/{laporanKerusakan}/selesaikan', [LaporanKerusakanController::class, 'editPenyelesaian'])
            ->name('selesaikan.edit');

        Route::put('/{laporanKerusakan}/selesaikan', [LaporanKerusakanController::class, 'storePenyelesaian'])
            ->name('selesaikan.update');
    });

Route::middleware(['auth', 'role:plp_teknisi'])
    ->prefix('perawatan/jadwal')
    ->name('perawatan.jadwal.')
    ->group(function () {
        Route::get('/', [JadwalPerawatanController::class, 'index'])
            ->name('index');

        Route::post('/', [JadwalPerawatanController::class, 'store'])
            ->name('store');

        Route::get('/{jadwalPerawatan}/edit', [JadwalPerawatanController::class, 'edit'])
            ->name('edit');

        Route::put('/{jadwalPerawatan}', [JadwalPerawatanController::class, 'update'])
            ->name('update');

        Route::delete('/{jadwalPerawatan}', [JadwalPerawatanController::class, 'destroy'])
            ->name('destroy');

        Route::get('/create', [JadwalPerawatanController::class, 'create'])
            ->name('create');
    });

Route::middleware(['auth', 'role:plp_teknisi'])
    ->prefix('perawatan/catatan')
    ->name('perawatan.catatan.')
    ->group(function () {
        Route::get('/create', [CatatanPerawatanController::class, 'create'])
            ->name('create');

        Route::post('/', [CatatanPerawatanController::class, 'store'])
            ->name('store');
    });

Route::middleware(['auth', 'role:plp_teknisi'])
    ->prefix('paket')
    ->name('paket.')
    ->group(function () {
        Route::get('/', [PaketPraktikumController::class, 'index'])
            ->name('index');

        Route::get('/create', [PaketPraktikumController::class, 'create'])
            ->name('create');

        Route::post('/', [PaketPraktikumController::class, 'store'])
            ->name('store');

        Route::get('/{paket}/edit', [PaketPraktikumController::class, 'edit'])
            ->name('edit');

        Route::put('/{paket}', [PaketPraktikumController::class, 'update'])
            ->name('update');

        Route::delete('/{paket}', [PaketPraktikumController::class, 'destroy'])
            ->name('destroy');
    });

Route::middleware(['auth', 'role:plp_teknisi'])
    ->prefix('persetujuan')
    ->name('persetujuan.')
    ->group(function () {
        Route::get('/', [PersetujuanPeminjamanController::class, 'index'])
            ->name('index');

        Route::post('/{peminjaman}/setujui', [PersetujuanPeminjamanController::class, 'approve'])
            ->name('approve');

        Route::post('/{peminjaman}/tolak', [PersetujuanPeminjamanController::class, 'reject'])
            ->name('reject');

        Route::put('/{peminjaman}/rincian/{rincian}', [PersetujuanPeminjamanController::class, 'updateItem'])
            ->name('rincian.update');

        Route::delete('/{peminjaman}/rincian/{rincian}', [PersetujuanPeminjamanController::class, 'destroyItem'])
            ->name('rincian.destroy');
    });

Route::middleware(['auth', 'role:plp_teknisi'])
    ->prefix('pengembalian')
    ->name('pengembalian.')
    ->group(function () {
        Route::get('/', [PengembalianController::class, 'index'])
            ->name('index');

        Route::post('/{peminjaman}/selesai', [PengembalianController::class, 'store'])
            ->name('store');
    });

Route::middleware(['auth', 'role:plp_teknisi'])
    ->prefix('peminjaman')
    ->name('peminjaman.')
    ->group(function () {
        Route::get('/aktif', [PengembalianController::class, 'aktif'])
            ->name('aktif');

        Route::get('/riwayat', [PengembalianController::class, 'riwayat'])
            ->name('riwayat');
    });

Route::middleware(['auth', 'role:peminjam'])
    ->prefix('peminjam')
    ->name('peminjam.')
    ->group(function () {
        Route::get('/', [PeminjamPortalController::class, 'index'])
            ->name('portal');

        Route::get('/cari-nim', [PeminjamPortalController::class, 'lookupNim'])
            ->name('lookup-nim');

        Route::post('/pengajuan', [PeminjamPortalController::class, 'store'])
            ->name('store');

        Route::get('/sukses/{peminjaman}', [PeminjamPortalController::class, 'success'])
            ->name('success');
    });

Route::middleware(['auth', 'role:admin'])->prefix('pengguna')->name('pengguna.')->group(function () {
    Route::get('/', [PenggunaController::class, 'index'])->name('index');
    Route::get('/tambah', [PenggunaController::class, 'create'])->name('create');
    Route::post('/', [PenggunaController::class, 'store'])->name('store');
    Route::get('/{pengguna}/edit', [PenggunaController::class, 'edit'])->name('edit');
    Route::put('/{pengguna}', [PenggunaController::class, 'update'])->name('update');
    Route::patch('/{pengguna}/status', [PenggunaController::class, 'toggleStatus'])->name('toggle-status');
    Route::delete('/{pengguna}', [PenggunaController::class, 'destroy'])->name('destroy');
});

Route::middleware(['auth', 'role:admin'])
    ->prefix('log-aktivitas')
    ->name('log-aktivitas.')
    ->group(function () {
        Route::get('/', [LogAktivitasController::class, 'index'])->name('index');
    });

Route::middleware(['auth', 'role:admin'])
    ->prefix('laporan-inventaris')
    ->name('laporan-inventaris.')
    ->group(function () {
        Route::get('/', [LaporanInventarisController::class, 'index'])
            ->name('index');

        Route::get('/create', [LaporanInventarisController::class, 'create'])
            ->name('create');

        Route::post('/', [LaporanInventarisController::class, 'store'])
            ->name('store');

        Route::get('/{laporanInventaris}/revisi', [LaporanInventarisController::class, 'edit'])
            ->name('edit');

        Route::put('/{laporanInventaris}/revisi', [LaporanInventarisController::class, 'update'])
            ->name('update');

        Route::get('/{laporanInventaris}/tracking', [LaporanInventarisController::class, 'tracking'])
            ->name('tracking');

        Route::get('/{laporanInventaris}/unduh/pdf', [KalabLaporanInventarisExportController::class, 'pdf'])
            ->name('pdf');

        Route::get('/{laporanInventaris}/unduh/excel', [KalabLaporanInventarisExportController::class, 'excel'])
            ->name('excel');

        Route::get('/{laporanInventaris}', [LaporanInventarisController::class, 'show'])
            ->name('show');
    });

Route::middleware(['auth', 'role:kalab'])
    ->prefix('kalab')
    ->group(function () {
        Route::get('/laporan-inventaris/{laporanInventaris}/unduh/pdf', [KalabLaporanInventarisExportController::class, 'pdf'])
            ->name('kalab.laporan-inventaris.pdf');
        Route::get('/laporan-inventaris/{laporanInventaris}/unduh/excel', [KalabLaporanInventarisExportController::class, 'excel'])
            ->name('kalab.laporan-inventaris.excel');
        Route::get('/laporan-inventaris/{laporanInventaris}/tracking', [PersetujuanLaporanController::class, 'trackingInventaris'])
            ->name('kalab.laporan-inventaris.tracking');

        Route::get('/tinjau-laporan', [PersetujuanLaporanController::class, 'index'])
            ->name('kalab.persetujuan.index');
        Route::get('/tinjau-laporan/{id}', [PersetujuanLaporanController::class, 'showInventaris'])
            ->whereNumber('id')
            ->name('kalab.persetujuan.show');
        Route::post('/tinjau-laporan/{id}/items/{rincianId}/review', [PersetujuanLaporanController::class, 'reviewItem'])
            ->whereNumber('id')
            ->whereNumber('rincianId')
            ->name('kalab.persetujuan.item-review');
        Route::post('/tinjau-laporan/{id}/items/approve-all', [PersetujuanLaporanController::class, 'approveAllItems'])
            ->whereNumber('id')
            ->name('kalab.persetujuan.approve-all');
        Route::post('/tinjau-laporan/{id}/decide', [PersetujuanLaporanController::class, 'decideInventaris'])
            ->whereNumber('id')
            ->name('kalab.persetujuan.decide');

        Route::get('/tinjau-kerusakan', [PersetujuanLaporanController::class, 'damageQueue'])
            ->name('kalab.kerusakan.index');
        Route::get('/tinjau-kerusakan/{id}', [PersetujuanLaporanController::class, 'showKerusakan'])
            ->whereNumber('id')
            ->name('kalab.kerusakan.show');
        Route::post('/tinjau-kerusakan/{id}/decide', [PersetujuanLaporanController::class, 'decideKerusakan'])
            ->whereNumber('id')
            ->name('kalab.kerusakan.decide');

        Route::get('/riwayat-persetujuan', [PersetujuanLaporanController::class, 'history'])
            ->name('kalab.riwayat.index');
    });

Route::middleware(['auth', 'role:kajur'])
    ->prefix('kajur')
    ->name('kajur.')
    ->group(function () {
        Route::get('/laporan-inventaris', [KajurLaporanController::class, 'laporanIndex'])
            ->name('laporan.index');
        Route::get('/laporan-inventaris/{laporanInventaris}/unduh/pdf', [KajurLaporanController::class, 'laporanPdf'])
            ->name('laporan.pdf');
        Route::get('/laporan-inventaris/{laporanInventaris}/unduh/excel', [KajurLaporanController::class, 'laporanExcel'])
            ->name('laporan.excel');
        Route::get('/laporan-inventaris/{laporanInventaris}/tracking', [KajurLaporanController::class, 'laporanTracking'])
            ->name('laporan.tracking');
        Route::get('/laporan-inventaris/{laporanInventaris}', [KajurLaporanController::class, 'laporanShow'])
            ->name('laporan.show');

        Route::get('/kerusakan', [KajurLaporanController::class, 'kerusakanIndex'])
            ->name('kerusakan.index');
        Route::get('/kerusakan/{laporanKerusakan}', [KajurLaporanController::class, 'kerusakanShow'])
            ->name('kerusakan.show');
    });
