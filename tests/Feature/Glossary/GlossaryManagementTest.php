<?php

use App\Models\Glossary;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('glossary entries can be created edited searched and deleted', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    $data = ['title' => 'Suku Bunga', 'desc_id' => 'Biaya pinjaman', 'desc_en' => 'Cost of borrowing'];

    $this->post(route('glosarium.store'), $data)->assertRedirect(route('glosarium.index'));
    $first = Glossary::query()->sole();
    expect($first->slug)->toBe('suku-bunga');

    $this->post(route('glosarium.store'), $data)->assertRedirect();
    $second = Glossary::query()->whereKeyNot($first->id)->firstOrFail();
    expect($second->slug)->toBe('suku-bunga-2');

    $this->put(route('glosarium.update', $first), [...$data, 'title' => 'Suku Acuan'])
        ->assertRedirect();
    expect($first->refresh()->slug)->toBe('suku-acuan');
    $this->get(route('glosarium.index', ['search' => 'Suku Acuan']))->assertSee('Suku Acuan');
    $this->delete(route('glosarium.destroy', $first))->assertRedirect();
    $this->assertDatabaseMissing('glossaries', ['id' => $first->id]);
});

test('glossary requires a title and both descriptions', function () {
    $this->actingAs(User::factory()->superadmin()->create())
        ->post(route('glosarium.store'), [])
        ->assertSessionHasErrors(['title', 'desc_id', 'desc_en']);
});
