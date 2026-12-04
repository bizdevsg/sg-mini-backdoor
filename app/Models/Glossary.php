<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable(['title', 'desc_id', 'desc_en', 'slug'])]
class Glossary extends Model
{
    /**
     * Kode unik di depan ditambah judul, contoh: k3f9a2-margin-call. Bagian judul ikut
     * berubah saat judul diedit, sedangkan kode di depan tetap milik istilah itu.
     */
    public static function generateSlug(string $title, ?self $ignore = null): string
    {
        // Judul maksimal 150 karakter, jadi kode + "-" + judul selalu muat di kolom 191.
        $base = rtrim(substr(Str::slug($title), 0, 150), '-') ?: 'glosarium';
        $code = $ignore ? static::codeFrom((string) $ignore->slug) : null;

        do {
            $slug = ($code ?? static::randomCode()).'-'.$base;
            $taken = static::query()
                ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->getKey()))
                ->where('slug', $slug)
                ->exists();

            // Kode bentrok: buat kode baru, jangan pakai ulang kode lama.
            $code = null;
        } while ($taken);

        return $slug;
    }

    /** Kode selalu memuat minimal satu angka, supaya tidak tertukar dengan kata pertama slug lama. */
    private static function randomCode(): string
    {
        do {
            $code = Str::lower(Str::random(6));
        } while (! preg_match('/\d/', $code));

        return $code;
    }

    private static function codeFrom(string $slug): ?string
    {
        return preg_match('/^((?=[a-z]*\d)[a-z0-9]{6})-/', $slug, $matches) === 1 ? $matches[1] : null;
    }
}
