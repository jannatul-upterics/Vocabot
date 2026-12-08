<?php

use App\Http\Controllers\Admin\CodeBaseHubController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Vocabot Web Routes (Dynamic database-driven & clean URLs)
|--------------------------------------------------------------------------
*/

// Homepage (dynamically loaded from CodeBaseHub synced pages or static Vocabot homepage)
Route::get('/', [PageController::class, 'homepage'])->name('home');

// Permanent Redirects
Route::permanentRedirect('/vocabot', '/');
Route::permanentRedirect('/sectors', '/solutions');
Route::permanentRedirect('/policies', '/policy');
Route::permanentRedirect('/privacy-policy', '/policy');

// Contact Page & Form Submission (reserved Vocabot application routes)
Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::post('/contact', [ContactController::class, 'submit'])->name('contact.submit');

/*
|--------------------------------------------------------------------------
| Admin CodeBaseHub Integration Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->prefix('admin/codebasehub')->name('admin.codebasehub.')->group(function (): void {
    Route::get('/', [CodeBaseHubController::class, 'index'])->name('index');
    Route::post('/sync', [CodeBaseHubController::class, 'sync'])->name('sync');
});

/*
|--------------------------------------------------------------------------
| Vocabot Page Management & Two-Way Sync API Routes
|--------------------------------------------------------------------------
*/
Route::prefix('api')->group(function (): void {
    Route::get('/pages', [PageController::class, 'apiIndex'])->name('api.pages.index');
    Route::post('/pages', [PageController::class, 'apiStore'])->name('api.pages.store');
    Route::get('/pages/{idOrSlug}', [PageController::class, 'apiShow'])->name('api.pages.show');
    Route::put('/pages/{idOrSlug}', [PageController::class, 'apiUpdate'])->name('api.pages.update');
    Route::delete('/pages/{idOrSlug}', [PageController::class, 'apiDestroy'])->name('api.pages.destroy');
    Route::post('/sync/page', [PageController::class, 'apiSync'])->name('api.sync.page');
});

/*
|--------------------------------------------------------------------------
| Media & Storage Asset Route
| Serves files stored via CodeBaseHub media manager or Vocabot storage
|--------------------------------------------------------------------------
*/
Route::get('/storage/{path}', function (string $path) {
    if (str_contains($path, '..')) {
        abort(400);
    }

    $candidates = [
        public_path('storage/'.$path),
        base_path('../storage/app/public/'.$path),
        base_path('../public/storage/'.$path),
    ];

    foreach ($candidates as $cand) {
        if (file_exists($cand) && is_file($cand)) {
            return response()->file($cand);
        }
    }

    abort(404);
})->where('path', '.*');

/*
|--------------------------------------------------------------------------
| Dynamic Pages Catch-all (Serves synced CodeBaseHub & static Vocabot pages)
|--------------------------------------------------------------------------
*/
Route::get('/{slug}', [PageController::class, 'show'])
    ->where('slug', '[A-Za-z0-9\-_]+')
    ->name('pages.show');
