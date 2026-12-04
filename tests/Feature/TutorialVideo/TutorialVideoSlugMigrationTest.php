<?php

use App\Models\TutorialVideo;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

function slugTestVideo(string $slug): TutorialVideo
{
    return TutorialVideo::query()->create([
        'slug' => $slug, 'title_id' => 'Cara transaksi', 'title_en' => 'How to trade',
        'desc_id' => 'a', 'desc_en' => 'a', 'video_url' => 'https://www.youtube.com/embed/AbCdEfGhIjK',
    ]);
}

test('migration prefixes legacy slugs with a code and leaves coded slugs alone', function () {
    $legacy = slugTestVideo('cara-transaksi');
    $legacyDuplicate = slugTestVideo('cara-transaksi-2');
    $coded = slugTestVideo('k3f9a2-cara-transaksi');

    $migration = require database_path('migrations/2026_12_04_000003_prefix_tutorial_video_slugs_with_code.php');
    $migration->up();

    expect($legacy->refresh()->slug)->toMatch('/^[a-z0-9]{6}-cara-transaksi$/')
        ->and($legacyDuplicate->refresh()->slug)->toMatch('/^[a-z0-9]{6}-cara-transaksi$/')
        ->and($legacy->slug)->not->toBe($legacyDuplicate->slug)
        ->and($coded->refresh()->slug)->toBe('k3f9a2-cara-transaksi');

    $slugsAfterFirstRun = TutorialVideo::query()->orderBy('id')->pluck('slug')->all();
    $migration->up();

    expect(TutorialVideo::query()->orderBy('id')->pluck('slug')->all())->toBe($slugsAfterFirstRun);
});
