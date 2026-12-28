<?php

use App\Models\Berita;
use App\Models\BeritaCategory;
use App\Support\ApiJsonCacheService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('berita api v1 and v2 include the website link', function () {
    $category = BeritaCategory::create(['name' => 'Emas', 'slug' => 'emas']);
    Berita::create([
        'title_id' => 'Emas Naik', 'title_en' => 'Gold Up', 'slug' => 'emas-naik',
        'content_id' => '<p>Isi.</p>', 'content_en' => '<p>Body.</p>',
        'author' => 'Redaksi', 'berita_category_id' => $category->id,
    ]);
    app(ApiJsonCacheService::class)->refreshBerita();

    $link = 'https://sg-berjangka.com/id/news/emas-naik';

    $this->getJson('/api/v1/berita', ['X-Client-Type' => 'mobile-app'] + apiKeyHeaders())->assertJsonPath('data.0.link', $link);
    $this->getJson('/api/v1/berita/emas-naik', ['X-Client-Type' => 'mobile-app'] + apiKeyHeaders())->assertJsonPath('data.link', $link);
    $this->getJson('/api/v2/berita', ['X-Client-Type' => 'mobile-app'] + apiKeyHeaders())->assertJsonPath('data.0.link', $link);
    $this->getJson('/api/v2/berita/emas-naik', ['X-Client-Type' => 'mobile-app'] + apiKeyHeaders())->assertJsonPath('data.link', $link);
});
