<?php

namespace App\Services\CodeBaseHub;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class CodeBaseHubClient
{
    protected bool $enabled;

    protected string $baseUrl;

    protected int $websiteId;

    protected string $websiteDomain;

    protected string $apiToken;

    protected int $timeout;

    protected int $retryTimes;

    protected int $retrySleepMs;

    protected ?int $lastStatusCode = null;

    public function __construct()
    {
        $this->enabled = (bool) config('codebasehub.enabled', true);
        $this->baseUrl = rtrim((string) config('codebasehub.base_url', ''), '/');
        $this->websiteId = (int) config('codebasehub.website_id', 0);
        $this->websiteDomain = (string) config('codebasehub.website_domain', '');
        $this->apiToken = (string) config('codebasehub.api_token', '');
        $this->timeout = max(1, (int) config('codebasehub.sync_timeout', 30));
        $this->retryTimes = max(0, (int) config('codebasehub.retry_times', 2));
        $this->retrySleepMs = max(0, (int) config('codebasehub.retry_sleep_ms', 200));
    }

    /**
     * Determine whether the integration is enabled.
     */
    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    /**
     * Determine whether required credentials and endpoints are configured.
     */
    public function isConfigured(): bool
    {
        return $this->baseUrl !== ''
            && $this->apiToken !== ''
            && ($this->websiteId > 0 || $this->websiteDomain !== '');
    }

    /**
     * Get the configured central website ID.
     */
    public function getWebsiteId(): int
    {
        return $this->websiteId;
    }

    /**
     * Get the HTTP status code of the last completed API call.
     */
    public function getLastStatusCode(): ?int
    {
        return $this->lastStatusCode;
    }

    /**
     * Retrieve site configuration from CodeBaseHub.
     *
     * @return array<string, mixed>
     */
    public function getSite(): array
    {
        return $this->getJson('api/v1/site') ?? [];
    }

    /**
     * Retrieve theme configuration from CodeBaseHub.
     *
     * @return array<string, mixed>
     */
    public function getTheme(): array
    {
        return $this->getJson('api/v1/theme') ?? [];
    }

    /**
     * Retrieve public website settings from CodeBaseHub.
     *
     * @return array<int|string, mixed>
     */
    public function getSettings(): array
    {
        return $this->getJson('api/v1/settings') ?? [];
    }

    /**
     * Retrieve all published pages from CodeBaseHub.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getPages(): array
    {
        $data = $this->getJson('api/v1/pages');

        return is_array($data) ? $data : [];
    }

    /**
     * Retrieve the published homepage from CodeBaseHub.
     *
     * @return array<string, mixed>|null
     */
    public function getHomepage(): ?array
    {
        return $this->getJson('api/v1/pages/homepage', allowNotFound: true);
    }

    /**
     * Retrieve a single published page by slug from CodeBaseHub.
     *
     * @return array<string, mixed>|null
     */
    public function getPage(string $slug): ?array
    {
        $normalized = ltrim($slug, '/');

        return $this->getJson('api/v1/pages/'.$normalized, allowNotFound: true);
    }

    /**
     * Retrieve public media entries from CodeBaseHub.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getMedia(): array
    {
        $data = $this->getJson('api/v1/media', allowNotFound: true);

        return is_array($data) ? $data : [];
    }

    /**
     * Push a tenant-updated page payload back to CodeBaseHub.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function pushPage(int $websiteId, array $payload): array
    {
        $this->assertReady();

        if ($websiteId <= 0) {
            throw new CodeBaseHubConfigurationException('Invalid CodeBaseHub website ID for push synchronization.');
        }

        $endpoint = 'api/websites/'.$websiteId.'/sync-page';
        $url = $this->buildUrl($endpoint);

        try {
            $response = $this->baseRequest(allowRetries: false)->post($url, $payload);
        } catch (ConnectionException $e) {
            $this->lastStatusCode = null;
            $this->logFailure($endpoint, null, $e->getMessage());

            throw new CodeBaseHubRequestException(
                'Unable to reach CodeBaseHub during push synchronization.',
                null,
                $e
            );
        } catch (Throwable $e) {
            $this->lastStatusCode = null;
            $this->logFailure($endpoint, null, $e->getMessage());

            throw new CodeBaseHubRequestException(
                'CodeBaseHub push request failed.',
                null,
                $e
            );
        }

        $decoded = $this->validateAndDecodeResponse($response, $endpoint);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Download remote media bytes safely using the shared HTTP client policies.
     *
     * @return array{body: string, content_type: string|null, size: int}|null
     */
    public function downloadBinary(string $url): ?array
    {
        $parsed = parse_url($url);
        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        try {
            $request = Http::timeout($this->timeout)
                ->connectTimeout(min($this->timeout, 10));

            if ($this->apiToken !== '' && $this->baseUrl !== '' && str_starts_with($url, $this->baseUrl)) {
                $request = $request->withToken($this->apiToken);
            }

            $response = $request->get($url);

            if (! $response->successful()) {
                Log::warning('CodeBaseHub media download returned non-success status.', [
                    'url_host' => $parsed['host'] ?? 'unknown',
                    'status' => $response->status(),
                ]);

                return null;
            }

            $body = $response->body();
            $maxBytes = (int) config('codebasehub.max_media_bytes', 10 * 1024 * 1024);
            if ($body === '' || strlen($body) > $maxBytes) {
                return null;
            }

            return [
                'body' => $body,
                'content_type' => $response->header('Content-Type'),
                'size' => strlen($body),
            ];
        } catch (Throwable $e) {
            Log::warning('CodeBaseHub media download failed.', [
                'url_host' => $parsed['host'] ?? 'unknown',
                'error' => $this->redactSecrets($e->getMessage()),
            ]);

            return null;
        }
    }

