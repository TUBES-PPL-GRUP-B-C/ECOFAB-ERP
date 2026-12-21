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
    $customerItem = '/customer/{customer}';
    $soItem = '/so/{so}';
    $deliveryItem = '/pengiriman/{pengiriman}';
    $editSuffix = '/edit';
    $permCreate = 'permission:penjualan.create';
    $permUpdate = 'permission:penjualan.update';
    $permDelete = 'permission:penjualan.delete';

    Route::get('/', SalesDashboardController::class)->name('penjualan.index');

    // FR-19 Kelola Customer
    Route::get('/customer', [CustomerController::class, 'index'])->name('penjualan.customer.index');
    Route::get('/customer/export', [CustomerController::class, 'exportCsv'])->name('penjualan.customer.export');
    Route::get('/customer/create', [CustomerController::class, 'create'])
        ->middleware($permCreate)->name('penjualan.customer.create');
    Route::post('/customer', [CustomerController::class, 'store'])
        ->middleware($permCreate)->name('penjualan.customer.store');
    Route::get($customerItem, [CustomerController::class, 'show'])->name('penjualan.customer.show');
    Route::get($customerItem . $editSuffix, [CustomerController::class, 'edit'])
        ->middleware($permUpdate)->name('penjualan.customer.edit');
    Route::put($customerItem, [CustomerController::class, 'update'])
        ->middleware($permUpdate)->name('penjualan.customer.update');
    Route::delete($customerItem, [CustomerController::class, 'destroy'])
        ->middleware($permDelete)->name('penjualan.customer.destroy');

    // FR-20 Kelola Sales Order (master-detail)
    Route::get('/so', [SalesOrderController::class, 'index'])->name('penjualan.so.index');
    Route::get('/so/export', [SalesOrderController::class, 'exportCsv'])->name('penjualan.so.export');
    Route::get('/so/create', [SalesOrderController::class, 'create'])
        ->middleware($permCreate)->name('penjualan.so.create');
    Route::post('/so', [SalesOrderController::class, 'store'])
        ->middleware($permCreate)->name('penjualan.so.store');
    Route::get($soItem, [SalesOrderController::class, 'show'])->name('penjualan.so.show');
    Route::get($soItem . $editSuffix, [SalesOrderController::class, 'edit'])
        ->middleware($permUpdate)->name('penjualan.so.edit');
    Route::put($soItem, [SalesOrderController::class, 'update'])
        ->middleware($permUpdate)->name('penjualan.so.update');
    Route::delete($soItem, [SalesOrderController::class, 'destroy'])
        ->middleware($permDelete)->name('penjualan.so.destroy');
    Route::patch($soItem . '/konfirmasi', [SalesOrderController::class, 'confirm'])
        ->middleware($permUpdate)->name('penjualan.so.confirm');
    Route::patch($soItem . '/batal', [SalesOrderController::class, 'cancel'])
        ->middleware($permUpdate)->name('penjualan.so.cancel');

    // FR-21 Kelola Pengiriman (Surat Jalan) & Invoice PDF
    Route::get('/pengiriman', [DeliveryController::class, 'index'])->name('penjualan.pengiriman.index');
    Route::get('/pengiriman/export', [DeliveryController::class, 'exportCsv'])->name('penjualan.pengiriman.export');
    Route::get('/pengiriman/create', [DeliveryController::class, 'create'])
        ->middleware($permCreate)->name('penjualan.pengiriman.create');
    Route::post('/pengiriman', [DeliveryController::class, 'store'])
        ->middleware($permCreate)->name('penjualan.pengiriman.store');
    Route::get($deliveryItem . '/pdf', [DeliveryController::class, 'printDeliveryNote'])
        ->name('penjualan.pengiriman.pdf');
    Route::get($deliveryItem, [DeliveryController::class, 'show'])->name('penjualan.pengiriman.show');
    Route::get($deliveryItem . $editSuffix, [DeliveryController::class, 'edit'])
        ->middleware($permUpdate)->name('penjualan.pengiriman.edit');
    Route::put($deliveryItem, [DeliveryController::class, 'update'])
        ->middleware($permUpdate)->name('penjualan.pengiriman.update');
    Route::delete($deliveryItem, [DeliveryController::class, 'destroy'])
        ->middleware($permDelete)->name('penjualan.pengiriman.destroy');
    Route::patch($deliveryItem . '/kirim', [DeliveryController::class, 'markShipped'])
        ->middleware($permUpdate)->name('penjualan.pengiriman.ship');
    Route::patch($deliveryItem . '/terkirim', [DeliveryController::class, 'markDelivered'])
        ->middleware($permUpdate)->name('penjualan.pengiriman.deliver');

    Route::get('/invoice/{invoice}/pdf', [DeliveryController::class, 'printInvoice'])
        ->name('penjualan.invoice.pdf');
    Route::patch('/invoice/{invoice}/lunasi', [DeliveryController::class, 'markInvoicePaid'])
        ->middleware($permUpdate)->name('penjualan.invoice.pay');
});
