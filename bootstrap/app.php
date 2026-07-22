<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\EnforceTrustedHosts;
use App\Http\Middleware\EnsureExportDownloadIsAuthorized;
use App\Http\Middleware\ForceHttps;
use App\Http\Middleware\RequestCorrelationId;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\ThrottleSensitiveAuthentication;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands()
    ->withMiddleware(function (Middleware $middleware): void {
        $trustedProxies = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TRUSTED_PROXIES', '')),
        )));

        if (is_array($trustedProxies) && $trustedProxies !== []) {
            $middleware->trustProxies(
                at: $trustedProxies,
                headers: Request::HEADER_X_FORWARDED_FOR
                    | Request::HEADER_X_FORWARDED_HOST
                    | Request::HEADER_X_FORWARDED_PORT
                    | Request::HEADER_X_FORWARDED_PROTO,
            );
        }

        $middleware->append([
            EnforceTrustedHosts::class,
            RequestCorrelationId::class,
            AddSecurityHeaders::class,
            ForceHttps::class,
        ]);
        $middleware->web(append: [
            SetLocale::class,
            ThrottleSensitiveAuthentication::class,
            EnsureExportDownloadIsAuthorized::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReportDuplicates();
        $exceptions->dontFlash([
            'authorization_code',
            'client_secret',
            'code',
            'credential',
            'current_password',
            'id_token',
            'password',
            'password_confirmation',
            'refresh_token',
            'token',
            'access_token',
        ]);
        $exceptions->context(fn (): array => array_filter([
            'request_id' => request()->attributes->get(RequestCorrelationId::ATTRIBUTE),
            'actor_id' => Auth::id(),
        ]));
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->respond(function (Response $response): Response {
            $request = request();

            RequestCorrelationId::apply($request, $response);

            return AddSecurityHeaders::apply($request, $response);
        });
    })->create();
