<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'title',
    'start_time',
    'live_url',
    'notify_enabled',
])]
class JadwalLive extends Model
{
    protected $table = 'jadwal_lives';

    protected function casts(): array
    {
        return [
            'notify_enabled' => 'boolean',
            'last_notified_on' => 'date',
        ];
    }
}
