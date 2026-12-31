<?php

use App\Enums\UserRole;
use App\Models\BrochureEvent;
use App\Models\Sales;
use App\Models\SystemActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(LazilyRefreshDatabase::class);

function recordBrochureEvent(string $event, ?Sales $sales = null, ?array $data = null, string $at = '2026-11-15 12:00:00'): void
{
    BrochureEvent::query()->forceCreate([
        'event' => $event,
        'sales_id' => $sales?->id,
        'data' => $data,
        'created_at' => $at,
    ]);
}

test('every allowed event is stored with its sales', function () {
    $sales = Sales::factory()->create(['slug' => 'luna-abc123']);

    foreach (BrochureEvent::EVENTS as $event) {
        $this->postJson('/api/v2/brochure/events', ['event' => $event, 'slug' => 'luna-abc123'])
            ->assertStatus(202)
            ->assertExactJson(['message' => 'Event diterima.']);
    }

    expect(BrochureEvent::query()->where('sales_id', $sales->id)->count())->toBe(12);
});

test('slug is optional and unknown slugs are counted without sales', function (array $payload) {
    Sales::factory()->create();

    $this->postJson('/api/v2/brochure/events', ['event' => 'brochure_open', ...$payload])
        ->assertStatus(202)
        ->assertExactJson(['message' => 'Event diterima.']);

    expect(BrochureEvent::query()->sole()->sales_id)->toBeNull();
})->with([
    'tanpa slug' => [[]],
    'slug null' => [['slug' => null]],
    'slug kosong' => [['slug' => '']],
    'slug tidak dikenal' => [['slug' => 'tidak-ada']],
]);

test('inactive sales still receive their events', function () {
    $sales = Sales::factory()->inactive()->create(['slug' => 'bima-abc123']);

    $this->postJson('/api/v2/brochure/events', ['event' => 'contact_click', 'slug' => 'bima-abc123'])
        ->assertStatus(202);

    expect(BrochureEvent::query()->sole()->sales_id)->toBe($sales->id);
});

test('additional data is stored', function () {
    $this->postJson('/api/v2/brochure/events', [
        'event' => 'quiz_answer',
        'data' => ['question' => 'q-1', 'answer' => 'b', 'slide' => 4, 'correct' => true],
    ])->assertStatus(202);

    expect(BrochureEvent::query()->sole()->data)
        ->toEqual(['question' => 'q-1', 'answer' => 'b', 'slide' => 4, 'correct' => true]);
});

test('invalid events are rejected and not stored', function (array $payload, string $field) {
    $this->postJson('/api/v2/brochure/events', ['event' => 'slide_view', ...$payload])
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'VALIDATION_ERROR')
        ->assertJsonStructure(['error' => ['details' => [$field]]]);

    expect(BrochureEvent::query()->count())->toBe(0);
})->with([
    'event tidak dikenal' => [['event' => 'hack'], 'event'],
    'event kosong' => [['event' => ''], 'event'],
    'data berupa teks' => [['data' => 'abc'], 'data'],
    'data berupa list' => [['data' => [1, 2]], 'data'],
    'data bertingkat' => [['data' => ['a' => ['b' => 1]]], 'data'],
    'nilai email' => [['data' => ['answer' => 'budi@example.com']], 'data'],
    'nilai kalimat' => [['data' => ['answer' => 'nama saya budi']], 'data'],
    'nilai terlalu panjang' => [['data' => ['answer' => str_repeat('a', 101)]], 'data'],
    'nilai null' => [['data' => ['answer' => null]], 'data'],
    'key tidak valid' => [['data' => ['nama lengkap' => 'x']], 'data'],
    'terlalu banyak key' => [['data' => array_combine(array_map(fn ($i) => "k{$i}", range(1, 11)), range(1, 11))], 'data'],
    'slug terlalu panjang' => [['slug' => str_repeat('a', 101)], 'slug'],
]);

test('oversized body is rejected', function () {
    $this->postJson('/api/v2/brochure/events', ['event' => 'slide_view', 'padding' => str_repeat('a', 5000)])
        ->assertStatus(413);

    expect(BrochureEvent::query()->count())->toBe(0);
});

test('non json requests are rejected', function () {
    $this->post('/api/v2/brochure/events', ['event' => 'brochure_open'])->assertStatus(415);

    expect(BrochureEvent::query()->count())->toBe(0);
});

