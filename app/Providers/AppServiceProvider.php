<?php

namespace App\Providers;

use App\Models\Page;
use App\Observers\PageObserver;
use App\Services\CodeBaseHub\AppearanceResolver;
use App\Services\CodeBaseHub\CacheInvalidationService;
use App\Services\CodeBaseHub\CodeBaseHubClient;
use App\Services\CodeBaseHub\CodeBaseHubSyncManager;
use App\Services\CodeBaseHub\HtmlSanitizer;
use App\Services\CodeBaseHub\PageResolver;
use App\Services\CodeBaseHub\SectionRenderer;
use App\Services\PageSyncService;
use App\Services\TenantResolver;
use App\Services\ThemeManager;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;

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

        $this->app->singleton(CodeBaseHubClient::class);
        $this->app->singleton(CacheInvalidationService::class);
        $this->app->singleton(HtmlSanitizer::class);
        $this->app->singleton(AppearanceResolver::class);
        $this->app->singleton(SectionRenderer::class);
        $this->app->singleton(PageResolver::class);
        $this->app->singleton(CodeBaseHubSyncManager::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Page::observe(PageObserver::class);

        View::composer(['layouts.*', 'pages.*', 'sections.*'], function (BladeView $view): void {
            /** @var AppearanceResolver $appearance */
            $appearance = $this->app->make(AppearanceResolver::class);

            $view->with([
                'cbhAppearance' => $appearance->resolve(),
                'cbhSiteContext' => $appearance->resolveSiteContext(),
                'cbhGoogleFontUrl' => $appearance->getGoogleFontUrl(),
                'cbhDynamicThemeCss' => $appearance->renderCssVariables(),
            ]);
        });
    }
}
