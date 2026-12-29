<?php

use App\Enums\UserRole;
use App\Models\BrochureVideo;
use App\Models\SystemActivityLog;
use App\Models\User;
use App\Support\ApiJsonCacheService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
});

function webmFile(string $name = 'video.webm', string $mime = 'video/webm', int $kilobytes = 100): UploadedFile
{
    return UploadedFile::fake()->create($name, $kilobytes, $mime);
}

function videoPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Tutorial Satu',
        'summary' => 'Cara membuka akun.',
        'external_url' => 'https://www.youtube.com/embed/AbCdEfGhIjK',
        'is_active' => '1',
    ], $overrides);
}

test('guests and non superadmins cannot read or change videos', function (?UserRole $role) {
    $video = BrochureVideo::factory()->create(['title' => 'Asli', 'sort_order' => 1]);
    $other = BrochureVideo::factory()->create(['sort_order' => 2]);

    if ($role !== null) {
        $this->actingAs(User::factory()->create(['role' => $role]));
    }

    $responses = [
        $this->get(route('brochure-videos.index')),
        $this->get(route('brochure-videos.create')),
        $this->get(route('brochure-videos.edit', $video)),
        $this->post(route('brochure-videos.store'), videoPayload()),
        $this->put(route('brochure-videos.update', $video), videoPayload()),
        $this->patch(route('brochure-videos.status', $video), ['is_active' => 0]),
        $this->patch(route('brochure-videos.move', $video), ['direction' => 'down']),
    ];

    foreach ($responses as $response) {
        expect($response->status())->not->toBe(200);
    }

    expect(BrochureVideo::query()->count())->toBe(2)
        ->and($video->fresh()->title)->toBe('Asli')
        ->and($video->fresh()->is_active)->toBeTrue()
        ->and($video->fresh()->sort_order)->toBe(1)
        ->and($other->fresh()->sort_order)->toBe(2);
})->with([
    'tamu' => [null],
    'admin' => [UserRole::Admin],
    'admin host' => [UserRole::AdminHost],
]);

test('superadmin can open every page and sees the menu', function () {
    $video = BrochureVideo::factory()->create(['key' => 'tutorial-9']);
    $this->actingAs(User::factory()->superadmin()->create());

    $this->get(route('brochure-videos.index'))->assertSuccessful()->assertSee('tutorial-9')->assertSee('Video Brosur');
    $this->get(route('brochure-videos.create'))->assertSuccessful()->assertSee('Simpan video baru?');
    $this->get(route('brochure-videos.edit', $video))->assertSuccessful()->assertSee('tutorial-9');
});

test('video can be created from a youtube embed url', function () {
    $this->actingAs(User::factory()->superadmin()->create())
        ->post(route('brochure-videos.store'), videoPayload())
        ->assertRedirect(route('brochure-videos.index'));

    $video = BrochureVideo::query()->sole();

    expect($video->key)->toMatch('/\Atutorial-satu-[a-z0-9]{6}\z/')
        ->and($video->external_url)->toBe('https://www.youtube.com/embed/AbCdEfGhIjK')
        ->and($video->file_path)->toBeNull()
        ->and($video->sort_order)->toBe(1);
});

test('video can be created from a webm upload', function () {
    $this->actingAs(User::factory()->superadmin()->create())
        ->post(route('brochure-videos.store'), videoPayload(['external_url' => '', 'video_file' => webmFile()]))
        ->assertRedirect(route('brochure-videos.index'));

    $video = BrochureVideo::query()->sole();

    expect($video->external_url)->toBeNull()
        ->and($video->file_path)->toEndWith('.webm');
    Storage::disk('public')->assertExists($video->file_path);
});

test('new videos go to the end', function () {
    BrochureVideo::factory()->create(['sort_order' => 4]);

    $this->actingAs(User::factory()->superadmin()->create())
        ->post(route('brochure-videos.store'), videoPayload())
        ->assertRedirect(route('brochure-videos.index'));

    expect(BrochureVideo::query()->where('title', 'Tutorial Satu')->sole()->sort_order)->toBe(5);
});

test('youtube watch links and iframe code are converted to embed urls', function (string $input) {
    $this->actingAs(User::factory()->superadmin()->create())
        ->post(route('brochure-videos.store'), videoPayload(['external_url' => $input]))
        ->assertValid();

    expect(BrochureVideo::query()->sole()->external_url)->toBe('https://www.youtube.com/embed/AbCdEfGhIjK');
})->with([
    'watch' => 'https://www.youtube.com/watch?v=AbCdEfGhIjK',
    'youtu.be' => 'https://youtu.be/AbCdEfGhIjK',
    'iframe' => '<iframe width="560" src="https://www.youtube.com/embed/AbCdEfGhIjK" allowfullscreen></iframe>',
]);

