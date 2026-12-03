<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->withHeaders(['X-Client-Type' => 'mobile-app']);
});

function expectStandardError($response, int $status, string $code): void
{
    $response->assertStatus($status)
        ->assertJsonPath('success', false)
        ->assertJsonPath('error.code', $code)
        ->assertJsonStructure(['success', 'error' => ['code', 'message', 'details'], 'meta' => ['timestamp', 'path', 'requestId']])
        ->assertJsonMissingPath('trace')
        ->assertJsonMissingPath('exception')
        ->assertJsonMissingPath('file');

    expect($response->json('meta.timestamp'))->toMatch('/\A\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d\.\d{3}Z\z/')
        ->and($response->json('meta.requestId'))->toStartWith('req_')
        ->and($response->headers->get('X-Request-Id'))->toBe($response->json('meta.requestId'));
}

test('unknown api route returns NOT_FOUND without leaking the route', function () {
    $response = $this->getJson('/api/v1/tidak-ada-endpoint', apiKeyHeaders());

    expectStandardError($response, 404, 'NOT_FOUND');
    expect($response->json('error.message'))->toBe('Data tidak ditemukan.')
        ->and($response->json('meta.path'))->toBe('/api/v1/tidak-ada-endpoint');
});

test('missing api key returns FORBIDDEN', function () {
    expectStandardError($this->getJson('/api/v1/glosarium'), 403, 'FORBIDDEN');
});

test('wrong method returns METHOD_NOT_ALLOWED', function () {
    $response = $this->postJson('/api/v1/glosarium', [], apiKeyHeaders());

    expectStandardError($response, 405, 'METHOD_NOT_ALLOWED');
    expect($response->json('error.message'))->not->toContain('GET');
});

test('validation errors keep field messages in details', function () {
    $response = $this->postJson('/api/v1/massages', [], apiKeyHeaders());

    expectStandardError($response, 422, 'VALIDATION_ERROR');
    expect($response->json('error.message'))->toBe('Periksa kembali data yang Anda masukkan.')
        ->and($response->json('error.details'))->toBeArray()->not->toBeEmpty();
});

test('rate limit returns TOO_MANY_REQUESTS and keeps Retry-After', function () {
    for ($i = 0; $i < 60; $i++) {
        $this->getJson('/api/v1/brochure/videos');
    }

    $response = $this->getJson('/api/v1/brochure/videos');

    expectStandardError($response, 429, 'TOO_MANY_REQUESTS');
    expect($response->headers->has('Retry-After'))->toBeTrue();
});

test('unexpected exceptions return INTERNAL_SERVER_ERROR without internal details', function () {
    config()->set('app.debug', true);
    Route::get('/api/v1/__boom', fn () => throw new RuntimeException('SQLSTATE secret query select * from users'));

    $response = $this->getJson('/api/v1/__boom', apiKeyHeaders());

    expectStandardError($response, 500, 'INTERNAL_SERVER_ERROR');
    expect($response->getContent())->not->toContain('SQLSTATE')->not->toContain('RuntimeException');
});

test('a client supplied request id is echoed back', function () {
    $response = $this->getJson('/api/v1/tidak-ada', ['X-Request-Id' => 'req_from_client_1', ...apiKeyHeaders()]);

    $response->assertJsonPath('meta.requestId', 'req_from_client_1');
});

test('web routes are not affected by the api error format', function () {
    $response = $this->get('/halaman-tidak-ada')->assertNotFound();

    expect($response->headers->get('Content-Type'))->toContain('text/html');
});
