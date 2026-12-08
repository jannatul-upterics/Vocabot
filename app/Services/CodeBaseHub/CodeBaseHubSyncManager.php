<?php

namespace App\Services\CodeBaseHub;

use App\Models\CodeBaseHubSiteProfile;
use App\Models\CodeBaseHubSyncLog;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\Setting;
use App\Models\ThemeSetting;
use Illuminate\Support\Facades\Log;
use Throwable;

class CodeBaseHubSyncManager
{
    public function __construct(
        protected CodeBaseHubClient $client,
        protected SiteSyncService $siteSync,
        protected ThemeSyncService $themeSync,
        protected SettingsSyncService $settingsSync,
        protected MediaSyncService $mediaSync,
        protected PageSyncService $pageSync,
        protected CacheInvalidationService $cacheInvalidation,
    ) {}

    /**
     * Run a full or scoped pull synchronization and record structured status.
     */
    public function syncAll(?int $websiteId = null, string $scope = 'full'): CodeBaseHubSyncLog
    {
        $resolvedWebsiteId = $websiteId ?? (int) config('codebasehub.website_id', 0);

        $log = CodeBaseHubSyncLog::create([
            'central_website_id' => $resolvedWebsiteId,
            'direction' => 'pull',
            'scope' => $scope,
            'status' => 'running',
            'started_at' => now(),
        ]);

        if (! $this->client->isEnabled() || ! $this->client->isConfigured()) {
            $log->update([
                'status' => 'failed',
                'error_message' => 'CodeBaseHub integration is disabled or missing credentials.',
                'completed_at' => now(),
            ]);

            return $log;
        }

        $operations = match ($scope) {
            'site' => ['site' => fn (): mixed => $this->siteSync->sync($resolvedWebsiteId)],
            'theme' => ['theme' => fn (): mixed => $this->themeSync->sync($resolvedWebsiteId)],
            'settings' => ['settings' => fn (): mixed => $this->settingsSync->sync($resolvedWebsiteId)],
            'media' => ['media' => fn (): mixed => $this->mediaSync->sync($resolvedWebsiteId)],
            'pages' => ['pages' => fn (): mixed => $this->pageSync->sync($resolvedWebsiteId)],
            default => [
                'site' => fn (): mixed => $this->siteSync->sync($resolvedWebsiteId),
                'theme' => fn (): mixed => $this->themeSync->sync($resolvedWebsiteId),
                'settings' => fn (): mixed => $this->settingsSync->sync($resolvedWebsiteId),
                'media' => fn (): mixed => $this->mediaSync->sync($resolvedWebsiteId),
                'pages' => fn (): mixed => $this->pageSync->sync($resolvedWebsiteId),
            ],
        };

        $summary = [];
        $errors = [];

        foreach ($operations as $name => $callback) {
            try {
                $result = $callback();
                $summary[$name] = is_array($result) ? $result : ['status' => 'ok'];
            } catch (Throwable $e) {
                $safeError = $this->client->redactSecrets($e->getMessage());
                $errors[$name] = $safeError;
                $summary[$name] = ['status' => 'failed', 'error' => $safeError];

                Log::warning("CodeBaseHub {$name} sync failed.", [
                    'website_id' => $resolvedWebsiteId,
                    'error' => $safeError,
                ]);
            }
        }

        $totalCount = count($operations);
        $errorCount = count($errors);

        $status = match (true) {
            $errorCount === 0 => 'success',
            $errorCount < $totalCount => 'partial',
            default => 'failed',
        };

        if ($errorCount < $totalCount) {
            $this->cacheInvalidation->invalidateWebsite($resolvedWebsiteId, $scope);
        }

        $log->update([
            'status' => $status,
            'summary' => $summary,
            'error_message' => $errors !== [] ? implode(' | ', $errors) : null,
            'completed_at' => now(),
        ]);

        return $log->fresh();
    }

