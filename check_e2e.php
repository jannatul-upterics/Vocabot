<?php
// Bootstrap Vocabot
define('LARAVEL_START', microtime(true));
require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Page;

$slug = 'e2e-test-final';
$page = Page::where('slug', $slug)->first();

if ($page) {
    echo "FOUND in vocabot.pages: ID={$page->id}, title={$page->title}, status={$page->status}" . PHP_EOL;
    $sections = $page->sections()->count();
    echo "Sections: {$sections}" . PHP_EOL;
} else {
    echo "NOT FOUND: slug={$slug} not in vocabot.pages" . PHP_EOL;
}

// Try the URL
$url = "http://127.0.0.1:8001/{$slug}";
echo "Testing: {$url}" . PHP_EOL;
$ctx = stream_context_create(['http' => ['timeout' => 10, 'ignore_errors' => true]]);
$html = @file_get_contents($url, false, $ctx);
preg_match('/HTTP\/\S+ (\d+)/', $http_response_header[0] ?? '', $m);
$status = (int)($m[1] ?? 0);
echo "HTTP Status: {$status}" . PHP_EOL;
if ($status === 200) {
    echo "Title in page: " . (str_contains($html, 'E2E Sync Test Page') ? 'FOUND' : 'NOT FOUND') . PHP_EOL;
    echo "Content in page: " . (str_contains($html, 'Synced from CodeBaseHub') ? 'FOUND' : 'NOT FOUND') . PHP_EOL;
    echo "CTA heading: " . (str_contains($html, 'Get Started Today') ? 'FOUND' : 'NOT FOUND') . PHP_EOL;
}
