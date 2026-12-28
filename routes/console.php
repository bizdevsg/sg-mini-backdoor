<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('crud-undo:prune')
    ->dailyAt('03:15')
    ->withoutOverlapping();

Schedule::command('system-logs:prune')
    ->dailyAt('03:30')
    ->withoutOverlapping();

Schedule::command('jadwal-live:notify')
    ->everyThirtyMinutes()
    ->withoutOverlapping(5);
