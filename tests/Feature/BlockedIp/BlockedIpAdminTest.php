<?php

use App\Enums\UserRole;
use App\Models\BlockedIp;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('superadmin can add and remove a blocked ip', function () {
    $superadmin = User::factory()->create(['role' => UserRole::Superadmin]);

    $this->actingAs($superadmin)
        ->post(route('blacklist-ip.store'), ['ip_address' => '203.0.113.7', 'reason' => 'scraper', 'expires_in_days' => 7])
        ->assertRedirect(route('blacklist-ip.index'));

    $entry = BlockedIp::query()->where('ip_address', '203.0.113.7')->first();
    expect($entry)->not->toBeNull()->and($entry->expires_at)->not->toBeNull();

    $this->actingAs($superadmin)->get(route('blacklist-ip.index'))->assertOk()->assertSee('203.0.113.7');

    $this->actingAs($superadmin)->delete(route('blacklist-ip.destroy', $entry))->assertRedirect();

    expect(BlockedIp::query()->count())->toBe(0);
});

test('invalid and duplicate ip addresses are rejected', function () {
    $superadmin = User::factory()->create(['role' => UserRole::Superadmin]);
    BlockedIp::block('203.0.113.7');

    $this->actingAs($superadmin)->post(route('blacklist-ip.store'), ['ip_address' => 'bukan-ip'])
        ->assertSessionHasErrors('ip_address');
    $this->actingAs($superadmin)->post(route('blacklist-ip.store'), ['ip_address' => '203.0.113.7'])
        ->assertSessionHasErrors('ip_address');
});

test('non superadmin cannot access the blacklist page', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)->get(route('blacklist-ip.index'))->assertForbidden();
});
