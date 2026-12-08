<?php

namespace App\Services\CodeBaseHub;

use App\Models\Page;
use App\Models\PageSection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class PageSyncService
{
    public function __construct(
        protected CodeBaseHubClient $client,
        protected MediaSyncService $mediaSync,
        protected CacheInvalidationService $cacheInvalidation,
    ) {}

    /**
     * Fetch and synchronize all pages and sections from CodeBaseHub.
     *
     * @return array{synced: int, deleted: int}
     */
    public function sync(?int $websiteId = null): array
    {
        $resolvedWebsiteId = $websiteId ?? (int) config('codebasehub.website_id', 0);
        if ($resolvedWebsiteId <= 0) {
            throw new CodeBaseHubConfigurationException('CodeBaseHub website ID is not configured.');
        }

        $rawPages = $this->client->getPages();
        $pagesList = isset($rawPages['pages']) && is_array($rawPages['pages'])
            ? $rawPages['pages']
            : (Arr::isList($rawPages) ? $rawPages : []);

        $syncedCentralIds = [];
        $syncedCount = 0;

        foreach ($pagesList as $summary) {
            if (! is_array($summary)) {
                continue;
            }

            $pageData = $summary;
            if (! array_key_exists('sections', $pageData) && ! empty($pageData['slug'])) {
                $detailed = $this->client->getPage((string) $pageData['slug']);
                if (is_array($detailed)) {
                    $pageData = array_merge($pageData, $detailed);
                }
            }

            $page = $this->syncSinglePage($resolvedWebsiteId, $pageData);
            if ($page !== null) {
                $syncedCentralIds[] = $page->central_page_id;
                $syncedCount++;
            }
        }

        // Soft-delete pages removed from central CodeBaseHub for this website only
        $deletedCount = DB::transaction(function () use ($resolvedWebsiteId, $syncedCentralIds): int {
            $query = Page::query()
                ->where('central_website_id', $resolvedWebsiteId)
                ->where('source', 'codebasehub');

            if ($syncedCentralIds !== []) {
                $query->whereNotIn('central_page_id', $syncedCentralIds);
            }

            $toDelete = $query->get();
            foreach ($toDelete as $stalePage) {
                $stalePage->delete();
            }

            return $toDelete->count();
        });

        $this->cacheInvalidation->invalidateWebsite($resolvedWebsiteId, 'pages');

        return [
            'synced' => $syncedCount,
            'deleted' => $deletedCount,
        ];
    }

    /**
     * Synchronize a single page payload using central_page_id + central_website_id mapping.
     *
     * @param  array<string, mixed>  $data
     */
    public function syncSinglePage(int $websiteId, array $data): ?Page
    {
        $centralPageId = $data['central_page_id'] ?? $data['id'] ?? null;
        if (! is_numeric($centralPageId) || (int) $centralPageId <= 0) {
            return null;
        }

        $centralPageId = (int) $centralPageId;
        $metadata = is_array($data['metadata'] ?? null) ? $data['metadata'] : [];

        $slug = ltrim(trim((string) ($data['slug'] ?? '')), '/');
        if ($slug === '') {
            $slug = 'page-'.$centralPageId;
        }

        $isHomepage = filter_var($data['is_homepage'] ?? false, FILTER_VALIDATE_BOOL);
        $status = $this->normalizeStatus($data['status'] ?? 'draft');

        $featuredMediaId = null;
        $featuredMediaInput = $data['featured_media'] ?? $data['featured_image'] ?? $metadata['featured_image'] ?? null;
        if ($featuredMediaInput !== null) {
            $asset = $this->mediaSync->syncFromMixed($websiteId, $featuredMediaInput, 'page_featured');
            $featuredMediaId = $asset?->id;
        }

        $ogImage = $data['og_image'] ?? $metadata['og_image'] ?? null;
        if (is_array($ogImage)) {
            $ogAsset = $this->mediaSync->syncFromMixed($websiteId, $ogImage, 'page_og');
            $ogImage = $ogAsset?->remote_url;
        } elseif (is_string($ogImage) && (str_starts_with($ogImage, 'http://') || str_starts_with($ogImage, 'https://'))) {
            $this->mediaSync->syncFromMixed($websiteId, $ogImage, 'page_og');
        }

        return DB::transaction(function () use (
            $websiteId,
            $centralPageId,
            $data,
            $metadata,
            $slug,
            $isHomepage,
            $status,
            $featuredMediaId,
            $ogImage
        ): Page {
            $existing = Page::withTrashed()
                ->where('central_website_id', $websiteId)
                ->where('central_page_id', $centralPageId)
                ->first();

            // Prevent unique slug collision within the same website when another page temporarily holds the slug
            $slugHolder = Page::withTrashed()
                ->where('central_website_id', $websiteId)
                ->where('slug', $slug)
                ->when($existing !== null, static function ($query) use ($existing): void {
                    $query->where('id', '!=', $existing->id);
                })
                ->first();

            if ($slugHolder !== null) {
                $slugHolder->update([
                    'slug' => $slugHolder->slug.'-archived-'.$slugHolder->central_page_id,
                ]);
            }

            if ($isHomepage) {
                Page::query()
                    ->where('central_website_id', $websiteId)
                    ->where('central_page_id', '!=', $centralPageId)
                    ->where('is_homepage', true)
                    ->update(['is_homepage' => false]);
            }

            $attributes = [
                'central_website_id' => $websiteId,
                'central_page_id' => $centralPageId,
                'title' => (string) ($data['title'] ?? 'Untitled'),
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'content' => is_string($data['content'] ?? null) ? $data['content'] : null,
                'page_type' => (string) ($data['page_type'] ?? 'standard'),
                'template' => $data['template'] ?? $data['layout'] ?? null,
                'is_homepage' => $isHomepage,
                'status' => $status,
                'seo_title' => $data['seo_title'] ?? $data['meta_title'] ?? $metadata['seo_title'] ?? $metadata['meta_title'] ?? null,
                'seo_description' => $data['seo_description'] ?? $data['meta_description'] ?? $metadata['seo_description'] ?? $metadata['meta_description'] ?? null,
                'canonical_url' => $data['canonical_url'] ?? $metadata['canonical_url'] ?? null,
                'robots' => $data['robots'] ?? $metadata['robots'] ?? null,
                'og_title' => $data['og_title'] ?? $metadata['og_title'] ?? null,
                'og_description' => $data['og_description'] ?? $metadata['og_description'] ?? null,
                'og_image' => is_string($ogImage) ? $ogImage : null,
                'featured_media_id' => $featuredMediaId,
                'metadata' => $metadata,
                'source' => 'codebasehub',
                'synced_at' => now(),
            ];

            if ($existing !== null) {
                if ($existing->trashed()) {
                    $existing->restore();
                }
                $existing->update($attributes);
                $page = $existing->fresh();
            } else {
                $page = Page::create($attributes);
            }

            if (isset($data['sections']) && is_array($data['sections'])) {
                $this->syncSections($page, $websiteId, $data['sections']);
            }

            return $page;
        });
    }

    /**
     * Synchronize ordered sections for a page.
     *
     * @param  array<int, array<string, mixed>>  $sections
     */
    protected function syncSections(Page $page, int $websiteId, array $sections): void
    {
        $keptIds = [];

        foreach ($sections as $index => $sectionData) {
            if (! is_array($sectionData)) {
                continue;
            }

            $centralSectionId = isset($sectionData['id']) && is_numeric($sectionData['id'])
                ? (int) $sectionData['id']
                : (isset($sectionData['central_section_id']) && is_numeric($sectionData['central_section_id'])
                    ? (int) $sectionData['central_section_id']
                    : null);

            $content = $sectionData['content'] ?? [];
            if (is_string($content)) {
                $decoded = json_decode($content, true);
                $content = is_array($decoded) ? $decoded : ['body' => $content];
            }
            if (! is_array($content)) {
                $content = [];
            }

            $featuredMediaId = null;
            $sectionImage = $sectionData['image'] ?? $content['image'] ?? $content['background_image'] ?? null;
            if ($sectionImage !== null) {
                $asset = $this->mediaSync->syncFromMixed($websiteId, $sectionImage, 'page_section');
                $featuredMediaId = $asset?->id;
            }

            $attributes = [
                'page_id' => $page->id,
                'central_website_id' => $websiteId,
                'central_section_id' => $centralSectionId,
                'section_name' => (string) ($sectionData['section_name'] ?? $sectionData['name'] ?? $sectionData['section_type'] ?? 'default'),
                'section_type' => (string) ($sectionData['section_type'] ?? $sectionData['type'] ?? $sectionData['section_name'] ?? 'default'),
                'sort_order' => (int) ($sectionData['sort_order'] ?? $sectionData['order'] ?? ($index + 1)),
                'is_visible' => array_key_exists('is_visible', $sectionData)
                    ? filter_var($sectionData['is_visible'], FILTER_VALIDATE_BOOL)
                    : (array_key_exists('visible', $sectionData)
                        ? filter_var($sectionData['visible'], FILTER_VALIDATE_BOOL)
                        : true),
                'content' => $content,
                'settings' => is_array($sectionData['settings'] ?? null) ? $sectionData['settings'] : [],
                'featured_media_id' => $featuredMediaId,
                'source' => 'codebasehub',
                'synced_at' => now(),
            ];

            if ($centralSectionId !== null) {
                $section = PageSection::updateOrCreate(
                    [
                        'page_id' => $page->id,
                        'central_section_id' => $centralSectionId,
                    ],
                    $attributes
                );
            } else {
                $section = PageSection::create($attributes);
            }

            $keptIds[] = $section->id;
        }

        PageSection::query()
            ->where('page_id', $page->id)
            ->where('source', 'codebasehub')
            ->when($keptIds !== [], static function ($query) use ($keptIds): void {
                $query->whereNotIn('id', $keptIds);
            })
            ->delete();
    }

    /**
     * Normalize publication status values from CodeBaseHub.
     */
    protected function normalizeStatus(mixed $status): string
    {
        if (is_bool($status)) {
            return $status ? 'published' : 'draft';
        }

        if (is_numeric($status)) {
            return ((int) $status) === 1 ? 'published' : 'draft';
        }

        $normalized = strtolower(trim((string) $status));

        return in_array($normalized, ['published', 'active', 'live', '1', 'true'], true)
            ? 'published'
            : 'draft';
    }
}