test('invalid input is rejected without storing anything', function (Closure $overrides, string $field) {
    $this->actingAs(User::factory()->superadmin()->create())
        ->post(route('brochure-videos.store'), videoPayload($overrides()))
        ->assertInvalid([$field]);

    expect(BrochureVideo::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
})->with([
    'judul kosong' => [fn () => ['title' => ''], 'title'],
    'deskripsi terlalu panjang' => [fn () => ['summary' => str_repeat('a', 1001)], 'summary'],
    'tanpa video' => [fn () => ['external_url' => ''], 'video_file'],
    'file mp4' => [fn () => ['external_url' => '', 'video_file' => webmFile('a.mp4', 'video/mp4')], 'video_file'],
    'mp4 diganti nama' => [fn () => ['external_url' => '', 'video_file' => webmFile('a.webm', 'video/mp4')], 'video_file'],
    'ekstensi salah' => [fn () => ['external_url' => '', 'video_file' => webmFile('a.mp4')], 'video_file'],
    'terlalu besar' => [fn () => ['external_url' => '', 'video_file' => webmFile(kilobytes: BrochureVideo::MAX_FILE_KILOBYTES + 1)], 'video_file'],
    'file dan link sekaligus' => [fn () => ['video_file' => webmFile()], 'external_url'],
    'link file mp4' => [fn () => ['external_url' => 'https://cdn.example.com/a.mp4'], 'external_url'],
    'bukan youtube' => [fn () => ['external_url' => 'https://www.tiktok.com/@a/video/123'], 'external_url'],
]);

test('video id is generated from the title and never changes', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    // ID yang dikirim paksa diabaikan, dan judul kembar tetap menghasilkan ID berbeda.
    $this->post(route('brochure-videos.store'), videoPayload(['key' => 'buatan-sendiri']));
    $this->post(route('brochure-videos.store'), videoPayload());

    $keys = BrochureVideo::query()->pluck('key');
    expect($keys)->toHaveCount(2)
        ->and($keys->unique())->toHaveCount(2)
        ->and($keys[0])->toMatch('/\Atutorial-satu-[a-z0-9]{6}\z/');

    $video = BrochureVideo::query()->where('key', $keys[0])->sole();
    $this->put(route('brochure-videos.update', $video), videoPayload(['key' => 'diganti', 'title' => 'Judul Baru']))
        ->assertRedirect(route('brochure-videos.index'));

    expect($video->fresh()->key)->toBe($keys[0])
        ->and($video->fresh()->title)->toBe('Judul Baru');
});

test('generated video id fits the column and works in event data', function (string $title, string $pattern) {
    $key = BrochureVideo::generateKey($title);

    expect($key)->toMatch($pattern)->and(strlen($key))->toBeLessThanOrEqual(64);

    $this->postJson('/api/v2/brochure/events', ['event' => 'video_play', 'data' => ['video' => $key]])
        ->assertStatus(202);
})->with([
    'hanya simbol' => ['!!!', '/\Avideo-[a-z0-9]{6}\z/'],
    'sangat panjang' => [str_repeat('panjang ', 18), '/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/'],
]);

test('editing keeps or replaces the youtube link and drops a legacy upload', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    Storage::disk('public')->put('brochure-videos/lama.mp4', 'x');
    $video = BrochureVideo::factory()->create(['external_url' => null, 'file_path' => 'brochure-videos/lama.mp4']);

    // Link kosong: video lama dipertahankan.
    $this->put(route('brochure-videos.update', $video), videoPayload(['external_url' => '']))->assertValid();
    expect($video->fresh()->file_path)->toBe('brochure-videos/lama.mp4');

    $this->put(route('brochure-videos.update', $video), videoPayload())->assertValid();
    expect($video->fresh()->file_path)->toBeNull()
        ->and($video->fresh()->external_url)->toBe('https://www.youtube.com/embed/AbCdEfGhIjK');
    Storage::disk('public')->assertMissing('brochure-videos/lama.mp4');

    // Video berbasis link tidak boleh kehilangan sumbernya, tapi boleh dikosongkan saat edit.
    $this->put(route('brochure-videos.update', $video), videoPayload(['external_url' => '']))->assertValid();
    expect($video->fresh()->external_url)->toBe('https://www.youtube.com/embed/AbCdEfGhIjK');
});

test('a webm upload replaces the youtube link and can be swapped back', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    $video = BrochureVideo::factory()->create();

    // Link lama masih terisi di form edit; file baru tetap menang.
    $this->put(route('brochure-videos.update', $video), videoPayload(['external_url' => $video->external_url, 'video_file' => webmFile()]))
        ->assertValid();
    $path = $video->fresh()->file_path;
    expect($path)->toEndWith('.webm')->and($video->fresh()->external_url)->toBeNull();

    $this->put(route('brochure-videos.update', $video), videoPayload())->assertValid();
    expect($video->fresh()->file_path)->toBeNull()
        ->and($video->fresh()->external_url)->toBe('https://www.youtube.com/embed/AbCdEfGhIjK');
    Storage::disk('public')->assertMissing($path);
});

