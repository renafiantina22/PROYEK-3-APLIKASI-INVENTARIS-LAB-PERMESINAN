<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LokasiController;
use App\Http\Controllers\PaketPraktikumController;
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

Route::middleware(['auth', 'role:admin,plp_teknisi,kalab,peminjam'])->group(function () {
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


// Route Jadwal Perawatan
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

// Route Paket Praktikum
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
