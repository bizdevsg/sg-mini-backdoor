<?php

namespace App\Http\Controllers\Api\V2;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class BeritaV2Controller extends V2Controller
{
    private const FIELDS = [
        'id', 'slug', 'title', 'excerpt', 'content', 'reading_time', 'language', 'author', 'source', 'category',
        'image_url', 'is_notification', 'is_breaking_news', 'breaking_news_expires_at', 'created_at', 'updated_at',
    ];

    /** Daftar tidak membawa isi artikel lengkap; minta lewat ?fields=content bila perlu. */
    private const LIST_FIELDS = [
        'id', 'slug', 'title', 'excerpt', 'reading_time', 'language', 'author', 'source', 'category',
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

        $lang = $this->language($request);
        $filter = (array) $request->query('filter', []);
        $items = array_map($this->withBreakingNewsState(...), $this->cache->beritaItems());

        if (is_string($filter['category'] ?? null) && $filter['category'] !== '') {
            $items = array_values(array_filter($items, fn (array $item): bool => data_get($item, 'category.slug') === $filter['category']));
        }

        if (isset($filter['is_breaking_news'])) {
            $breaking = $request->boolean('filter.is_breaking_news');
            $items = array_values(array_filter($items, fn (array $item): bool => $item['is_breaking_news'] === $breaking));
        }

        return $this->collection($request, $items, [
            'search' => ['title_id', 'title_en', 'author', 'source', 'slug', 'kategori', 'content_id', 'content_en'],
            'sortable' => ['created_at' => 'created_at', 'updated_at' => 'updated_at', 'title' => $lang === 'en' ? 'title_en' : 'title_id'],
            'fields' => self::FIELDS,
            'default_fields' => self::LIST_FIELDS,
            'per_page' => 10,
        ], fn (array $item): array => $this->present($item, $lang));
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $this->validateQuery($request, ['lang' => ['sometimes', 'in:id,en']]);
        $this->cache->ensureBeritaCache();

        $berita = $this->cache->findBySlug($this->cache->beritaItems(), $slug);

        if ($berita === null) {
            throw $this->notFound('Berita tidak ditemukan.');
        }

        return $this->single(
            $request,
            $this->present($this->withBreakingNewsState($berita), $this->language($request)),
            self::FIELDS
        );
    }

    private function language(Request $request): string
    {
        return $request->query('lang') === 'en' ? 'en' : 'id';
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

    /**
     * Satu bahasa per respons. Bila terjemahan belum diisi, jatuh ke bahasa Indonesia dan `language` menunjukkan yang dipakai.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function present(array $item, string $lang): array
    {
        $useEnglish = $lang === 'en' && filled($item['title_en'] ?? null);
        $html = (string) ($useEnglish && filled($item['content_en'] ?? null) ? $item['content_en'] : ($item['content_id'] ?? ''));
        $text = $this->plainText($html);

        return [
            'id' => $item['id'],
            'slug' => $item['slug'],
            'title' => $useEnglish ? $item['title_en'] : ($item['title_id'] ?? $item['title']),
            'excerpt' => $this->excerpt($text),
            'content' => $html,
            'reading_time' => $this->readingTimeMinutes($text),
            'language' => $useEnglish ? 'en' : 'id',
            'author' => $item['author'] ?? null,
            'source' => $item['source'] ?? null,
            'category' => $item['category'] ?? null,
            'image_url' => $item['image_url'] ?? null,
            'is_notification' => (bool) ($item['is_notification'] ?? false),
            'is_breaking_news' => $item['is_breaking_news'],
            'breaking_news_expires_at' => $item['breaking_news_expires_at'] ?? null,
            'created_at' => $item['created_at'] ?? null,
            'updated_at' => $item['updated_at'] ?? null,
        ];
    }
}
