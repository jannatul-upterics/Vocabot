<?php

namespace App\Jobs;

use App\Models\Page;
use App\Services\CodeBaseHub\PagePushService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PushPageToCodeBaseHubJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(
        public int $pageId,
        public bool $force = false,
    ) {}

    public function handle(PagePushService $pushService): void
    {
        $page = Page::find($this->pageId);
        if ($page === null) {
            return;
        }

        $pushService->pushPage($page, $this->force);
    }
}
