<?php

namespace App\Providers;

use App\Contracts\ProductStockChecker;
use App\Contracts\ProductStockDispatcher;
use App\Contracts\WorkOrderReadinessChecker;
use App\Services\BomStockWorkOrderReadinessChecker;
use App\Services\ProductStockAvailabilityService;
use App\Services\ProductStockDispatchService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(WorkOrderReadinessChecker::class, BomStockWorkOrderReadinessChecker::class);
        $this->app->bind(ProductStockChecker::class, ProductStockAvailabilityService::class);
        $this->app->bind(ProductStockDispatcher::class, ProductStockDispatchService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
