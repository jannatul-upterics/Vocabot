<?php

namespace App\Observers;

use App\Models\Page;
use App\Services\PageSyncService;

class PageObserver
{
    public function created(Page $page): void
    {
        if (PageSyncService::isSyncing() || ($page->source === 'codebasehub' && (int) $page->central_website_id > 0)) {
            return;
        }

        app(PageSyncService::class)->syncToCodeBaseHub($page, 'save');
    }

    public function updated(Page $page): void
    {
        if (PageSyncService::isSyncing() || ($page->source === 'codebasehub' && (int) $page->central_website_id > 0)) {
            return;
        }

        app(PageSyncService::class)->syncToCodeBaseHub($page, 'save');
    }

    public function deleted(Page $page): void
    {
        if (PageSyncService::isSyncing() || ($page->source === 'codebasehub' && (int) $page->central_website_id > 0)) {
            return;
        }

        app(PageSyncService::class)->syncToCodeBaseHub($page, 'delete');
    }
}
