<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Vocabot MySQL DB - Pages ===\n";
$pages = \DB::table('pages')->get(['id','title','slug','status','is_homepage','central_page_id'])->toArray();
echo json_encode($pages, JSON_PRETTY_PRINT)."\n";

echo "\n=== Vocabot MySQL DB - Page Sections ===\n";
$sections = \DB::table('page_sections')->get(['id','page_id','section_name','section_type','status'])->toArray();
echo json_encode($sections, JSON_PRETTY_PRINT)."\n";

echo "\n=== Vocabot MySQL DB - Pages with sections_data ===\n";
$pages2 = \DB::table('pages')->get(['id','slug','sections_data'])->toArray();
foreach ($pages2 as $p) {
    echo "Page {$p->id} ({$p->slug}): sections_data = ".($p->sections_data ? substr($p->sections_data, 0, 200) : 'NULL')."\n";
}
