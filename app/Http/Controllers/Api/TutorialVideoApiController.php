<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\ApiJsonCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TutorialVideoApiController extends Controller
{
    public function __construct(
        private readonly ApiJsonCacheService $apiJsonCacheService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->apiJsonCacheService->ensureTutorialVideoCache();
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);
        $search = $request->string('search')->toString();
        $page = max(1, (int) $request->integer('page', 1));
        $items = $this->apiJsonCacheService->search(
            $this->apiJsonCacheService->tutorialVideoItems(),
            $search,
            ['title_id', 'title_en', 'slug']
        );

        // Bentuk respons sama dengan endpoint daftar lainnya: data, meta, links.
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

    public function show(string $slug): JsonResponse
    {
        $this->apiJsonCacheService->ensureTutorialVideoCache();
        $video = $this->apiJsonCacheService->findBySlug($this->apiJsonCacheService->tutorialVideoItems(), $slug);

        abort_if($video === null, 404, 'Video tutorial tidak ditemukan.');

        return response()->json(['data' => $video]);
    }
}
