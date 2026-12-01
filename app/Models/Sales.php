<?php

namespace App\Models;

use Database\Factories\SalesFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable([
    'name',
    'slug',
    'whatsapp_number',
    'is_active',
])]
class Sales extends Model
{
    /** @use HasFactory<SalesFactory> */
    use HasFactory;

    protected $table = 'sales';

    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * Slug dari nama ditambah kode acak, contoh: luna-k3f9a2. Hanya dipakai saat
     * sales dibuat; sesudahnya slug tidak berubah agar link yang sudah disebar tetap jalan.
     */
    public static function generateSlug(string $name): string
    {
        // Disisakan ruang untuk "-" dan 6 karakter kode dari batas kolom 100.
        $base = rtrim(substr(Str::slug($name), 0, 93), '-') ?: 'sales';

        do {
            $slug = $base.'-'.Str::lower(Str::random(6));
        } while (static::query()->where('slug', $slug)->exists());

        return $slug;
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
