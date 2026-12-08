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

    SystemActivityLog::query()->create([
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

    SystemActivityLog::query()->create([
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
        ->assertSee('System Log')
        ->assertSee('Login');

    $this->actingAs($user)
        ->get(route('system-logs.show', ['category' => 'api']))
        ->assertSuccessful()
        ->assertSee('API')
        ->assertSee('Banner')
        ->assertSee('/api/v1/banner');

    $this->actingAs($user)
        ->get(route('system-logs.show', ['category' => 'data']))
        ->assertSuccessful()
        ->assertSee('Data')
        ->assertSee('Client Area Development diaktifkan.')
        ->assertSee('System Settings');
});

test('superadmin can filter api logs by module category', function () {
    $user = User::factory()->superadmin()->create();

    SystemActivityLog::query()->create([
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

    SystemActivityLog::query()->create([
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
        ->assertSee('/api/v1/banner')
        ->assertDontSee('/api/v1/privacy-policy');
});

test('admin users cannot access system log pages', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('system-logs.show', ['category' => 'login']))
        ->assertForbidden();
});

test('superadmin can filter data logs by module category', function () {
    $user = User::factory()->superadmin()->create();

    SystemActivityLog::query()->create([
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

    SystemActivityLog::query()->create([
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
        ->assertSee('/banner')
        ->assertDontSee('/user-management/1');
});

test('superadmin can filter logs by search keyword, event and date range', function () {
    $user = User::factory()->superadmin()->create(['name' => 'Budi Tester']);

    $old = SystemActivityLog::query()->create([
        'user_id' => $user->id,
        'category' => 'data',
        'subject' => 'banner',
        'event' => 'data_create',
        'description' => 'Log lama tambah banner.',
        'ip_address' => '10.0.0.1',
    ]);
    $old->forceFill(['created_at' => '2026-01-10 08:00:00'])->save();

    SystemActivityLog::query()->create([
        'user_id' => null,
        'category' => 'data',
        'subject' => 'banner',
        'event' => 'data_delete',
        'description' => 'Log baru hapus banner.',
        'ip_address' => '10.0.0.2',
    ]);

    $route = fn (array $query) => route('system-logs.show', ['category' => 'data'] + $query);

    $this->actingAs($user)->get($route(['q' => 'Budi']))
        ->assertSuccessful()
        ->assertSee('Log lama tambah banner.')
        ->assertDontSee('Log baru hapus banner.');

    $this->actingAs($user)->get($route(['q' => '10.0.0.2']))
        ->assertSee('Log baru hapus banner.')
        ->assertDontSee('Log lama tambah banner.');

    $this->actingAs($user)->get($route(['event' => 'data_delete']))
        ->assertSee('Log baru hapus banner.')
        ->assertDontSee('Log lama tambah banner.');

    $this->actingAs($user)->get($route(['date_from' => '2026-01-01', 'date_to' => '2026-01-31']))
        ->assertSee('Log lama tambah banner.')
        ->assertDontSee('Log baru hapus banner.');

    $this->actingAs($user)->get($route(['date_from' => '2026-02-01', 'date_to' => '2026-01-01']))
        ->assertSessionHasErrors('date_to');
});

test('superadmin can filter logs by time range within a day', function () {
    $user = User::factory()->superadmin()->create();

    foreach (['08:00:00' => 'Log pagi.', '15:00:00' => 'Log sore.'] as $time => $description) {
        SystemActivityLog::query()->create([
            'user_id' => $user->id,
            'category' => 'data',
            'subject' => 'banner',
            'event' => 'data_update',
            'description' => $description,
        ])->forceFill(['created_at' => "2026-01-10 {$time}"])->save();
    }

    $this->actingAs($user)
        ->get(route('system-logs.show', [
            'category' => 'data',
            'date_from' => '2026-01-10T07:00',
            'date_to' => '2026-01-10T12:00',
        ]))
        ->assertSuccessful()
        ->assertSee('Log pagi.')
        ->assertDontSee('Log sore.');
});

test('superadmin can filter api logs by status code', function () {
    $user = User::factory()->superadmin()->create();

    foreach ([200 => '/api/v1/ok', 404 => '/api/v1/missing', 500 => '/api/v1/broken'] as $code => $path) {
        SystemActivityLog::query()->create([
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
        ->assertSee('/api/v1/missing')
        ->assertDontSee('/api/v1/ok')
        ->assertDontSee('/api/v1/broken');

    $get('5xx')->assertSee('/api/v1/broken')
        ->assertDontSee('/api/v1/missing')
        ->assertDontSee('/api/v1/ok');

    $get('4xx')->assertSee('/api/v1/missing')
        ->assertDontSee('/api/v1/broken');

    $get('abc')->assertSessionHasErrors('status');
});
