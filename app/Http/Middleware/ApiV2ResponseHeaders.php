<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header cache untuk API v2: ETag + Cache-Control, dan balasan 304 saat isi tidak berubah.
 * Data hanya berubah saat admin menyimpan, jadi klien cukup memvalidasi ulang dengan If-None-Match.
 */
class ApiV2ResponseHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-API-Version', '2');

        if (! $request->isMethodCacheable() || $response->getStatusCode() !== 200) {
            return $response;
        }

        $maxAge = max(0, (int) config('api-auth.v2_cache_max_age', 60));

        // Respons dilayani per API key, jadi hanya boleh disimpan cache privat (bukan CDN/proxy bersama).
        $response->headers->set('Cache-Control', "private, max-age={$maxAge}, must-revalidate");
        $response->headers->set('Vary', 'X-API-Key');
        $response->setEtag(md5((string) $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }
}
