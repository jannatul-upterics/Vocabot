<?php

use App\Http\Controllers\ContactController;
use App\Http\Controllers\PageController;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Vocabot Web Routes (Dynamic database-driven & clean URLs)
|--------------------------------------------------------------------------
*/

// Homepage (dynamically loaded from database)
Route::get('/', [PageController::class, 'renderPage'])->name('home');

// Permanent Redirects
Route::permanentRedirect('/vocabot', '/');
Route::permanentRedirect('/sectors', '/solutions');
Route::permanentRedirect('/policies', '/policy');
Route::permanentRedirect('/privacy-policy', '/policy');

// Contact Form submission
Route::post('/contact', [ContactController::class, 'submit'])->name('contact.submit');

// Contact Page (dynamically loaded from CodeBaseHub)
Route::get('/contact', function (Request $request) {
    return app(PageController::class)->renderPage($request, 'contact');
})->name('contact');

/*
|--------------------------------------------------------------------------
| Vocabot Page Management & Two-Way Sync API Routes
|--------------------------------------------------------------------------
*/
Route::prefix('api')->group(function () {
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
| Dynamic Pages Catch-all (Serves existing static & newly created dynamic pages)
|--------------------------------------------------------------------------
*/
Route::get('/{slug}', [PageController::class, 'renderPage'])
    ->where('slug', '[a-zA-Z0-9_\-]+')
    ->name('page.show');
