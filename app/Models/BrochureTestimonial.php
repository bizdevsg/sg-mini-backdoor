<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'occupation', 'testimonial', 'photo_path', 'is_active'])]
class BrochureTestimonial extends Model
{
    public const DIRECTORY = 'brochure-testimonials';

    protected $attributes = ['is_active' => true];

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('id');
    }

    public function photoUrl(): string
    {
        return asset('storage/'.ltrim((string) $this->photo_path, '/'));
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
