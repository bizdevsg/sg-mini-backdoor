<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Brochure\StoreBrochureEventRequest;
use App\Models\BrochureEvent;
use App\Models\Sales;
use App\Support\VisitorLocation;
use Illuminate\Http\JsonResponse;

class BrochureEventApiController extends Controller
{
    public function store(StoreBrochureEventRequest $request, VisitorLocation $location): JsonResponse
    {
        $slug = $request->validated('slug');

        BrochureEvent::query()->create([
            'event' => $request->validated('event'),
            // Slug tidak dikenal tetap diterima sebagai "tanpa sales". Responsnya sama,
            // jadi endpoint ini tidak bisa dipakai menebak slug. Sales nonaktif tetap dihitung.
            'sales_id' => $slug === null ? null : Sales::query()->where('slug', $slug)->value('id'),
            'data' => $request->validated('data') ?: null,
            ...$location->resolve($request->ip()),
        ]);

        return response()->json(['message' => 'Event diterima.'], 202);
    }
}
