<?php

namespace App\Services\CodeBaseHub;

use App\Models\CodeBaseHubSiteProfile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class SiteSyncService
{
    public function __construct(
        protected CodeBaseHubClient $client,
        protected MediaSyncService $mediaSync,
        protected CacheInvalidationService $cacheInvalidation,
    ) {}

    /**
     * Fetch and synchronize public site configuration from CodeBaseHub.
     */
    public function sync(?int $websiteId = null): CodeBaseHubSiteProfile
    {
        $resolvedWebsiteId = $websiteId ?? (int) config('codebasehub.website_id', 0);
        if ($resolvedWebsiteId <= 0) {
            throw new CodeBaseHubConfigurationException('CodeBaseHub website ID is not configured.');
        }

        $payload = $this->client->getSite();
        $site = is_array($payload['site'] ?? null)
            ? $payload['site']
            : (is_array($payload['website'] ?? null) ? $payload['website'] : $payload);

        $contact = is_array($site['contact'] ?? null) ? $site['contact'] : [];
        $seoDefaults = is_array($site['seo_defaults'] ?? null)
            ? $site['seo_defaults']
            : (is_array($site['seo'] ?? null) ? $site['seo'] : []);

        $logoUrl = $this->extractUrl($site['logo_url'] ?? $site['logo'] ?? null);
        $faviconUrl = $this->extractUrl($site['favicon_url'] ?? $site['favicon'] ?? null);

        if ($logoUrl !== null) {
            $logoAsset = $this->mediaSync->syncFromMixed($resolvedWebsiteId, $site['logo'] ?? $logoUrl, 'logo');
            if ($logoAsset !== null) {
                $logoUrl = $logoAsset->remote_url;
            }
        }

        if ($faviconUrl !== null) {
            $faviconAsset = $this->mediaSync->syncFromMixed($resolvedWebsiteId, $site['favicon'] ?? $faviconUrl, 'favicon');
            if ($faviconAsset !== null) {
                $faviconUrl = $faviconAsset->remote_url;
            }
        }

        $publicConfig = $this->filterSensitiveKeys(
            is_array($site['public_settings'] ?? null)
                ? $site['public_settings']
                : (is_array($site['public_config'] ?? null) ? $site['public_config'] : [])
        );

        $profile = DB::transaction(function () use (
            $resolvedWebsiteId,
            $site,
            $contact,
            $seoDefaults,
            $logoUrl,
            $faviconUrl,
            $publicConfig
        ): CodeBaseHubSiteProfile {
            return CodeBaseHubSiteProfile::updateOrCreate(
                ['central_website_id' => $resolvedWebsiteId],
                [
                    'name' => $site['name'] ?? $site['website_name'] ?? null,
                    'domain' => $site['domain'] ?? config('codebasehub.website_domain'),
                    'description' => $site['description'] ?? null,
                    'status' => (string) ($site['status'] ?? 'active'),
                    'logo_url' => $logoUrl,
                    'favicon_url' => $faviconUrl,
                    'contact_email' => $contact['email'] ?? $site['contact_email'] ?? $site['email'] ?? null,
                    'contact_phone' => $contact['phone'] ?? $site['contact_phone'] ?? $site['phone'] ?? null,
                    'contact_address' => $contact['address'] ?? $site['contact_address'] ?? $site['address'] ?? null,
                    'business_hours' => $contact['hours'] ?? $contact['business_hours'] ?? $site['business_hours'] ?? null,
                    'social_links' => is_array($site['social_links'] ?? null) ? $site['social_links'] : [],
                    'seo_defaults' => $this->filterSensitiveKeys($seoDefaults),
                    'public_config' => $publicConfig,
                    'source' => 'codebasehub',
                    'synced_at' => now(),
                ]
            );
        });

        $this->cacheInvalidation->invalidateWebsite($resolvedWebsiteId, 'site');

        return $profile;
    }

    /**
     * Extract a string URL from a string or media object array.
     */
    protected function extractUrl(mixed $value): ?string
    {
        if (is_string($value) && trim($value) !== '') {
            return trim($value);
        }

        if (is_array($value)) {
            $url = $value['url'] ?? $value['remote_url'] ?? $value['src'] ?? null;

            return is_string($url) && trim($url) !== '' ? trim($url) : null;
        }

        return null;
    }

    /**
     * Strip sensitive credential keys from nested public configuration arrays.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function filterSensitiveKeys(array $data): array
    {
        $filtered = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && preg_match('/password|secret|token|api_key|private_key|credential|db_/i', $key) === 1) {
                continue;
            }

            if (is_array($value)) {
                $filtered[$key] = Arr::isList($value) ? $value : $this->filterSensitiveKeys($value);
            } else {
                $filtered[$key] = $value;
            }
        }

        return $filtered;
    }
}
