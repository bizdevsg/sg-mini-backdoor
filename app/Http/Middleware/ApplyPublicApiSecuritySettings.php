<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Support\ClientAreaSettingStore;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplyPublicApiSecuritySettings
{
    private const MOBILE_CLIENT_HEADER = 'X-Client-Type';

    private const MOBILE_CLIENT_VALUE = 'mobile-app';

    public function __construct(
        private readonly ClientAreaSettingStore $clientAreaSettingStore,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $settings = $this->clientAreaSettingStore->get();
        $allowedOrigins = $this->normalizeOrigins($settings['allowed_origin_frontend']);

        if (! $settings['api_enabled']) {
            throw new ApiException(503, 'SERVICE_UNAVAILABLE', 'Public API sedang dinonaktifkan.');
        }

        $origin = trim((string) $request->headers->get('Origin', ''));
        $isTrustedMobileClient = $this->isTrustedMobileClient($request);

        if ($origin === '' && ! $isTrustedMobileClient && $allowedOrigins === []) {
            throw new ApiException(403, 'FORBIDDEN', 'Allowed Origin Frontend belum dikonfigurasi.');
        }

        if ($origin === '' && ! $isTrustedMobileClient) {
            throw new ApiException(403, 'FORBIDDEN', 'Header Origin wajib dikirim untuk API ini.');
        }

        if ($origin !== '' && $allowedOrigins === []) {
            throw new ApiException(403, 'FORBIDDEN', 'Allowed Origin Frontend belum dikonfigurasi.');
        }

        if ($origin !== '' && ! $this->isOriginAllowed($origin, $allowedOrigins)) {
            throw new ApiException(403, 'FORBIDDEN', 'Origin frontend tidak diizinkan.');
        }

        $response = $next($request);

        if ($origin !== '' && $this->shouldExposeOrigin($origin, $allowedOrigins)) {
            $response->headers->set('Access-Control-Allow-Origin', $origin);
            $response->headers->set('Vary', 'Origin');
        }

        if ($settings['api_key_rotation_notice'] !== null) {
            $response->headers->set('X-API-Key-Rotation-Notice', $settings['api_key_rotation_notice']);
        }

        return $response;
    }

    /**
     * @param  list<string>  $allowedOrigins
     */
    private function isOriginAllowed(string $origin, array $allowedOrigins): bool
    {
        if ($allowedOrigins === [] || in_array('*', $allowedOrigins, true)) {
            return true;
        }

        return in_array($origin, $allowedOrigins, true);
    }

    /**
     * @param  list<string>  $allowedOrigins
     */
    private function shouldExposeOrigin(string $origin, array $allowedOrigins): bool
    {
        return $allowedOrigins === [] || in_array('*', $allowedOrigins, true) || in_array($origin, $allowedOrigins, true);
    }

    /**
     * @return list<string>
     */
    private function normalizeOrigins(?string $allowedOrigins): array
    {
        if ($allowedOrigins === null || trim($allowedOrigins) === '') {
            return [];
        }

        $segments = preg_split('/[\r\n,]+/', $allowedOrigins) ?: [];

        return array_values(array_filter(array_map(
            static fn (string $value): string => trim($value),
            $segments,
        )));
    }

    private function isTrustedMobileClient(Request $request): bool
    {
        return strtolower(trim((string) $request->headers->get(self::MOBILE_CLIENT_HEADER, ''))) === self::MOBILE_CLIENT_VALUE;
    }
}
