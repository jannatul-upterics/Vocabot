<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Vocabot Pages ===\n";
$pages = DB::table('pages')->get(['id','title','slug','status','is_homepage','central_page_id'])->toArray();
echo json_encode($pages, JSON_PRETTY_PRINT)."\n";

echo "\n=== Vocabot Page Sections ===\n";
$sections = DB::table('page_sections')->get(['id','page_id','section_name','section_type','status'])->toArray();
echo json_encode($sections, JSON_PRETTY_PRINT)."\n";

echo "\n=== Migration Status ===\n";
$migrations = DB::table('migrations')->orderBy('id')->get(['migration','batch'])->toArray();
echo json_encode($migrations, JSON_PRETTY_PRINT)."\n";
