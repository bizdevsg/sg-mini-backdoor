<?php

use App\Models\TutorialVideo;
use App\Models\User;
use App\Support\ApiJsonCacheService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(LazilyRefreshDatabase::class);

test('superadmin can add update and delete youtube tutorial videos', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    $data = ['title_id' => 'Cara transaksi', 'title_en' => 'How to trade', 'desc_id' => 'Panduan transaksi', 'desc_en' => 'Trading guide'];

    $this->post(route('video-tutorial.store'), [...$data, 'video_url' => 'https://www.youtube.com/watch?v=AbCdEfGhIjK'])
        ->assertRedirect(route('video-tutorial.index'))->assertSessionHasNoErrors();
    $video = TutorialVideo::query()->sole();
    expect($video->video_url)->toBe('https://www.youtube.com/embed/AbCdEfGhIjK')->and($video->slug)->toMatch('/^[a-z0-9]{6}-cara-transaksi$/');
    $slug = $video->slug;

    $this->put(route('video-tutorial.update', $video), [...$data, 'video_url' => '<iframe src="https://www.youtube.com/embed/ZyXwVuTsRqP"></iframe>'])
        ->assertRedirect()->assertSessionHasNoErrors();
    expect($video->refresh()->video_url)->toBe('https://www.youtube.com/embed/ZyXwVuTsRqP')->and($video->slug)->toBe($slug);

    $this->put(route('video-tutorial.update', $video), [...$data, 'video_url' => '']);
    expect($video->refresh()->video_url)->toBe('https://www.youtube.com/embed/ZyXwVuTsRqP');

    $this->get(route('video-tutorial.index'))->assertSee('youtube.com/embed/ZyXwVuTsRqP');
    $this->delete(route('video-tutorial.destroy', $video))->assertRedirect();
    $this->assertDatabaseMissing('tutorial_videos', ['id' => $video->id]);
});

test('tutorial video api cache is refreshed when admins create update and delete videos', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    $cache = app(ApiJsonCacheService::class);
    $data = ['title_id' => 'Cache video', 'title_en' => 'Cache video', 'desc_id' => 'a', 'desc_en' => 'a', 'video_url' => 'https://youtu.be/AbCdEfGhIjK'];

    $this->post(route('video-tutorial.store'), $data);
    $video = TutorialVideo::query()->sole();
    expect(array_column($cache->tutorialVideoItems(), 'slug'))->toBe([$video->slug]);

    $this->put(route('video-tutorial.update', $video), [...$data, 'title_id' => 'Judul baru']);
    expect(array_column($cache->tutorialVideoItems(), 'title_id'))->toBe(['Judul baru']);

    $this->delete(route('video-tutorial.destroy', $video));
    expect($cache->tutorialVideoItems())->toBe([]);
});

test('tutorial video slug is unique for duplicate titles', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    $data = ['title_id' => 'Cara transaksi', 'title_en' => 'How to trade', 'desc_id' => 'a', 'desc_en' => 'a', 'video_url' => 'https://youtu.be/AbCdEfGhIjK'];

    $this->post(route('video-tutorial.store'), $data);
    $this->post(route('video-tutorial.store'), $data);

    $slugs = TutorialVideo::query()->orderBy('id')->pluck('slug')->all();

    expect($slugs)->toHaveCount(2)->and($slugs[0])->not->toBe($slugs[1]);
    foreach ($slugs as $slug) {
        expect($slug)->toMatch('/^[a-z0-9]{6}-cara-transaksi$/');
    }
});

test('legacy uploaded tutorial file is removed when replaced by a youtube link', function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->superadmin()->create());
    Storage::disk('public')->put('videos/tutorial/lama.mp4', 'x');
    $video = TutorialVideo::query()->create(['slug' => 'a', 'title_id' => 'a', 'title_en' => 'a', 'desc_id' => 'a', 'desc_en' => 'a', 'file_path' => 'videos/tutorial/lama.mp4']);

    $this->put(route('video-tutorial.update', $video), ['title_id' => 'a', 'title_en' => 'a', 'desc_id' => 'a', 'desc_en' => 'a', 'video_url' => 'https://youtu.be/AbCdEfGhIjK'])
        ->assertSessionHasNoErrors();

    expect($video->refresh()->file_path)->toBeNull();
    Storage::disk('public')->assertMissing('videos/tutorial/lama.mp4');
});

test('tutorial video requires a youtube link and both languages', function (string $url) {
    $this->actingAs(User::factory()->superadmin()->create())
        ->post(route('video-tutorial.store'), ['video_url' => $url])
        ->assertSessionHasErrors(['video_url', 'title_id', 'title_en', 'desc_id', 'desc_en']);
})->with(['kosong' => '', 'bukan youtube' => 'https://www.tiktok.com/@a/video/123', 'mp4' => 'https://cdn.example.com/a.mp4']);

test('ordinary admins cannot access tutorial videos', function () {
    $this->actingAs(User::factory()->create())->get(route('video-tutorial.index'))->assertForbidden();
});
