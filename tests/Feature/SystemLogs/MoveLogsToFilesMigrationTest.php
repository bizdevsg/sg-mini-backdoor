<?php

use App\Models\SystemActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(LazilyRefreshDatabase::class);

it('copies legacy database logs into daily files and drops the table', function () {
    $migration = require database_path('migrations/2026_12_09_000001_move_system_activity_logs_to_files.php');
    $migration->down();

    $user = User::factory()->create(['name' => 'Budi Lama']);

    DB::table('system_activity_logs')->insert([
        'user_id' => $user->id, 'category' => 'api', 'subject' => 'banner', 'event' => 'api_request',
        'description' => 'Log lama dari database.', 'context' => json_encode(['status_code' => 200]),
        'ip_address' => '10.1.1.1', 'created_at' => '2026-01-10 08:00:00', 'updated_at' => '2026-01-10 08:00:00',
    ]);

    $migration->up();

    $log = SystemActivityLog::query()->where('category', 'api')->sole();

    expect(Schema::hasTable('system_activity_logs'))->toBeFalse()
        ->and($log->description)->toBe('Log lama dari database.')
        ->and($log->user->name)->toBe('Budi Lama')
        ->and($log->context['status_code'])->toBe(200)
        ->and(config('logging.activity_path').'/api/2026-01-10.log')->toBeFile();
});

it('does nothing when the legacy table is already gone', function () {
    $migration = require database_path('migrations/2026_12_09_000001_move_system_activity_logs_to_files.php');
    $migration->up();
    $migration->up();

    expect(Schema::hasTable('system_activity_logs'))->toBeFalse();
});
