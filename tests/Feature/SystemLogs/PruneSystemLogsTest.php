<?php

use App\Models\SystemActivityLog;

function logOn(string $date): void
{
    SystemActivityLog::create([
        'category' => 'api', 'event' => 'x', 'description' => 'x', 'created_at' => $date.' 10:00:00',
    ]);
}

it('writes logs to one file per category per day', function () {
    SystemActivityLog::create(['category' => 'login', 'event' => 'login', 'description' => 'masuk']);

    $file = config('logging.activity_path').'/login/'.now()->toDateString().'.log';

    expect($file)->toBeFile()
        ->and(json_decode(trim(file_get_contents($file)), true)['description'])->toBe('masuk')
        ->and(SystemActivityLog::query()->where('category', 'login')->count())->toBe(1);
});

it('deletes daily files older than the retention window and keeps recent ones', function () {
    logOn(now()->subDays(100)->toDateString());
    logOn(now()->subDays(10)->toDateString());

    $this->artisan('system-logs:prune', ['--days' => 90])->assertSuccessful();

    expect(SystemActivityLog::query()->count())->toBe(1)
        ->and(file_exists(config('logging.activity_path').'/api/'.now()->subDays(100)->toDateString().'.log'))->toBeFalse();
});

it('uses the configured retention by default', function () {
    config(['logging.activity_retention_days' => 5]);
    logOn(now()->subDays(6)->toDateString());

    $this->artisan('system-logs:prune')->assertSuccessful();

    expect(SystemActivityLog::query()->count())->toBe(0);
});

it('is registered in the scheduler', function () {
    $this->artisan('schedule:list')->expectsOutputToContain('system-logs:prune')->assertSuccessful();
});
