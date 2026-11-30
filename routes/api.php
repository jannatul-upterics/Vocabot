<?php

use App\Http\Controllers\Route53Controller;
use App\Http\Controllers\Route53ManagementController;
use Illuminate\Support\Facades\Route;

// API 1: Retrieve the hosted zone and DNS records for Vocabots
Route::get('/route53/vocabot', [
    Route53Controller::class,
    'index',
]);

// DNS Record Management APIs
Route::prefix('route53-management')->group(function () {

    // API 2: Retrieve all DNS records for a domain
    Route::get('/records', [
        Route53ManagementController::class,
        'index',
    ]);

    // API 3: Add a new DNS record
    Route::post('/records', [
        Route53ManagementController::class,
        'store',
    ]);

    // API 4: Update an existing DNS record
    Route::put('/records', [
        Route53ManagementController::class,
        'update',
    ]);

    // API 5: Delete an existing DNS record
    Route::delete('/records', [
        Route53ManagementController::class,
        'destroy',
    ]);

});
