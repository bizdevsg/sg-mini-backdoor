<?php

namespace App\Http\Resources;

use App\Models\Sales;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Sales */
class SalesResource extends JsonResource
{
    /**
     * Dipakai API publik: jangan tambah field tanpa pertimbangan.
     *
     * @return array<string, string>
     */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'whatsapp_number' => $this->whatsapp_number,
        ];
    }
}