test('no visitor data is stored', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.77'])
        ->withHeader('User-Agent', 'AgenUnik/1.0')
        ->postJson('/api/v2/brochure/events', ['event' => 'brochure_open'])
        ->assertStatus(202);

    expect(Schema::getColumnListing('brochure_events'))
        ->toEqualCanonicalizing(['id', 'event', 'sales_id', 'data', 'created_at'])
        ->and(json_encode(BrochureEvent::query()->sole()->getAttributes()))
        ->not->toContain('203.0.113.77')
        ->not->toContain('AgenUnik')
        ->and(SystemActivityLog::query()->count())->toBe(0);
});

test('events api is rate limited per ip', function () {
    foreach (range(1, 120) as $ignored) {
        $this->postJson('/api/v2/brochure/events', ['event' => 'slide_next'])->assertStatus(202);
    }

    $this->postJson('/api/v2/brochure/events', ['event' => 'slide_next'])->assertTooManyRequests();

    expect(BrochureEvent::query()->count())->toBe(120);
});

test('events api works cross origin without csrf or session', function () {
    $routes = app('router')->getRoutes();
    $route = $routes->match(request()->create('/api/v2/brochure/events', 'POST'));

    // Tanpa grup 'web' berarti tidak ada session maupun CSRF; route admin tetap memakainya.
    expect($route->gatherMiddleware())->not->toContain('web')
        ->and($routes->getByName('sales.store')->gatherMiddleware())->toContain('web');

    $this->call('OPTIONS', '/api/v2/brochure/events', server: $this->transformHeadersToServerVars([
        'Origin' => 'https://bizdevsg.github.io',
        'Access-Control-Request-Method' => 'POST',
        'Access-Control-Request-Headers' => 'content-type',
    ]))
        ->assertNoContent()
        ->assertHeader('Access-Control-Allow-Origin', 'https://bizdevsg.github.io')
        ->assertHeader('Access-Control-Allow-Headers', 'accept, content-type');

    $this->withHeader('Origin', 'http://localhost:4321')
        ->postJson('/api/v2/brochure/events', ['event' => 'brochure_open'])
        ->assertStatus(202)
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:4321');

    $this->withHeader('Origin', 'https://evil.example')
        ->postJson('/api/v2/brochure/events', ['event' => 'brochure_open'])
        ->assertHeaderMissing('Access-Control-Allow-Origin');
});

