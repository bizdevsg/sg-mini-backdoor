<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\ApiJsonCacheService;
use Illuminate\Http\JsonResponse;

class SalesApiController extends Controller
{
    public function __construct(
        private readonly ApiJsonCacheService $apiJsonCacheService,
    ) {}

    public function show(string $slug): JsonResponse
    {
        $this->apiJsonCacheService->ensureSalesCache();

        // Cache hanya berisi sales aktif, jadi slug tidak ada dan sales nonaktif
        // sengaja dibalas sama persis.
        $sales = $this->apiJsonCacheService->findBySlug($this->apiJsonCacheService->salesItems(), $slug);

        if ($sales === null) {
            abort(404, 'Sales tidak ditemukan.');
        }

        return response()->json(['data' => $sales]);
    }
}
