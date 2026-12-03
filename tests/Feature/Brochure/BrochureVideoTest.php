<?php

use App\Enums\UserRole;
use App\Models\BrochureVideo;
use App\Models\SystemActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
});

function videoPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Tutorial Satu',
        'summary' => 'Cara membuka akun.',
        'external_url' => 'https://cdn.example.com/tutorial-1.mp4',
        'is_active' => '1',
    ], $overrides);
}

function fakeMp4(int $kilobytes = 500): UploadedFile
{
    return UploadedFile::fake()->create('video.mp4', $kilobytes, 'video/mp4');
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

test('video can be created from a url', function () {
    $this->actingAs(User::factory()->superadmin()->create())
        ->post(route('brochure-videos.store'), videoPayload())
        ->assertRedirect(route('brochure-videos.index'));

    $video = BrochureVideo::query()->sole();

    expect($video->key)->toMatch('/\Atutorial-satu-[a-z0-9]{6}\z/')
        ->and($video->external_url)->toBe('https://cdn.example.com/tutorial-1.mp4')
        ->and($video->file_path)->toBeNull()
        ->and($video->sort_order)->toBe(1);
});

test('video can be uploaded and new videos go to the end', function () {
    BrochureVideo::factory()->create(['sort_order' => 4]);

    $this->actingAs(User::factory()->superadmin()->create())
        ->post(route('brochure-videos.store'), videoPayload(['external_url' => '', 'video_file' => fakeMp4()]))
        ->assertRedirect(route('brochure-videos.index'));

    $video = BrochureVideo::query()->where('title', 'Tutorial Satu')->sole();

    expect($video->file_path)->toStartWith('brochure-videos/')
        ->and($video->external_url)->toBeNull()
        ->and($video->sort_order)->toBe(5);

    Storage::disk('public')->assertExists($video->file_path);
});

test('webm can be uploaded and keeps its extension', function () {
    $this->actingAs(User::factory()->superadmin()->create())
        ->post(route('brochure-videos.store'), videoPayload([
            'external_url' => '',
            'video_file' => UploadedFile::fake()->create('video.webm', 500, 'video/webm'),
        ]))
        ->assertValid()
        ->assertRedirect(route('brochure-videos.index'));

    $video = BrochureVideo::query()->sole();

    expect($video->file_path)->toEndWith('.webm')
        ->and($this->getJson('/api/v1/brochure/videos')->json('data.0.src'))->toEndWith('.webm');

    Storage::disk('public')->assertExists($video->file_path);
});

test('webm url is accepted', function () {
    $this->actingAs(User::factory()->superadmin()->create())
        ->post(route('brochure-videos.store'), videoPayload(['external_url' => 'https://cdn.example.com/a.WEBM?v=2']))
        ->assertValid();
});

test('invalid input is rejected without storing anything', function (Closure $overrides, string $field) {
    $this->actingAs(User::factory()->superadmin()->create())
        ->post(route('brochure-videos.store'), videoPayload($overrides()))
        ->assertInvalid([$field]);

    expect(BrochureVideo::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
})->with([
    'judul kosong' => [fn () => ['title' => ''], 'title'],
    'deskripsi terlalu panjang' => [fn () => ['summary' => str_repeat('a', 1001)], 'summary'],
    'tanpa sumber' => [fn () => ['external_url' => ''], 'video_file'],
    'dua sumber' => [fn () => ['video_file' => fakeMp4()], 'external_url'],
    'url http' => [fn () => ['external_url' => 'http://cdn.example.com/a.mp4'], 'external_url'],
    'url youtube' => [fn () => ['external_url' => 'https://www.youtube.com/watch?v=abc'], 'external_url'],
    'bukan mp4' => [fn () => ['external_url' => '', 'video_file' => UploadedFile::fake()->create('a.mov', 100, 'video/quicktime')], 'video_file'],
    'isi palsu' => [fn () => ['external_url' => '', 'video_file' => UploadedFile::fake()->create('a.mp4', 100, 'application/x-php')], 'video_file'],
    'ekstensi palsu' => [fn () => ['external_url' => '', 'video_file' => UploadedFile::fake()->create('a.php', 100, 'video/mp4')], 'video_file'],
    'lebih dari 50 MB' => [fn () => ['external_url' => '', 'video_file' => fakeMp4(51201)], 'video_file'],
]);

test('file of exactly 50 MB is accepted', function () {
    $this->actingAs(User::factory()->superadmin()->create())
        ->post(route('brochure-videos.store'), videoPayload(['external_url' => '', 'video_file' => fakeMp4(51200)]))
        ->assertValid();
});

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

    $this->postJson('/api/v1/brochure/events', ['event' => 'video_play', 'data' => ['video' => $key]])
        ->assertStatus(202);
})->with([
    'hanya simbol' => ['!!!', '/\Avideo-[a-z0-9]{6}\z/'],
    'sangat panjang' => [str_repeat('panjang ', 18), '/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/'],
]);

