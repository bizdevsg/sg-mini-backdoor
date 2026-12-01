<?php

namespace App\Models;

use Database\Factories\BrochureVideoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable([
    'key',
    'title',
    'summary',
    'file_path',
    'external_url',
    'sort_order',
    'is_active',
])]
class BrochureVideo extends Model
{
    /** @use HasFactory<BrochureVideoFactory> */
    use HasFactory;

    public const MAX_FILE_KILOBYTES = 51200;

    public const DIRECTORY = 'brochure-videos';

    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * ID dari judul ditambah kode acak, contoh: cara-membuka-akun-k3f9a2. Hanya dipakai
     * saat video dibuat; sesudahnya tetap karena dipakai brosur dan statistik.
     */
    public static function generateKey(string $title): string
    {
        // Disisakan ruang untuk "-" dan 6 karakter kode dari batas kolom 64.
        $base = rtrim(substr(Str::slug($title), 0, 57), '-') ?: 'video';

        do {
            $key = $base.'-'.Str::lower(Str::random(6));
        } while (static::query()->where('key', $key)->exists());

        return $key;
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /** URL lengkap HTTPS yang dipakai brosur. */
    public function publicSrc(): string
    {
        // Brosur berjalan di HTTPS, jadi skema selalu dipaksa HTTPS.
        return preg_replace('~\Ahttp://~i', 'https://', $this->previewUrl());
    }

    /**
     * Sama seperti upload modul lain: alamat mengikuti domain yang sedang diakses.
     * Dipakai apa adanya di admin agar pratinjau tetap jalan di lokal tanpa SSL.
     */
    public function previewUrl(): string
    {
        return $this->external_url ?? asset('storage/'.ltrim((string) $this->file_path, '/'));
    }

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
