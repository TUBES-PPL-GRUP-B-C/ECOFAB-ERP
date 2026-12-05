<?php

use App\Http\Controllers\Pembelian\PurchaseOrderController;
use App\Http\Controllers\Pembelian\SupplierController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Modul Pengadaan & Pembelian (Prefix: /pembelian)
|--------------------------------------------------------------------------
| CRUD Supplier dan Purchase Order (PO)
*/

Route::middleware(['auth', 'permission:pembelian.view'])->group(function () {
    Route::get('/', function () {
        return view('pembelian.index');
    })->name('pembelian.index');

    Route::get('/supplier', [SupplierController::class, 'index'])->name('pembelian.supplier.index');
    Route::get('/supplier/create', [SupplierController::class, 'create'])
        ->middleware('permission:pembelian.create')->name('pembelian.supplier.create');
    Route::post('/supplier', [SupplierController::class, 'store'])
        ->middleware('permission:pembelian.create')->name('pembelian.supplier.store');
    Route::get('/supplier/{supplier}', [SupplierController::class, 'show'])->name('pembelian.supplier.show');
    Route::get('/supplier/{supplier}/edit', [SupplierController::class, 'edit'])
        ->middleware('permission:pembelian.update')->name('pembelian.supplier.edit');
    Route::put('/supplier/{supplier}', [SupplierController::class, 'update'])
        ->middleware('permission:pembelian.update')->name('pembelian.supplier.update');
    Route::delete('/supplier/{supplier}', [SupplierController::class, 'destroy'])
        ->middleware('permission:pembelian.delete')->name('pembelian.supplier.destroy');

    Route::get('/po', [PurchaseOrderController::class, 'index'])->name('pembelian.po.index');
    Route::get('/po/create', [PurchaseOrderController::class, 'create'])
        ->middleware('permission:pembelian.create')->name('pembelian.po.create');
    Route::post('/po', [PurchaseOrderController::class, 'store'])
        ->middleware('permission:pembelian.create')->name('pembelian.po.store');
    Route::get('/po/{po}', [PurchaseOrderController::class, 'show'])->name('pembelian.po.show');
    Route::get('/po/{po}/edit', [PurchaseOrderController::class, 'edit'])
        ->middleware('permission:pembelian.update')->name('pembelian.po.edit');
    Route::put('/po/{po}', [PurchaseOrderController::class, 'update'])
        ->middleware('permission:pembelian.update')->name('pembelian.po.update');
    Route::delete('/po/{po}', [PurchaseOrderController::class, 'destroy'])
        ->middleware('permission:pembelian.delete')->name('pembelian.po.destroy');
    Route::post('/po/{po}/ajukan', [PurchaseOrderController::class, 'submit'])
        ->middleware('permission:pembelian.update')->name('pembelian.po.submit');
    Route::post('/po/{po}/approve', [PurchaseOrderController::class, 'approve'])
        ->middleware('permission:po.approve')->name('pembelian.po.approve');
});
