<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable(['title_id', 'title_en', 'slug', 'desc_id', 'desc_en', 'video_url', 'file_path'])]
class TutorialVideo extends Model
{
    /**
     * Kode unik di depan ditambah judul Indonesia, contoh: k3f9a2-cara-transaksi. Hanya dipakai
     * saat video dibuat; sesudahnya slug tidak berubah agar link yang dipakai client tetap jalan.
     */
    public static function generateSlug(string $title): string
    {
        // Disisakan ruang untuk kode 6 karakter dan "-" dari batas kolom 191.
        $base = rtrim(substr(Str::slug($title), 0, 150), '-') ?: 'video-tutorial';

        do {
            $slug = Str::lower(Str::random(6)).'-'.$base;
        } while (static::query()->where('slug', $slug)->exists());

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
