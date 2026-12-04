<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BrochureVideoResource;
use App\Models\BrochureVideo;
use App\Support\ApiJsonCacheService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BrochureVideoApiController extends Controller
{
    public function __construct(
        private readonly ApiJsonCacheService $apiJsonCacheService,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        $this->apiJsonCacheService->ensureBrochureVideoCache();

        // Cache menyimpan data mentah; URL file dihitung di sini agar mengikuti domain request.
        $videos = collect($this->apiJsonCacheService->brochureVideoItems())
            ->map(fn (array $row): BrochureVideo => new BrochureVideo($row));

        return BrochureVideoResource::collection($videos);
    }
}
