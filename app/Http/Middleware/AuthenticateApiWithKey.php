<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiWithKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $configuredKeyHash = strtolower((string) config('api-auth.key_hash'));
        $headerName = (string) config('api-auth.header', 'X-API-Key');
        $providedKey = (string) $request->header($headerName, '');

        if (preg_match('/\A[a-f0-9]{64}\z/D', $configuredKeyHash) !== 1) {
            throw new ApiException(403, 'FORBIDDEN', 'API key belum dikonfigurasi.');
        }

        $throttleKey = 'api-key-failed|'.$request->ip();
        $maxAttempts = max(1, (int) config('api-auth.max_failed_attempts', 10));

        // Dicek sebelum validasi key, supaya IP yang sedang diblokir tidak bisa lanjut menebak.
        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            throw new ApiException(
                429,
                'TOO_MANY_REQUESTS',
                'Terlalu banyak percobaan API key yang salah. Silakan coba lagi nanti.',
                headers: ['Retry-After' => (string) RateLimiter::availableIn($throttleKey)],
            );
        }

        if ($providedKey === '' || ! hash_equals($configuredKeyHash, hash('sha256', $providedKey))) {
            RateLimiter::hit($throttleKey, max(1, (int) config('api-auth.lockout_seconds', 300)));

            throw new ApiException(403, 'FORBIDDEN', 'API key tidak valid.');
        }

        return $next($request);
    }
}
