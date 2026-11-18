<?php

namespace App\Services;

use App\Models\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class PageSyncService
{
    /**
     * Prevents infinite synchronization loops.
     */
    public static bool $isSyncing = false;

    /**
     * Suppress synchronization during callback execution.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function withoutSyncing(callable $callback): mixed
    {
        $previous = static::$isSyncing;
        static::$isSyncing = true;

        try {
            return $callback();
        } finally {
            static::$isSyncing = $previous;
        }
    }

    public static function isSyncing(): bool
    {
        return static::$isSyncing;
    }

    /**
     * Synchronize a local Vocabot page create/update/delete to the central CodeBaseHub database.
     */
    public function syncToCodeBaseHub(Page $page, string $action = 'save'): bool
    {
        if (static::isSyncing()) {
            return true;
        }

        try {
            return static::withoutSyncing(function () use ($page, $action): bool {
                $cbhDb = DB::connection('codebasehub');

                // 1. Locate the Vocabot website record in CodeBaseHub
                $website = $cbhDb->table('websites')
                    ->where('website_name', 'Vocabot')
                    ->orWhere('domain', 'vocabots.com')
                    ->orWhere('domain', 'like', '%vocabot%')
                    ->first();

                if (! $website) {
                    Log::warning('Vocabot website record not found in CodeBaseHub during syncToCodeBaseHub');

                    return false;
                }

                $websiteId = $website->id;

                // If deleting
                if ($action === 'delete') {
                    $centralQuery = $cbhDb->table('pages')->where('website_id', $websiteId);
                    if ($page->central_page_id) {
                        $centralPage = (clone $centralQuery)->where('id', $page->central_page_id)->first();
                    } else {
                        $centralPage = null;
                    }
                    if (! $centralPage) {
                        $centralPage = (clone $centralQuery)->where('tenant_page_id', $page->id)->first();
                    }
                    if (! $centralPage) {
                        $centralPage = (clone $centralQuery)->where('slug', $page->slug)->first();
                    }

                    if ($centralPage) {
                        if (Schema::connection('codebasehub')->hasColumn('pages', 'deleted_at')) {
                            $cbhDb->table('pages')->where('id', $centralPage->id)->update(['deleted_at' => now()]);
                        } else {
                            $cbhDb->table('page_sections')->where('page_id', $centralPage->id)->delete();
                            $cbhDb->table('metadata')->where('page_id', $centralPage->id)->delete();
                            $cbhDb->table('pages')->where('id', $centralPage->id)->delete();
                        }
                    }

                    return true;
                }

                // Action: save (create or update)
                $page->loadMissing(['sections', 'metadata']);
                $meta = $page->metadata;
                $sections = $page->sections;

                // Build sections array
                $sectionsList = [];
                if (! empty($page->sections_data)) {
                    $sectionsList = is_string($page->sections_data)
                        ? json_decode($page->sections_data, true)
                        : (array) $page->sections_data;
                } elseif ($sections->isNotEmpty()) {
                    $sectionsList = $sections->map(function ($s) {
                        return [
                            'id' => $s->id,
                            'section_name' => $s->section_name,
                            'section_type' => $s->section_type,
                            'content' => is_array($s->content) ? $s->content : json_decode($s->content, true),
                            'sort_order' => (int) $s->sort_order,
                            'status' => (int) $s->status,
                        ];
                    })->toArray();
                }

                $metaTitle = $meta?->meta_title ?? $page->meta_title;
                $metaDesc = $meta?->meta_description ?? $page->meta_description;
                $canonicalUrl = $meta?->canonical_url ?? $page->canonical_url;
                $ogImage = $meta?->og_image ?? $page->og_image;

                $syncHash = sha1(json_encode([
                    'title' => $page->title,
                    'slug' => $page->slug,
                    'page_type' => $page->page_type,
                    'is_homepage' => (bool) $page->is_homepage,
                    'status' => (int) $page->status,
                    'content' => $page->content,
                    'meta_title' => $metaTitle,
                    'meta_description' => $metaDesc,
                    'canonical_url' => $canonicalUrl,
                    'og_image' => $ogImage,
                    'sections' => $sectionsList,
                ]));

                // Locate existing central page
                $centralQuery = $cbhDb->table('pages')->where('website_id', $websiteId);
                $existing = null;
                if ($page->central_page_id) {
                    $existing = (clone $centralQuery)->where('id', $page->central_page_id)->first();
                }
                if (! $existing) {
                    $existing = (clone $centralQuery)->where('tenant_page_id', $page->id)->first();
                }
                if (! $existing) {
                    $existing = (clone $centralQuery)->where('slug', $page->slug)->first();
                }

                // If homepage, unmark existing homepage
                if ($page->is_homepage) {
                    $cbhDb->table('pages')
                        ->where('website_id', $websiteId)
                        ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
                        ->where('is_homepage', 1)
                        ->update(['is_homepage' => 0]);
                }

                $centralData = [
                    'website_id' => $websiteId,
                    'tenant_page_id' => $page->id,
                    'title' => $page->title,
                    'slug' => $page->slug,
                    'page_type' => $page->page_type ?: 'standard',
                    'is_homepage' => $page->is_homepage ? 1 : 0,
                    'status' => (int) $page->status,
                    'content' => $page->content,
                    'meta_title' => $metaTitle,
                    'meta_description' => $metaDesc,
                    'canonical_url' => $canonicalUrl,
                    'og_image' => $ogImage,
                    'sync_hash' => $syncHash,
                    'sort_order' => (int) ($page->sort_order ?? 0),
                    'is_indexable' => $page->is_indexable !== false ? 1 : 0,
                    'updated_at' => now(),
                ];

                if ($existing) {
                    $cbhDb->table('pages')->where('id', $existing->id)->update($centralData);
                    $centralPageId = $existing->id;
                } else {
                    $centralData['created_at'] = now();
                    $centralPageId = $cbhDb->table('pages')->insertGetId($centralData);
                }

                // Store central_page_id and sync_hash on local page silently
                if ($page->central_page_id !== $centralPageId || $page->sync_hash !== $syncHash) {
                    $page->timestamps = false;
                    $page->update([
                        'central_page_id' => $centralPageId,
                        'sync_hash' => $syncHash,
                    ]);
                    $page->timestamps = true;
                }

                // Synchronize sections into CodeBaseHub page_sections table
                if (! empty($sectionsList)) {
                    $activeCentralSecIds = [];
                    foreach ($sectionsList as $s) {
                        $sName = (string) ($s['section_name'] ?? 'Section');
                        $sType = (string) ($s['section_type'] ?? 'content');
                        $sContent = is_array($s['content']) ? json_encode($s['content']) : (string) ($s['content'] ?? '');
                        $sOrder = (int) ($s['sort_order'] ?? 0);
                        $sStatus = isset($s['status']) ? (int) $s['status'] : 1;

                        $existingSec = $cbhDb->table('page_sections')
                            ->where('page_id', $centralPageId)
                            ->where('section_name', $sName)
                            ->first();

                        $secData = [
                            'page_id' => $centralPageId,
                            'section_name' => $sName,
                            'section_type' => $sType,
                            'content' => $sContent,
                            'sort_order' => $sOrder,
                            'status' => $sStatus,
                            'updated_at' => now(),
                        ];

                        if ($existingSec) {
                            $cbhDb->table('page_sections')->where('id', $existingSec->id)->update($secData);
                            $activeCentralSecIds[] = $existingSec->id;
                        } else {
                            $secData['created_at'] = now();
                            $newSecId = $cbhDb->table('page_sections')->insertGetId($secData);
                            $activeCentralSecIds[] = $newSecId;
                        }
                    }

                    // Delete sections removed locally
                    $cbhDb->table('page_sections')
                        ->where('page_id', $centralPageId)
                        ->whereNotIn('id', $activeCentralSecIds)
                        ->delete();
                }

                // Synchronize SEO metadata into CodeBaseHub metadata table
                if (! empty($metaTitle) || ! empty($metaDesc) || ! empty($canonicalUrl)) {
                    $existingMeta = $cbhDb->table('metadata')
                        ->where('website_id', $websiteId)
                        ->where('page_id', $centralPageId)
                        ->first();

                    $metaData = [
                        'website_id' => $websiteId,
                        'page_id' => $centralPageId,
                        'meta_title' => $metaTitle,
                        'meta_description' => $metaDesc,
                        'canonical_url' => $canonicalUrl,
                        'robots' => $meta?->robots ?? 'index, follow',
                        'og_image' => $ogImage,
                        'updated_at' => now(),
                    ];

                    if ($existingMeta) {
                        $cbhDb->table('metadata')->where('id', $existingMeta->id)->update($metaData);
                    } else {
                        $metaData['created_at'] = now();
                        $cbhDb->table('metadata')->insert($metaData);
                    }
                }

                return true;
            });
        } catch (Throwable $e) {
            Log::error('Vocabot failed to sync page to CodeBaseHub: '.$e->getMessage(), [
                'page_id' => $page->id,
                'slug' => $page->slug,
            ]);

            return false;
        }
    }

    /**
     * Pull all pages from CodeBaseHub into Vocabot.
     *
     * @return array{synced: int, errors: list<string>}
     */
    public function pullFromCodeBaseHub(): array
    {
        $result = ['synced' => 0, 'errors' => []];

        try {
            return static::withoutSyncing(function () use (&$result) {
                $cbhDb = DB::connection('codebasehub');
                $website = $cbhDb->table('websites')
                    ->where('website_name', 'Vocabot')
                    ->orWhere('domain', 'vocabots.com')
                    ->orWhere('domain', 'like', '%vocabot%')
                    ->first();

                if (! $website) {
                    $result['errors'][] = 'Vocabot website not found in CodeBaseHub.';

                    return $result;
                }

                $centralPagesQuery = $cbhDb->table('pages')
                    ->where('website_id', $website->id);

                if (Schema::connection('codebasehub')->hasColumn('pages', 'deleted_at')) {
                    $deletedSlugs = (clone $centralPagesQuery)->whereNotNull('deleted_at')->pluck('slug');
                    if ($deletedSlugs->isNotEmpty()) {
                        Page::whereIn('slug', $deletedSlugs)->delete();
                    }
                    $centralPagesQuery->whereNull('deleted_at');
                }

                $centralPages = $centralPagesQuery->get();

                foreach ($centralPages as $cp) {
                    // Restore local record if previously soft-deleted
                    $localPage = Page::withTrashed()->where('slug', $cp->slug)->first();
                    if ($localPage && $localPage->trashed()) {
                        $localPage->restore();
                    }
                    $sections = $cbhDb->table('page_sections')
                        ->where('page_id', $cp->id)
                        ->get()
                        ->map(fn ($s) => [
                            'id' => $s->id,
                            'section_name' => $s->section_name,
                            'section_type' => $s->section_type,
                            'content' => json_decode((string) $s->content, true),
                            'sort_order' => (int) $s->sort_order,
                            'status' => (int) $s->status,
                        ])
                        ->toArray();

                    $meta = $cbhDb->table('metadata')
                        ->where('page_id', $cp->id)
                        ->first();

                    $page = Page::updateOrCreate(
                        ['slug' => $cp->slug],
                        [
                            'central_page_id' => $cp->id,
                            'title' => $cp->title,
                            'page_type' => $cp->page_type ?: 'standard',
                            'is_homepage' => (bool) $cp->is_homepage,
                            'status' => (int) $cp->status,
                            'content' => $cp->content,
                            'meta_title' => $meta?->meta_title ?? $cp->meta_title,
                            'meta_description' => $meta?->meta_description ?? $cp->meta_description,
                            'canonical_url' => $meta?->canonical_url ?? $cp->canonical_url,
                            'og_image' => $meta?->og_image ?? $cp->og_image,
                            'sections_data' => $sections,
                            'sync_hash' => $cp->sync_hash,
                            'sort_order' => (int) ($cp->sort_order ?? 0),
                            'is_indexable' => (bool) ($cp->is_indexable ?? true),
                        ]
                    );

                    $result['synced']++;
                }

                return $result;
            });
        } catch (Throwable $e) {
            $result['errors'][] = $e->getMessage();
            Log::error('pullFromCodeBaseHub failed: '.$e->getMessage());
        }

        return $result;
    }
}
