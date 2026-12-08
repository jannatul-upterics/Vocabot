<?php

namespace App\Services\CodeBaseHub;

use App\Models\CodeBaseHubSyncLog;
use App\Models\Page;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class PagePushService
{
    public function __construct(
        protected CodeBaseHubClient $client,
    ) {}

    /**
     * Push authorized tenant edits for a page back to CodeBaseHub.
     * Returns true when a push occurred, or false when skipped by loop protection.
     */
    public function pushPage(Page $page, bool $force = false): bool
    {
        if (! $this->client->isEnabled() || ! $this->client->isConfigured()) {
            throw new CodeBaseHubConfigurationException('CodeBaseHub integration is disabled or unconfigured for push sync.');
        }

        $websiteId = (int) $page->central_website_id ?: $this->client->getWebsiteId();
        if ($websiteId <= 0 || $page->central_page_id <= 0) {
            throw new CodeBaseHubConfigurationException('Page is missing central website or central page mapping.');
        }

        if (! $force && ! $this->hasPendingLocalChanges($page)) {
            return false;
        }

        $payload = $this->buildAuthorizedPayload($page);
        $this->validatePayload($payload);

        $payloadHash = hash('sha256', (string) json_encode($payload));
        if (! $force && $page->last_pushed_hash === $payloadHash) {
            return false;
        }

        $lock = Cache::lock("cbh:push-lock:{$websiteId}:{$page->id}", 30);
        if (! $lock->get()) {
            return false;
        }

        $log = CodeBaseHubSyncLog::create([
            'central_website_id' => $websiteId,
            'direction' => 'push',
            'scope' => 'page',
            'status' => 'running',
            'summary' => [
                'page_id' => $page->id,
                'central_page_id' => $page->central_page_id,
                'slug' => $page->slug,
            ],
            'started_at' => now(),
        ]);

        try {
            $response = $this->client->pushPage($websiteId, $payload);

            $page->forceFill([
                'last_pushed_at' => now(),
                'last_pushed_hash' => $payloadHash,
            ])->saveQuietly();

            $log->update([
                'status' => 'success',
                'summary' => [
                    'page_id' => $page->id,
                    'central_page_id' => $page->central_page_id,
                    'slug' => $page->slug,
                    'remote_ack' => $response['message'] ?? 'ok',
                ],
                'completed_at' => now(),
            ]);

            return true;
        } catch (Throwable $e) {
            $safeError = $this->client->redactSecrets($e->getMessage());

            $log->update([
                'status' => 'failed',
                'error_message' => $safeError,
                'completed_at' => now(),
            ]);

            Log::warning('CodeBaseHub tenant-to-central push sync failed.', [
                'website_id' => $websiteId,
                'central_page_id' => $page->central_page_id,
                'error' => $safeError,
            ]);

            throw $e;
        } finally {
            $lock->release();
        }
    }

    /**
     * Determine whether the page has unsynchronized local edits that warrant a push.
     */
    protected function hasPendingLocalChanges(Page $page): bool
    {
        if ($page->local_modified_at === null) {
            return false;
        }

        if ($page->last_pushed_at !== null && $page->local_modified_at->lte($page->last_pushed_at)) {
            return false;
        }

        return true;
    }

    /**
     * Build the strict field-ownership payload allowed for Vocabot-to-CodeBaseHub updates.
     *
     * @return array<string, mixed>
     */
    protected function buildAuthorizedPayload(Page $page): array
    {
        $page->loadMissing('sections');

        $sections = $page->sections->map(static function ($section): array {
            return [
                'central_section_id' => $section->central_section_id,
                'section_name' => $section->section_name,
                'section_type' => $section->section_type,
                'sort_order' => $section->sort_order,
                'is_visible' => (bool) $section->is_visible,
                'content' => $section->content ?? [],
            ];
        })->values()->all();

        return [
            'central_page_id' => $page->central_page_id,
            'slug' => $page->slug,
            'title' => $page->title,
            'description' => $page->description,
            'content' => $page->content,
            'seo_title' => $page->seo_title,
            'seo_description' => $page->seo_description,
            'canonical_url' => $page->canonical_url,
            'robots' => $page->robots,
            'og_title' => $page->og_title,
            'og_description' => $page->og_description,
            'og_image' => $page->og_image,
            'sections' => $sections,
            'sync_origin' => 'vocabot',
        ];
    }

    /**
     * Validate outbound payload before transmitting to CodeBaseHub.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function validatePayload(array $payload): void
    {
        $validator = Validator::make($payload, [
            'central_page_id' => ['required', 'integer', 'min:1'],
            'slug' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:1000'],
            'canonical_url' => ['nullable', 'string', 'max:2048'],
            'robots' => ['nullable', 'string', 'max:255'],
            'sections' => ['array'],
        ]);

        if ($validator->fails()) {
            throw new CodeBaseHubException('Invalid page push payload: '.$validator->errors()->first());
        }
    }
}
