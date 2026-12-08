<?php

namespace App\Services\CodeBaseHub;

use App\Models\MediaAsset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaSyncService
{
    public function __construct(
        protected CodeBaseHubClient $client,
        protected CacheInvalidationService $cacheInvalidation,
    ) {}

    /**
     * Synchronize all media items reported by CodeBaseHub's media endpoint.
     *
     * @return array{synced: int, downloaded: int, skipped: int}
     */
    public function sync(?int $websiteId = null): array
    {
        $resolvedWebsiteId = $this->resolveWebsiteId($websiteId);
        $items = $this->client->getMedia();

        $synced = 0;
        $downloaded = 0;
        $skipped = 0;

        foreach ($items as $item) {
            if (! is_array($item)) {
                $skipped++;

                continue;
            }

            $result = $this->syncItem($resolvedWebsiteId, $item);
            if ($result['asset'] !== null) {
                $synced++;
                if ($result['downloaded']) {
                    $downloaded++;
                }
            } else {
                $skipped++;
            }
        }

        $this->cacheInvalidation->invalidateWebsite($resolvedWebsiteId, 'media');

        return [
            'synced' => $synced,
            'downloaded' => $downloaded,
            'skipped' => $skipped,
        ];
    }

    /**
     * Synchronize a single media item or URL reference discovered in site, theme, or page payloads.
     *
     * @param  array<string, mixed>  $item
     * @return array{asset: MediaAsset|null, downloaded: bool}
     */
    public function syncItem(int $websiteId, array $item, ?string $collection = null): array
    {
        $remoteUrl = trim((string) ($item['url'] ?? $item['remote_url'] ?? $item['src'] ?? ''));
        if ($remoteUrl === '') {
            return ['asset' => null, 'downloaded' => false];
        }

        $centralMediaId = isset($item['id']) && is_numeric($item['id'])
            ? (int) $item['id']
            : (isset($item['central_media_id']) && is_numeric($item['central_media_id']) ? (int) $item['central_media_id'] : null);

        $urlHash = hash('sha256', $remoteUrl);
        $checksum = isset($item['checksum']) ? (string) $item['checksum'] : null;

        $existing = $this->findExisting($websiteId, $centralMediaId, $urlHash);
        $disk = (string) config('codebasehub.media_disk', 'public');

        $needsDownload = (bool) config('codebasehub.download_media', true)
            && $this->shouldDownload($existing, $remoteUrl, $checksum, $disk);

        $oldLocalPath = $existing?->local_path;
        $newLocalPath = $existing?->local_path;
        $mimeType = $item['mime_type'] ?? $existing?->mime_type;
        $size = isset($item['size']) && is_numeric($item['size']) ? (int) $item['size'] : $existing?->size;
        $downloaded = false;

        $fileName = $this->resolveFileName($item, $remoteUrl);

        if ($needsDownload) {
            $binary = $this->client->downloadBinary($remoteUrl);
            if ($binary !== null) {
                $directory = trim((string) config('codebasehub.media_directory', 'codebasehub'), '/');
                $targetPath = $directory.'/'.$websiteId.'/'.($centralMediaId ? $centralMediaId.'-' : substr($urlHash, 0, 12).'-').$fileName;

                Storage::disk($disk)->put($targetPath, $binary['body']);

                $newLocalPath = $targetPath;
                $mimeType = $binary['content_type'] ?: $mimeType;
                $size = $binary['size'];
                $checksum = $checksum ?: hash('sha256', $binary['body']);
                $downloaded = true;
            } elseif ($existing !== null && $existing->remote_url !== $remoteUrl) {
                $newLocalPath = null;
            }
        }

        $asset = DB::transaction(function () use (
            $existing,
            $websiteId,
            $centralMediaId,
            $collection,
            $item,
            $fileName,
            $mimeType,
            $size,
            $remoteUrl,
            $urlHash,
            $newLocalPath,
            $checksum
        ): MediaAsset {
            $attributes = [
                'central_website_id' => $websiteId,
                'central_media_id' => $centralMediaId ?? $existing?->central_media_id,
                'collection' => $collection ?? ($item['collection'] ?? $existing?->collection),
                'file_name' => $fileName,
                'original_name' => $item['original_name'] ?? $item['name'] ?? $existing?->original_name ?? $fileName,
                'mime_type' => $mimeType,
                'size' => $size,
                'remote_url' => $remoteUrl,
                'remote_url_hash' => $urlHash,
                'local_path' => $newLocalPath,
                'checksum' => $checksum,
                'alt_text' => $item['alt_text'] ?? $item['alt'] ?? $existing?->alt_text,
                'caption' => $item['caption'] ?? $existing?->caption,
                'metadata' => is_array($item['metadata'] ?? null) ? $item['metadata'] : ($existing?->metadata ?? []),
                'source' => 'codebasehub',
                'synced_at' => now(),
            ];

            if ($existing !== null) {
                $existing->update($attributes);

                return $existing->fresh();
            }

            return MediaAsset::create($attributes);
        });

        if ($downloaded && $oldLocalPath !== null && $oldLocalPath !== $newLocalPath) {
            $this->deleteLocalFileIfUnused($oldLocalPath, $asset->id, $disk);
        }

        return ['asset' => $asset, 'downloaded' => $downloaded];
    }

    /**
     * Convenience helper to sync a raw URL (or media array) and return the persisted MediaAsset.
     *
     * @param  string|array<string, mixed>|null  $media
     */
    public function syncFromMixed(int $websiteId, string|array|null $media, ?string $collection = null): ?MediaAsset
    {
        if ($media === null || $media === '') {
            return null;
        }

        $payload = is_array($media) ? $media : ['url' => $media];

        return $this->syncItem($websiteId, $payload, $collection)['asset'];
    }

    /**
     * Resolve a public URL for a central URL or media reference using local synced assets when present.
     */
    public function resolvePublicUrl(int $websiteId, ?string $urlOrPath): ?string
    {
        if ($urlOrPath === null || trim($urlOrPath) === '') {
            return null;
        }

        $trimmed = trim($urlOrPath);
        $urlHash = hash('sha256', $trimmed);

        $asset = MediaAsset::query()
            ->where('central_website_id', $websiteId)
            ->where('remote_url_hash', $urlHash)
            ->first();

        if ($asset !== null) {
            return $asset->public_url;
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $trimmed;
        }

        $cleanPath = ltrim($trimmed, '/');
        if (file_exists(public_path($cleanPath))) {
            return asset($cleanPath);
        }

        return null;
    }

    /**
     * Find an existing asset by central_media_id or remote_url_hash without duplicating records.
     */
    protected function findExisting(int $websiteId, ?int $centralMediaId, string $urlHash): ?MediaAsset
    {
        if ($centralMediaId !== null) {
            $byId = MediaAsset::query()
                ->where('central_website_id', $websiteId)
                ->where('central_media_id', $centralMediaId)
                ->first();

            if ($byId !== null) {
                return $byId;
            }
        }

        return MediaAsset::query()
            ->where('central_website_id', $websiteId)
            ->where('remote_url_hash', $urlHash)
            ->first();
    }

    /**
     * Determine whether remote media needs to be downloaded.
     */
    protected function shouldDownload(?MediaAsset $existing, string $remoteUrl, ?string $checksum, string $disk): bool
    {
        $scheme = strtolower((string) parse_url($remoteUrl, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        if ($existing === null) {
            return true;
        }

        if (empty($existing->local_path) || ! Storage::disk($disk)->exists($existing->local_path)) {
            return true;
        }

        if ($existing->remote_url !== $remoteUrl) {
            return true;
        }

        if ($checksum !== null && $existing->checksum !== $checksum) {
            return true;
        }

        return false;
    }

    /**
     * Delete an old local file only if no other MediaAsset still references it.
     */
    protected function deleteLocalFileIfUnused(string $localPath, int $excludeAssetId, string $disk): void
    {
        $stillInUse = MediaAsset::query()
            ->where('id', '!=', $excludeAssetId)
            ->where('local_path', $localPath)
            ->exists();

        if (! $stillInUse && Storage::disk($disk)->exists($localPath)) {
            Storage::disk($disk)->delete($localPath);
        }
    }

    /**
     * Resolve a sanitized filename from central metadata or URL path.
     *
     * @param  array<string, mixed>  $item
     */
    protected function resolveFileName(array $item, string $remoteUrl): string
    {
        $candidate = (string) ($item['file_name'] ?? $item['original_name'] ?? '');
        if ($candidate === '') {
            $path = (string) parse_url($remoteUrl, PHP_URL_PATH);
            $candidate = basename($path);
        }

        $sanitized = preg_replace('/[^A-Za-z0-9._-]/', '-', $candidate) ?? 'asset';
        $sanitized = trim($sanitized, '.-');

        return $sanitized !== '' ? $sanitized : Str::random(12);
    }

    protected function resolveWebsiteId(?int $websiteId): int
    {
        $resolved = $websiteId ?? (int) config('codebasehub.website_id', 0);
        if ($resolved <= 0) {
            throw new CodeBaseHubConfigurationException('CodeBaseHub website ID is not configured.');
        }

        return $resolved;
    }
}
