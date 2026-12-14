<?php

use App\Http\Controllers\Passport\EcoPassportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Modul Eco-Passport Internal (Prefix: /passport)
|--------------------------------------------------------------------------
| Manajemen paspor digital produk
*/

Route::middleware(['auth', 'permission:passport.view'])->group(function () {
    Route::get('/', [EcoPassportController::class, 'index'])->name('passport.index');
    Route::post('/', [EcoPassportController::class, 'store'])
        ->middleware('permission:passport.create')->name('passport.store');

    Route::prefix('internal/{passport}')->where(['passport' => '[0-9]+'])->group(function () {
        Route::get('/', [EcoPassportController::class, 'show'])->name('passport.show');
        Route::middleware('permission:passport.update')->group(function () {
            Route::get('/edit', [EcoPassportController::class, 'edit'])->name('passport.edit');
            Route::put('/', [EcoPassportController::class, 'update'])->name('passport.update');
        });
        Route::delete('/', [EcoPassportController::class, 'destroy'])
            ->middleware('permission:passport.delete')->name('passport.destroy');
    });

    Route::middleware('permission:passport.publish')->group(function () {
        Route::post('/{passport}/terbitkan', [EcoPassportController::class, 'publish'])
            ->whereNumber('passport')->name('passport.publish');
        Route::post('/{passport}/tarik', [EcoPassportController::class, 'withdraw'])
            ->whereNumber('passport')->name('passport.withdraw');
    });
});
