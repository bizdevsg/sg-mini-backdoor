<?php

namespace App\Http\Controllers\Api\V2;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class BeritaV2Controller extends V2Controller
{
    /** Field v1 yang dipakai, sesuai urutan tampil. `title`, `kategori`, `image` dan `content` dibuang karena dobel. */
    private const FIELDS = [
        'id', 'slug', 'link', 'title_id', 'title_en', 'content_id', 'content_en', 'category', 'author', 'source',
        'image_url', 'is_notification', 'is_breaking_news', 'breaking_news_expires_at', 'created_at', 'updated_at',
    ];

    public function index(Request $request): JsonResponse
    {
        $this->validateQuery($request, [
            'lang' => ['sometimes', 'in:id,en'],
            'filter.category' => ['sometimes', 'string', 'max:100'],
            'filter.is_breaking_news' => ['sometimes', 'in:true,false,1,0'],
        ]);

        $this->cache->ensureBeritaCache();
        $this->cache->ensureBeritaCategoryCache();

        // Kedua bahasa selalu dikirim (sama dengan v1); ?lang hanya menentukan urutan sort=title.
        $lang = (string) $request->query('lang', 'id');
        $filter = (array) $request->query('filter', []);
        $items = array_map($this->present(...), $this->cache->beritaItems());

        if (is_string($filter['category'] ?? null) && $filter['category'] !== '') {
            $items = array_values(array_filter($items, fn (array $item): bool => data_get($item, 'category.slug') === $filter['category']));
        }

        if (isset($filter['is_breaking_news'])) {
            $breaking = $request->boolean('filter.is_breaking_news');
            $items = array_values(array_filter($items, fn (array $item): bool => $item['is_breaking_news'] === $breaking));
        }

        return $this->collection($request, $items, [
            'search' => ['title_id', 'title_en', 'author', 'source', 'slug', 'category.name', 'content_id', 'content_en'],
            'sortable' => ['created_at' => 'created_at', 'updated_at' => 'updated_at', 'title' => $lang === 'en' ? 'title_en' : 'title_id'],
            'per_page' => 10,
        ]);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $this->validateQuery($request, ['lang' => ['sometimes', 'in:id,en']]);
        $this->cache->ensureBeritaCache();

        $berita = $this->cache->findBySlug($this->cache->beritaItems(), $slug);

        if ($berita === null) {
            throw $this->notFound('Berita tidak ditemukan.');
        }

        return $this->single($request, $this->present($berita));
    }

    /**
     * Item v1 tanpa field dobel, dengan urutan yang rapi.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function present(array $item): array
    {
        $item = $this->withBreakingNewsState($item);

        return array_combine(self::FIELDS, array_map(fn (string $field): mixed => $item[$field] ?? null, self::FIELDS));
    }

    /**
     * Cache JSON statis, jadi masa berlaku breaking news (1 jam) dihitung ulang tiap request.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function withBreakingNewsState(array $item): array
    {
        $expiresAt = $item['breaking_news_expires_at'] ?? null;

        $item['is_breaking_news'] = (bool) ($item['is_breaking_news'] ?? false)
            && $expiresAt !== null
            && Carbon::parse($expiresAt)->isFuture();

        return $item;
    }
}