    /**
     * Perform an idempotent GET request with safe retries and strict JSON validation.
     *
     * @return array<int|string, mixed>|null
     */
    protected function getJson(string $endpoint, bool $allowNotFound = false): ?array
    {
        $this->assertReady();

        $url = $this->buildUrl($endpoint);

        try {
            $response = $this->baseRequest(allowRetries: true)->get($url);
        } catch (ConnectionException $e) {
            $this->lastStatusCode = null;
            $this->logFailure($endpoint, null, $e->getMessage());

            throw new CodeBaseHubRequestException(
                'CodeBaseHub API connection timed out or failed.',
                null,
                $e
            );
        } catch (Throwable $e) {
            $this->lastStatusCode = null;
            $this->logFailure($endpoint, null, $e->getMessage());

            throw new CodeBaseHubRequestException(
                'CodeBaseHub API request failed.',
                null,
                $e
            );
        }

        return $this->validateAndDecodeResponse($response, $endpoint, $allowNotFound);
    }

    /**
     * Ensure integration is enabled and minimally configured before making outbound calls.
     */
    protected function assertReady(): void
    {
        if (! $this->enabled) {
            throw new CodeBaseHubConfigurationException('CodeBaseHub integration is disabled.');
        }

        if (! $this->isConfigured()) {
            throw new CodeBaseHubConfigurationException('CodeBaseHub integration credentials or base URL are missing.');
        }
    }

    /**
     * Build a configured HTTP PendingRequest without leaking tokens in logs.
     */
    protected function baseRequest(bool $allowRetries): PendingRequest
    {
        $headers = [
            'Accept' => 'application/json',
        ];

        if ($this->websiteId > 0) {
            $headers['X-Website-ID'] = (string) $this->websiteId;
        }

        if ($this->websiteDomain !== '') {
            $headers['X-Website-Domain'] = $this->websiteDomain;
        }

        $request = Http::withToken($this->apiToken)
            ->withHeaders($headers)
            ->timeout($this->timeout)
            ->connectTimeout(min($this->timeout, 10));

        if ($allowRetries && $this->retryTimes > 0) {
            $request = $request->retry(
                times: 1 + $this->retryTimes,
                sleepMilliseconds: $this->retrySleepMs,
                when: static function (Throwable $exception): bool {
                    if ($exception instanceof ConnectionException) {
                        return true;
                    }

                    if ($exception instanceof RequestException) {
                        return $exception->response->serverError();
                    }

                    return false;
                },
                throw: false,
            );
        }

        return $request;
    }

    /**
     * Validate HTTP status and JSON body structure, returning unwrapped data.
     *
     * @return array<int|string, mixed>|null
     */
    protected function validateAndDecodeResponse(Response $response, string $endpoint, bool $allowNotFound = false): ?array
    {
        $status = $response->status();
        $this->lastStatusCode = $status;

        if ($allowNotFound && $status === 404) {
            return null;
        }

        if (in_array($status, [401, 403], true)) {
            $this->logFailure($endpoint, $status, 'Authentication or authorization rejected by CodeBaseHub.');

            throw new CodeBaseHubRequestException(
                'CodeBaseHub rejected authentication credentials.',
                $status
            );
        }

        if (! $response->successful()) {
            $this->logFailure($endpoint, $status, 'Non-success HTTP status received from CodeBaseHub.');

            throw new CodeBaseHubRequestException(
                "CodeBaseHub API returned HTTP {$status}.",
                $status
            );
        }

        $decoded = json_decode($response->body(), true);

        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            $this->logFailure($endpoint, $status, 'Malformed JSON response received from CodeBaseHub.');

            throw new CodeBaseHubRequestException(
                'CodeBaseHub API returned invalid JSON.',
                $status
            );
        }

        if (array_key_exists('success', $decoded) && $decoded['success'] === false) {
            $safeMessage = $this->redactSecrets((string) ($decoded['message'] ?? 'CodeBaseHub returned an unsuccessful response.'));
            $this->logFailure($endpoint, $status, $safeMessage);

            throw new CodeBaseHubRequestException($safeMessage, $status);
        }

        if (array_key_exists('data', $decoded) && is_array($decoded['data'])) {
            return $decoded['data'];
        }

        return $decoded;
    }

    /**
     * Construct a normalized endpoint URL.
     */
    protected function buildUrl(string $endpoint): string
    {
        return $this->baseUrl.'/'.ltrim($endpoint, '/');
    }

    /**
     * Log request failures cleanly without exposing API credentials.
     */
    protected function logFailure(string $endpoint, ?int $status, string $message): void
    {
        Log::warning('CodeBaseHub API request failed.', [
            'endpoint' => $endpoint,
            'website_id' => $this->websiteId,
            'status' => $status,
            'message' => $this->redactSecrets($message),
        ]);
    }

    /**
     * Redact any accidental token occurrences from strings before logging or throwing.
     */
    public function redactSecrets(string $text): string
    {
        if ($this->apiToken !== '') {
            $text = str_replace($this->apiToken, '[REDACTED]', $text);
        }

        return (string) preg_replace('/Bearer\s+[A-Za-z0-9\-._~+\/=]+/i', 'Bearer [REDACTED]', $text);
    }
}
