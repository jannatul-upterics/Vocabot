<?php

namespace App\Console\Commands;

use App\Services\PageSyncService;
use Illuminate\Console\Command;

class SyncPagesCommand extends Command
{
    protected $signature = 'vocabot:sync';

    protected $description = 'Synchronize pages, sections, and metadata between Vocabot and CodeBaseHub';

    public function handle(PageSyncService $syncService): int
    {
        $this->info('Starting page synchronization from CodeBaseHub...');
        $result = $syncService->pullFromCodeBaseHub();

        $this->info("Successfully synchronized {$result['synced']} page(s) from CodeBaseHub.");

        if (! empty($result['errors'])) {
            foreach ($result['errors'] as $err) {
                $this->error("Sync Error: {$err}");
            }

            return 1;
        }

        return 0;
    }
}
