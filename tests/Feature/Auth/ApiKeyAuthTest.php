<?php

use App\Models\Banner;
use App\Support\ApiJsonCacheService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('api rejects requests without api key', function () {
    $this->getJson('/api/v1/banner')
        ->assertForbidden()
        ->assertJsonPath('error.message', 'API key tidak valid.');
});

test('api accepts requests with valid api key header', function () {
    $banner = Banner::factory()->create([
        'is_active' => true,
    ]);

    app(ApiJsonCacheService::class)->refreshBanner();

    $this->getJson('/api/v1/banner', apiKeyHeaders())
        ->assertSuccessful()
        ->assertJsonPath('data.0.id', $banner->id);
});

test('api rejects requests with an invalid api key', function () {
    config()->set('api-auth.key_hash', hash('sha256', 'valid-api-key'));

    $this->getJson('/api/v1/banner', [
        'X-API-Key' => 'invalid-api-key',
    ])->assertForbidden()
        ->assertJsonPath('error.message', 'API key tidak valid.');
});

test('api rejects requests when api key hash is malformed', function () {
    config()->set('api-auth.key_hash', 'not-a-sha256-hash');

    $this->getJson('/api/v1/banner', [
        'X-API-Key' => 'any-api-key',
    ])->assertForbidden()
        ->assertJsonPath('error.message', 'API key belum dikonfigurasi.');
});

test('api blocks an ip with 429 after too many invalid api key attempts', function () {
    config()->set('api-auth.key_hash', hash('sha256', 'valid-api-key'));
    config()->set('api-auth.max_failed_attempts', 3);

    foreach (range(1, 3) as $attempt) {
        $this->getJson('/api/v1/banner', ['X-API-Key' => 'wrong-key', 'X-Client-Type' => 'mobile-app'])->assertForbidden();
    }

    $this->getJson('/api/v1/banner', ['X-API-Key' => 'wrong-key', 'X-Client-Type' => 'mobile-app'])
        ->assertStatus(429)
        ->assertJsonPath('error.code', 'TOO_MANY_REQUESTS')
        ->assertHeader('Retry-After');
});

test('api keeps blocking a locked ip even when it then sends the valid key', function () {
    config()->set('api-auth.key_hash', hash('sha256', 'valid-api-key'));
    config()->set('api-auth.max_failed_attempts', 2);

    foreach (range(1, 2) as $attempt) {
        $this->getJson('/api/v1/banner', ['X-API-Key' => 'wrong-key', 'X-Client-Type' => 'mobile-app'])->assertForbidden();
    }

    $this->getJson('/api/v1/banner', ['X-API-Key' => 'valid-api-key', 'X-Client-Type' => 'mobile-app'])->assertStatus(429);
});

test('valid api key requests do not count toward the failed attempt limit', function () {
    config()->set('api-auth.key_hash', hash('sha256', 'valid-api-key'));
    config()->set('api-auth.max_failed_attempts', 2);

    foreach (range(1, 5) as $attempt) {
        $this->getJson('/api/v1/banner', ['X-API-Key' => 'valid-api-key', 'X-Client-Type' => 'mobile-app'])->assertSuccessful();
    }
});

test('blacklisted ip is rejected on api even with a valid key', function () {
    \App\Models\BlockedIp::block('127.0.0.1', 'uji coba');

    $this->getJson('/api/v1/banner', apiKeyHeaders(['X-Client-Type' => 'mobile-app']))
        ->assertForbidden()
        ->assertJsonPath('error.message', 'Akses dari alamat IP ini diblokir.');
});

test('expired blacklist entry no longer blocks the ip', function () {
    \App\Models\BlockedIp::block('127.0.0.1', 'kedaluwarsa', expiresAt: now()->subMinute());

    $this->getJson('/api/v1/banner', apiKeyHeaders(['X-Client-Type' => 'mobile-app']))
        ->assertSuccessful();
});

test('ip is auto blacklisted after repeated lockouts', function () {
    config()->set('api-auth.key_hash', hash('sha256', 'valid-api-key'));
    config()->set('api-auth.max_failed_attempts', 2);
    config()->set('api-auth.auto_blacklist_after_lockouts', 1);

    foreach (range(1, 2) as $attempt) {
        $this->getJson('/api/v1/banner', ['X-API-Key' => 'wrong-key', 'X-Client-Type' => 'mobile-app'])
            ->assertForbidden();
    }

    $entry = \App\Models\BlockedIp::query()->where('ip_address', '127.0.0.1')->first();

    expect($entry)->not->toBeNull()
        ->and($entry->source)->toBe('auto')
        ->and($entry->expires_at)->not->toBeNull();
});
