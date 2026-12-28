<?php

use App\Support\ApiJsonCacheService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->withHeaders(['X-Client-Type' => 'mobile-app']);
    RateLimiter::clear('api-v2');
});

/** Mengisi cache JSON langsung, supaya tes tidak bergantung pada model dan upload gambar. */
function seedApiCache(string $key, array $items): void
{
    $method = new ReflectionMethod(ApiJsonCacheService::class, 'write');
    $method->invoke(app(ApiJsonCacheService::class), $key, $items);
}

function beritaItem(int $id, string $slug, array $overrides = []): array
{
    return array_merge([
        'id' => $id,
        'title' => "Judul {$id}",
        'title_id' => "Judul {$id}",
        'title_en' => "Title {$id}",
        'author' => 'Redaksi',
        'source' => 'SG',
        'kategori' => 'Gold',
        'category' => ['id' => 1, 'name' => 'Gold', 'slug' => 'gold'],
        'slug' => $slug,
        'link' => "https://sg-berjangka.com/id/news/{$slug}",
        'content' => '<p>Isi berita satu.</p>',
        'content_id' => '<p>Isi berita satu.</p>',
        'content_en' => '<p>News body one.</p>',
        'image' => null,
        'image_url' => null,
        'is_notification' => false,
        'is_breaking_news' => false,
        'breaking_news_expires_at' => null,
        'created_at' => Carbon::parse('2026-12-20 10:00:00')->addMinutes($id)->toIso8601String(),
        'updated_at' => Carbon::parse('2026-12-20 10:00:00')->addMinutes($id)->toIso8601String(),
    ], $overrides);
}

test('v2 requires the same api key as v1', function () {
    $this->getJson('/api/v2/berita')
        ->assertForbidden()
        ->assertJsonPath('success', false)
        ->assertJsonPath('error.code', 'FORBIDDEN');
});

test('v2 berita list uses the uniform envelope with the same items as v1', function () {
    seedApiCache('berita', [beritaItem(1, 'satu'), beritaItem(2, 'dua')]);

    $response = $this->getJson('/api/v2/berita', apiKeyHeaders())
        ->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('meta.per_page', 10)
        ->assertJsonPath('data.0.title', 'Judul 1')
        ->assertJsonStructure(['success', 'data', 'meta', 'links' => ['self', 'prev', 'next']]);

    $v1 = $this->getJson('/api/v1/berita', apiKeyHeaders())->json('data');

    expect($response->json('data'))->toBe(array_map(fn (array $item): array => array_diff_key($item, ['content' => true]), $v1))
        ->and($response->headers->get('X-API-Version'))->toBe('2');
});

test('v2 item payloads are identical to v1', function (string $key, string $path, array $item) {
    seedApiCache($key, [$item]);
    $id = $key === 'jadwal-live' ? $item['id'] : $item['slug'];

    foreach ([$path, "{$path}/{$id}", "{$path}?lang=en"] as $url) {
        $v1 = $this->getJson("/api/v1/{$url}", apiKeyHeaders())->assertSuccessful()->json('data');
        $v2 = $this->getJson("/api/v2/{$url}", apiKeyHeaders())->assertSuccessful()->json('data');

        // Satu-satunya beda: berita v2 tidak membawa `content` (duplikat `content_id`).
        if ($key === 'berita') {
            $v1 = isset($v1['id']) ? array_diff_key($v1, ['content' => true]) : array_map(fn (array $row): array => array_diff_key($row, ['content' => true]), $v1);
        }

        expect($v2)->toBe($v1);
    }
})->with([
    'berita' => fn () => ['berita', 'berita', beritaItem(1, 'satu')],
    'pengumuman' => fn () => ['pengumuman', 'pengumuman', [
        'id' => 1, 'title' => 'Libur', 'slug' => 'libur', 'content' => '<p>Tutup.</p>', 'image' => null,
        'image_url' => null, 'created_at' => '2026-12-20T10:00:00+07:00', 'updated_at' => '2026-12-20T10:00:00+07:00',
    ]],
    'jadwal live' => fn () => ['jadwal-live', 'jadwal-live', [
        'id' => 1, 'title' => 'Pagi', 'start_time' => '08:00', 'live_url' => 'https://youtube.com/live/1',
        'created_at' => '2026-12-20T10:00:00+07:00', 'updated_at' => '2026-12-20T10:00:00+07:00',
    ]],
]);

test('v2 berita supports fields, sort and filters', function () {
    seedApiCache('berita', [
        beritaItem(1, 'satu'),
        beritaItem(2, 'dua', ['category' => ['id' => 2, 'name' => 'Forex', 'slug' => 'forex'], 'kategori' => 'Forex']),
        beritaItem(3, 'tiga', [
            'is_breaking_news' => true,
            'breaking_news_expires_at' => now()->addHour()->toIso8601String(),
        ]),
    ]);

    $this->getJson('/api/v2/berita?fields=title&sort=-created_at', apiKeyHeaders())
        ->assertSuccessful()
        ->assertJsonPath('data.0.id', 3)
        ->assertJsonPath('data.0.title', 'Judul 3')
        ->assertJsonMissingPath('data.0.slug');

    $this->getJson('/api/v2/berita?filter[category]=forex', apiKeyHeaders())
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.slug', 'dua');

    $this->getJson('/api/v2/berita?filter[is_breaking_news]=true', apiKeyHeaders())
        ->assertSuccessful()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.slug', 'tiga');

    $this->getJson('/api/v2/berita?per_page=2&page=2', apiKeyHeaders())
        ->assertSuccessful()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('links.next', null)
        ->assertJsonPath('meta.last_page', 2);
});

