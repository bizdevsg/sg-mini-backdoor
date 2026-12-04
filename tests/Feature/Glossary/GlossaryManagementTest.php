<?php

use App\Models\Glossary;
use App\Models\User;
use App\Support\ApiJsonCacheService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('glossary entries can be created edited searched and deleted', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    $data = ['title' => 'Suku Bunga', 'desc_id' => 'Biaya pinjaman', 'desc_en' => 'Cost of borrowing'];

    $this->post(route('glosarium.store'), $data)->assertRedirect(route('glosarium.index'));
    $first = Glossary::query()->sole();
    expect($first->slug)->toMatch('/^[a-z0-9]{6}-suku-bunga$/');

    $this->post(route('glosarium.store'), $data)->assertRedirect();
    $second = Glossary::query()->whereKeyNot($first->id)->firstOrFail();
    expect($second->slug)->toMatch('/^[a-z0-9]{6}-suku-bunga$/')->not->toBe($first->slug);

    $this->put(route('glosarium.update', $first), [...$data, 'title' => 'Suku Acuan'])
        ->assertRedirect();
    $codeBeforeUpdate = strtok($first->slug, '-');
    expect($first->refresh()->slug)->toBe($codeBeforeUpdate.'-suku-acuan');
    $this->get(route('glosarium.index', ['search' => 'Suku Acuan']))->assertSee('Suku Acuan');
    $this->delete(route('glosarium.destroy', $first))->assertRedirect();
    $this->assertDatabaseMissing('glossaries', ['id' => $first->id]);
});

test('glossary api cache is refreshed when admins create update and delete entries', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    $cache = app(ApiJsonCacheService::class);
    $data = ['title' => 'Hedging', 'desc_id' => 'Lindung nilai', 'desc_en' => 'Risk offset'];

    $this->post(route('glosarium.store'), $data);
    $glossary = Glossary::query()->sole();
    expect(array_column($cache->glossaryItems(), 'slug'))->toBe([$glossary->slug]);

    $this->put(route('glosarium.update', $glossary), [...$data, 'title' => 'Hedge']);
    expect(array_column($cache->glossaryItems(), 'title'))->toBe(['Hedge'])
        ->and(array_column($cache->glossaryItems(), 'slug'))->toBe([$glossary->fresh()->slug]);

    $this->delete(route('glosarium.destroy', $glossary));
    expect($cache->glossaryItems())->toBe([]);
});

test('glossary requires a title and both descriptions', function () {
    $this->actingAs(User::factory()->superadmin()->create())
        ->post(route('glosarium.store'), [])
        ->assertSessionHasErrors(['title', 'desc_id', 'desc_en']);
});
