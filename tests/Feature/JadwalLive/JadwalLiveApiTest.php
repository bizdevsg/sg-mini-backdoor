<?php

use App\Models\JadwalLive;
use App\Models\User;
use App\Support\ApiJsonCacheService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->withHeaders(['X-Client-Type' => 'mobile-app']);
});

function jadwalLive(string $title, string $startTime = '19:30', ?string $url = 'https://youtube.com/live/abc'): JadwalLive
{
    return JadwalLive::query()->create([
        'title' => $title,
        'start_time' => $startTime,
        'live_url' => $url,
    ]);
}

test('jadwal live api lists schedules from the earliest start time with search and pagination', function () {
    jadwalLive('Analisa Sore', '16:00');
    jadwalLive('Analisa Malam', '20:00');
    jadwalLive('Sesi Pagi', '08:15');
    app(ApiJsonCacheService::class)->refreshJadwalLive();

    $this->getJson('/api/v1/jadwal-live', apiKeyHeaders())
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('data.0.title', 'Sesi Pagi')
        ->assertJsonPath('data.0.start_time', '08:15')
        ->assertJsonPath('data.2.title', 'Analisa Malam')
        ->assertJsonStructure(['data' => [['id', 'title', 'start_time', 'live_url', 'created_at', 'updated_at']], 'meta', 'links']);

    $this->getJson('/api/v1/jadwal-live?search=malam', apiKeyHeaders())
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.title', 'Analisa Malam');

    $this->getJson('/api/v1/jadwal-live?per_page=2&page=2', apiKeyHeaders())
        ->assertSuccessful()
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonCount(1, 'data');
});

test('jadwal live api shows a schedule by id or returns 404', function () {
    $jadwal = jadwalLive('Analisa Emas', '19:30', 'https://youtube.com/live/emas');
    app(ApiJsonCacheService::class)->refreshJadwalLive();

    $this->getJson("/api/v1/jadwal-live/{$jadwal->id}", apiKeyHeaders())
        ->assertSuccessful()
        ->assertJsonPath('data.title', 'Analisa Emas')
        ->assertJsonPath('data.start_time', '19:30')
        ->assertJsonPath('data.live_url', 'https://youtube.com/live/emas');

    $this->getJson('/api/v1/jadwal-live/99999', apiKeyHeaders())
        ->assertNotFound()
        ->assertJsonPath('error.code', 'NOT_FOUND')
        ->assertJsonPath('error.message', 'Jadwal live tidak ditemukan.');

    $this->getJson('/api/v1/jadwal-live/bukan-angka', apiKeyHeaders())->assertNotFound();
});

test('jadwal live api builds its cache on first request', function () {
    // Folder cache tes dipakai bersama antartes, jadi mulai dari kondisi tanpa file cache.
    File::delete(storage_path('framework/testing/api-json-cache/jadwal-live.json'));
    jadwalLive('Tanpa Refresh Manual', '09:00');

    $this->getJson('/api/v1/jadwal-live', apiKeyHeaders())
        ->assertSuccessful()
        ->assertJsonPath('data.0.title', 'Tanpa Refresh Manual');
});

test('jadwal live api requires a valid api key', function () {
    $this->getJson('/api/v1/jadwal-live')->assertForbidden();
});

test('admin changes keep the jadwal live api in sync', function () {
    $cache = app(ApiJsonCacheService::class);
    $admin = User::factory()->create();

    $this->actingAs($admin)->post(route('jadwal-live.store'), [
        'title' => 'Sesi Baru',
        'start_time' => '10:00',
        'live_url' => 'https://youtube.com/live/baru',
    ])->assertRedirect(route('jadwal-live.index'));

    expect(array_column($cache->jadwalLiveItems(), 'title'))->toBe(['Sesi Baru']);

    $jadwal = JadwalLive::query()->firstOrFail();

    $this->actingAs($admin)->put(route('jadwal-live.update', $jadwal), [
        'title' => 'Sesi Diubah',
        'start_time' => '11:30',
        'live_url' => 'https://youtube.com/live/baru',
    ])->assertRedirect(route('jadwal-live.index'));

    expect($cache->jadwalLiveItems()[0])->toMatchArray(['title' => 'Sesi Diubah', 'start_time' => '11:30']);

    $this->actingAs($admin)->delete(route('jadwal-live.destroy', $jadwal))->assertRedirect(route('jadwal-live.index'));

    expect($cache->jadwalLiveItems())->toBe([]);
});

test('jadwal live form rejects missing or invalid data', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)->post(route('jadwal-live.store'), [])
        ->assertSessionHasErrors(['title', 'start_time', 'live_url']);

    $this->actingAs($admin)->post(route('jadwal-live.store'), [
        'title' => 'X',
        'start_time' => '10:00',
        'live_url' => 'bukan url',
    ])->assertSessionHasErrors(['live_url']);

    expect(JadwalLive::query()->count())->toBe(0);
});
