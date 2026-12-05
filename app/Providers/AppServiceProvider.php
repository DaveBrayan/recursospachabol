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
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('*', function ($view) {
            $cms = app(RecursosCmsSyncService::class)->getPageContents();
            $view->with('cms', $cms);
        });
    }
}
