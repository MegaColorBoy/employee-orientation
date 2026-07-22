<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

class ThrottleSensitiveAuthentication
{
    public function __construct(private ThrottleRequests $throttle) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('POST') && $request->is('forgot-password')) {
            return $this->throttle->handle($request, $next, 'password-email');
        }

        if ($request->isMethod('POST') && $request->is('reset-password')) {
            return $this->throttle->handle($request, $next, 'password-update');
        }

        return $next($request);
    }
}
