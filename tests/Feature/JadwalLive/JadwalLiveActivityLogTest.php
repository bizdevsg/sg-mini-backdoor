<?php

use App\Models\JadwalLive;
use App\Models\SystemActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('admin create update and delete of jadwal live are tracked in the data log', function () {
    $admin = User::factory()->superadmin()->create();

    $this->actingAs($admin)->post(route('jadwal-live.store'), [
        'title' => 'Sesi Log',
        'start_time' => '10:00',
        'live_url' => 'https://youtube.com/live/log',
    ])->assertRedirect(route('jadwal-live.index'));

    $jadwal = JadwalLive::query()->firstOrFail();

    $this->actingAs($admin)->put(route('jadwal-live.update', $jadwal), [
        'title' => 'Sesi Log Diubah',
        'start_time' => '11:00',
        'live_url' => 'https://youtube.com/live/log',
    ])->assertRedirect(route('jadwal-live.index'));

    $this->actingAs($admin)->delete(route('jadwal-live.destroy', $jadwal))
        ->assertRedirect(route('jadwal-live.index'));

    $logs = SystemActivityLog::query()
        ->where('category', 'data')
        ->where('subject', 'jadwal-live')
        ->get();

    // Id log bukan angka berurutan, jadi jangan bergantung pada urutan baris.
    $created = $logs->firstWhere('event', 'data_create');

    expect($logs->pluck('event')->sort()->values()->all())->toBe(['data_create', 'data_delete', 'data_update'])
        ->and($created->description)->toBe('Aksi tambah pada Jadwal Live dari backdoor.')
        ->and($created->user_id)->toBe($admin->id);

    $this->actingAs($admin)
        ->get(route('system-logs.show', ['category' => 'data']))
        ->assertSuccessful()
        ->assertSeeText('Jadwal Live');
});

test('admin host changes to jadwal live are tracked in the data log', function () {
    $host = User::factory()->adminHost()->create();

    $this->actingAs($host)->post(route('jadwal-live.store'), [
        'title' => 'Sesi Host',
        'start_time' => '09:00',
        'live_url' => 'https://youtube.com/live/host',
    ])->assertRedirect(route('jadwal-live.index'));

    expect(SystemActivityLog::query()->where('subject', 'jadwal-live')->where('user_id', $host->id)->count())->toBe(1);
});

test('jadwal live api requests are tracked in the api log', function () {
    $admin = User::factory()->superadmin()->create();

    $this->withHeaders(['X-Client-Type' => 'mobile-app'])
        ->getJson('/api/v1/jadwal-live', apiKeyHeaders())
        ->assertSuccessful();

    $log = SystemActivityLog::query()->where('category', 'api')->where('subject', 'jadwal-live')->sole();

    expect($log->description)->toBe('GET Jadwal Live API diakses.')
        ->and($log->context['status_code'])->toBe(200);

    $this->actingAs($admin)
        ->get(route('system-logs.show', ['category' => 'api', 'module' => 'jadwal-live']))
        ->assertSuccessful()
        ->assertSeeText('/api/v1/jadwal-live');
});
