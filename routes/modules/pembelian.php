<?php

use App\Http\Controllers\Pembelian\PurchaseOrderController;
use App\Http\Controllers\Pembelian\SupplierController;
use Illuminate\Support\Facades\Route;

const PEMBELIAN_PO_ITEM_ROUTE = '/po/{po}';
const PEMBELIAN_SP = '/supplier/{supplier}';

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
    Route::get(PEMBELIAN_SP, [SupplierController::class, 'show'])->name('pembelian.supplier.show');
    Route::get('/supplier/{supplier}/edit', [SupplierController::class, 'edit'])
        ->middleware('permission:pembelian.update')->name('pembelian.supplier.edit');
    Route::put(PEMBELIAN_SP, [SupplierController::class, 'update'])
        ->middleware('permission:pembelian.update')->name('pembelian.supplier.update');
    Route::delete(PEMBELIAN_SP, [SupplierController::class, 'destroy'])
        ->middleware('permission:pembelian.delete')->name('pembelian.supplier.destroy');

    Route::get('/po', [PurchaseOrderController::class, 'index'])->name('pembelian.po.index');
    Route::get('/po/create', [PurchaseOrderController::class, 'create'])
        ->middleware('permission:pembelian.create')->name('pembelian.po.create');
    Route::post('/po', [PurchaseOrderController::class, 'store'])
        ->middleware('permission:pembelian.create')->name('pembelian.po.store');
    Route::get(PEMBELIAN_PO_ITEM_ROUTE, [PurchaseOrderController::class, 'show'])->name('pembelian.po.show');
    Route::get('/po/{po}/edit', [PurchaseOrderController::class, 'edit'])
        ->middleware('permission:pembelian.update')->name('pembelian.po.edit');
    Route::put(PEMBELIAN_PO_ITEM_ROUTE, [PurchaseOrderController::class, 'update'])
        ->middleware('permission:pembelian.update')->name('pembelian.po.update');
    Route::delete(PEMBELIAN_PO_ITEM_ROUTE, [PurchaseOrderController::class, 'destroy'])
        ->middleware('permission:pembelian.delete')->name('pembelian.po.destroy');
    Route::post('/po/{po}/ajukan', [PurchaseOrderController::class, 'submit'])
        ->middleware('permission:pembelian.update')->name('pembelian.po.submit');
    Route::post('/po/{po}/approve', [PurchaseOrderController::class, 'approve'])
        ->middleware('permission:po.approve')->name('pembelian.po.approve');
});
