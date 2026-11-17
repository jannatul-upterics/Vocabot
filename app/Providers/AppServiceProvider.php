<?php

namespace App\Providers;

use App\Models\Page;
use App\Observers\PageObserver;
use App\Services\PageSyncService;
use App\Services\TenantResolver;
use App\Services\ThemeManager;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ThemeManager::class);
        $this->app->singleton(PageSyncService::class);
        $this->app->singleton(TenantResolver::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Page::observe(PageObserver::class);

        View::composer('*', function ($view): void {
            $view->with('themeSettings', app(ThemeManager::class)->getSettings());
        });
    }
}
