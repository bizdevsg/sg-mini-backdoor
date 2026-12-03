<?php

namespace App\Http\Resources;

use App\Models\TutorialVideo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin TutorialVideo */
class TutorialVideoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title_id' => $this->title_id,
            'title_en' => $this->title_en,
            'desc_id' => $this->desc_id,
            'desc_en' => $this->desc_en,
            'embed_url' => $this->video_url,
            'autoplay_embed_url' => $this->video_url ? $this->video_url.'?autoplay=1&mute=1&playsinline=1&rel=0' : null,
            // Hanya terisi untuk video lama yang belum diganti link YouTube.
            'file_url' => $this->file_path ? Storage::disk('public')->url($this->file_path) : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
