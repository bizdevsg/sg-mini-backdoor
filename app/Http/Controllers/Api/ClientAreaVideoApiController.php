<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\ApiJsonCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientAreaVideoApiController extends Controller
{
    public function __construct(
        private readonly ApiJsonCacheService $apiJsonCacheService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->apiJsonCacheService->ensureClientAreaVideoCache();
        $items = $this->apiJsonCacheService->search(
            $this->apiJsonCacheService->clientAreaVideoItems(),
            $request->string('search')->toString(),
            ['title', 'video_id', 'video_url'],
        );

        return response()->json(
            $this->apiJsonCacheService->paginate(
                $items,
                min(max((int) $request->integer('per_page', 20), 1), 100),
                max(1, (int) $request->integer('page', 1)),
                $request->url(),
                array_filter($request->query())
            )
        );
    }
}
