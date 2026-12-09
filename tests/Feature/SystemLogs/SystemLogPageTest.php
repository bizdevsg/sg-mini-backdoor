<?php

use App\Models\SystemActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('guests are redirected to login when accessing system log pages', function () {
    $this->get(route('system-logs.show', ['category' => 'login']))
        ->assertRedirect(route('login'));
});

test('superadmin can access login api and data log pages', function () {
    $user = User::factory()->superadmin()->create();

    SystemActivityLog::create([
        'user_id' => $user->id,
        'category' => 'api',
        'subject' => 'banner',
        'event' => 'api_request',
        'description' => 'GET Banner API diakses.',
        'context' => [
            'module' => 'banner',
            'method' => 'GET',
            'path' => '/api/v1/banner',
            'status_code' => 200,
            'duration_ms' => 12,
        ],
    ]);

    SystemActivityLog::create([
        'user_id' => $user->id,
        'category' => 'data',
        'subject' => 'client-area',
        'event' => 'client_area_toggle',
        'description' => 'Client Area Development diaktifkan.',
        'context' => [
            'module' => 'client-area',
            'target' => 'dev',
            'previous_status' => false,
            'new_status' => true,
        ],
    ]);

    $this->actingAs($user)
        ->get(route('system-logs.show', ['category' => 'login']))
        ->assertSuccessful()
        ->assertSeeText('System Log')
        ->assertSeeText('Login');

    $this->actingAs($user)
        ->get(route('system-logs.show', ['category' => 'api']))
        ->assertSuccessful()
        ->assertSeeText('API')
        ->assertSeeText('Banner')
        ->assertSeeText('/api/v1/banner');

    $this->actingAs($user)
        ->get(route('system-logs.show', ['category' => 'data']))
        ->assertSuccessful()
        ->assertSeeText('Data')
        ->assertSeeText('Client Area Development diaktifkan.')
        ->assertSeeText('System Settings');
});

test('superadmin can filter api logs by module category', function () {
    $user = User::factory()->superadmin()->create();

    SystemActivityLog::create([
        'user_id' => $user->id,
        'category' => 'api',
        'subject' => 'banner',
        'event' => 'api_request',
        'description' => 'GET Banner API diakses.',
        'context' => [
            'module' => 'banner',
            'method' => 'GET',
            'path' => '/api/v1/banner',
            'status_code' => 200,
            'duration_ms' => 10,
        ],
    ]);

    SystemActivityLog::create([
        'user_id' => $user->id,
        'category' => 'api',
        'subject' => 'privacy-policy',
        'event' => 'api_request',
        'description' => 'GET Kebijakan Privasi API diakses.',
        'context' => [
            'module' => 'privacy-policy',
            'method' => 'GET',
            'path' => '/api/v1/privacy-policy',
            'status_code' => 200,
            'duration_ms' => 15,
        ],
    ]);

    $this->actingAs($user)
        ->get(route('system-logs.show', ['category' => 'api', 'module' => 'banner']))
        ->assertSuccessful()
        ->assertSeeText('/api/v1/banner')
        ->assertDontSeeText('/api/v1/privacy-policy');
});

test('admin users cannot access system log pages', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('system-logs.show', ['category' => 'login']))
        ->assertForbidden();
});

test('superadmin can filter data logs by module category', function () {
    $user = User::factory()->superadmin()->create();

    SystemActivityLog::create([
        'user_id' => $user->id,
        'category' => 'data',
        'subject' => 'banner',
        'event' => 'data_create',
        'description' => 'Aksi tambah pada Banner dari backdoor.',
        'context' => [
            'module' => 'banner',
            'action' => 'create',
            'action_label' => 'tambah',
            'path' => '/banner',
            'status_code' => 302,
        ],
    ]);

    SystemActivityLog::create([
        'user_id' => $user->id,
        'category' => 'data',
        'subject' => 'user-management',
        'event' => 'data_update',
        'description' => 'Aksi ubah pada User Management dari backdoor.',
        'context' => [
            'module' => 'user-management',
            'action' => 'update',
            'action_label' => 'ubah',
            'path' => '/user-management/1',
            'status_code' => 302,
        ],
    ]);

    $this->actingAs($user)
        ->get(route('system-logs.show', ['category' => 'data', 'module' => 'banner']))
        ->assertSuccessful()
        ->assertSeeText('/banner')
        ->assertDontSeeText('/user-management/1');
});

