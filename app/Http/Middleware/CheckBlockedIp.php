<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Models\BlockedIp;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckBlockedIp
{
    public function handle(Request $request, Closure $next): Response
    {
        if (BlockedIp::isBlocked($request->ip())) {
            throw new ApiException(403, 'FORBIDDEN', 'Akses dari alamat IP ini diblokir.');
        }

        return $next($request);
    }
}
