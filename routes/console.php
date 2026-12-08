<?php

use App\Jobs\SyncCodeBaseHubJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

if (config('codebasehub.schedule_enabled')) {
    Schedule::job(new SyncCodeBaseHubJob)
        ->hourly()
        ->withoutOverlapping();
}
