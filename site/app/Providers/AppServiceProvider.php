<?php

namespace App\Providers;

use App\Services\CatalogService;
use App\Services\DemoCatalogService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(
            CatalogService::class,
            fn () => config('catalog.demo') ? new DemoCatalogService : new CatalogService,
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