test('superadmin can filter logs by search keyword, event and date range', function () {
    $user = User::factory()->superadmin()->create(['name' => 'Budi Tester']);

    SystemActivityLog::create([
        'user_id' => $user->id,
        'category' => 'data',
        'subject' => 'banner',
        'event' => 'data_create',
        'description' => 'Log lama tambah banner.',
        'ip_address' => '10.0.0.1',
        'created_at' => '2026-01-10 08:00:00',
    ]);

    SystemActivityLog::create([
        'user_id' => null,
        'category' => 'data',
        'subject' => 'banner',
        'event' => 'data_delete',
        'description' => 'Log baru hapus banner.',
        'ip_address' => '10.0.0.2',
    ]);

    $route = fn (array $query) => route('system-logs.show', ['category' => 'data'] + $query);

    $this->actingAs($user)->get($route(['q' => 'Budi', 'date_from' => '2026-01-01']))
        ->assertSuccessful()
        ->assertSeeText('Log lama tambah banner.')
        ->assertDontSeeText('Log baru hapus banner.');

    $this->actingAs($user)->get($route(['q' => '10.0.0.2', 'date_from' => '2026-01-01']))
        ->assertSeeText('Log baru hapus banner.')
        ->assertDontSeeText('Log lama tambah banner.');

    $this->actingAs($user)->get($route(['event' => 'data_delete', 'date_from' => '2026-01-01']))
        ->assertSeeText('Log baru hapus banner.')
        ->assertDontSeeText('Log lama tambah banner.');

    $this->actingAs($user)->get($route(['date_from' => '2026-01-01', 'date_to' => '2026-01-31']))
        ->assertSeeText('Log lama tambah banner.')
        ->assertDontSeeText('Log baru hapus banner.');

    $this->actingAs($user)->get($route(['date_from' => '2026-02-01', 'date_to' => '2026-01-01']))
        ->assertSessionHasErrors('date_to');
});

test('superadmin can filter logs by time range within a day', function () {
    $user = User::factory()->superadmin()->create();

    foreach (['08:00:00' => 'Log pagi.', '15:00:00' => 'Log sore.'] as $time => $description) {
        SystemActivityLog::create([
            'user_id' => $user->id,
            'category' => 'data',
            'subject' => 'banner',
            'event' => 'data_update',
            'description' => $description,
            'created_at' => "2026-01-10 {$time}",
        ]);
    }

    $this->actingAs($user)
        ->get(route('system-logs.show', [
            'category' => 'data',
            'date_from' => '2026-01-10T07:00',
            'date_to' => '2026-01-10T12:00',
        ]))
        ->assertSuccessful()
        ->assertSeeText('Log pagi.')
        ->assertDontSeeText('Log sore.');
});

test('superadmin can filter api logs by status code', function () {
    $user = User::factory()->superadmin()->create();

    foreach ([200 => '/api/v1/ok', 404 => '/api/v1/missing', 500 => '/api/v1/broken'] as $code => $path) {
        SystemActivityLog::create([
            'user_id' => $user->id,
            'category' => 'api',
            'subject' => 'banner',
            'event' => 'api_request',
            'description' => "GET {$path}",
            'context' => ['module' => 'banner', 'method' => 'GET', 'path' => $path, 'status_code' => $code],
        ]);
    }

    $get = fn (string $status) => $this->actingAs($user)
        ->get(route('system-logs.show', ['category' => 'api', 'status' => $status]));

    $get('404')->assertSuccessful()
        ->assertSeeText('/api/v1/missing')
        ->assertDontSeeText('/api/v1/ok')
        ->assertDontSeeText('/api/v1/broken');

    $get('5xx')->assertSeeText('/api/v1/broken')
        ->assertDontSeeText('/api/v1/missing')
        ->assertDontSeeText('/api/v1/ok');

    $get('4xx')->assertSeeText('/api/v1/missing')
        ->assertDontSeeText('/api/v1/broken');

    $get('abc')->assertSessionHasErrors('status');
});