    /**
     * Synchronize only site configuration.
     */
    public function syncSite(?int $websiteId = null): CodeBaseHubSiteProfile
    {
        return $this->siteSync->sync($websiteId);
    }

    /**
     * Synchronize only theme configuration.
     */
    public function syncTheme(?int $websiteId = null): ThemeSetting
    {
        return $this->themeSync->sync($websiteId);
    }

    /**
     * Synchronize only public settings.
     *
     * @return array{synced: int, skipped_private: int, preserved_local: int, removed: int}
     */
    public function syncSettings(?int $websiteId = null): array
    {
        return $this->settingsSync->sync($websiteId);
    }

    /**
     * Synchronize only media assets.
     *
     * @return array{synced: int, downloaded: int, skipped: int}
     */
    public function syncMedia(?int $websiteId = null): array
    {
        return $this->mediaSync->sync($websiteId);
    }

    /**
     * Synchronize only pages and sections.
     *
     * @return array{synced: int, deleted: int}
     */
    public function syncPages(?int $websiteId = null): array
    {
        return $this->pageSync->sync($websiteId);
    }

    /**
     * Build a safe status snapshot for Admin UI and Artisan reporting (never exposes tokens).
     *
     * @return array{
     *   enabled: bool,
     *   configured: bool,
     *   website_id: int,
     *   website_domain: string,
     *   base_url: string,
     *   connection_status: string,
     *   current_status: string,
     *   last_successful_sync: mixed,
     *   last_attempted_sync: mixed,
     *   last_error: string|null,
     *   counts: array{pages: int, published_pages: int, media: int, settings: int},
     *   recent_logs: mixed
     * }
     */
    public function getStatus(?int $websiteId = null): array
    {
        $resolvedWebsiteId = $websiteId ?? (int) config('codebasehub.website_id', 0);

        $lastAttempt = CodeBaseHubSyncLog::query()
            ->where('central_website_id', $resolvedWebsiteId)
            ->latest('id')
            ->first();

        $lastSuccess = CodeBaseHubSyncLog::query()
            ->where('central_website_id', $resolvedWebsiteId)
            ->where('status', 'success')
            ->latest('id')
            ->first();

        $recentLogs = CodeBaseHubSyncLog::query()
            ->where('central_website_id', $resolvedWebsiteId)
            ->latest('id')
            ->limit(10)
            ->get();

        $connectionStatus = match (true) {
            ! $this->client->isEnabled() => 'disabled',
            ! $this->client->isConfigured() => 'unconfigured',
            $lastAttempt?->status === 'success' => 'connected',
            $lastAttempt?->status === 'partial' => 'degraded',
            $lastAttempt?->status === 'failed' => 'error',
            default => 'ready',
        };

        return [
            'enabled' => $this->client->isEnabled(),
            'configured' => $this->client->isConfigured(),
            'website_id' => $resolvedWebsiteId,
            'website_domain' => (string) config('codebasehub.website_domain', ''),
            'base_url' => (string) config('codebasehub.base_url', ''),
            'connection_status' => $connectionStatus,
            'current_status' => $lastAttempt?->status ?? 'never_synced',
            'last_successful_sync' => $lastSuccess?->completed_at,
            'last_attempted_sync' => $lastAttempt?->started_at ?? $lastAttempt?->created_at,
            'last_error' => $lastAttempt?->error_message
                ? $this->client->redactSecrets($lastAttempt->error_message)
                : null,
            'counts' => [
                'pages' => Page::query()->where('central_website_id', $resolvedWebsiteId)->count(),
                'published_pages' => Page::publishedForWebsite($resolvedWebsiteId)->count(),
                'media' => MediaAsset::query()->where('central_website_id', $resolvedWebsiteId)->count(),
                'settings' => Setting::query()->where('central_website_id', $resolvedWebsiteId)->count(),
            ],
            'recent_logs' => $recentLogs,
        ];
    }
}
