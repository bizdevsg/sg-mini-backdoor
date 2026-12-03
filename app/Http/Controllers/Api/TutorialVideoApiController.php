<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TutorialVideoResource;
use App\Models\TutorialVideo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TutorialVideoApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);
        $search = $request->string('search')->toString();

        $videos = TutorialVideo::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('title_id', 'like', "%{$search}%")
                ->orWhere('title_en', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%")))
            ->latest()
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        // Bentuk respons sama dengan endpoint daftar lainnya: data, meta, links.
        return response()->json([
            'data' => TutorialVideoResource::collection($videos->getCollection())->resolve(),
            'meta' => [
                'current_page' => $videos->currentPage(),
                'per_page' => $videos->perPage(),
                'total' => $videos->total(),
                'last_page' => $videos->lastPage(),
                'from' => $videos->firstItem(),
                'to' => $videos->lastItem(),
            ],
            'links' => [
                'path' => $request->url(),
                'query' => array_filter($request->query()),
            ],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $video = TutorialVideo::query()->where('slug', $slug)->first();

        abort_if($video === null, 404, 'Video tutorial tidak ditemukan.');

        return response()->json(['data' => (new TutorialVideoResource($video))->resolve()]);
    }
}
