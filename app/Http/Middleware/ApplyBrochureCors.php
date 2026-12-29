<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Harus berjalan sebelum HandleCors bawaan Laravel. Untuk path API brosur saja,
 * daftar origin diganti selama request tersebut; preflight dan header CORS tetap
 * dikerjakan HandleCors. Path lain tidak tersentuh.
 */
class ApplyBrochureCors
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is(...config('brochure.cors.paths', []))) {
            return $next($request);
        }

        $original = config('cors');

        config()->set('cors.allowed_origins', config('brochure.cors.allowed_origins', []));
        config()->set('cors.allowed_origins_patterns', []);
        config()->set('cors.allowed_methods', ['GET', 'POST', 'OPTIONS']);
        config()->set('cors.allowed_headers', ['Accept', 'Content-Type', (string) config('api-auth.header', 'X-API-Key')]);
        config()->set('cors.supports_credentials', false);

        try {
            return $next($request);
        } finally {
            config()->set('cors', $original);
        }
    }
}
