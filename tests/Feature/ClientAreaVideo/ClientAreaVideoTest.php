<?php

use App\Models\ClientAreaVideo;
use App\Models\User;
use App\Support\ApiJsonCacheService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('superadmin can create update and delete client area videos', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    $url = 'https://www.tiktok.com/@contoh/video/7700863615682858247';

    $this->post(route('client-area-videos.store'), ['video_url' => $url, 'title' => 'Video', 'is_active' => '1'])
        ->assertRedirect(route('client-area-videos.index'));

    $video = ClientAreaVideo::query()->firstOrFail();
    expect($video->video_id)->toBe('7700863615682858247')
        ->and($video->is_active)->toBeTrue();

    $this->get(route('client-area-videos.index'))->assertSuccessful()->assertSee('Video Client Area');
    $this->get(route('client-area-videos.edit', $video))->assertSuccessful()->assertSee($url);

    $this->put(route('client-area-videos.update', $video), ['video_url' => $url, 'title' => 'Baru', 'is_active' => '0'])
        ->assertRedirect(route('client-area-videos.index'));
    expect($video->refresh()->title)->toBe('Baru');

    $this->delete(route('client-area-videos.destroy', $video))
        ->assertRedirect(route('client-area-videos.index'));
    $this->assertModelMissing($video);
});

test('client area video only accepts tiktok links', function (string $url) {
    $this->actingAs(User::factory()->superadmin()->create())
        ->post(route('client-area-videos.store'), ['video_url' => $url, 'title' => 'Video'])
        ->assertInvalid(['video_url']);
})->with([
    'youtube' => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
    'another domain' => 'https://example.com/video/1',
]);

test('regular admins cannot access client area video pages', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('client-area-videos.index'))
        ->assertForbidden();
});

test('client area video api returns active videos only', function () {
    $active = ClientAreaVideo::factory()->active()->create();
    ClientAreaVideo::factory()->create();
    app(ApiJsonCacheService::class)->refreshClientAreaVideo();

    $this->withHeaders(['X-Client-Type' => 'mobile-app'])
        ->getJson('/api/v1/video-client-area', apiKeyHeaders())
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $active->id)
        ->assertJsonPath('data.0.platform', 'tiktok')
        ->assertJsonPath('data.0.embed_url', 'https://www.tiktok.com/player/v1/'.$active->video_id);
});
