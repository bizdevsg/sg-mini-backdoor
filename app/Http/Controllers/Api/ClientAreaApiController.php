<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\ApiJsonCacheService;
use Illuminate\Http\JsonResponse;

class ClientAreaApiController extends Controller
{
    public function __construct(
        private readonly ApiJsonCacheService $apiJsonCacheService,
    ) {
    }

    public function show(): JsonResponse
    {
        $this->apiJsonCacheService->ensureClientAreaCache();

        return response()->json([
            'data' => $this->apiJsonCacheService->clientAreaItem(),
        ]);
    }
}
