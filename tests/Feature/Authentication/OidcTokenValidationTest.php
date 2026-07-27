<?php

use Facile\JoseVerifier\Builder\IdTokenVerifierBuilder;
use Facile\JoseVerifier\Exception\InvalidTokenClaimException;
use Facile\JoseVerifier\Exception\InvalidTokenException;
use Facile\JoseVerifier\IdTokenVerifier;
use Facile\JoseVerifier\JWK\MemoryJwksProvider;
use Jose\Component\Checker\InvalidHeaderException;

function oidcBase64Url(string $value): string
{
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}

/** @return array{private: string, jwks: array{keys: list<array<string, string>>}} */
function oidcSigningMaterial(): array
{
    static $material;

    if (is_array($material)) {
        return $material;
    }

    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $privateKey);
    $details = openssl_pkey_get_details($key);
    $rsa = is_array($details) && is_array($details['rsa'] ?? null) ? $details['rsa'] : [];

    return $material = [
        'private' => $privateKey,
        'jwks' => ['keys' => [[
            'kty' => 'RSA',
            'kid' => 'phase-12-test',
            'use' => 'sig',
            'alg' => 'RS256',
            'n' => oidcBase64Url((string) ($rsa['n'] ?? '')),
            'e' => oidcBase64Url((string) ($rsa['e'] ?? '')),
        ]]],
    ];
}

/** @param array<string, mixed> $overrides */
function signedOidcToken(array $overrides = []): string
{
    $material = oidcSigningMaterial();
    $header = oidcBase64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT', 'kid' => 'phase-12-test'], JSON_THROW_ON_ERROR));
    $payload = oidcBase64Url(json_encode(array_merge([
        'iss' => 'https://issuer.example.test',
        'sub' => 'subject',
        'aud' => 'orientation-app',
        'exp' => time() + 300,
        'iat' => time(),
        'nonce' => 'expected-nonce',
    ], $overrides), JSON_THROW_ON_ERROR));
    openssl_sign($header.'.'.$payload, $signature, $material['private'], OPENSSL_ALGO_SHA256);

    return $header.'.'.$payload.'.'.oidcBase64Url($signature);
}

function phase12TokenVerifier(): IdTokenVerifier
{
    $material = oidcSigningMaterial();

    return IdTokenVerifierBuilder::create(
        ['issuer' => 'https://issuer.example.test'],
        ['client_id' => 'orientation-app', 'id_token_signed_response_alg' => 'RS256'],
    )->withJwksProvider(new MemoryJwksProvider($material['jwks']))
        ->build()
        ->withNonce('expected-nonce');
}

test('the selected OIDC verifier accepts a valid signed token', function () {
    expect(phase12TokenVerifier()->verify(signedOidcToken())['sub'])->toBe('subject');
});

test('the selected OIDC verifier rejects invalid security properties', function (string $condition) {
    $token = match ($condition) {
        'issuer' => signedOidcToken(['iss' => 'https://wrong.example.test']),
        'audience' => signedOidcToken(['aud' => 'another-client']),
        'expiry' => signedOidcToken(['exp' => time() - 60]),
        'signature' => substr_replace(signedOidcToken(), 'x', -1),
        default => throw new RuntimeException('Unknown test condition.'),
    };

    try {
        phase12TokenVerifier()->verify($token);
        $exception = null;
    } catch (Throwable $caught) {
        $exception = $caught;
    }

    $expected = $condition === 'signature' ? InvalidTokenException::class : InvalidTokenClaimException::class;
    expect($exception)->toBeInstanceOf($expected);
})->with(['issuer', 'audience', 'expiry', 'signature']);

test('the selected OIDC verifier rejects unsigned tokens', function () {
    $header = oidcBase64Url(json_encode(['alg' => 'none', 'typ' => 'JWT'], JSON_THROW_ON_ERROR));
    $payload = oidcBase64Url(json_encode([
        'iss' => 'https://issuer.example.test',
        'sub' => 'subject',
        'aud' => 'orientation-app',
        'exp' => time() + 300,
        'iat' => time(),
        'nonce' => 'expected-nonce',
    ], JSON_THROW_ON_ERROR));

    phase12TokenVerifier()->verify($header.'.'.$payload.'.');
})->throws(InvalidHeaderException::class);
