<?php

use App\Models\Glossary;
use App\Support\ApiJsonCacheService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->withHeaders(['X-Client-Type' => 'mobile-app']);
});

function glossary(string $title, array $overrides = []): Glossary
{
    return Glossary::query()->create(array_merge([
        'title' => $title,
        'slug' => Glossary::generateSlug($title),
        'desc_id' => 'Arti '.$title,
        'desc_en' => 'Meaning of '.$title,
    ], $overrides));
}

test('glossary api lists terms alphabetically with search and pagination', function () {
    glossary('Spread');
    glossary('Margin');
    glossary('Leverage');
    app(ApiJsonCacheService::class)->refreshGlossary();

    $this->getJson('/api/v1/glosarium', apiKeyHeaders())
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('data.0.title', 'Leverage')
        ->assertJsonPath('data.2.title', 'Spread')
        ->assertJsonStructure(['data' => [['id', 'title', 'slug', 'desc_id', 'desc_en', 'created_at', 'updated_at']], 'meta', 'links']);

    $this->getJson('/api/v1/glosarium?search=marg', apiKeyHeaders())
        ->assertSuccessful()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.slug', Glossary::query()->where('title', 'Margin')->value('slug'));

    $this->getJson('/api/v1/glosarium?per_page=2&page=2', apiKeyHeaders())
        ->assertSuccessful()->assertJsonPath('meta.last_page', 2)->assertJsonCount(1, 'data');
});

test('glossary api shows a term by slug or returns 404', function () {
    $slug = glossary('Margin Call')->slug;
    app(ApiJsonCacheService::class)->refreshGlossary();

    $this->getJson("/api/v1/glosarium/{$slug}", apiKeyHeaders())
        ->assertSuccessful()
        ->assertJsonPath('data.title', 'Margin Call')
        ->assertJsonPath('data.desc_en', 'Meaning of Margin Call');

    $this->getJson('/api/v1/glosarium/tidak-ada', apiKeyHeaders())->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND')->assertJsonPath('error.message', 'Glosarium tidak ditemukan.');
});

test('glossary api requires a valid api key', function () {
    $this->getJson('/api/v1/glosarium')->assertForbidden();
});
