<?php

use App\Enums\UserRole;
use App\Models\BlockedIp;
use App\Models\SystemActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

function lockoutLog(string $ip, ?\DateTimeInterface $at = null): void
{
    $log = SystemActivityLog::query()->create([
        'category' => 'api',
        'subject' => 'keamanan',
        'event' => 'ip_lockout',
        'description' => "IP {$ip} diblokir sementara.",
        'context' => [],
        'ip_address' => $ip,
    ]);

    if ($at) {
        $log->forceFill(['created_at' => $at])->save();
    }
}

test('superadmin dashboard shows recent lockouts with a block button', function () {
    $superadmin = User::factory()->create(['role' => UserRole::Superadmin]);
    lockoutLog('203.0.113.7');
    lockoutLog('203.0.113.7');
    lockoutLog('198.51.100.4');
    BlockedIp::block('198.51.100.4');

    $this->actingAs($superadmin)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('2 IP kena blokir sementara')
        ->assertSee('203.0.113.7')
        ->assertSee('Blokir permanen')
        ->assertSee('Sudah di blacklist');
});

test('dashboard hides the alert when there are no recent lockouts', function () {
    $superadmin = User::factory()->create(['role' => UserRole::Superadmin]);
    lockoutLog('203.0.113.7', now()->subDays(2));

    $this->actingAs($superadmin)->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('kena blokir sementara');
});

test('non superadmin never sees the security alert', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    lockoutLog('203.0.113.7');

    $this->actingAs($admin)->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('kena blokir sementara');
});
