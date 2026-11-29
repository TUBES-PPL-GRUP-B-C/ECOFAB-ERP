<?php

use App\Http\Controllers\Produksi\GreenBomController;
use App\Http\Controllers\Produksi\MachineController;
use App\Http\Controllers\Produksi\ProductController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Modul Manufaktur Sirkular / Produksi (Prefix: /produksi)
|--------------------------------------------------------------------------
| Mesin, Produk Jadi, Green BoM, Work Order, dan Limbah Produksi
*/

Route::middleware(['auth', 'permission:produksi.view'])->group(function () {
    Route::get('/', function () {
        return view('produksi.index');
    })->name('produksi.index');

    // FR-13: Kelola Mesin
    Route::get('/mesin', [MachineController::class, 'index'])->name('produksi.mesin.index');
    Route::get('/mesin/create', [MachineController::class, 'create'])->middleware('permission:produksi.create')->name('produksi.mesin.create');
    Route::post('/mesin', [MachineController::class, 'store'])->middleware('permission:produksi.create')->name('produksi.mesin.store');
    Route::get('/mesin/{mesin}', [MachineController::class, 'show'])->name('produksi.mesin.show');
    Route::get('/mesin/{mesin}/edit', [MachineController::class, 'edit'])->middleware('permission:produksi.update')->name('produksi.mesin.edit');
    Route::put('/mesin/{mesin}', [MachineController::class, 'update'])->middleware('permission:produksi.update')->name('produksi.mesin.update');
    Route::delete('/mesin/{mesin}', [MachineController::class, 'destroy'])->middleware('permission:produksi.delete')->name('produksi.mesin.destroy');

    // FR-14: Kelola Produk Jadi
    Route::get('/produk', [ProductController::class, 'index'])->name('produksi.produk.index');
    Route::get('/produk/create', [ProductController::class, 'create'])->middleware('permission:produksi.create')->name('produksi.produk.create');
    Route::post('/produk', [ProductController::class, 'store'])->middleware('permission:produksi.create')->name('produksi.produk.store');
    Route::get('/produk/{produk}', [ProductController::class, 'show'])->name('produksi.produk.show');
    Route::get('/produk/{produk}/edit', [ProductController::class, 'edit'])->middleware('permission:produksi.update')->name('produksi.produk.edit');
    Route::put('/produk/{produk}', [ProductController::class, 'update'])->middleware('permission:produksi.update')->name('produksi.produk.update');
    Route::delete('/produk/{produk}', [ProductController::class, 'destroy'])->middleware('permission:produksi.delete')->name('produksi.produk.destroy');

    // FR-15: Green BoM Master-Detail & FR-16 Kalkulasi Karbon
    Route::get('/bom', [GreenBomController::class, 'index'])->name('produksi.bom.index');
    Route::get('/bom/create', [GreenBomController::class, 'create'])->middleware('permission:produksi.create')->name('produksi.bom.create');
    Route::post('/bom', [GreenBomController::class, 'store'])->middleware('permission:produksi.create')->name('produksi.bom.store');
    Route::get('/bom/{bom}', [GreenBomController::class, 'show'])->name('produksi.bom.show');
    Route::get('/bom/{bom}/edit', [GreenBomController::class, 'edit'])->middleware('permission:produksi.update')->name('produksi.bom.edit');
    Route::put('/bom/{bom}', [GreenBomController::class, 'update'])->middleware('permission:produksi.update')->name('produksi.bom.update');
    Route::delete('/bom/{bom}', [GreenBomController::class, 'destroy'])->middleware('permission:produksi.delete')->name('produksi.bom.destroy');
    Route::post('/bom/{bom}/hitung', [GreenBomController::class, 'hitung'])->middleware('permission:produksi.update')->name('produksi.bom.hitung');

    // Modul rekan lain (Work Order & Limbah)
    Route::get('/wo', function () {
        return view('produksi.wo.index');
    })->name('produksi.wo.index');

    Route::get('/limbah', function () {
        return view('produksi.limbah.index');
    })->name('produksi.limbah.index');
});
