<?php

namespace App\Providers;

use App\Services\RecursosCmsSyncService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(RecursosCmsSyncService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('*', function ($view) {
            $sync = app(RecursosCmsSyncService::class);
            $view->with('cms', $sync->getPageContents());
            $view->with('currencyCfg', $sync->getCurrencySettings());
        });
    }
}
