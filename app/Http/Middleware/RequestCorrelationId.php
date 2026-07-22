<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RequestCorrelationId
{
    public const ATTRIBUTE = 'request_id';

    public const HEADER = 'X-Request-ID';

    public function handle(Request $request, Closure $next): Response
    {
        $requestId = self::resolve($request->headers->get(self::HEADER));
        $request->attributes->set(self::ATTRIBUTE, $requestId);
        Log::withContext(['request_id' => $requestId]);

        return self::apply($request, $next($request));
    }

    public static function apply(Request $request, Response $response): Response
    {
        $requestId = $request->attributes->get(self::ATTRIBUTE);

        if (is_string($requestId) && $requestId !== '') {
            $response->headers->set(self::HEADER, $requestId);
        }

        return $response;
    }

    private static function resolve(?string $candidate): string
    {
        if (is_string($candidate) && preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,63}$/', $candidate) === 1) {
            return $candidate;
        }

        return (string) Str::uuid();
    }
}