test('videos can be reordered', function () {
    [$a, $b, $c] = [
        BrochureVideo::factory()->create(['key' => 'a', 'sort_order' => 1]),
        BrochureVideo::factory()->create(['key' => 'b', 'sort_order' => 1]),
        BrochureVideo::factory()->create(['key' => 'c', 'sort_order' => 7]),
    ];
    $this->actingAs(User::factory()->superadmin()->create());
    $order = fn (): array => BrochureVideo::query()->ordered()->pluck('key')->all();

    $this->patch(route('brochure-videos.move', $c), ['direction' => 'up'])->assertRedirect();
    expect($order())->toBe(['a', 'c', 'b'])
        ->and(BrochureVideo::query()->ordered()->pluck('sort_order')->all())->toBe([1, 2, 3]);

    $this->patch(route('brochure-videos.move', $a), ['direction' => 'down']);
    expect($order())->toBe(['c', 'a', 'b']);

    // Di ujung daftar tidak terjadi apa-apa.
    $this->patch(route('brochure-videos.move', $c), ['direction' => 'up']);
    $this->patch(route('brochure-videos.move', $b), ['direction' => 'down']);
    expect($order())->toBe(['c', 'a', 'b']);

    $this->patch(route('brochure-videos.move', $a), ['direction' => 'sideways'])->assertInvalid(['direction']);
});

test('status can be toggled and is logged without a delete route', function () {
    $video = BrochureVideo::factory()->create();
    $this->actingAs(User::factory()->superadmin()->create());

    $this->patch(route('brochure-videos.status', $video), ['is_active' => 0])->assertRedirect();
    expect($video->fresh()->is_active)->toBeFalse()
        ->and(SystemActivityLog::query()->where('category', 'data')->sole()->subject)->toBe('brochure-videos')
        ->and(app('router')->has('brochure-videos.destroy'))->toBeTrue();
});

test('public api returns only active videos in order with four fields', function () {
    BrochureVideo::factory()->create(['key' => 'dua', 'title' => 'Dua', 'summary' => 'Kedua', 'sort_order' => 2, 'external_url' => 'https://cdn.example.com/dua.mp4']);
    BrochureVideo::factory()->create(['key' => 'satu', 'title' => 'Satu', 'summary' => 'Pertama', 'sort_order' => 1, 'external_url' => null, 'file_path' => 'brochure-videos/satu.mp4']);
    BrochureVideo::factory()->inactive()->create(['key' => 'mati', 'sort_order' => 0]);
    app(ApiJsonCacheService::class)->refreshBrochureVideo();

    $this->getJson('http://admin.example.test/api/v2/brochure/videos')
        ->assertOk()
        ->assertExactJson(['data' => [
            ['id' => 'satu', 'title' => 'Satu', 'summary' => 'Pertama', 'src' => 'https://admin.example.test/storage/brochure-videos/satu.mp4'],
            ['id' => 'dua', 'title' => 'Dua', 'summary' => 'Kedua', 'src' => 'https://cdn.example.com/dua.mp4'],
        ]]);
});

test('uploaded video src follows the requested domain like other uploads and is https', function (string $origin) {
    config()->set('app.url', 'http://localhost:8080');
    BrochureVideo::factory()->create(['external_url' => null, 'file_path' => 'brochure-videos/a.mp4']);
    app(ApiJsonCacheService::class)->refreshBrochureVideo();

    expect($this->getJson("{$origin}/api/v2/brochure/videos")->json('data.0.src'))
        ->toBe('https://media.example.com/storage/brochure-videos/a.mp4');
})->with(['https://media.example.com', 'http://media.example.com']);

test('public api returns an empty list when there are no videos', function () {
    app(ApiJsonCacheService::class)->refreshBrochureVideo();

    $this->getJson('/api/v2/brochure/videos')->assertOk()->assertExactJson(['data' => []]);
});

test('public api has cors rate limit and no visitor logging', function () {
    $this->withHeader('Origin', 'https://bizdevsg.github.io')
        ->getJson('/api/v2/brochure/videos')
        ->assertHeader('Access-Control-Allow-Origin', 'https://bizdevsg.github.io');

    $this->withHeader('Origin', 'https://evil.example')
        ->getJson('/api/v2/brochure/videos')
        ->assertHeaderMissing('Access-Control-Allow-Origin');

    foreach (range(1, 58) as $ignored) {
        $this->getJson('/api/v2/brochure/videos')->assertOk();
    }

    $this->getJson('/api/v2/brochure/videos')->assertTooManyRequests();

    expect(SystemActivityLog::query()->count())->toBe(0);
});

test('public api cache follows admin changes without manual refresh', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->post(route('brochure-videos.store'), videoPayload(['title' => 'Cache Video']))->assertRedirect();
    $video = BrochureVideo::query()->sole();
    $this->getJson('/api/v2/brochure/videos')->assertOk()->assertJsonPath('data.0.title', 'Cache Video');

    $this->patch(route('brochure-videos.status', $video), ['is_active' => 0]);
    $this->getJson('/api/v2/brochure/videos')->assertOk()->assertExactJson(['data' => []]);
});
