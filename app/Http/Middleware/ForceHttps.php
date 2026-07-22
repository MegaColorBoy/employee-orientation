<?php

namespace App\Http\Middleware;

use App\Support\TrustedUrl;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceHttps
{
    public function __construct(private TrustedUrl $url) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('security.force_https') || $request->isSecure()) {
            return $next($request);
        }

        $url = $this->url->to($request->getRequestUri());
        $status = $request->isMethodSafe() ? 301 : 307;

        return new RedirectResponse($url, $status);
    }
}
