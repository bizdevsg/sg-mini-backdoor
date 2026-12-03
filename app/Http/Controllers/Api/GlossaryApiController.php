<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GlossaryResource;
use App\Models\Glossary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GlossaryApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);
        $search = $request->string('search')->toString();

        $glossaries = Glossary::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('title', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%")))
            ->orderBy('title')
            ->orderBy('id')
            ->paginate($perPage);

        // Bentuk respons sama dengan endpoint daftar lainnya: data, meta, links.
        return response()->json([
            'data' => GlossaryResource::collection($glossaries->getCollection())->resolve(),
            'meta' => [
                'current_page' => $glossaries->currentPage(),
                'per_page' => $glossaries->perPage(),
                'total' => $glossaries->total(),
                'last_page' => $glossaries->lastPage(),
                'from' => $glossaries->firstItem(),
                'to' => $glossaries->lastItem(),
            ],
            'links' => [
                'path' => $request->url(),
                'query' => array_filter($request->query()),
            ],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $glossary = Glossary::query()->where('slug', $slug)->first();

        abort_if($glossary === null, 404, 'Glosarium tidak ditemukan.');

        return response()->json(['data' => (new GlossaryResource($glossary))->resolve()]);
    }
}
