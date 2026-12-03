<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Memberi setiap request sebuah requestId untuk tracing: dipakai di log, response error, dan header X-Request-Id. */
class AssignRequestId
{
    public function handle(Request $request, Closure $next): Response
    {
        $incoming = (string) $request->header('X-Request-Id', '');
        $requestId = preg_match('/\A[A-Za-z0-9_-]{8,64}\z/', $incoming) === 1 ? $incoming : self::generate();

        $request->attributes->set('request_id', $requestId);
        Log::withContext(['request_id' => $requestId]);

        $response = $next($request);
        $response->headers->set('X-Request-Id', $requestId);

        return $response;
    }

    public static function generate(): string
    {
        return 'req_'.Str::lower(Str::random(16));
    }
}
