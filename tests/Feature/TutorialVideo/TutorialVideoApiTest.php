<?php

use App\Models\TutorialVideo;
use App\Support\ApiJsonCacheService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->withHeaders(['X-Client-Type' => 'mobile-app']);
});

function tutorialVideo(array $overrides = []): TutorialVideo
{
    $createdAt = $overrides['created_at'] ?? now();
    unset($overrides['created_at']);

    return tap(TutorialVideo::query()->create(array_merge([
        'slug' => \Illuminate\Support\Str::slug(($overrides['title_id'] ?? 'Judul').'-'.uniqid()),
        'title_id' => 'Judul', 'title_en' => 'Title', 'desc_id' => 'Deskripsi', 'desc_en' => 'Description',
        'video_url' => 'https://www.youtube.com/embed/AbCdEfGhIjK',
    ], $overrides)), fn (TutorialVideo $video) => $video->forceFill(['created_at' => $createdAt])->save());
}

test('tutorial video api lists videos newest first with embed urls', function () {
    tutorialVideo(['title_id' => 'Lama', 'created_at' => now()->subDay()]);
    tutorialVideo(['title_id' => 'Baru', 'video_url' => null, 'file_path' => 'videos/tutorial/a.mp4']);
    tutorialVideo(['title_id' => 'Tengah', 'created_at' => now()->subHour()]);
    app(ApiJsonCacheService::class)->refreshTutorialVideo();

    $this->getJson('/api/v1/video-tutorial', apiKeyHeaders())
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('data.0.title_id', 'Baru')
        ->assertJsonPath('data.0.embed_url', null)
        ->assertJsonPath('data.0.file_url', \Illuminate\Support\Facades\Storage::disk('public')->url('videos/tutorial/a.mp4'))
        ->assertJsonPath('data.1.title_id', 'Tengah')
        ->assertJsonPath('data.1.embed_url', 'https://www.youtube.com/embed/AbCdEfGhIjK')
        ->assertJsonPath('data.1.autoplay_embed_url', 'https://www.youtube.com/embed/AbCdEfGhIjK?autoplay=1&mute=1&playsinline=1&rel=0')
        ->assertJsonPath('data.1.file_url', null)
        ->assertJsonStructure(['data' => [['id', 'slug', 'title_id', 'title_en', 'desc_id', 'desc_en', 'embed_url', 'autoplay_embed_url', 'file_url', 'created_at', 'updated_at']], 'meta', 'links']);
});

test('tutorial video api can search and paginate', function () {
    tutorialVideo(['title_id' => 'Cara transaksi emas', 'title_en' => 'Gold trading']);
    tutorialVideo(['title_id' => 'Edukasi', 'title_en' => 'Education']);
    app(ApiJsonCacheService::class)->refreshTutorialVideo();

    $this->getJson('/api/v1/video-tutorial?search=gold', apiKeyHeaders())
        ->assertSuccessful()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.title_id', 'Cara transaksi emas');

    $this->getJson('/api/v1/video-tutorial?per_page=1', apiKeyHeaders())
        ->assertSuccessful()->assertJsonPath('meta.last_page', 2)->assertJsonCount(1, 'data');
});

test('tutorial video api shows a video by slug or returns 404', function () {
    tutorialVideo(['title_id' => 'Cara Transaksi', 'slug' => 'k3f9a2-cara-transaksi']);
    app(ApiJsonCacheService::class)->refreshTutorialVideo();

    $this->getJson('/api/v1/video-tutorial/k3f9a2-cara-transaksi', apiKeyHeaders())
        ->assertSuccessful()->assertJsonPath('data.slug', 'k3f9a2-cara-transaksi')->assertJsonPath('data.title_id', 'Cara Transaksi');

    $this->getJson('/api/v1/video-tutorial/tidak-ada', apiKeyHeaders())->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND')->assertJsonPath('error.message', 'Video tutorial tidak ditemukan.');
});

test('tutorial video api requires a valid api key', function () {
    $this->getJson('/api/v1/video-tutorial')->assertForbidden();
});
