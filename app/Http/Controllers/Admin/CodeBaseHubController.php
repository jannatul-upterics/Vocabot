<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SyncCodeBaseHubJob;
use App\Services\CodeBaseHub\CodeBaseHubSyncManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CodeBaseHubController extends Controller
{
    public function __construct(
        protected CodeBaseHubSyncManager $syncManager,
    ) {}

    /**
     * Display CodeBaseHub integration health, status, and manual sync controls.
     */
    public function index(): View
    {
        return view('admin.codebasehub', [
            'status' => $this->syncManager->getStatus(),
        ]);
    }

    /**
     * Trigger a manual synchronization from CodeBaseHub.
     */
    public function sync(Request $request): RedirectResponse
    {
        $scope = (string) $request->input('scope', 'full');
        if (! in_array($scope, ['full', 'site', 'theme', 'settings', 'media', 'pages'], true)) {
            $scope = 'full';
        }

        if ($request->boolean('queue')) {
            SyncCodeBaseHubJob::dispatch(null, $scope);

            return redirect()
                ->route('admin.codebasehub.index')
                ->with('status_message', 'Synchronization job queued.');
        }

        $log = $this->syncManager->syncAll(null, $scope);

        $message = match ($log->status) {
            'success' => 'CodeBaseHub synchronization completed successfully.',
            'partial' => 'CodeBaseHub synchronization completed with partial errors.',
            default => 'CodeBaseHub synchronization failed.',
        };

        return redirect()
            ->route('admin.codebasehub.index')
            ->with('status_message', $message);
    }
}
