<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\ApiJsonCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JadwalLiveApiController extends Controller
{
    public function __construct(
        private readonly ApiJsonCacheService $apiJsonCacheService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->apiJsonCacheService->ensureJadwalLiveCache();
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);
        $search = $request->string('search')->toString();
        $page = max(1, (int) $request->integer('page', 1));
        $items = $this->apiJsonCacheService->search(
            $this->apiJsonCacheService->jadwalLiveItems(),
            $search,
            ['title']
        );

        return response()->json(
            $this->apiJsonCacheService->paginate(
                $items,
                $perPage,
                $page,
                $request->url(),
                array_filter($request->query())
            )
        );
    }

    public function show(int $id): JsonResponse
    {
        $this->apiJsonCacheService->ensureJadwalLiveCache();
        $jadwalLive = $this->apiJsonCacheService->findById($this->apiJsonCacheService->jadwalLiveItems(), $id);

        abort_if($jadwalLive === null, 404, 'Jadwal live tidak ditemukan.');

        return response()->json(['data' => $jadwalLive]);
    }
}
