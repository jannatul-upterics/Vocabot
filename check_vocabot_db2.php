<?php

// Use a different path for autoload
$basePath = __DIR__;
$vendorPath = $basePath.'/../vendor/autoload.php';
if (!file_exists($vendorPath)) {
    // Fallback to CodeBaseHub vendor
    $vendorPath = __DIR__.'/../../vendor/autoload.php';
}
require $vendorPath;

$app = require __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Default DB Connection ===\n";
echo \DB::connection()->getDatabaseName()."\n";
echo "Driver: ".\DB::connection()->getDriverName()."\n";
echo "Config DB: ".config('database.default')."\n";
echo "DB_DATABASE env: ".env('DB_DATABASE')."\n";

echo "\n=== Vocabot Pages ===\n";
$pages = \DB::table('pages')->get(['id','title','slug','status','is_homepage'])->toArray();
echo json_encode($pages, JSON_PRETTY_PRINT)."\n";
