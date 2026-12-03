<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable(['title', 'desc_id', 'desc_en', 'slug'])]
class Glossary extends Model
{
    public static function generateSlug(string $title, ?self $ignore = null): string
    {
        $base = Str::slug($title) ?: 'glosarium';
        $slug = $base;
        $counter = 2;

        while (static::query()->when($ignore, fn ($query) => $query->whereKeyNot($ignore->getKey()))->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
