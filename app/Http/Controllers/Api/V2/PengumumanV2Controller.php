<?php

namespace App\Http\Controllers\Api\V2;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PengumumanV2Controller extends V2Controller
{
    private const FIELDS = ['id', 'slug', 'title', 'excerpt', 'content', 'image_url', 'created_at', 'updated_at'];

    /** Daftar tidak membawa isi lengkap; minta lewat ?fields=content bila perlu. */
    private const LIST_FIELDS = ['id', 'slug', 'title', 'excerpt', 'image_url', 'created_at', 'updated_at'];

    public function index(Request $request): JsonResponse
    {
        $this->validateQuery($request);
        $this->cache->ensurePengumumanCache();

        return $this->collection($request, $this->cache->pengumumanItems(), [
            'search' => ['title', 'slug'],
            'sortable' => ['created_at' => 'created_at', 'updated_at' => 'updated_at', 'title' => 'title'],
            'fields' => self::FIELDS,
            'default_fields' => self::LIST_FIELDS,
        ], $this->present(...));
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $this->validateQuery($request);
        $this->cache->ensurePengumumanCache();

        $pengumuman = $this->cache->findBySlug($this->cache->pengumumanItems(), $slug);

        if ($pengumuman === null) {
            throw $this->notFound('Pengumuman tidak ditemukan.');
        }

        return $this->single($request, $this->present($pengumuman), self::FIELDS);
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function present(array $item): array
    {
        $html = (string) ($item['content'] ?? '');

        return [
            'id' => $item['id'],
            'slug' => $item['slug'],
            'title' => $item['title'],
            'excerpt' => $this->excerpt($this->plainText($html)),
            'content' => $html,
            'image_url' => $item['image_url'] ?? null,
            'created_at' => $item['created_at'] ?? null,
            'updated_at' => $item['updated_at'] ?? null,
        ];
    }
}