test('system log page shows only today by default and lets you browse by day', function () {
    $user = User::factory()->superadmin()->create();

    foreach ([
        'Log hari ini.' => now(),
        'Log kemarin.' => now()->subDay(),
        'Log tiga hari lalu.' => now()->subDays(3),
    ] as $description => $at) {
        SystemActivityLog::create([
            'category' => 'data', 'subject' => 'banner', 'event' => 'data_update',
            'description' => $description, 'created_at' => $at,
        ]);
    }

    $show = fn (array $query = []) => $this->actingAs($user)
        ->get(route('system-logs.show', ['category' => 'data'] + $query));

    $show()->assertSuccessful()
        ->assertSeeText('Log hari ini.')
        ->assertDontSeeText('Log kemarin.')
        ->assertDontSeeText('Log tiga hari lalu.')
        ->assertSeeText('Tanggal');

    $show(['date' => now()->subDay()->toDateString()])
        ->assertSeeText('Log kemarin.')
        ->assertDontSeeText('Log hari ini.')
        ->assertSee(route('system-logs.show', ['category' => 'data', 'date' => now()->toDateString()]), false);

    $show(['date' => now()->subDays(3)->toDateString()])
        ->assertSeeText('Log tiga hari lalu.')
        ->assertDontSeeText('Log kemarin.');
});

test('system log day view falls back to today for a future date and rejects bad dates', function () {
    $user = User::factory()->superadmin()->create();

    SystemActivityLog::create(['category' => 'login', 'event' => 'login', 'description' => 'Masuk hari ini.']);

    $this->actingAs($user)
        ->get(route('system-logs.show', ['category' => 'login', 'date' => now()->addDays(5)->toDateString()]))
        ->assertSuccessful()
        ->assertSeeText('Masuk hari ini.');

    $this->actingAs($user)
        ->get(route('system-logs.show', ['category' => 'login', 'date' => 'bukan-tanggal']))
        ->assertSessionHasErrors('date');
});

test('system log module counts and events follow the selected day', function () {
    $user = User::factory()->superadmin()->create();

    SystemActivityLog::create(['category' => 'data', 'subject' => 'banner', 'event' => 'data_create', 'description' => 'a', 'created_at' => now()->subDay()]);
    SystemActivityLog::create(['category' => 'data', 'subject' => 'glosarium', 'event' => 'data_delete', 'description' => 'b']);

    $this->actingAs($user)
        ->get(route('system-logs.show', ['category' => 'data']))
        ->assertSeeText('data_delete')
        ->assertDontSeeText('data_create');
});

test('system log histogram buckets volume and errors across the selected day', function () {
    $user = User::factory()->superadmin()->create();
    $day = now()->subDay()->startOfDay();

    foreach ([[8, 200], [8, 500], [8, 404], [15, 200]] as [$hour, $status]) {
        SystemActivityLog::create([
            'category' => 'api', 'subject' => 'banner', 'event' => 'api_request', 'description' => 'GET /api/v1/banner',
            'context' => ['status_code' => $status], 'created_at' => $day->copy()->setTime($hour, 5),
        ]);
    }

    $histogram = SystemActivityLog::query()->where('category', 'api')
        ->histogram($day->copy(), $day->copy()->endOfDay(), 24);

    $byHour = collect($histogram['buckets'])->mapWithKeys(fn ($b) => [(int) date('G', $b['start']) => $b]);

    expect($histogram['buckets'])->toHaveCount(24)
        ->and(array_sum(array_column($histogram['buckets'], 'total')))->toBe(4)
        ->and($byHour[8]['total'])->toBe(3)
        ->and($byHour[8]['errors'])->toBe(2)
        ->and($byHour[15]['errors'])->toBe(0);

    $this->actingAs($user)
        ->get(route('system-logs.show', ['category' => 'api', 'date' => $day->toDateString()]))
        ->assertSuccessful()
        ->assertSee('id="log-histogram"', false)
        ->assertSeeText('Volume log');
});

