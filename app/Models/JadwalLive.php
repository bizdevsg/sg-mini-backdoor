<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'title',
    'start_time',
    'live_url',
])]
class JadwalLive extends Model
{
    protected $table = 'jadwal_lives';
}
