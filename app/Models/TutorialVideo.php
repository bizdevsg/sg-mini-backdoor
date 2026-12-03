<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable(['title_id', 'title_en', 'slug', 'desc_id', 'desc_en', 'video_url', 'file_path'])]
class TutorialVideo extends Model
{
    /** Slug dari judul Indonesia; judul kembar mendapat akhiran -2, -3, dst. */
    public static function generateSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'video-tutorial';
        $slug = $base;
        $counter = 2;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }

    /** URL embed YouTube; video lama (file upload) jatuh ke file_path. */
    public function isEmbed(): bool
    {
        return $this->video_url !== null;
    }

    public function sourceUrl(): string
    {
        return $this->video_url ?? Storage::disk('public')->url((string) $this->file_path);
    }
}