test('editing keeps replaces or swaps the source and removes the old file', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    $this->post(route('brochure-videos.store'), videoPayload(['external_url' => '', 'video_file' => fakeMp4()]));
    $video = BrochureVideo::query()->sole();
    $first = $video->file_path;

    // Keduanya kosong: file lama dipertahankan.
    $this->put(route('brochure-videos.update', $video), videoPayload(['external_url' => '']))->assertValid();
    expect($video->fresh()->file_path)->toBe($first);
    Storage::disk('public')->assertExists($first);

    $this->put(route('brochure-videos.update', $video), videoPayload(['external_url' => '', 'video_file' => fakeMp4()]))->assertValid();
    $second = $video->fresh()->file_path;
    expect($second)->not->toBe($first);
    Storage::disk('public')->assertMissing($first);
    Storage::disk('public')->assertExists($second);

    $this->put(route('brochure-videos.update', $video), videoPayload())->assertValid();
    expect($video->fresh()->file_path)->toBeNull()
        ->and($video->fresh()->external_url)->toBe('https://cdn.example.com/tutorial-1.mp4');
    Storage::disk('public')->assertMissing($second);

    // Video berbasis URL tidak boleh kehilangan sumbernya.
    $this->put(route('brochure-videos.update', $video), videoPayload(['external_url' => '']))
        ->assertInvalid(['video_file']);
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
        ->and(app('router')->has('brochure-videos.destroy'))->toBeFalse();
});

test('public api returns only active videos in order with four fields', function () {
    BrochureVideo::factory()->create(['key' => 'dua', 'title' => 'Dua', 'summary' => 'Kedua', 'sort_order' => 2, 'external_url' => 'https://cdn.example.com/dua.mp4']);
    BrochureVideo::factory()->create(['key' => 'satu', 'title' => 'Satu', 'summary' => 'Pertama', 'sort_order' => 1, 'external_url' => null, 'file_path' => 'brochure-videos/satu.mp4']);
    BrochureVideo::factory()->inactive()->create(['key' => 'mati', 'sort_order' => 0]);

    $this->getJson('http://admin.example.test/api/v1/brochure/videos')
        ->assertOk()
        ->assertExactJson(['data' => [
            ['id' => 'satu', 'title' => 'Satu', 'summary' => 'Pertama', 'src' => 'https://admin.example.test/storage/brochure-videos/satu.mp4'],
            ['id' => 'dua', 'title' => 'Dua', 'summary' => 'Kedua', 'src' => 'https://cdn.example.com/dua.mp4'],
        ]]);
});

test('uploaded video src follows the requested domain like other uploads and is https', function (string $origin) {
    config()->set('app.url', 'http://localhost:8080');
    BrochureVideo::factory()->create(['external_url' => null, 'file_path' => 'brochure-videos/a.mp4']);

    expect($this->getJson("{$origin}/api/v1/brochure/videos")->json('data.0.src'))
        ->toBe('https://media.example.com/storage/brochure-videos/a.mp4');
})->with(['https://media.example.com', 'http://media.example.com']);

test('public api returns an empty list when there are no videos', function () {
    $this->getJson('/api/v1/brochure/videos')->assertOk()->assertExactJson(['data' => []]);
});

test('public api has cors rate limit and no visitor logging', function () {
    $this->withHeader('Origin', 'https://bizdevsg.github.io')
        ->getJson('/api/v1/brochure/videos')
        ->assertHeader('Access-Control-Allow-Origin', 'https://bizdevsg.github.io');

    $this->withHeader('Origin', 'https://evil.example')
        ->getJson('/api/v1/brochure/videos')
        ->assertHeaderMissing('Access-Control-Allow-Origin');

    foreach (range(1, 58) as $ignored) {
        $this->getJson('/api/v1/brochure/videos')->assertOk();
    }

    $this->getJson('/api/v1/brochure/videos')->assertTooManyRequests();

    expect(SystemActivityLog::query()->count())->toBe(0);
});
