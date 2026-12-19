<?php

use App\Http\Controllers\Gudang\GoodsReceiptController;
use App\Http\Controllers\Gudang\MaterialController;
use App\Http\Controllers\Gudang\StockMovementController;
use App\Http\Controllers\Gudang\WarehouseController;
use App\Models\GoodsReceipt;
use App\Models\Material;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Modul Inventaris & Gudang (Prefix: /gudang)
|--------------------------------------------------------------------------
| Menangani FR-08 (GRN), FR-09 (Gudang), FR-10 (Material), FR-11 (Mutasi Stok).
| Otorisasi RBAC dipisah per aksi CRUD (NFR-03).
*/

Route::middleware(['auth', 'permission:gudang.view'])->group(function () {
    // Ringkasan Modul Gudang
    Route::get('/', function () {
        $totalWarehouses = Warehouse::count();
        $totalMaterials = Material::count();
        $lowStockCount = Material::all()->filter(fn ($m) => $m->is_low_stock)->count();
        $recentMovements = StockMovement::with(['material', 'fromWarehouse', 'toWarehouse'])
            ->latest('movement_date')
            ->limit(5)
            ->get();
        $recentGrn = GoodsReceipt::with('warehouse')->latest('received_date')->limit(5)->get();

        return view('gudang.index', compact('totalWarehouses', 'totalMaterials', 'lowStockCount', 'recentMovements', 'recentGrn'));
    })->name('gudang.index');

    // FR-09: Kelola Gudang
    Route::get('/gudang', [WarehouseController::class, 'index'])->name('gudang.gudang.index');
    Route::get('/gudang/create', [WarehouseController::class, 'create'])
        ->middleware('permission:gudang.create')->name('gudang.gudang.create');
    Route::post('/gudang', [WarehouseController::class, 'store'])
        ->middleware('permission:gudang.create')->name('gudang.gudang.store');
    Route::prefix('/gudang/{gudang}')->group(function () {
        Route::get('/', [WarehouseController::class, 'show'])->name('gudang.gudang.show');
        Route::get('edit', [WarehouseController::class, 'edit'])
            ->middleware('permission:gudang.update')->name('gudang.gudang.edit');
        Route::put('/', [WarehouseController::class, 'update'])
            ->middleware('permission:gudang.update')->name('gudang.gudang.update');
        Route::delete('/', [WarehouseController::class, 'destroy'])
            ->middleware('permission:gudang.delete')->name('gudang.gudang.destroy');
    });

    // FR-10: Kelola Material
    Route::get('/material', [MaterialController::class, 'index'])->name('gudang.material.index');
    Route::get('/material/export', [MaterialController::class, 'export'])->name('gudang.material.export');
    Route::get('/material/create', [MaterialController::class, 'create'])
        ->middleware('permission:gudang.create')->name('gudang.material.create');
    Route::post('/material', [MaterialController::class, 'store'])
        ->middleware('permission:gudang.create')->name('gudang.material.store');
    Route::prefix('/material/{material}')->group(function () {
        Route::get('/', [MaterialController::class, 'show'])->name('gudang.material.show');
        Route::get('edit', [MaterialController::class, 'edit'])
            ->middleware('permission:gudang.update')->name('gudang.material.edit');
        Route::put('/', [MaterialController::class, 'update'])
            ->middleware('permission:gudang.update')->name('gudang.material.update');
        Route::delete('/', [MaterialController::class, 'destroy'])
            ->middleware('permission:gudang.delete')->name('gudang.material.destroy');
    });

    // FR-11: Kelola Mutasi Stok
    Route::get('/mutasi', [StockMovementController::class, 'index'])->name('gudang.mutasi.index');
    Route::get('/mutasi/export', [StockMovementController::class, 'export'])->name('gudang.mutasi.export');
    Route::get('/mutasi/create', [StockMovementController::class, 'create'])
        ->middleware('permission:gudang.create')->name('gudang.mutasi.create');
    Route::post('/mutasi', [StockMovementController::class, 'store'])
        ->middleware('permission:gudang.create')->name('gudang.mutasi.store');
    Route::prefix('/mutasi/{mutasi}')->group(function () {
        Route::get('/', [StockMovementController::class, 'show'])->name('gudang.mutasi.show');
        Route::get('/edit', [StockMovementController::class, 'edit'])
            ->middleware('permission:gudang.update')->name('gudang.mutasi.edit');
        Route::put('/', [StockMovementController::class, 'update'])
            ->middleware('permission:gudang.update')->name('gudang.mutasi.update');
        Route::delete('/', [StockMovementController::class, 'destroy'])
            ->middleware('permission:gudang.delete')->name('gudang.mutasi.destroy');
    });

    // FR-08: Kelola Penerimaan Barang (GRN)
    Route::get('/grn', [GoodsReceiptController::class, 'index'])->name('gudang.grn.index');
    Route::get('/grn/create', [GoodsReceiptController::class, 'create'])
        ->middleware('permission:gudang.create')->name('gudang.grn.create');
    Route::post('/grn', [GoodsReceiptController::class, 'store'])
        ->middleware('permission:gudang.create')->name('gudang.grn.store');
    Route::prefix('/grn/{grn}')->group(function () {
        Route::get('/', [GoodsReceiptController::class, 'show'])->name('gudang.grn.show');
        Route::get('cetak', [GoodsReceiptController::class, 'print'])->name('gudang.grn.print');
        Route::get('edit', [GoodsReceiptController::class, 'edit'])
            ->middleware('permission:gudang.update')->name('gudang.grn.edit');
        Route::put('/', [GoodsReceiptController::class, 'update'])
            ->middleware('permission:gudang.update')->name('gudang.grn.update');
        Route::delete('/', [GoodsReceiptController::class, 'destroy'])
            ->middleware('permission:gudang.delete')->name('gudang.grn.destroy');
    });
});
