<?php

use Illuminate\Support\Facades\Route;

test('application responses include the required security headers', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertHeaderMissing('X-Powered-By')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'same-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');

    expect($response->headers->get('Content-Security-Policy'))
        ->toContain("default-src 'self'")
        ->toContain("frame-ancestors 'none'")
        ->toContain("object-src 'none'");
});

test('request correlation ids are preserved when safe and replaced when invalid', function () {
    $this->withHeader('X-Request-ID', 'support-request_123')
        ->get('/')
        ->assertHeader('X-Request-ID', 'support-request_123');

    $requestId = $this->withHeader('X-Request-ID', "unsafe\nvalue")
        ->get('/')
        ->headers
        ->get('X-Request-ID');

    expect($requestId)
        ->toBeString()
        ->toMatch('/^[0-9a-f-]{36}$/')
        ->not->toBe("unsafe\nvalue");
});

test('hsts is emitted only for secure requests when enabled', function () {
    config([
        'security.hsts.enabled' => true,
        'security.hsts.max_age' => 86400,
        'security.hsts.include_subdomains' => true,
    ]);

    $this->get('/')->assertHeaderMissing('Strict-Transport-Security');
    $this->get('https://localhost/')
        ->assertHeader('Strict-Transport-Security', 'max-age=86400; includeSubDomains');
});

test('https enforcement redirects to the configured trusted origin', function () {
    config([
        'app.url' => 'https://orientation.example.test',
        'security.force_https' => true,
    ]);

    $this->get('/orientation?view=current')
        ->assertRedirect('https://orientation.example.test/orientation?view=current')
        ->assertStatus(301);
});

test('untrusted host headers are rejected', function () {
    $this->get('http://attacker.example.test/')
        ->assertStatus(400);
});

test('unexpected production errors show a correlation reference without leaking details', function () {
    config(['app.debug' => false]);
    Route::get('/phase-10-test-error', function (): never {
        throw new RuntimeException('sensitive-database-detail');
    });

    $response = $this->withHeader('X-Request-ID', 'support-reference-500')
        ->get('/phase-10-test-error');

    $response->assertStatus(500)
        ->assertSee('Something went wrong')
        ->assertSee('support-reference-500')
        ->assertDontSee('sensitive-database-detail')
        ->assertHeader('X-Request-ID', 'support-reference-500')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

test('Arabic error pages isolate status and correlation identifiers as ltr data', function () {
    app()->setLocale('ar');
    request()->attributes->set('request_id', 'support-reference-500');

    $html = view('errors.layout', [
        'status' => 500,
        'title' => __('errors.500.title'),
        'message' => __('errors.500.message'),
    ])->render();

    expect($html)
        ->toContain('<html lang="ar" dir="rtl">')
        ->toContain('<bdi dir="ltr">500</bdi>')
        ->toContain('<bdi dir="ltr">support-reference-500</bdi>')
        ->toContain('حدث خطأ ما');
});
