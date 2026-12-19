<?php

use App\Http\Controllers\Produksi\GreenBomController;
use App\Http\Controllers\Produksi\MachineController;
use App\Http\Controllers\Produksi\ProductController;
use App\Http\Controllers\Produksi\WasteRecordController;
use App\Http\Controllers\Produksi\WorkOrderController;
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
    $mesinDetail = '/mesin/{mesin}';
    Route::get($mesinDetail, [MachineController::class, 'show'])->name('produksi.mesin.show');
    Route::get($mesinDetail . '/edit', [MachineController::class, 'edit'])->middleware('permission:produksi.update')->name('produksi.mesin.edit');
    Route::put($mesinDetail, [MachineController::class, 'update'])->middleware('permission:produksi.update')->name('produksi.mesin.update');
    Route::delete($mesinDetail, [MachineController::class, 'destroy'])->middleware('permission:produksi.delete')->name('produksi.mesin.destroy');

    // FR-14: Kelola Produk Jadi
    Route::get('/produk', [ProductController::class, 'index'])->name('produksi.produk.index');
    Route::get('/produk/create', [ProductController::class, 'create'])->middleware('permission:produksi.create')->name('produksi.produk.create');
    Route::post('/produk', [ProductController::class, 'store'])->middleware('permission:produksi.create')->name('produksi.produk.store');
    $produkDetail = '/produk/{produk}';
    Route::get($produkDetail, [ProductController::class, 'show'])->name('produksi.produk.show');
    Route::get($produkDetail . '/edit', [ProductController::class, 'edit'])->middleware('permission:produksi.update')->name('produksi.produk.edit');
    Route::put($produkDetail, [ProductController::class, 'update'])->middleware('permission:produksi.update')->name('produksi.produk.update');
    Route::delete($produkDetail, [ProductController::class, 'destroy'])->middleware('permission:produksi.delete')->name('produksi.produk.destroy');

    // FR-15: Green BoM Master-Detail & FR-16 Kalkulasi Karbon
    Route::get('/bom', [GreenBomController::class, 'index'])->name('produksi.bom.index');
    Route::get('/bom/create', [GreenBomController::class, 'create'])->middleware('permission:produksi.create')->name('produksi.bom.create');
    Route::post('/bom', [GreenBomController::class, 'store'])->middleware('permission:produksi.create')->name('produksi.bom.store');
    $bomDetail = '/bom/{bom}';
    Route::get($bomDetail, [GreenBomController::class, 'show'])->name('produksi.bom.show');
    Route::get($bomDetail . '/edit', [GreenBomController::class, 'edit'])->middleware('permission:produksi.update')->name('produksi.bom.edit');
    Route::put($bomDetail, [GreenBomController::class, 'update'])->middleware('permission:produksi.update')->name('produksi.bom.update');
    Route::delete($bomDetail, [GreenBomController::class, 'destroy'])->middleware('permission:produksi.delete')->name('produksi.bom.destroy');
    Route::post($bomDetail . '/versi-baru', [GreenBomController::class, 'createVersion'])->middleware('permission:produksi.create')->name('produksi.bom.versions.store');
    Route::post($bomDetail . '/hitung', [GreenBomController::class, 'hitung'])->middleware('permission:produksi.update')->name('produksi.bom.hitung');

    // Modul Work Order (Rekan Tim)
    Route::get('/wo', [WorkOrderController::class, 'index'])->name('produksi.wo.index');
    Route::get('/wo/create', [WorkOrderController::class, 'create'])
        ->middleware('permission:produksi.create')->name('produksi.wo.create');
    Route::post('/wo', [WorkOrderController::class, 'store'])
        ->middleware('permission:produksi.create')->name('produksi.wo.store');

    $workOrderPath = '/wo/{workOrder}';
    Route::get($workOrderPath, [WorkOrderController::class, 'show'])->name('produksi.wo.show');
    Route::get($workOrderPath.'/edit', [WorkOrderController::class, 'edit'])
        ->middleware('permission:produksi.update')->name('produksi.wo.edit');
    Route::put($workOrderPath, [WorkOrderController::class, 'update'])
        ->middleware('permission:produksi.update')->name('produksi.wo.update');
    Route::delete($workOrderPath, [WorkOrderController::class, 'destroy'])
        ->middleware('permission:produksi.delete')->name('produksi.wo.destroy');
    Route::post($workOrderPath.'/mulai', [WorkOrderController::class, 'start'])
        ->middleware('permission:wo.start')->name('produksi.wo.start');
    Route::post($workOrderPath.'/selesai', [WorkOrderController::class, 'finish'])
        ->middleware('permission:wo.finish')->name('produksi.wo.finish');

    // Modul Limbah Produksi (Rekan Tim)
    Route::get('/limbah', [WasteRecordController::class, 'index'])->name('produksi.limbah.index');
    Route::get('/limbah/create', [WasteRecordController::class, 'create'])
        ->middleware('permission:produksi.create')->name('produksi.limbah.create');
    Route::post('/limbah', [WasteRecordController::class, 'store'])
        ->middleware('permission:produksi.create')->name('produksi.limbah.store');
    Route::get('/limbah/{wasteRecord}', [WasteRecordController::class, 'show'])->name('produksi.limbah.show');
    Route::get('/limbah/{wasteRecord}/edit', [WasteRecordController::class, 'edit'])
        ->middleware('permission:produksi.update')->name('produksi.limbah.edit');
    Route::put('/limbah/{wasteRecord}', [WasteRecordController::class, 'update'])
        ->middleware('permission:produksi.update')->name('produksi.limbah.update');
    Route::delete('/limbah/{wasteRecord}', [WasteRecordController::class, 'destroy'])
        ->middleware('permission:produksi.delete')->name('produksi.limbah.destroy');
});
