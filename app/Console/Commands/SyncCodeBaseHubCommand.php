<?php

namespace App\Console\Commands;

use App\Jobs\SyncCodeBaseHubJob;
use App\Services\CodeBaseHub\CodeBaseHubSyncManager;
use Illuminate\Console\Command;

class SyncCodeBaseHubCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'codebasehub:sync
        {--website-id= : Override the central CodeBaseHub website ID}
        {--scope=full : Sync scope: full, site, theme, settings, media, or pages}
        {--queue : Dispatch synchronization to the background queue}
        {--status : Display current synchronization status without pulling}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchronize site, theme, settings, media, and pages from CodeBaseHub';

    /**
     * Execute the console command.
     */
    public function handle(CodeBaseHubSyncManager $syncManager): int
    {
        $websiteIdOption = $this->option('website-id');
        $websiteId = is_numeric($websiteIdOption) && (int) $websiteIdOption > 0
            ? (int) $websiteIdOption
            : null;

        if ((bool) $this->option('status')) {
            $status = $syncManager->getStatus($websiteId);
            $this->table(
                ['Property', 'Value'],
                [
                    ['Enabled', $status['enabled'] ? 'Yes' : 'No'],
                    ['Configured', $status['configured'] ? 'Yes' : 'No'],
                    ['Website ID', (string) $status['website_id']],
                    ['Connection Status', $status['connection_status']],
                    ['Current Status', $status['current_status']],
                    ['Last Successful Sync', (string) ($status['last_successful_sync'] ?? 'Never')],
                    ['Last Attempted Sync', (string) ($status['last_attempted_sync'] ?? 'Never')],
                    ['Last Error', (string) ($status['last_error'] ?? 'None')],
                    ['Published Pages', (string) $status['counts']['published_pages']],
                ]
            );

            return self::SUCCESS;
        }

        $scope = (string) ($this->option('scope') ?: 'full');
        $allowedScopes = ['full', 'site', 'theme', 'settings', 'media', 'pages'];
        if (! in_array($scope, $allowedScopes, true)) {
            $this->error("Invalid scope '{$scope}'. Allowed: ".implode(', ', $allowedScopes));

            return self::INVALID;
        }

        if ((bool) $this->option('queue')) {
            SyncCodeBaseHubJob::dispatch($websiteId, $scope);
            $this->info("CodeBaseHub synchronization ({$scope}) dispatched to queue.");

            return self::SUCCESS;
        }

        $log = $syncManager->syncAll($websiteId, $scope);

        $this->info("CodeBaseHub sync finished with status: {$log->status}");

        if ($log->error_message) {
            $this->warn("Errors: {$log->error_message}");
        }

        return $log->status === 'failed' ? self::FAILURE : self::SUCCESS;
    }
}
