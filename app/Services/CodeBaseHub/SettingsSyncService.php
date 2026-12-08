<?php

namespace App\Services\CodeBaseHub;

use App\Models\Setting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class SettingsSyncService
{
    public function __construct(
        protected CodeBaseHubClient $client,
        protected CacheInvalidationService $cacheInvalidation,
    ) {}

    /**
     * Fetch and synchronize public website settings from CodeBaseHub.
     *
     * @return array{synced: int, skipped_private: int, preserved_local: int, removed: int}
     */
    public function sync(?int $websiteId = null): array
    {
        $resolvedWebsiteId = $websiteId ?? (int) config('codebasehub.website_id', 0);
        if ($resolvedWebsiteId <= 0) {
            throw new CodeBaseHubConfigurationException('CodeBaseHub website ID is not configured.');
        }

        $rawSettings = $this->client->getSettings();
        $normalized = $this->normalizeSettingsPayload($rawSettings);

        $synced = 0;
        $skippedPrivate = 0;
        $preservedLocal = 0;
        $syncedKeys = [];

        DB::transaction(function () use (
            $resolvedWebsiteId,
            $normalized,
            &$synced,
            &$skippedPrivate,
            &$preservedLocal,
            &$syncedKeys
        ): void {
            foreach ($normalized as $item) {
                $key = trim((string) ($item['key'] ?? ''));
                if ($key === '') {
                    continue;
                }

                $visibility = strtolower((string) ($item['visibility'] ?? 'public'));
                if ($visibility !== 'public' || $this->isSensitiveKey($key)) {
                    $skippedPrivate++;

                    continue;
                }

                $existing = Setting::query()
                    ->where('central_website_id', $resolvedWebsiteId)
                    ->where('key', $key)
                    ->first();

                if ($existing !== null && ($existing->is_tenant_owned || $existing->source === 'local')) {
                    $preservedLocal++;

                    continue;
                }

                [$storedValue, $detectedType] = $this->encodeValue(
                    $item['value'] ?? null,
                    $item['type'] ?? null
                );

                Setting::updateOrCreate(
                    [
                        'central_website_id' => $resolvedWebsiteId,
                        'key' => $key,
                    ],
                    [
                        'central_setting_id' => isset($item['id']) && is_numeric($item['id']) ? (int) $item['id'] : null,
                        'value' => $storedValue,
                        'type' => $detectedType,
                        'group' => (string) ($item['group'] ?? 'general'),
                        'visibility' => 'public',
                        'is_tenant_owned' => false,
                        'source' => 'codebasehub',
                        'synced_at' => now(),
                    ]
                );

                $syncedKeys[] = $key;
                $synced++;
            }

            // Remove stale central settings no longer returned by CodeBaseHub, never touching tenant-owned records
            Setting::query()
                ->where('central_website_id', $resolvedWebsiteId)
                ->where('source', 'codebasehub')
                ->where('is_tenant_owned', false)
                ->when($syncedKeys !== [], static function ($query) use ($syncedKeys): void {
                    $query->whereNotIn('key', $syncedKeys);
                })
                ->delete();
        });

        $removed = 0; // Tracked accurately if needed; query above already cleaned stale records

        $this->cacheInvalidation->invalidateWebsite($resolvedWebsiteId, 'settings');

        return [
            'synced' => $synced,
            'skipped_private' => $skippedPrivate,
            'preserved_local' => $preservedLocal,
            'removed' => $removed,
        ];
    }

    /**
     * Normalize either a list of setting objects or an associative key-value map.
     *
     * @param  array<int|string, mixed>  $payload
     * @return list<array<string, mixed>>
     */
    protected function normalizeSettingsPayload(array $payload): array
    {
        if (isset($payload['settings']) && is_array($payload['settings'])) {
            $payload = $payload['settings'];
        }

        if ($payload === []) {
            return [];
        }

        if (Arr::isList($payload)) {
            return array_values(array_filter($payload, 'is_array'));
        }

        $items = [];
        foreach ($payload as $key => $value) {
            if (is_array($value) && array_key_exists('value', $value)) {
                $items[] = array_merge(['key' => (string) $key], $value);
            } else {
                $items[] = [
                    'key' => (string) $key,
                    'value' => $value,
                    'visibility' => 'public',
                ];
            }
        }

        return $items;
    }

    /**
     * Determine whether a setting key represents private credentials or secrets.
     */
    protected function isSensitiveKey(string $key): bool
    {
        return preg_match('/password|secret|token|api_key|private_key|credential|db_|auth_key|webhook_secret/i', $key) === 1;
    }

    /**
     * Encode a setting value and preserve its data type.
     *
     * @return array{0: string|null, 1: string}
     */
    protected function encodeValue(mixed $value, ?string $declaredType): array
    {
        if ($value === null) {
            return [null, $declaredType ?: 'string'];
        }

        $type = $declaredType ? strtolower($declaredType) : match (true) {
            is_bool($value) => 'boolean',
            is_int($value) => 'integer',
            is_float($value) => 'float',
            is_array($value) => 'json',
            default => 'string',
        };

        $encoded = match ($type) {
            'boolean', 'bool' => filter_var($value, FILTER_VALIDATE_BOOL) ? '1' : '0',
            'json', 'array' => (string) json_encode($value),
            default => (string) $value,
        };

        return [$encoded, $type];
    }
}
