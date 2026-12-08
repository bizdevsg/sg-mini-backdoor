<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Models\BlockedIp;
use App\Support\SystemActivityLogger;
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
            $failedAttempts = RateLimiter::hit($throttleKey, max(1, (int) config('api-auth.lockout_seconds', 300)));

            // Percobaan yang mencapai batas = awal sebuah lockout; ini yang dihitung untuk auto-blacklist.
            if ($failedAttempts === $maxAttempts) {
                $this->escalateToBlacklist($request);
            }

            throw new ApiException(403, 'FORBIDDEN', 'API key tidak valid.');
        }

        return $next($request);
    }

    private function escalateToBlacklist(Request $request): void
    {
        $threshold = (int) config('api-auth.auto_blacklist_after_lockouts', 3);

        if ($threshold < 1) {
            return;
        }

        $ip = (string) $request->ip();
        $lockouts = RateLimiter::hit('api-key-lockouts|'.$ip, 86400);

        if ($lockouts < $threshold) {
            return;
        }

        $hours = (int) config('api-auth.auto_blacklist_hours', 24);

        BlockedIp::block(
            $ip,
            "Otomatis: {$lockouts}x lockout karena API key salah.",
            BlockedIp::SOURCE_AUTO,
            $hours > 0 ? now()->addHours($hours) : null,
        );

        app(SystemActivityLogger::class)->log(
            category: 'api',
            event: 'ip_blacklisted',
            description: "IP {$ip} diblacklist otomatis karena percobaan API key salah berulang.",
            subject: 'unknown',
            request: $request,
            context: ['ip' => $ip, 'lockouts' => $lockouts, 'expires_in_hours' => $hours > 0 ? $hours : null],
        );
    }
}
