<?php

$loader = require __DIR__.'/../vendor/autoload.php';
if ($loader instanceof \Composer\Autoload\ClassLoader) {
    $appDir = __DIR__.'/app';
    if (is_dir($appDir)) {
        $classMap = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($appDir));
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $subPath = substr($file->getPathname(), strlen($appDir) + 1);
                $className = 'App\\'.str_replace(['/', '\\', '.php'], ['\\', '\\', ''], $subPath);
                $classMap[$className] = $file->getPathname();
            }
        }
        $loader->addClassMap($classMap);
        $loader->setPsr4('App\\', [$appDir]);
    }
}
$app = require __DIR__.'/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Http\Controllers\PageController;
use App\Models\Page;
use App\Services\TenantResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

echo "======================================================\n";
echo "   VOCABOT DYNAMIC PAGE LOADING VERIFICATION TEST      \n";
echo "======================================================\n\n";

$passCount = 0;
$failCount = 0;

function assertCondition(bool $condition, string $message): void {
    global $passCount, $failCount;
    if ($condition) {
        echo "[PASS] {$message}\n";
        $passCount++;
    } else {
        echo "[FAIL] {$message}\n";
        $failCount++;
    }
}

// -------------------------------------------------------------
// Test 1: Verify TenantResolver resolves Vocabot website_id
// -------------------------------------------------------------
echo "--- Test 1: Website ID Resolution ---\n";
$resolver = app(TenantResolver::class);
$websiteId = $resolver->getWebsiteId();
echo "Resolved Website ID: {$websiteId}\n";
assertCondition($websiteId === 1, "TenantResolver resolves website_id = 1 for Vocabot");

$website = DB::connection('codebasehub')->table('websites')->where('id', $websiteId)->first();
assertCondition($website && $website->website_name === 'Vocabot', "Website record in CodeBaseHub matches 'Vocabot'");

// -------------------------------------------------------------
// Test 2: Verify CodeBaseHub has all 7 pages for website_id = 1
// -------------------------------------------------------------
echo "\n--- Test 2: CodeBaseHub Central Database Pages ---\n";
$cbhPages = DB::connection('codebasehub')->table('pages')
    ->where('website_id', $websiteId)
    ->get();
echo "Found " . $cbhPages->count() . " pages for website_id = 1 in CodeBaseHub\n";
assertCondition($cbhPages->count() >= 7, "CodeBaseHub contains at least 7 pages for Vocabot");

$homePage = $cbhPages->firstWhere('slug', 'home');
assertCondition($homePage !== null, "Home page exists in CodeBaseHub");
assertCondition($homePage && (int)$homePage->is_homepage === 1, "Home page has is_homepage = 1");
assertCondition($homePage && str_contains($homePage->title, 'Vocabot'), "Home page has correct Vocabot title");

// -------------------------------------------------------------
// Test 3: Load Home Page dynamically using HTTP Kernel
// -------------------------------------------------------------
echo "\n--- Test 3: Dynamic Loading of Home Page ---\n";
$request = Request::create('/', 'GET');
$response = $app->handle($request);

assertCondition($response->getStatusCode() === 200, "Home page responds with HTTP 200");
$content = $response->getContent();
assertCondition(str_contains($content, 'Vocabot') || str_contains($content, 'Turn Every Call Into'), "Home page renders Vocabot content");
assertCondition(str_contains($content, 'css/vocabot.css'), "Home page loads Vocabot stylesheet");
assertCondition(str_contains($content, '<section class="hero'), "Home page renders hero section");

// -------------------------------------------------------------
// Test 4: Load Core Pages dynamically using their slugs
// -------------------------------------------------------------
echo "\n--- Test 4: Dynamic Loading of Existing Vocabot Pages ---\n";
$coreSlugs = [
    'product' => 'Product',
    'how-it-works' => 'How It Works',
    'solutions' => 'Solutions',
    'integrations' => 'Integrations',
    'contact' => 'Contact',
    'policy' => 'Privacy Policy',
];

foreach ($coreSlugs as $slug => $label) {
    $req = Request::create("/{$slug}", 'GET');
    $res = $app->handle($req);
    $html = $res->getContent();
    
    assertCondition($res->getStatusCode() === 200, "Page '/{$slug}' ({$label}) responds with HTTP 200");
    assertCondition(strlen($html) > 500, "Page '/{$slug}' returned substantial HTML content (" . strlen($html) . " bytes)");
}

