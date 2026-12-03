<?php

use App\Models\ClientAreaSetting;
use App\Models\SystemActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('guests are redirected to login when accessing client area setting page', function () {
    $this->get(route('client-area.show'))
        ->assertRedirect(route('login'));
});

test('superadmin can access client area setting page', function () {
    $user = User::factory()->superadmin()->create();

    $this->actingAs($user)
        ->get(route('client-area.show'))
        ->assertSuccessful()
        ->assertSee('System Settings')
        ->assertSee('Client Area Development')
        ->assertSee('Client Area Production')
        ->assertSee('Tawk.to Development')
        ->assertSee('Tawk.to Production')
        ->assertSee('Trade Pilot Development')
        ->assertSee('Trade Pilot Production')
        ->assertSee('API & Security')
        ->assertDontSee('System Log');
});

test('superadmin can toggle client area statuses independently', function () {
    $user = User::factory()->superadmin()->create();

    $this->actingAs($user)
        ->put(route('client-area.update'), [
            'target' => 'dev',
            'enabled' => true,
        ])
        ->assertRedirect(route('client-area.show'));

    $this->actingAs($user)
        ->put(route('client-area.update'), [
            'target' => 'prod',
            'enabled' => false,
        ])
        ->assertRedirect(route('client-area.show'));

    $this->actingAs($user)
        ->put(route('client-area.update'), [
            'target' => 'tawk_to_dev',
            'enabled' => true,
        ])
        ->assertRedirect(route('client-area.show'));

    $this->actingAs($user)
        ->put(route('client-area.update'), [
            'target' => 'tawk_to_prod',
            'enabled' => false,
        ])
        ->assertRedirect(route('client-area.show'));

    $this->actingAs($user)
        ->put(route('client-area.update'), [
            'target' => 'trade_pilot_dev',
            'enabled' => true,
        ])
        ->assertRedirect(route('client-area.show'));

    $this->actingAs($user)
        ->put(route('client-area.update'), [
            'target' => 'trade_pilot_prod',
            'enabled' => false,
        ])
        ->assertRedirect(route('client-area.show'));

    $this->actingAs($user)
        ->get(route('client-area.show'))
        ->assertSuccessful()
        ->assertSee('Client Area Aktif')
        ->assertSee('Client Area Nonaktif')
        ->assertSee('Tawk.to Aktif')
        ->assertSee('Trade Pilot Aktif');

    $settings = ClientAreaSetting::query()->firstOrFail();
    $log = SystemActivityLog::query()->where('category', 'data')->latest()->first();

    expect($settings->client_area_dev)->toBeTrue()
        ->and($settings->client_area_prod)->toBeFalse()
        ->and($settings->tawk_to_dev)->toBeTrue()
        ->and($settings->tawk_to_prod)->toBeFalse()
        ->and($settings->trade_pilot_dev)->toBeTrue()
        ->and($settings->trade_pilot_prod)->toBeFalse()
        ->and($log?->event)->toBe('trade_pilot_toggle')
        ->and($log?->context['target'] ?? null)->toBe('trade_pilot_prod');
});

test('superadmin can update api security settings', function () {
    $user = User::factory()->superadmin()->create();

    $this->actingAs($user)
        ->put(route('client-area.update-api-security'), [
            'api_enabled' => true,
            'api_key_rotation_notice' => 'Rotasi API key dijadwalkan 15 Agustus 2026.',
            'allowed_origin_frontend' => "https://frontend-dev.test\nhttps://frontend-prod.test",
        ])
        ->assertRedirect(route('client-area.show'));

    $settings = ClientAreaSetting::query()->firstOrFail();
    $log = SystemActivityLog::query()->where('category', 'data')->latest()->first();

    expect($settings->api_enabled)->toBeTrue()
        ->and($settings->api_key_rotation_notice)->toBe('Rotasi API key dijadwalkan 15 Agustus 2026.')
        ->and($settings->allowed_origin_frontend)->toBe("https://frontend-dev.test\nhttps://frontend-prod.test")
        ->and($log?->event)->toBe('api_security_update');
});

test('superadmin can save api security settings with empty allowed origin frontend', function () {
    $user = User::factory()->superadmin()->create();

    $this->actingAs($user)
        ->put(route('client-area.update-api-security'), [
            'api_enabled' => true,
            'api_key_rotation_notice' => 'Rotasi API key dijadwalkan 15 Agustus 2026.',
            'allowed_origin_frontend' => '',
        ])
        ->assertRedirect(route('client-area.show'));

    $settings = ClientAreaSetting::query()->firstOrFail();

    expect($settings->allowed_origin_frontend)->toBeNull();
});

test('admin users cannot access client area setting page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('client-area.show'))
        ->assertForbidden();
});

test('superadmin manages independent notification dry run settings', function () {
    $user = User::factory()->superadmin()->create();
    $this->actingAs($user)->get(route('client-area.show'))
        ->assertSee('Dry Run Production')->assertSee('Dry Run UAT');

    $this->put(route('client-area.update'), ['target' => 'notification_dry_run_prod', 'enabled' => false])->assertRedirect();
    $this->put(route('client-area.update'), ['target' => 'notification_dry_run_uat', 'enabled' => true])->assertRedirect();

    $settings = app(\App\Support\ClientAreaSettingStore::class)->get();
    expect($settings['notification_dry_run_prod'])->toBeFalse()
        ->and($settings['notification_dry_run_uat'])->toBeTrue();

    $this->actingAs(User::factory()->create())
        ->put(route('client-area.update'), ['target' => 'notification_dry_run_prod', 'enabled' => false])
        ->assertForbidden();
});
