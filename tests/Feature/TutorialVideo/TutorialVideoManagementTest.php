<?php

use App\Models\TutorialVideo;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(LazilyRefreshDatabase::class);

test('superadmin can upload update and delete tutorial videos', function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->superadmin()->create());
    $data = ['title_id' => 'Cara transaksi', 'title_en' => 'How to trade', 'desc_id' => 'Panduan transaksi', 'desc_en' => 'Trading guide'];

    $this->post(route('video-tutorial.store'), [...$data, 'video_file' => UploadedFile::fake()->create('tutorial.mp4', 10, 'video/mp4')])
        ->assertRedirect(route('video-tutorial.index'))->assertSessionHasNoErrors();
    $video = TutorialVideo::query()->sole();
    $oldPath = $video->file_path;
    Storage::disk('public')->assertExists($oldPath);

    $this->put(route('video-tutorial.update', $video), [...$data, 'video_file' => UploadedFile::fake()->create('baru.mp4', 10, 'video/mp4')])
        ->assertRedirect()->assertSessionHasNoErrors();
    $newPath = $video->refresh()->file_path;
    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($newPath);

    $this->delete(route('video-tutorial.destroy', $video))->assertRedirect();
    Storage::disk('public')->assertMissing($newPath);
    $this->assertDatabaseMissing('tutorial_videos', ['id' => $video->id]);
});

test('tutorial video requires a valid file and both languages', function () {
    $this->actingAs(User::factory()->superadmin()->create())
        ->post(route('video-tutorial.store'), ['video_file' => UploadedFile::fake()->create('file.txt', 1, 'text/plain')])
        ->assertSessionHasErrors(['video_file', 'title_id', 'title_en', 'desc_id', 'desc_en']);
});

test('ordinary admins cannot access tutorial videos', function () {
    $this->actingAs(User::factory()->create())->get(route('video-tutorial.index'))->assertForbidden();
});
