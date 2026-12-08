<?php

namespace App\Services;

use App\Services\CodeBaseHub\CodeBaseHubClient;
use Throwable;

class CodeBaseHubApiService
{
    protected CodeBaseHubClient $client;

    public function __construct(?CodeBaseHubClient $client = null)
    {
        $this->client = $client ?? app(CodeBaseHubClient::class);
    }

    public function getLastStatusCode(): ?int
    {
        return $this->client->getLastStatusCode();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getHomepage(): ?array
    {
        try {
            return $this->client->getHomepage();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getPage(string $slug): ?array
    {
        try {
            return $this->client->getPage($slug);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array<int, array<string, mixed>>|null
     */
    public function listPages(): ?array
    {
        try {
            return $this->client->getPages();
        } catch (Throwable) {
            return null;
        }
    }
}
