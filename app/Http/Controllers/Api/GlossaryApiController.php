<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\ApiJsonCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GlossaryApiController extends Controller
{
    public function __construct(
        private readonly ApiJsonCacheService $apiJsonCacheService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->apiJsonCacheService->ensureGlossaryCache();
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);
        $search = $request->string('search')->toString();
        $page = max(1, (int) $request->integer('page', 1));
        $items = $this->apiJsonCacheService->search(
            $this->apiJsonCacheService->glossaryItems(),
            $search,
            ['title', 'slug']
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
        $this->apiJsonCacheService->ensureGlossaryCache();
        $glossary = $this->apiJsonCacheService->findBySlug($this->apiJsonCacheService->glossaryItems(), $slug);

        abort_if($glossary === null, 404, 'Glosarium tidak ditemukan.');

        return response()->json(['data' => $glossary]);
    }
}
