<?php

namespace App\Http\Controllers;

use App\Services\Route53Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class Route53Controller extends Controller
{
    public function index(
        Route53Service $route53Service
    ): JsonResponse {
        try {
            $records = $route53Service->getRecords('vocabots.com');

            return response()->json($records);
        } catch (Throwable $e) {
            Log::error('Route 53 API error', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Could not fetch Route 53 records.',
            ], 500);
        }
    }
}

