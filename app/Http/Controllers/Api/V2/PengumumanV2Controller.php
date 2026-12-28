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

        return $this->collection($request, array_map($this->present(...), $this->cache->pengumumanItems()), [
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

        return $this->single($request, $this->present($pengumuman));
    }

    /**
     * Item v1 tanpa `image`, karena klien cukup memakai `image_url`.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function present(array $item): array
    {
        unset($item['image']);

        return $item;
    }
}
