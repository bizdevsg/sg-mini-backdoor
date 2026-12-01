<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BrochureVideoResource;
use App\Models\BrochureVideo;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BrochureVideoApiController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return BrochureVideoResource::collection(
            BrochureVideo::query()->where('is_active', true)->ordered()->get()
        );
    }
}
