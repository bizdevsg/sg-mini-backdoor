<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BrochureProduct;
use App\Models\BrochureTestimonial;
use Illuminate\Http\JsonResponse;

class BrochureContentApiController extends Controller
{
    public function testimonials(): JsonResponse
    {
        $data = BrochureTestimonial::query()->where('is_active', true)->ordered()->get()
            ->map(fn (BrochureTestimonial $item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'occupation' => $item->occupation,
                'testimonial' => $item->testimonial,
                // Brosur berjalan di HTTPS, jadi skema selalu dipaksa HTTPS.
                'photo_url' => preg_replace('~\Ahttp://~i', 'https://', $item->photoUrl()),
            ]);

        return response()->json(['data' => $data]);
    }

    public function products(): JsonResponse
    {
        $fields = ['id', 'long_name', 'short_name', ...array_keys(BrochureProduct::SPECS), 'coming_soon'];

        $data = BrochureProduct::query()->ordered()->get()
            ->map(fn (BrochureProduct $item): array => $item->only($fields));

        return response()->json(['data' => $data]);
    }
}
