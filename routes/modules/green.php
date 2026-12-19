<?php

use App\Http\Controllers\Green\EmissionFactorController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Modul Faktor Emisi & Keberlanjutan (Prefix: /green)
|--------------------------------------------------------------------------
| Data referensi faktor emisi (kg CO2e) - Hak akses: Admin / emisi.manage
*/

Route::middleware(['auth', 'permission:emisi.manage'])->group(function () {
    Route::get('/faktor-emisi', [EmissionFactorController::class, 'index'])->name('green.faktor-emisi.index');
    Route::get('/faktor-emisi/create', [EmissionFactorController::class, 'create'])->name('green.faktor-emisi.create');
    Route::post('/faktor-emisi', [EmissionFactorController::class, 'store'])->name('green.faktor-emisi.store');
    $faktorEmisiDetail = '/faktor-emisi/{faktorEmisi}';
    Route::get($faktorEmisiDetail, [EmissionFactorController::class, 'show'])->name('green.faktor-emisi.show');
    Route::get($faktorEmisiDetail . '/edit', [EmissionFactorController::class, 'edit'])->name('green.faktor-emisi.edit');
    Route::put($faktorEmisiDetail, [EmissionFactorController::class, 'update'])->name('green.faktor-emisi.update');
    Route::delete($faktorEmisiDetail, [EmissionFactorController::class, 'destroy'])->name('green.faktor-emisi.destroy');
});
