<?php

namespace App\Services\CodeBaseHub;

use App\Models\Page;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class PageResolver
{
    public function __construct(
        protected CacheInvalidationService $cacheInvalidation,
    ) {}

    /**
     * Determine whether any synced pages exist in the local database for this website.
     */
    public function hasSyncedPages(?int $websiteId = null): bool
    {
        $resolvedWebsiteId = $websiteId ?? (int) config('codebasehub.website_id', 0);
        if ($resolvedWebsiteId <= 0) {
            return false;
        }

        try {
            if (! Schema::hasTable('pages')) {
                return false;
            }

            return Page::withTrashed()
                ->where('central_website_id', $resolvedWebsiteId)
                ->exists();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Resolve the published homepage from local synced pages.
     *
     * @return array{status: string, page: array<string, mixed>|null}
     */
    public function resolveHomepage(?int $websiteId = null): array
    {
        $resolvedWebsiteId = $websiteId ?? (int) config('codebasehub.website_id', 0);
        if (! config('codebasehub.enabled', true) || $resolvedWebsiteId <= 0) {
            return ['status' => 'fallback', 'page' => null];
        }

        $ttl = max(0, (int) config('codebasehub.cache_ttl', 300));
        $cacheKey = $this->cacheInvalidation->homepageKey($resolvedWebsiteId);

        $loader = function () use ($resolvedWebsiteId): array {
            try {
                if (! Schema::hasTable('pages')) {
                    return ['status' => 'fallback', 'page' => null];
                }

                $published = Page::publishedForWebsite($resolvedWebsiteId)
                    ->where('is_homepage', true)
                    ->with(['visibleSections', 'featuredMedia'])
                    ->first();

                if ($published !== null) {
                    return ['status' => 'found', 'page' => $this->serializePage($published)];
                }

                $unpublishedOrDeleted = Page::withTrashed()
                    ->where('central_website_id', $resolvedWebsiteId)
                    ->where('is_homepage', true)
                    ->exists();

                if ($unpublishedOrDeleted) {
                    return ['status' => 'not_found', 'page' => null];
                }

                return ['status' => 'fallback', 'page' => null];
            } catch (Throwable) {
                return ['status' => 'fallback', 'page' => null];
            }
        };

        if ($ttl > 0) {
            return Cache::remember($cacheKey, $ttl, $loader);
        }

        return $loader();
    }

    /**
     * Resolve a published page by slug from local synced pages.
     *
     * @return array{status: string, page: array<string, mixed>|null}
     */
    public function resolveBySlug(string $slug, ?int $websiteId = null): array
    {
        $normalized = ltrim(trim($slug), '/');
        $resolvedWebsiteId = $websiteId ?? (int) config('codebasehub.website_id', 0);

        if (! config('codebasehub.enabled', true) || $resolvedWebsiteId <= 0) {
            return ['status' => 'fallback', 'page' => null];
        }

        $ttl = max(0, (int) config('codebasehub.cache_ttl', 300));
        $cacheKey = $this->cacheInvalidation->pageKey($resolvedWebsiteId, $normalized);

        $loader = function () use ($resolvedWebsiteId, $normalized): array {
            try {
                if (! Schema::hasTable('pages')) {
                    return ['status' => 'fallback', 'page' => null];
                }

                $record = Page::withTrashed()
                    ->where('central_website_id', $resolvedWebsiteId)
                    ->where('slug', $normalized)
                    ->with(['visibleSections', 'featuredMedia'])
                    ->first();

                if ($record === null) {
                    return ['status' => 'fallback', 'page' => null];
                }

                if ($record->trashed() || $record->status !== 'published') {
                    return ['status' => 'not_found', 'page' => null];
                }

                return ['status' => 'found', 'page' => $this->serializePage($record)];
            } catch (Throwable) {
                return ['status' => 'fallback', 'page' => null];
            }
        };

        if ($ttl > 0) {
            $result = Cache::remember($cacheKey, $ttl, $loader);
            $this->cacheInvalidation->rememberPageIndex($resolvedWebsiteId, $normalized);

            return $result;
        }

        return $loader();
    }

    /**
     * Serialize an Eloquent Page and its visible sections into the view array contract.
     *
     * @return array<string, mixed>
     */
    public function serializePage(Page $page): array
    {
        $ogImage = $page->og_image;
        if (empty($ogImage) && $page->featuredMedia !== null) {
            $ogImage = $page->featuredMedia->public_url;
        }

        return [
            'id' => $page->id,
            'central_website_id' => $page->central_website_id,
            'central_page_id' => $page->central_page_id,
            'title' => $page->title,
            'slug' => $page->slug,
            'description' => $page->description,
            'content' => $page->content,
            'page_type' => $page->page_type,
            'template' => $page->template,
            'is_homepage' => (bool) $page->is_homepage,
            'status' => $page->status,
            'sections' => $page->visibleSections->map(static function ($section): array {
                return [
                    'id' => $section->id,
                    'central_section_id' => $section->central_section_id,
                    'section_name' => $section->section_name,
                    'section_type' => $section->section_type,
                    'sort_order' => $section->sort_order,
                    'is_visible' => (bool) $section->is_visible,
                    'content' => $section->content ?? [],
                    'settings' => $section->settings ?? [],
                ];
            })->values()->all(),
            'metadata' => [
                'meta_title' => $page->seo_title ?: $page->title,
                'meta_description' => $page->seo_description ?: $page->description,
                'canonical_url' => $page->canonical_url,
                'robots' => $page->robots,
                'og_title' => $page->og_title ?: $page->seo_title ?: $page->title,
                'og_description' => $page->og_description ?: $page->seo_description ?: $page->description,
                'og_image' => $ogImage,
            ],
        ];
    }
}
