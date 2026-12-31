<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('admin can open the qr generator and generate a qr code', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('tools.qr-generator'))
        ->assertSuccessful()
        ->assertSee('QR Generator')
        ->assertViewHas('qrDataUri', null);

    $this->get(route('tools.qr-generator', ['content' => 'https://contoh.com/héllo', 'size' => 256]))
        ->assertSuccessful()
        ->assertViewHas('qrDataUri', fn (?string $uri) => str_starts_with((string) $uri, 'data:image/svg+xml;base64,'));
});

test('qr generator rejects invalid input', function (array $query, string $field) {
    $this->actingAs(User::factory()->create())
        ->get(route('tools.qr-generator', $query))
        ->assertSuccessful()
        ->assertViewHas('qrDataUri', null)
        ->assertViewHas('errors', fn ($errors) => $errors->has($field));
})->with([
    'too long' => [['content' => str_repeat('a', 501)], 'content'],
    'array content' => [['content' => ['a']], 'content'],
    'unknown size' => [['content' => 'a', 'size' => 999], 'size'],
]);

test('admin host cannot use the qr generator', function () {
    $this->actingAs(User::factory()->adminHost()->create())
        ->get(route('tools.qr-generator'))
        ->assertRedirect();
});
