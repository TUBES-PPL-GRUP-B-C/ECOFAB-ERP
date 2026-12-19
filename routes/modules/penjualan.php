<?php

use App\Http\Controllers\Penjualan\CustomerController;
use App\Http\Controllers\Penjualan\DeliveryController;
use App\Http\Controllers\Penjualan\SalesDashboardController;
use App\Http\Controllers\Penjualan\SalesOrderController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Modul Penjualan & Komersial (Prefix: /penjualan)
|--------------------------------------------------------------------------
| Pelanggan (FR-19), Sales Order (FR-20), Pengiriman dan Invoice (FR-21)
*/

Route::middleware(['auth', 'permission:penjualan.view'])->group(function () {
    Route::get('/', SalesDashboardController::class)->name('penjualan.index');

    // FR-19 Kelola Customer
    Route::get('/customer', [CustomerController::class, 'index'])->name('penjualan.customer.index');
    Route::get('/customer/export', [CustomerController::class, 'exportCsv'])->name('penjualan.customer.export');
    Route::get('/customer/create', [CustomerController::class, 'create'])
        ->middleware('permission:penjualan.create')->name('penjualan.customer.create');
    Route::post('/customer', [CustomerController::class, 'store'])
        ->middleware('permission:penjualan.create')->name('penjualan.customer.store');
    Route::get('/customer/{customer}', [CustomerController::class, 'show'])->name('penjualan.customer.show');
    Route::get('/customer/{customer}/edit', [CustomerController::class, 'edit'])
        ->middleware('permission:penjualan.update')->name('penjualan.customer.edit');
    Route::put('/customer/{customer}', [CustomerController::class, 'update'])
        ->middleware('permission:penjualan.update')->name('penjualan.customer.update');
    Route::delete('/customer/{customer}', [CustomerController::class, 'destroy'])
        ->middleware('permission:penjualan.delete')->name('penjualan.customer.destroy');

    // FR-20 Kelola Sales Order (master-detail)
    Route::get('/so', [SalesOrderController::class, 'index'])->name('penjualan.so.index');
    Route::get('/so/export', [SalesOrderController::class, 'exportCsv'])->name('penjualan.so.export');
    Route::get('/so/create', [SalesOrderController::class, 'create'])
        ->middleware('permission:penjualan.create')->name('penjualan.so.create');
    Route::post('/so', [SalesOrderController::class, 'store'])
        ->middleware('permission:penjualan.create')->name('penjualan.so.store');
    Route::get('/so/{so}', [SalesOrderController::class, 'show'])->name('penjualan.so.show');
    Route::get('/so/{so}/edit', [SalesOrderController::class, 'edit'])
        ->middleware('permission:penjualan.update')->name('penjualan.so.edit');
    Route::put('/so/{so}', [SalesOrderController::class, 'update'])
        ->middleware('permission:penjualan.update')->name('penjualan.so.update');
    Route::delete('/so/{so}', [SalesOrderController::class, 'destroy'])
        ->middleware('permission:penjualan.delete')->name('penjualan.so.destroy');
    Route::patch('/so/{so}/konfirmasi', [SalesOrderController::class, 'confirm'])
        ->middleware('permission:penjualan.update')->name('penjualan.so.confirm');
    Route::patch('/so/{so}/batal', [SalesOrderController::class, 'cancel'])
        ->middleware('permission:penjualan.update')->name('penjualan.so.cancel');

    // FR-21 Kelola Pengiriman (Surat Jalan) & Invoice PDF
    Route::get('/pengiriman', [DeliveryController::class, 'index'])->name('penjualan.pengiriman.index');
    Route::get('/pengiriman/export', [DeliveryController::class, 'exportCsv'])->name('penjualan.pengiriman.export');
    Route::get('/pengiriman/create', [DeliveryController::class, 'create'])
        ->middleware('permission:penjualan.create')->name('penjualan.pengiriman.create');
    Route::post('/pengiriman', [DeliveryController::class, 'store'])
        ->middleware('permission:penjualan.create')->name('penjualan.pengiriman.store');
    Route::get('/pengiriman/{pengiriman}/pdf', [DeliveryController::class, 'printDeliveryNote'])
        ->name('penjualan.pengiriman.pdf');
    Route::get('/pengiriman/{pengiriman}', [DeliveryController::class, 'show'])->name('penjualan.pengiriman.show');
    Route::get('/pengiriman/{pengiriman}/edit', [DeliveryController::class, 'edit'])
        ->middleware('permission:penjualan.update')->name('penjualan.pengiriman.edit');
    Route::put('/pengiriman/{pengiriman}', [DeliveryController::class, 'update'])
        ->middleware('permission:penjualan.update')->name('penjualan.pengiriman.update');
    Route::delete('/pengiriman/{pengiriman}', [DeliveryController::class, 'destroy'])
        ->middleware('permission:penjualan.delete')->name('penjualan.pengiriman.destroy');
    Route::patch('/pengiriman/{pengiriman}/kirim', [DeliveryController::class, 'markShipped'])
        ->middleware('permission:penjualan.update')->name('penjualan.pengiriman.ship');
    Route::patch('/pengiriman/{pengiriman}/terkirim', [DeliveryController::class, 'markDelivered'])
        ->middleware('permission:penjualan.update')->name('penjualan.pengiriman.deliver');

    Route::get('/invoice/{invoice}/pdf', [DeliveryController::class, 'printInvoice'])
        ->name('penjualan.invoice.pdf');
    Route::patch('/invoice/{invoice}/lunasi', [DeliveryController::class, 'markInvoicePaid'])
        ->middleware('permission:penjualan.update')->name('penjualan.invoice.pay');
});
