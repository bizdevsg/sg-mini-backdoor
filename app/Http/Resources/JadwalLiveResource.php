<?php

namespace App\Http\Resources;

use App\Models\JadwalLive;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin JadwalLive */
class JadwalLiveResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            // Jam mulai dalam format HH:MM, zona waktu Asia/Jakarta (WIB).
            'start_time' => substr((string) $this->start_time, 0, 5),
            'live_url' => $this->live_url,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
