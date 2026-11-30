<?php

namespace App\Http\Controllers;

use App\Services\Route53ManagementService;
use Aws\Exception\AwsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class Route53ManagementController extends Controller
{
    public function __construct(
        private readonly Route53ManagementService $route53Service
    ) {
    }

    /**
     * API 1: Get all DNS records for a domain.
     *
     * GET /api/route53-management/records?domain=vocabots.com
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'domain' => [
                'required',
                'string',
                'max:253',
            ],
        ]);

        try {
            $result = $this->route53Service->getRecords(
                $validated['domain']
            );

            return response()->json([
                'success' => true,
                'data' => $result,
            ]);
        } catch (Throwable $exception) {
            return $this->errorResponse($exception);
        }
    }

    /**
     * API 2: Add a new DNS record.
     *
     * POST /api/route53-management/records
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'domain' => [
                'required',
                'string',
                'max:253',
            ],
            'name' => [
                'required',
                'string',
                'max:253',
            ],
            'type' => [
                'required',
                'string',
                'in:A,AAAA,CNAME,MX,TXT,NS,SRV,CAA,PTR,SPF,a,aaaa,cname,mx,txt,ns,srv,caa,ptr,spf',
            ],
            'ttl' => [
                'required',
                'integer',
                'min:1',
            ],
            'values' => [
                'required',
                'array',
                'min:1',
            ],
            'values.*' => [
                'required',
                'string',
            ],
        ]);

        try {
            $result = $this->route53Service->addRecord(
                $validated['domain'],
                $validated['name'],
                $validated['type'],
                (int) $validated['ttl'],
                $validated['values']
            );

            return response()->json([
                'success' => true,
                'data' => $result,
            ], 201);
        } catch (Throwable $exception) {
            return $this->errorResponse($exception);
        }
    }

    /**
     * API 3: Edit an existing DNS record.
     *
     * PUT /api/route53-management/records
     */
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'domain' => [
                'required',
                'string',
                'max:253',
            ],
            'name' => [
                'required',
                'string',
                'max:253',
            ],
            'type' => [
                'required',
                'string',
                'in:A,AAAA,CNAME,MX,TXT,NS,SRV,CAA,PTR,SPF,a,aaaa,cname,mx,txt,ns,srv,caa,ptr,spf',
            ],
            'ttl' => [
                'required',
                'integer',
                'min:1',
            ],
            'values' => [
                'required',
                'array',
                'min:1',
            ],
            'values.*' => [
                'required',
                'string',
            ],
            'old_values' => [
                'required',
                'array',
                'min:1',
            ],
            'old_values.*' => [
                'required',
                'string',
            ],
        ]);

        try {
            $result = $this->route53Service->editRecord(
                $validated['domain'],
                $validated['name'],
                $validated['type'],
                (int) $validated['ttl'],
                $validated['values'],
                $validated['old_values']
            );

            return response()->json([
                'success' => true,
                'data' => $result,
            ]);
        } catch (Throwable $exception) {
            return $this->errorResponse($exception);
        }
    }

    /**
     * API 4: Delete an existing DNS record.
     *
     * DELETE /api/route53-management/records
     */
    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'domain' => [
                'required',
                'string',
                'max:253',
            ],
            'name' => [
                'required',
                'string',
                'max:253',
            ],
            'type' => [
                'required',
                'string',
                'in:A,AAAA,CNAME,MX,TXT,NS,SRV,CAA,PTR,SPF,a,aaaa,cname,mx,txt,ns,srv,caa,ptr,spf',
            ],
            'ttl' => [
                'required',
                'integer',
                'min:1',
            ],
            'values' => [
                'required',
                'array',
                'min:1',
            ],
            'values.*' => [
                'required',
                'string',
            ],
        ]);

        try {
            $result = $this->route53Service->deleteRecord(
                $validated['domain'],
                $validated['name'],
                $validated['type'],
                (int) $validated['ttl'],
                $validated['values']
            );

            return response()->json([
                'success' => true,
                'data' => $result,
            ]);
        } catch (Throwable $exception) {
            return $this->errorResponse($exception);
        }
    }

    /**
     * Return a consistent JSON error response.
     */
    private function errorResponse(
        Throwable $exception
    ): JsonResponse {
        if ($exception instanceof RuntimeException) {
            $message = $exception->getMessage();

            $status = str_contains(
                strtolower($message),
                'not found'
            ) || str_contains(
                strtolower($message),
                'does not exist'
            ) ? 404 : 422;

            return response()->json([
                'success' => false,
                'message' => $message,
            ], $status);
        }

        if ($exception instanceof AwsException) {
            return response()->json([
                'success' => false,
                'message' => 'AWS Route 53 request failed.',
                'error' => $exception->getAwsErrorMessage()
                    ?? $exception->getMessage(),
            ], 422);
        }

        report($exception);

        return response()->json([
            'success' => false,
            'message' => 'An unexpected error occurred.',
        ], 500);
    }
}

