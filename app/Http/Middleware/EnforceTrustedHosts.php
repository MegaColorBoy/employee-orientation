<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceTrustedHosts
{
    public function handle(Request $request, Closure $next): Response
    {
        $patterns = config('security.trusted_hosts', []);

        if (is_array($patterns) && $patterns !== []) {
            Request::setTrustedHosts($patterns);
            $request->getHost();
        }

        return $next($request);
    }
}
