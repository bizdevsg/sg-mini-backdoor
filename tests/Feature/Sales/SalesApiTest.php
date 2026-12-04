<?php

use App\Models\Sales;
use App\Models\SystemActivityLog;
use App\Support\ApiJsonCacheService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    Sales::factory()->create([
        'name' => 'Luna',
        'slug' => 'luna-solid',
        'whatsapp_number' => '6281234567890',
    ]);
    app(ApiJsonCacheService::class)->refreshSales();
});

test('public api returns only slug name and number without api key', function () {
    $this->getJson('/api/v1/sales/luna-solid')
        ->assertOk()
        ->assertExactJson(['data' => [
            'slug' => 'luna-solid',
            'name' => 'Luna',
            'whatsapp_number' => '6281234567890',
        ]]);
});

test('unknown and inactive sales return the same 404', function () {
    Sales::factory()->inactive()->create(['slug' => 'bima-solid']);
    app(ApiJsonCacheService::class)->refreshSales();

    foreach (['bima-solid', 'tidak-ada'] as $slug) {
        $this->getJson("/api/v1/sales/{$slug}")
            ->assertNotFound()
            ->assertJsonPath('error.code', 'NOT_FOUND')->assertJsonPath('error.message', 'Sales tidak ditemukan.');
    }
});

test('there is no public list of sales', function () {
    $this->getJson('/api/v1/sales')->assertNotFound();
    $this->getJson('/api/v1/sales/')->assertNotFound();
});

test('visitor ip is not written to the activity log', function () {
    $this->getJson('/api/v1/sales/luna-solid')->assertOk();

    expect(SystemActivityLog::query()->count())->toBe(0);
});

test('public api is rate limited per ip', function () {
    foreach (range(1, 60) as $ignored) {
        $this->getJson('/api/v1/sales/luna-solid')->assertOk();
    }

    $this->withHeader('Origin', 'https://bizdevsg.github.io')
        ->getJson('/api/v1/sales/luna-solid')
        ->assertTooManyRequests()
        ->assertHeader('Access-Control-Allow-Origin', 'https://bizdevsg.github.io');

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
        ->getJson('/api/v1/sales/luna-solid')
        ->assertOk();
});

test('allowed origins get cors headers on success and 404', function (string $origin) {
    $this->withHeader('Origin', $origin)
        ->getJson('/api/v1/sales/luna-solid')
        ->assertOk()
        ->assertHeader('Access-Control-Allow-Origin', $origin);

    $this->withHeader('Origin', $origin)
        ->getJson('/api/v1/sales/tidak-ada')
        ->assertNotFound()
        ->assertHeader('Access-Control-Allow-Origin', $origin);
})->with(['https://bizdevsg.github.io', 'http://localhost:4321']);

test('other origins get no cors permission', function () {
    $this->withHeader('Origin', 'https://evil.example')
        ->getJson('/api/v1/sales/luna-solid')
        ->assertHeaderMissing('Access-Control-Allow-Origin');
});

test('preflight is answered only for allowed origins', function () {
    $headers = ['Origin' => 'http://localhost:4321', 'Access-Control-Request-Method' => 'GET'];

    $this->call('OPTIONS', '/api/v1/sales/luna-solid', server: $this->transformHeadersToServerVars($headers))
        ->assertNoContent()
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:4321');

    $headers['Origin'] = 'https://evil.example';

    $this->call('OPTIONS', '/api/v1/sales/luna-solid', server: $this->transformHeadersToServerVars($headers))
        ->assertHeaderMissing('Access-Control-Allow-Origin');
});

test('cors behaviour of other api endpoints is unchanged', function () {
    // Request brosur lebih dulu untuk memastikan konfigurasi CORS dipulihkan sesudahnya.
    $this->withHeader('Origin', 'http://localhost:4321')->getJson('/api/v1/sales/luna-solid');

    $this->call('OPTIONS', '/api/v1/berita', server: $this->transformHeadersToServerVars([
        'Origin' => 'https://evil.example',
        'Access-Control-Request-Method' => 'GET',
    ]))->assertHeader('Access-Control-Allow-Origin', '*');
});

test('sales api cache follows admin changes without manual refresh', function () {
    $this->actingAs(App\Models\User::factory()->superadmin()->create());
    $sales = Sales::query()->where('slug', 'luna-solid')->sole();

    $this->put(route('sales.update', $sales), ['name' => 'Luna Baru', 'whatsapp_number' => '6281200000000', 'is_active' => '1']);
    $this->getJson('/api/v1/sales/luna-solid')->assertOk()->assertJsonPath('data.name', 'Luna Baru');

    $this->patch(route('sales.status', $sales), ['is_active' => 0]);
    $this->getJson('/api/v1/sales/luna-solid')->assertNotFound();

    $this->patch(route('sales.status', $sales), ['is_active' => 1]);
    $this->getJson('/api/v1/sales/luna-solid')->assertOk();
});
