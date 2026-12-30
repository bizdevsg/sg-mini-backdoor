<?php

namespace App\Models;

use Database\Factories\ClientAreaVideoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'video_id',
    'video_url',
    'file_path',
    'title',
    'is_active',
])]
class ClientAreaVideo extends Model
{
    /** @use HasFactory<ClientAreaVideoFactory> */
    use HasFactory;

    protected $attributes = [
        'is_active' => false,
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
