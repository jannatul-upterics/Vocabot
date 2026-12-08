<?php

return [
    /*
    |--------------------------------------------------------------------------
    | CodeBaseHub Tenant Integration Toggle
    |--------------------------------------------------------------------------
    */
    'enabled' => filter_var(env('CODEBASEHUB_ENABLED', true), FILTER_VALIDATE_BOOL),

    /*
    |--------------------------------------------------------------------------
    | Central Platform Connection & Website Identification
    |--------------------------------------------------------------------------
    */
    'base_url' => rtrim((string) env('CODEBASEHUB_BASE_URL', env('CODEBASEHUB_API_URL', '')), '/'),
    'website_id' => (int) env('CODEBASEHUB_WEBSITE_ID', 0),
    'website_domain' => (string) env('CODEBASEHUB_WEBSITE_DOMAIN', ''),
    'api_token' => (string) env('CODEBASEHUB_API_TOKEN', ''),

    /*
    |--------------------------------------------------------------------------
    | Synchronization & HTTP Client Settings
    |--------------------------------------------------------------------------
    */
    'sync_timeout' => (int) env('CODEBASEHUB_SYNC_TIMEOUT', env('CODEBASEHUB_API_TIMEOUT', 30)),
    'cache_ttl' => (int) env('CODEBASEHUB_CACHE_TTL', 300),
    'retry_times' => (int) env('CODEBASEHUB_RETRY_TIMES', 2),
    'retry_sleep_ms' => (int) env('CODEBASEHUB_RETRY_SLEEP_MS', 200),
    'schedule_enabled' => filter_var(env('CODEBASEHUB_SCHEDULE_ENABLED', false), FILTER_VALIDATE_BOOL),

    /*
    |--------------------------------------------------------------------------
    | Media Synchronization Storage
    |--------------------------------------------------------------------------
    */
    'media_disk' => (string) env('CODEBASEHUB_MEDIA_DISK', 'public'),
    'media_directory' => (string) env('CODEBASEHUB_MEDIA_DIR', 'codebasehub'),
    'download_media' => filter_var(env('CODEBASEHUB_DOWNLOAD_MEDIA', true), FILTER_VALIDATE_BOOL),
    'max_media_bytes' => (int) env('CODEBASEHUB_MAX_MEDIA_BYTES', 10 * 1024 * 1024),

    /*
    |--------------------------------------------------------------------------
    | Protected Application Slugs (Never Overridden by Central CMS Pages)
    |--------------------------------------------------------------------------
    */
    'reserved_slugs' => [
        'contact',
        'admin',
        'api',
        'up',
        'login',
        'logout',
        'register',
        'dashboard',
        'vocabot',
        'sectors',
        'policies',
        'codebasehub',
    ],
];