test('statistics page needs the brochure permission', function () {
    $this->get(route('brochure-stats.index'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create(['role' => UserRole::AdminHost]));
    expect($this->get(route('brochure-stats.index'))->status())->not->toBe(200);

    $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    $this->get(route('brochure-stats.index'))->assertSuccessful();
});

test('statistics are summarised per sales and date range', function () {
    $luna = Sales::factory()->create(['name' => 'Luna']);
    $bima = Sales::factory()->create(['name' => 'Bima']);

    recordBrochureEvent('brochure_open', $luna, at: '2026-11-10 00:00:00');
    recordBrochureEvent('brochure_open', $luna, at: '2026-11-20 23:59:59');
    recordBrochureEvent('brochure_complete', $luna);
    recordBrochureEvent('contact_click', $luna);
    recordBrochureEvent('video_play', $luna, ['video' => 'tutorial-1']);
    recordBrochureEvent('video_play', $luna, ['video' => 'tutorial-1']);
    recordBrochureEvent('video_play', $bima, ['video' => 'tutorial-2']);
    recordBrochureEvent('video_play', $bima);
    recordBrochureEvent('brochure_open');
    recordBrochureEvent('slide_view', $luna);
    // Di luar rentang tanggal.
    recordBrochureEvent('brochure_open', $luna, at: '2026-11-09 23:59:59');
    recordBrochureEvent('brochure_open', $luna, at: '2026-11-21 00:00:00');

    $this->actingAs(User::factory()->superadmin()->create());
    $range = ['from' => '2026-11-10', 'to' => '2026-11-20'];

    $response = $this->get(route('brochure-stats.index', $range))->assertSuccessful();
    $rows = collect($response->viewData('rows'))->keyBy('name');
    $videos = collect($response->viewData('videos'))->mapWithKeys(fn ($row) => [$row->video ?? '-' => (int) $row->total]);

    expect($response->viewData('totals')->all())->toBe([
        'brochure_open' => 3,
        'brochure_complete' => 1,
        'video_play' => 4,
        'contact_click' => 1,
    ])
        ->and($rows['Luna']['counts'])->toBe(['brochure_open' => 2, 'brochure_complete' => 1, 'video_play' => 2, 'contact_click' => 1])
        ->and($rows['Bima']['counts']['video_play'])->toBe(2)
        ->and($rows['Tanpa sales']['counts']['brochure_open'])->toBe(1)
        ->and($videos->all())->toEqualCanonicalizing(['tutorial-1' => 2, 'tutorial-2' => 1, '-' => 1]);

    $filtered = $this->get(route('brochure-stats.index', [...$range, 'sales' => (string) $bima->id]));
    expect(collect($filtered->viewData('rows'))->pluck('name')->all())->toBe(['Bima'])
        ->and($filtered->viewData('totals')['video_play'])->toBe(2)
        ->and($filtered->viewData('totals')['brochure_open'])->toBe(0);

    $none = $this->get(route('brochure-stats.index', [...$range, 'sales' => 'none']));
    expect(collect($none->viewData('rows'))->pluck('name')->all())->toBe(['Tanpa sales'])
        ->and($none->viewData('totals')['brochure_open'])->toBe(1);
});

test('statistics page defaults to the last 30 days and validates the filter', function () {
    $this->travelTo('2026-12-01 10:00:00');
    $this->actingAs(User::factory()->superadmin()->create());

    $response = $this->get(route('brochure-stats.index'))->assertSuccessful();

    expect($response->viewData('from'))->toBe('2026-11-02')
        ->and($response->viewData('to'))->toBe('2026-12-01');

    $this->get(route('brochure-stats.index', ['from' => '2026-11-20', 'to' => '2026-11-10']))
        ->assertInvalid(['to']);
    $this->get(route('brochure-stats.index', ['sales' => '1 OR 1=1']))
        ->assertInvalid(['sales']);
});

test('trend is bucketed per day and includes empty days', function () {
    $sales = Sales::factory()->create();
    recordBrochureEvent('brochure_open', $sales, at: '2026-11-10 00:00:00');
    recordBrochureEvent('brochure_open', null, at: '2026-11-10 23:59:59');
    recordBrochureEvent('contact_click', $sales, at: '2026-11-12 08:00:00');
    recordBrochureEvent('slide_view', $sales, at: '2026-11-11 08:00:00');

    $this->actingAs(User::factory()->superadmin()->create());

    $response = $this->get(route('brochure-stats.index', ['from' => '2026-11-10', 'to' => '2026-11-12']))
        ->assertSuccessful()
        ->assertSee('<polyline', false)
        ->assertSee('Lihat angka per hari');
    $trend = $response->viewData('trend');

    expect($trend['unit'])->toBe('hari')
        ->and(array_column($trend['points'], 'counts'))->toBe([
            ['brochure_open' => 2, 'brochure_complete' => 0, 'video_play' => 0, 'contact_click' => 0],
            ['brochure_open' => 0, 'brochure_complete' => 0, 'video_play' => 0, 'contact_click' => 0],
            ['brochure_open' => 0, 'brochure_complete' => 0, 'video_play' => 0, 'contact_click' => 1],
        ]);

    $filtered = $this->get(route('brochure-stats.index', ['from' => '2026-11-10', 'to' => '2026-11-12', 'sales' => (string) $sales->id]));
    expect($filtered->viewData('trend')['points'][0]['counts']['brochure_open'])->toBe(1);
});

test('long ranges switch to monthly buckets', function () {
    recordBrochureEvent('brochure_open', at: '2026-01-15 10:00:00');
    recordBrochureEvent('brochure_open', at: '2026-01-31 10:00:00');
    recordBrochureEvent('brochure_open', at: '2026-06-01 10:00:00');

    $this->actingAs(User::factory()->superadmin()->create());

    $trend = $this->get(route('brochure-stats.index', ['from' => '2026-01-01', 'to' => '2026-06-30']))
        ->assertSuccessful()
        ->viewData('trend');

    expect($trend['unit'])->toBe('bulan')
        ->and(array_map(fn (array $point) => $point['counts']['brochure_open'], $trend['points']))->toBe([2, 0, 0, 0, 0, 1]);
});

test('empty and out of bounds ranges are handled', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->get(route('brochure-stats.index'))
        ->assertSuccessful()
        ->assertSee('Belum ada data pada filter ini.')
        ->assertDontSee('<polyline', false);

    $this->get(route('brochure-stats.index', ['from' => '1900-01-01']))->assertInvalid(['from']);
    $this->get(route('brochure-stats.index', ['to' => '9999-12-31']))->assertInvalid(['to']);
});
