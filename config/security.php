<?php

$applicationHost = parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST) ?: 'localhost';
$trustedHosts = array_filter(array_map('trim', explode(',', (string) env('TRUSTED_HOSTS', $applicationHost))));
$trustedProxies = array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))));

return [
    'trusted_hosts' => array_map(
        fn (string $host): string => '^'.preg_quote($host, '/').'$',
        array_values($trustedHosts),
    ),
    'trusted_proxies' => array_values($trustedProxies),
    'force_https' => (bool) env('FORCE_HTTPS', false),
    'content_security_policy' => env(
        'CONTENT_SECURITY_POLICY',
        "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'; img-src 'self' data: blob:; font-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; connect-src 'self'",
    ),
    'hsts' => [
        'enabled' => (bool) env('HSTS_ENABLED', false),
        'max_age' => (int) env('HSTS_MAX_AGE', 31536000),
        'include_subdomains' => (bool) env('HSTS_INCLUDE_SUBDOMAINS', true),
    ],
];
