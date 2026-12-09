<?php

use App\Enums\UserRole;
use App\Models\SystemActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;

uses(LazilyRefreshDatabase::class);

function errorLogs(): \Illuminate\Support\Collection
{
    return SystemActivityLog::query()->where('category', 'error')->get();
}

test('a forbidden admin page is logged with the user and source admin', function () {
    $user = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($user)->get(route('blacklist-ip.index'))->assertForbidden();

    $log = errorLogs()->sole();

    expect($log->event)->toBe('forbidden')
        ->and($log->subject)->toBe('admin')
        ->and($log->user?->email)->toBe($user->email)
        ->and($log->context['status_code'])->toBe(403)
        ->and($log->context['path'])->toBe('/blacklist-ip')
        ->and($log->context['route_name'])->toBe('blacklist-ip.index')
        ->and($log->description)->toContain('403')->toContain('GET /blacklist-ip');
});

test('a missing admin page is logged as not_found', function () {
    $this->get('/halaman-yang-tidak-ada')->assertNotFound();

    $log = errorLogs()->sole();

    expect($log->event)->toBe('not_found')
        ->and($log->subject)->toBe('admin')
        ->and($log->context['status_code'])->toBe(404);
});

test('an unknown api route is logged even though it never reaches the api middleware', function () {
    $this->getJson('/api/v1/rute-tidak-ada')->assertNotFound();

    $log = errorLogs()->sole();

    expect($log->event)->toBe('not_found')
        ->and($log->subject)->toBe('api')
        ->and($log->context['path'])->toBe('/api/v1/rute-tidak-ada');
});

test('an api forbidden response is logged in the error category as well as the api category', function () {
    config()->set('api-auth.key_hash', hash('sha256', 'valid-api-key'));

    $this->getJson('/api/v1/banner', ['X-API-Key' => 'wrong', 'X-Client-Type' => 'mobile-app'])->assertForbidden();

    $log = errorLogs()->sole();

    expect($log->event)->toBe('forbidden')
        ->and($log->subject)->toBe('api')
        ->and(SystemActivityLog::query()->where('category', 'api')->where('event', 'api_request')->count())->toBe(1);
});

test('an unhandled exception is logged as server_error without leaking its message', function () {
    Route::get('/_test-boom', fn () => throw new RuntimeException('rahasia-sql-password-123'));

    $this->get('/_test-boom')->assertStatus(500);

    $log = errorLogs()->sole();

    expect($log->event)->toBe('server_error')
        ->and($log->context['status_code'])->toBe(500)
        ->and($log->context['exception'])->toBe(RuntimeException::class)
        ->and($log->context)->toHaveKey('location')
        ->and(json_encode($log->context))->not->toContain('rahasia-sql-password-123')
        ->and($log->description)->not->toContain('rahasia-sql-password-123');
});

test('a csrf token mismatch is logged as csrf_expired', function () {
    Route::get('/_test-csrf', fn () => throw new TokenMismatchException);

    $this->get('/_test-csrf')->assertStatus(419);

    expect(errorLogs()->sole()->event)->toBe('csrf_expired');
});

test('validation errors and redirects to login are not logged as errors', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));

    $this->post(route('login'), [])->assertSessionHasErrors();

    expect(errorLogs())->toHaveCount(0);
});

test('the error log page lists the recorded errors', function () {
    $superadmin = User::factory()->superadmin()->create();

    $this->get('/halaman-yang-tidak-ada');

    $this->actingAs($superadmin)
        ->get(route('system-logs.show', ['category' => 'error']))
        ->assertSuccessful()
        ->assertSeeText('not_found')
        ->assertSeeText('404')
        ->assertSeeText('/halaman-yang-tidak-ada');
});

test('errors on the public visitor endpoints are not logged to protect visitor privacy', function () {
    $this->getJson('/api/v1/sales/tidak-ada-slug')->assertNotFound();
    $this->getJson('/api/v1/brochure/tidak-ada')->assertNotFound();

    expect(errorLogs())->toHaveCount(0);
});
