<?php

namespace App\Services\CodeBaseHub;

use Illuminate\Support\Facades\Cache;

class CacheInvalidationService
{
    /**
     * Build the cache key for site profile data.
     */
    public function siteKey(int $websiteId): string
    {
        return "cbh:site:{$websiteId}";
    }

    /**
     * Build the cache key for theme settings.
     */
    public function themeKey(int $websiteId): string
    {
        return "cbh:theme:{$websiteId}";
    }

    /**
     * Build the cache key for public settings.
     */
    public function settingsKey(int $websiteId): string
    {
        return "cbh:settings:{$websiteId}";
    }

    /**
     * Build the cache key for synced media.
     */
    public function mediaKey(int $websiteId): string
    {
        return "cbh:media:{$websiteId}";
    }

    /**
     * Build the cache key for the synced homepage.
     */
    public function homepageKey(int $websiteId): string
    {
        return "cbh:homepage:{$websiteId}";
    }

    /**
     * Build the cache key for a synced page by slug.
     */
    public function pageKey(int $websiteId, string $slug): string
    {
        return "cbh:page:{$websiteId}:".ltrim($slug, '/');
    }

    /**
     * Build the cache key tracking cached slugs for a website.
     */
    public function pageIndexKey(int $websiteId): string
    {
        return "cbh:pages_index:{$websiteId}";
    }

    /**
     * Register a cached page slug for selective tenant invalidation.
     */
    public function rememberPageIndex(int $websiteId, string $slug): void
    {
        $indexKey = $this->pageIndexKey($websiteId);
        $slugs = Cache::get($indexKey, []);

        if (! is_array($slugs)) {
            $slugs = [];
        }

        $normalized = ltrim($slug, '/');
        if (! in_array($normalized, $slugs, true)) {
            $slugs[] = $normalized;
            Cache::put($indexKey, $slugs, max(300, (int) config('codebasehub.cache_ttl', 300) * 4));
        }
    }

    /**
     * Invalidate only the caches belonging to the given central website ID.
     */
    public function invalidateWebsite(int $websiteId, ?string $scope = null): void
    {
        if ($websiteId <= 0) {
            return;
        }

        if ($scope === null || $scope === 'site' || $scope === 'full') {
            Cache::forget($this->siteKey($websiteId));
        }

        if ($scope === null || $scope === 'theme' || $scope === 'full') {
            Cache::forget($this->themeKey($websiteId));
        }

        if ($scope === null || $scope === 'settings' || $scope === 'full') {
            Cache::forget($this->settingsKey($websiteId));
        }

        if ($scope === null || $scope === 'media' || $scope === 'full') {
            Cache::forget($this->mediaKey($websiteId));
        }

        if ($scope === null || $scope === 'pages' || $scope === 'full') {
            Cache::forget($this->homepageKey($websiteId));

            $slugs = Cache::get($this->pageIndexKey($websiteId), []);
            if (is_array($slugs)) {
                foreach ($slugs as $slug) {
                    Cache::forget($this->pageKey($websiteId, (string) $slug));
                }
            }

            Cache::forget($this->pageIndexKey($websiteId));
        }
    }

    /**
     * Invalidate cache for a single page slug within a website.
     */
    public function invalidatePage(int $websiteId, string $slug): void
    {
        Cache::forget($this->homepageKey($websiteId));
        Cache::forget($this->pageKey($websiteId, $slug));
    }
}