// -------------------------------------------------------------
// Test 5: Dynamic Page created in CodeBaseHub without Vocabot duplicate
// -------------------------------------------------------------
echo "\n--- Test 5: Dynamic New Page in CodeBaseHub (No local duplicate) ---\n";
$testSlug = 'dynamic-promo-' . time();
$cbhNewPageId = DB::connection('codebasehub')->table('pages')->insertGetId([
    'website_id' => 1,
    'title' => 'Special Dynamic Promo 2026',
    'slug' => $testSlug,
    'page_type' => 'standard',
    'is_homepage' => 0,
    'status' => 1,
    'content' => 'Exclusive promotional offer loaded live from CodeBaseHub central database.',
    'meta_title' => 'Special Dynamic Promo 2026 | Vocabot',
    'meta_description' => 'Dynamic promo description from CodeBaseHub.',
    'canonical_url' => "/{$testSlug}",
    'created_at' => now(),
    'updated_at' => now(),
]);

DB::connection('codebasehub')->table('page_sections')->insert([
    'page_id' => $cbhNewPageId,
    'section_name' => 'cta',
    'section_type' => 'cta',
    'content' => json_encode([
        'heading' => 'Claim Your Exclusive Discount Now',
        'subheading' => 'Limited time voice automation package.',
        'button_text' => 'Get Started',
        'button_url' => '/contact',
    ]),
    'sort_order' => 1,
    'status' => 1,
    'created_at' => now(),
    'updated_at' => now(),
]);

$req = Request::create("/{$testSlug}", 'GET');
$res = $app->handle($req);
assertCondition($res->getStatusCode() === 200, "Newly created dynamic page responds with HTTP 200");
$html = $res->getContent();
assertCondition(str_contains($html, 'Special Dynamic Promo 2026'), "Dynamic page renders title from CodeBaseHub");
assertCondition(str_contains($html, 'Claim Your Exclusive Discount Now'), "Dynamic page renders CTA section from CodeBaseHub");

// Check Requirement 7: Do not create duplicate page records inside Vocabot database
$existsInVocabotDb = DB::connection('mysql')->table('pages')->where('slug', $testSlug)->exists();
assertCondition(!$existsInVocabotDb, "NO duplicate page record was created inside Vocabot local database");

// -------------------------------------------------------------
// Test 6: Multi-tenant Isolation (website_id protection)
// -------------------------------------------------------------
echo "\n--- Test 6: Multi-tenant Isolation (website_id scoping) ---\n";
$otherWebsiteSlug = 'other-site-exclusive-' . time();
$otherPageId = DB::connection('codebasehub')->table('pages')->insertGetId([
    'website_id' => 2, // Different website (Template)
    'title' => 'Other Website Secret Page',
    'slug' => $otherWebsiteSlug,
    'page_type' => 'standard',
    'is_homepage' => 0,
    'status' => 1,
    'created_at' => now(),
    'updated_at' => now(),
]);

$req = Request::create("/{$otherWebsiteSlug}", 'GET');
$res = $app->handle($req);
assertCondition($res->getStatusCode() === 404, "Page belonging to website_id = 2 returns 404 on Vocabot (website_id = 1)");

// -------------------------------------------------------------
// Test 7: Status 0 (Inactive/Draft) Page returns 404
// -------------------------------------------------------------
echo "\n--- Test 7: Inactive / Draft Status Handling ---\n";
$draftSlug = 'draft-page-' . time();
$draftPageId = DB::connection('codebasehub')->table('pages')->insertGetId([
    'website_id' => 1,
    'title' => 'Draft Unreleased Feature',
    'slug' => $draftSlug,
    'page_type' => 'standard',
    'status' => 0, // Inactive / Draft
    'created_at' => now(),
    'updated_at' => now(),
]);

$req = Request::create("/{$draftSlug}", 'GET');
$res = $app->handle($req);
assertCondition($res->getStatusCode() === 404, "Page with status = 0 (draft) returns 404 on frontend");

// -------------------------------------------------------------
// Cleanup temporary test records in CodeBaseHub
// -------------------------------------------------------------
DB::connection('codebasehub')->table('page_sections')->where('page_id', $cbhNewPageId)->delete();
DB::connection('codebasehub')->table('pages')->whereIn('id', [$cbhNewPageId, $otherPageId, $draftPageId])->delete();
echo "\nCleaned up temporary test records in CodeBaseHub.\n";

// -------------------------------------------------------------
// Summary
// -------------------------------------------------------------
echo "\n======================================================\n";
echo "TEST RESULTS: {$passCount} PASSED, {$failCount} FAILED\n";
echo "======================================================\n";

if ($failCount > 0) {
    exit(1);
}
