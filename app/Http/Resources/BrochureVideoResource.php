<?php

namespace App\Http\Resources;

use App\Models\BrochureVideo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BrochureVideo */
class BrochureVideoResource extends JsonResource
{
    /**
     * @return array<string, string>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->key,
            'title' => $this->title,
            'summary' => $this->summary,
            'src' => $this->publicSrc(),
        ];
    }
}
