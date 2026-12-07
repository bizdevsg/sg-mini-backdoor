<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Support\ApiJsonCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Versi ringkas banner mini micro: hanya field yang dibutuhkan untuk menampilkan
 * banner dan menautkannya ke halaman promo di website utama.
 */
class BannerPromoApiController extends Controller
{
    private const ORIGIN_URL = 'https://sg-berjangka.com/id/promo/';

    public function __construct(
        private readonly ApiJsonCacheService $apiJsonCacheService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $this->apiJsonCacheService->ensureBannerCache();
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);
        $page = max(1, (int) $request->integer('page', 1));
        $items = $this->apiJsonCacheService->search(
            $this->items(),
            $request->string('search')->toString(),
            ['title', 'slug'],
        );

        $result = $this->apiJsonCacheService->paginate(
            $items,
            $perPage,
            $page,
            $request->url(),
            array_filter($request->query())
        );
        $result['data'] = array_map($this->transform(...), $result['data']);

        return response()->json($result);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function items(): array
    {
        return array_values(array_filter(
            $this->apiJsonCacheService->bannerItems(),
            fn (array $item): bool => ($item['type'] ?? Banner::TYPE_MINI_MICRO) === Banner::TYPE_MINI_MICRO,
        ));
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function transform(array $item): array
    {
        return [
            'type' => $item['type'] ?? Banner::TYPE_MINI_MICRO,
            'title' => $item['title'] ?? null,
            'slug' => $item['slug'] ?? null,
            'image' => $item['image'] ?? null,
            'image_url' => $item['image_url'] ?? null,
            'origin_url' => self::ORIGIN_URL.($item['slug'] ?? ''),
        ];
    }
}