test('v2 rejects unknown query values with a structured 422 instead of ignoring them', function () {
    seedApiCache('berita', [beritaItem(1, 'satu')]);

    $this->getJson('/api/v2/berita?sort=bogus', apiKeyHeaders())
        ->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('error.code', 'VALIDATION_ERROR')
        ->assertJsonStructure(['error' => ['details' => ['sort']]]);

    $this->getJson('/api/v2/berita?fields=password', apiKeyHeaders())
        ->assertStatus(422)
        ->assertJsonStructure(['error' => ['details' => ['fields']]]);

    $this->getJson('/api/v2/berita?lang=fr', apiKeyHeaders())->assertStatus(422);
    $this->getJson('/api/v2/berita?per_page=500', apiKeyHeaders())->assertStatus(422);
});

test('v2 berita show returns the full article and a structured 404', function () {
    seedApiCache('berita', [beritaItem(1, 'satu')]);

    $this->getJson('/api/v2/berita/satu', apiKeyHeaders())
        ->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.content_id', '<p>Isi berita satu.</p>')
        ->assertJsonMissingPath('data.content')
        ->assertJsonPath('data.slug', 'satu');

    $this->getJson('/api/v2/berita/tidak-ada', apiKeyHeaders())
        ->assertNotFound()
        ->assertJsonPath('success', false)
        ->assertJsonPath('error.code', 'NOT_FOUND')
        ->assertJsonPath('error.message', 'Berita tidak ditemukan.');
});

test('v2 jadwal live reports the next session using Jakarta time', function () {
    $item = fn (int $id, string $title, string $time) => [
        'id' => $id, 'title' => $title, 'start_time' => $time, 'live_url' => 'https://youtube.com/live/'.$id,
        'created_at' => '2026-12-20T10:00:00+07:00', 'updated_at' => '2026-12-20T10:00:00+07:00',
    ];
    seedApiCache('jadwal-live', [$item(1, 'Pagi', '08:00'), $item(2, 'Sore', '16:00'), $item(3, 'Malam', '20:00')]);

    // 09:00 UTC = 16:00 WIB -> sesi "Sore" masih bisa diikuti.
    Carbon::setTestNow(Carbon::parse('2026-12-23 09:00:00', 'UTC'));

    $this->getJson('/api/v2/jadwal-live', apiKeyHeaders())
        ->assertSuccessful()
        ->assertJsonPath('meta.next_live.id', 2)
        ->assertJsonPath('meta.next_live.starts_today', true);

    // 17:30 UTC = 00:30 WIB (hari berikutnya) -> sesi paling pagi hari itu.
    Carbon::setTestNow(Carbon::parse('2026-12-23 17:30:00', 'UTC'));
    $this->getJson('/api/v2/jadwal-live', apiKeyHeaders())->assertJsonPath('meta.next_live.id', 1);

    // 20:30 WIB -> semua sudah lewat, sesi paling pagi besok.
    Carbon::setTestNow(Carbon::parse('2026-12-23 13:30:00', 'UTC'));
    $this->getJson('/api/v2/jadwal-live', apiKeyHeaders())
        ->assertJsonPath('meta.next_live.id', 1)
        ->assertJsonPath('meta.next_live.starts_today', false);

    $this->getJson('/api/v2/jadwal-live/99', apiKeyHeaders())->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');

    Carbon::setTestNow();
});

test('v2 answers 304 when the client already has the current version', function () {
    seedApiCache('berita', [beritaItem(1, 'satu')]);

    $first = $this->getJson('/api/v2/berita', apiKeyHeaders())->assertSuccessful();
    $etag = $first->headers->get('ETag');

    expect($etag)->not->toBeNull()
        ->and($first->headers->get('Cache-Control'))->toContain('private')->toContain('max-age=60');

    $this->getJson('/api/v2/berita', apiKeyHeaders(['If-None-Match' => $etag]))
        ->assertStatus(304);

    seedApiCache('berita', [beritaItem(1, 'satu', ['title' => 'Judul Baru', 'title_id' => 'Judul Baru'])]);

    $this->getJson('/api/v2/berita', apiKeyHeaders(['If-None-Match' => $etag]))
        ->assertSuccessful()
        ->assertJsonPath('data.0.title', 'Judul Baru');
});

test('v2 sends rate limit headers and answers 429 in the standard error format when exceeded', function () {
    config()->set('api-auth.v2_rate_limit', 2);
    seedApiCache('berita', [beritaItem(1, 'satu')]);

    $this->getJson('/api/v2/berita', apiKeyHeaders())
        ->assertSuccessful()
        ->assertHeader('X-RateLimit-Limit', '2')
        ->assertHeader('X-RateLimit-Remaining', '1');

    $this->getJson('/api/v2/berita', apiKeyHeaders())->assertSuccessful();

    $this->getJson('/api/v2/berita', apiKeyHeaders())
        ->assertStatus(429)
        ->assertJsonPath('success', false)
        ->assertJsonPath('error.code', 'TOO_MANY_REQUESTS')
        ->assertHeader('Retry-After');
});

test('v1 keeps its original response shape next to v2', function () {
    seedApiCache('berita', [beritaItem(1, 'satu')]);

    $v1 = $this->getJson('/api/v1/berita', apiKeyHeaders())->assertSuccessful();

    expect($v1->json())->not->toHaveKey('success')
        ->and($v1->json('data.0'))->toHaveKeys(['title_id', 'title_en', 'content_id', 'content_en', 'content'])
        ->and($v1->json('meta'))->toHaveKeys(['current_page', 'per_page', 'total', 'last_page'])
        ->and($v1->headers->get('ETag'))->toBeNull()
        ->and($v1->headers->get('X-API-Version'))->toBeNull();
});
