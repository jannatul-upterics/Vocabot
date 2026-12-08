<?php

namespace App\Jobs;

use App\Services\CodeBaseHub\CodeBaseHubSyncManager;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncCodeBaseHubJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public int $uniqueFor = 120;

    public function __construct(
        public ?int $websiteId = null,
        public string $scope = 'full',
    ) {}

    public function uniqueId(): string
    {
        $site = $this->websiteId ?? (int) config('codebasehub.website_id', 0);

        return "cbh-sync:{$site}:{$this->scope}";
    }

    public function handle(CodeBaseHubSyncManager $syncManager): void
    {
        $syncManager->syncAll($this->websiteId, $this->scope);
    }
}
