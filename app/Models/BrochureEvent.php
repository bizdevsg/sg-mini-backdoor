<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'event',
    'sales_id',
    'data',
    'country',
    'region',
    'city',
    'country_code',
    'latitude',
    'longitude',
])]
class BrochureEvent extends Model
{
    public const UPDATED_AT = null;

    public const EVENTS = [
        'brochure_open',
        'brochure_start',
        'slide_view',
        'slide_next',
        'slide_previous',
        'product_select',
        'simulation_interact',
        'video_play',
        'quiz_answer',
        'brochure_complete',
        'contact_click',
        'brochure_share',
    ];

    /** Event yang ditampilkan pada ringkasan admin, beserta labelnya. */
    public const SUMMARY_EVENTS = [
        'brochure_open' => 'Brosur dibuka',
        'brochure_complete' => 'Selesai dibaca',
        'video_play' => 'Video diputar',
        'contact_click' => 'Klik kontak',
    ];

    public function sales(): BelongsTo
    {
        return $this->belongsTo(Sales::class);
    }

    protected function casts(): array
    {
        return [
            'data' => 'array',
        ];
    }
}
