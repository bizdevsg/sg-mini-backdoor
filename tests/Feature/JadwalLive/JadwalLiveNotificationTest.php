<?php

use App\Enums\PushNotificationStatus;
use App\Models\JadwalLive;
use App\Models\PushNotification;
use App\Models\User;
use App\Support\ClientAreaSettingStore;
use App\Support\PushNotificationService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    config(['services.mini_micro.api_key' => 'test-key', 'services.mini_micro.base_url' => 'https://mini-micro.test']);
    Http::preventStrayRequests();
    Http::fake(['*' => Http::response(['headers' => ['statusCode' => 200]])]);
});

function jadwalAt(string $time, bool $enabled = true): JadwalLive
{
    return JadwalLive::create([
        'title' => 'Analisa Emas',
        'start_time' => $time,
        'live_url' => 'https://youtube.com/live/x',
        'notify_enabled' => $enabled,
    ]);
}

test('sends once per day, five minutes before the live starts', function () {
    $jadwal = jadwalAt('10:00');

    // 2026-12-28 adalah hari Senin.
    $this->travelTo('2026-12-28 09:54:00');
    $this->artisan('jadwal-live:notify')->assertSuccessful();
    expect(PushNotification::count())->toBe(0);

    $this->travelTo('2026-12-28 09:55:00');
    $this->artisan('jadwal-live:notify');
    $this->travelTo('2026-12-28 09:56:00');
    $this->artisan('jadwal-live:notify');

    $notification = PushNotification::sole();

    expect($notification->title)->toBe('Segera Live!')
        ->and($notification->description)->toBe('Analisa Emas')
        ->and($notification->source_type)->toBe(PushNotification::SOURCE_JADWAL_LIVE)
        ->and($notification->source_id)->toBe($jadwal->id)
        ->and($notification->user_id)->toBeNull()
        ->and($notification->status)->not->toBe(PushNotificationStatus::Failed);

    $this->travelTo('2026-12-29 09:55:00');
    $this->artisan('jadwal-live:notify');
    expect(PushNotification::count())->toBe(2);
});

test('skips weekends, disabled schedules and lives that already started', function (string $now, bool $enabled) {
    jadwalAt('10:00', $enabled);
    $this->travelTo($now);

    $this->artisan('jadwal-live:notify')->assertSuccessful();

    expect(PushNotification::count())->toBe(0);
    Http::assertNothingSent();
})->with([
    'saturday' => ['2027-01-02 09:55:00', true],
    'sunday' => ['2027-01-03 09:55:00', true],
    'disabled' => ['2026-12-28 09:55:00', false],
    'already started' => ['2026-12-28 10:01:00', true],
]);

test('handles a live just after midnight', function () {
    jadwalAt('00:02');
    $this->travelTo('2026-12-28 23:58:00');

    $this->artisan('jadwal-live:notify');
    $this->travelTo('2026-12-29 00:00:00');
    $this->artisan('jadwal-live:notify');

    expect(PushNotification::count())->toBe(1);
});

test('automatic notifications do not start the manual broadcast cooldown', function () {
    config(['services.mini_micro.broadcast_cooldown_minutes' => 5]);
    jadwalAt('10:00');
    $this->travelTo('2026-12-28 09:55:00');
    $this->artisan('jadwal-live:notify');
    PushNotification::query()->update(['dry_run' => false, 'status' => PushNotificationStatus::Sent]);

    // Paksa mode kirim sungguhan, karena dry run memang tidak pernah kena jeda.
    $this->mock(ClientAreaSettingStore::class)
        ->shouldReceive('get')->andReturn(['notification_dry_run_prod' => false]);

    expect(PushNotification::query()->live()->count())->toBe(1)
        ->and(app(PushNotificationService::class)->cooldownRemainingSeconds())->toBe(0);
});

test('superadmin gets a send button that prefills the notification form', function () {
    $admin = User::factory()->superadmin()->create();
    $jadwal = jadwalAt('10:00', enabled: false);
    $url = route('push-notifications.create', ['jadwal_live_id' => $jadwal->id]);

    $this->actingAs($admin)->get(route('jadwal-live.index'))->assertSuccessful()->assertSee($url, false);

    $this->actingAs($admin)->get($url)
        ->assertSuccessful()
        ->assertSee('value="Segera Live!"', false)
        ->assertSee('Analisa Emas');

    expect(PushNotification::count())->toBe(0);
});

test('admin host does not get the send button', function () {
    jadwalAt('10:00');

    $this->actingAs(User::factory()->adminHost()->create())->get(route('jadwal-live.index'))
        ->assertSuccessful()
        ->assertDontSeeText('Kirim Notif');
});

test('admin can switch the automatic notification on and off', function () {
    $admin = User::factory()->superadmin()->create();
    $data = ['title' => 'Sesi', 'start_time' => '10:00', 'live_url' => 'https://youtube.com/live/x'];

    $this->actingAs($admin)->post(route('jadwal-live.store'), $data + ['notify_enabled' => '1'])->assertRedirect();
    $jadwal = JadwalLive::sole();
    expect($jadwal->notify_enabled)->toBeTrue();

    $this->actingAs($admin)->put(route('jadwal-live.update', $jadwal), $data)->assertRedirect();
    expect($jadwal->refresh()->notify_enabled)->toBeFalse();
});
