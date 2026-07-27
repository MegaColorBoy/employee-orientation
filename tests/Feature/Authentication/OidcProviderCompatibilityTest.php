<?php

use App\Contracts\OidcClient;
use App\Support\Oidc\OidcFlowState;
use App\Support\Oidc\OidcIdentity;
use App\Support\Oidc\OidcProviderConfiguration;

function providerMetadata(array $overrides = []): array
{
    return array_merge([
        'issuer' => 'https://identity.example.test',
        'authorization_endpoint' => 'https://identity.example.test/authorize',
        'token_endpoint' => 'https://identity.example.test/token',
        'jwks_uri' => 'https://identity.example.test/jwks',
        'userinfo_endpoint' => 'https://identity.example.test/userinfo',
        'response_types_supported' => ['code'],
        'token_endpoint_auth_methods_supported' => ['client_secret_basic'],
        'id_token_signing_alg_values_supported' => ['RS256'],
        'code_challenge_methods_supported' => ['S256'],
    ], $overrides);
}

beforeEach(function () {
    config([
        'authentication.oidc.issuer' => 'https://identity.example.test',
        'authentication.oidc.discovery_url' => null,
        'authentication.oidc.client_id' => 'orientation-app',
        'authentication.oidc.client_secret' => 'secret',
        'authentication.oidc.client_auth_method' => 'client_secret_basic',
        'authentication.oidc.redirect_uri' => 'https://orientation.example.test/auth/oidc/callback',
        'authentication.oidc.id_token_signing_alg' => 'RS256',
        'authentication.oidc.userinfo_enabled' => true,
        'authentication.oidc.userinfo_use_body' => false,
    ]);
});

test('Keycloak-compatible provider capabilities are accepted', function () {
    $configuration = app(OidcProviderConfiguration::class);

    $configuration->assertSupports(providerMetadata());

    expect($configuration->isLocallyValid())->toBeTrue()
        ->and($configuration->discoveryUrl())->toBe('https://identity.example.test/.well-known/openid-configuration')
        ->and($configuration->usesUserInfo())->toBeTrue()
        ->and($configuration->userInfoUsesBody())->toBeFalse();
});

test('Workspace ONE-compatible provider capabilities can be configured', function () {
    config([
        'authentication.oidc.discovery_url' => 'https://identity.example.test/SAAS/API/1.0/REST/system/oidc/.well-known/openid-configuration',
        'authentication.oidc.client_auth_method' => 'client_secret_post',
        'authentication.oidc.id_token_signing_alg' => 'RS384',
        'authentication.oidc.userinfo_enabled' => false,
        'authentication.oidc.userinfo_use_body' => true,
        'authentication.oidc.post_logout_redirect_uri' => null,
    ]);
    $configuration = app(OidcProviderConfiguration::class);

    $configuration->assertSupports(providerMetadata([
        'userinfo_endpoint' => null,
        'token_endpoint_auth_methods_supported' => ['client_secret_basic', 'client_secret_post'],
        'id_token_signing_alg_values_supported' => ['RS256', 'RS384'],
    ]));

    expect($configuration->isLocallyValid())->toBeTrue()
        ->and($configuration->discoveryUrl())->toContain('/SAAS/API/')
        ->and($configuration->usesUserInfo())->toBeFalse()
        ->and($configuration->postLogoutRedirectUri())->toBeNull();
});

test('public PKCE clients do not require a client secret', function () {
    config([
        'authentication.oidc.client_auth_method' => 'none',
        'authentication.oidc.client_secret' => null,
    ]);
    $configuration = app(OidcProviderConfiguration::class);

    $configuration->assertSupports(providerMetadata([
        'token_endpoint_auth_methods_supported' => ['none'],
    ]));

    expect($configuration->isLocallyValid())->toBeTrue();
});

test('provider capability mismatches fail closed', function (array $configuration, array $metadata) {
    config($configuration);

    app(OidcProviderConfiguration::class)->assertSupports(providerMetadata($metadata));
})->throws(UnexpectedValueException::class)->with([
    'issuer mismatch' => [[], ['issuer' => 'https://other.example.test']],
    'authorization code unsupported' => [[], ['response_types_supported' => ['id_token']]],
    'client authentication unsupported' => [
        ['authentication.oidc.client_auth_method' => 'client_secret_post'],
        ['token_endpoint_auth_methods_supported' => ['client_secret_basic']],
    ],
    'signing algorithm unsupported' => [
        ['authentication.oidc.id_token_signing_alg' => 'RS384'],
        ['id_token_signing_alg_values_supported' => ['RS256']],
    ],
    'PKCE S256 unsupported' => [[], ['code_challenge_methods_supported' => ['plain']]],
    'required UserInfo unavailable' => [[], ['userinfo_endpoint' => null]],
]);

test('unsafe local provider configuration is rejected', function (array $configuration) {
    config($configuration);

    expect(app(OidcProviderConfiguration::class)->isLocallyValid())->toBeFalse();
})->with([
    'missing issuer' => [['authentication.oidc.issuer' => null]],
    'missing client id' => [['authentication.oidc.client_id' => null]],
    'missing redirect' => [['authentication.oidc.redirect_uri' => null]],
    'missing confidential secret' => [['authentication.oidc.client_secret' => null]],
    'unsupported authentication' => [['authentication.oidc.client_auth_method' => 'private_key_jwt']],
    'unsigned tokens' => [['authentication.oidc.id_token_signing_alg' => 'none']],
]);

test('OIDC provider preflight validates the configured adapter without exposing credentials', function () {
    config([
        'authentication.mode' => 'hybrid',
        'authentication.oidc.enabled' => true,
        'authentication.oidc.provider' => 'workspace_one',
    ]);
    app()->instance(OidcClient::class, new class implements OidcClient
    {
        public function authorizationUrl(OidcFlowState $flow): string
        {
            return 'https://identity.example.test/authorize?state='.$flow->state;
        }

        public function resolveIdentity(string $code, OidcFlowState $flow): OidcIdentity
        {
            throw new RuntimeException('Not used by preflight.');
        }

        public function logoutUrl(string $state): ?string
        {
            return null;
        }
    });

    $this->artisan('app:check-oidc-provider')
        ->expectsOutputToContain('OIDC provider preflight passed for workspace_one.')
        ->assertSuccessful();
});

test('OIDC provider preflight fails safely for unavailable configuration', function () {
    config([
        'authentication.mode' => 'local',
        'authentication.oidc.enabled' => true,
    ]);

    $this->artisan('app:check-oidc-provider')
        ->expectsOutputToContain('OIDC is disabled, unavailable in the current mode, or incompletely configured.')
        ->assertFailed();
});
