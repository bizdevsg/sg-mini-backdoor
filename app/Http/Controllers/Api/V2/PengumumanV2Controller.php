<?php

namespace App\Http\Controllers\Api\V2;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PengumumanV2Controller extends V2Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->validateQuery($request);
        $this->cache->ensurePengumumanCache();

        return $this->collection($request, $this->cache->pengumumanItems(), [
            'search' => ['title', 'slug'],
            'sortable' => ['created_at' => 'created_at', 'updated_at' => 'updated_at', 'title' => 'title'],
        ]);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $this->validateQuery($request);
        $this->cache->ensurePengumumanCache();

        $pengumuman = $this->cache->findBySlug($this->cache->pengumumanItems(), $slug);

        if ($pengumuman === null) {
            throw $this->notFound('Pengumuman tidak ditemukan.');
        }

        return $this->single($request, $pengumuman);
    }
}
