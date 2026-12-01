<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SalesResource;
use App\Models\Sales;
use Illuminate\Http\JsonResponse;

class SalesApiController extends Controller
{
    public function show(string $slug): SalesResource|JsonResponse
    {
        $sales = Sales::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();

        // Slug tidak ada dan sales nonaktif sengaja dibalas sama persis.
        if ($sales === null) {
            return response()->json(['message' => 'Sales tidak ditemukan.'], 404);
        }

        return new SalesResource($sales);
    }
}
