<?php

use App\Models\ClientAreaSetting;
use App\Models\SystemActivityLog;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('client area api returns dev and prod statuses', function () {
    config()->set('api-auth.key_hash', hash('sha256', 'test-api-key'));

    ClientAreaSetting::query()->create([
        'client_area_dev' => true,
        'client_area_prod' => false,
        'tawk_to_enabled' => true,
        'tawk_to_dev' => true,
        'tawk_to_prod' => false,
        'trade_pilot_enabled' => true,
        'trade_pilot_dev' => true,
        'trade_pilot_prod' => false,
        'api_enabled' => true,
        'api_key_rotation_notice' => 'Rotasi API key dijadwalkan 15 Agustus 2026.',
        'allowed_origin_frontend' => 'https://frontend-prod.test',
    ]);

    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.11'])
        ->withHeaders([
            ...apiKeyHeaders(),
            'Origin' => 'https://frontend-prod.test',
        ])
        ->getJson('/api/v1/client-area')
        ->assertSuccessful()
        ->assertJsonPath('data.dev', true)
        ->assertJsonPath('data.prod', false)
        ->assertJsonPath('data.tawk_to_dev', true)
        ->assertJsonPath('data.tawk_to_prod', false)
        ->assertJsonPath('data.trade_pilot_dev', true)
        ->assertJsonPath('data.trade_pilot_prod', false)
        ->assertJsonMissingPath('data.trade_pilot')
        ->assertHeader('X-API-Key-Rotation-Notice', 'Rotasi API key dijadwalkan 15 Agustus 2026.');

    $log = SystemActivityLog::query()
        ->where('category', 'api')
        ->latest()
        ->first();

    expect($log)->not->toBeNull()
        ->and($log?->subject)->toBe('client-area')
        ->and($log?->event)->toBe('api_request')
        ->and($log?->context['path'] ?? null)->toBe('/api/v1/client-area')
        ->and($log?->context['status_code'] ?? null)->toBe(200);
});

test('client area api falls back to legacy trade pilot status', function () {
    config()->set('api-auth.key_hash', hash('sha256', 'test-api-key'));

    ClientAreaSetting::query()->create([
        'trade_pilot_enabled' => true,
        'trade_pilot_dev' => null,
        'trade_pilot_prod' => null,
        'api_enabled' => true,
    ]);

    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.18'])
        ->withHeaders([
            ...apiKeyHeaders(),
            'X-Client-Type' => 'mobile-app',
        ])
        ->getJson('/api/v1/client-area')
        ->assertSuccessful()
        ->assertJsonPath('data.trade_pilot_dev', true)
        ->assertJsonPath('data.trade_pilot_prod', true)
        ->assertJsonMissingPath('data.trade_pilot');
});

test('client area api rejects missing origin when allowed origins are configured', function () {
    config()->set('api-auth.key_hash', hash('sha256', 'test-api-key'));

    ClientAreaSetting::query()->create([
        'api_enabled' => true,
        'allowed_origin_frontend' => 'https://frontend-prod.test',
    ]);

    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.15'])
        ->getJson('/api/v1/client-area', apiKeyHeaders())
        ->assertForbidden()
        ->assertJsonPath('error.message', 'Header Origin wajib dikirim untuk API ini.');
});

test('client area api rejects requests when allowed origin frontend is not configured', function () {
    config()->set('api-auth.key_hash', hash('sha256', 'test-api-key'));

    ClientAreaSetting::query()->create([
        'api_enabled' => true,
        'allowed_origin_frontend' => null,
    ]);

    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.16'])
        ->getJson('/api/v1/client-area', apiKeyHeaders())
        ->assertForbidden()
        ->assertJsonPath('error.message', 'Allowed Origin Frontend belum dikonfigurasi.');
});

test('client area api allows trusted mobile app requests without origin header', function () {
    config()->set('api-auth.key_hash', hash('sha256', 'test-api-key'));

    ClientAreaSetting::query()->create([
        'api_enabled' => true,
        'allowed_origin_frontend' => null,
    ]);

    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.17'])
        ->withHeaders([
            ...apiKeyHeaders(),
            'X-Client-Type' => 'mobile-app',
        ])
        ->getJson('/api/v1/client-area')
        ->assertSuccessful()
        ->assertJsonPath('data.dev', false)
        ->assertJsonPath('data.prod', false);
});

test('client area api returns 503 when public api is disabled', function () {
    config()->set('api-auth.key_hash', hash('sha256', 'test-api-key'));

    ClientAreaSetting::query()->create([
        'api_enabled' => false,
    ]);

    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.12'])
        ->getJson('/api/v1/client-area', apiKeyHeaders())
        ->assertStatus(503)
        ->assertJsonPath('error.message', 'Public API sedang dinonaktifkan.');
});

test('client area api rejects disallowed origin', function () {
    config()->set('api-auth.key_hash', hash('sha256', 'test-api-key'));

    ClientAreaSetting::query()->create([
        'api_enabled' => true,
        'allowed_origin_frontend' => 'https://frontend-prod.test',
    ]);

    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.13'])
        ->withHeaders([
        ...apiKeyHeaders(),
        'Origin' => 'https://evil.test',
    ])->getJson('/api/v1/client-area')
        ->assertForbidden()
        ->assertJsonPath('error.message', 'Origin frontend tidak diizinkan.');
});

test('client area api cache follows setting changes and exposes only public fields', function () {
    config()->set('api-auth.key_hash', hash('sha256', 'test-api-key'));

    $setting = ClientAreaSetting::query()->create([
        'client_area_dev' => false,
        'client_area_prod' => false,
        'api_enabled' => true,
        'api_key_rotation_notice' => 'rahasia',
    ]);
    $headers = [...apiKeyHeaders(), 'X-Client-Type' => 'mobile-app'];

    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.31'])
        ->getJson('/api/v1/client-area', $headers)
        ->assertSuccessful()
        ->assertJsonPath('data.prod', false)
        ->assertJsonMissingPath('data.api_key_rotation_notice');

    $setting->update(['client_area_prod' => true]);

    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.32'])
        ->getJson('/api/v1/client-area', $headers)
        ->assertJsonPath('data.prod', true);
});