test('system log top panel breaks each item down by success, 4xx and error', function () {
    $user = User::factory()->superadmin()->create(['name' => 'Budi Top']);

    foreach ([[200, 'banner', '10.0.0.1', $user->id], [200, 'banner', '10.0.0.1', $user->id], [404, 'banner', '10.0.0.1', null], [500, 'glosarium', '10.0.0.2', null]] as [$status, $module, $ip, $userId]) {
        SystemActivityLog::create([
            'category' => 'api', 'subject' => $module, 'event' => 'api_request', 'description' => 'GET x',
            'ip_address' => $ip, 'user_id' => $userId, 'context' => ['status_code' => $status],
        ]);
    }

    SystemActivityLog::create(['category' => 'api', 'subject' => 'keamanan', 'event' => 'ip_lockout', 'description' => 'IP diblokir', 'ip_address' => '10.0.0.1']);

    $breakdown = SystemActivityLog::query()->where('category', 'api')->breakdown(['event', 'ip_address', 'user_name', 'subject']);

    expect($breakdown['event']['api_request'])->toBe(['total' => 4, 'success' => 2, 'warning' => 1, 'error' => 1])
        ->and($breakdown['event']['ip_lockout'])->toBe(['total' => 1, 'success' => 0, 'warning' => 0, 'error' => 1])
        ->and($breakdown['ip_address']['10.0.0.1'])->toBe(['total' => 4, 'success' => 2, 'warning' => 1, 'error' => 1])
        ->and($breakdown['user_name']['Budi Top']['success'])->toBe(2)
        ->and($breakdown['user_name']['system']['total'])->toBe(3)
        ->and($breakdown['subject']['glosarium']['error'])->toBe(1)
        ->and(array_key_first($breakdown['ip_address']))->toBe('10.0.0.1');

    $this->actingAs($user)
        ->get(route('system-logs.show', ['category' => 'api']))
        ->assertSuccessful()
        ->assertSeeText('Sukses 2')
        ->assertSeeText('4xx 1')
        ->assertSeeText('Error 1')
        ->assertSeeText('system')
        ->assertSeeText('% sukses');
});

test('system log top panel lists every ip, not just the first few', function () {
    $user = User::factory()->superadmin()->create();

    foreach (range(1, 12) as $n) {
        SystemActivityLog::create([
            'category' => 'api', 'subject' => 'banner', 'event' => 'api_request', 'description' => 'GET x',
            'ip_address' => "198.51.100.{$n}", 'context' => ['status_code' => 200],
        ]);
    }

    $response = $this->actingAs($user)->get(route('system-logs.show', ['category' => 'api']));

    $response->assertSuccessful()->assertSeeText('12 unik');

    foreach (range(1, 12) as $n) {
        $response->assertSee('data-label="198.51.100.' . $n . '"', false);
    }
});

test('the filters dropdown is closed on load even when a filter is active', function () {
    $user = User::factory()->superadmin()->create();

    $html = $this->actingAs($user)
        ->get(route('system-logs.show', ['category' => 'api', 'status' => '403']))
        ->assertSuccessful()
        ->getContent();

    preg_match_all('/<details[^>]*data-dropdown[^>]*>/', $html, $matches);

    expect($matches[0])->toHaveCount(2)
        ->and(implode('', $matches[0]))->not->toMatch('/\bopen\b/');
});
