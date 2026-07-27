<?php

namespace App\Support\Oidc;

use UnexpectedValueException;

class OidcProviderConfiguration
{
    /** @var list<string> */
    public const CLIENT_AUTH_METHODS = [
        'client_secret_basic',
        'client_secret_post',
        'client_secret_jwt',
        'none',
    ];

    /** @var list<string> */
    public const SIGNING_ALGORITHMS = [
        'RS256',
        'RS384',
        'RS512',
    ];

    public function isLocallyValid(): bool
    {
        foreach (['issuer', 'client_id', 'redirect_uri'] as $key) {
            if (trim((string) config("authentication.oidc.{$key}")) === '') {
                return false;
            }
        }

        if (! in_array($this->clientAuthMethod(), self::CLIENT_AUTH_METHODS, true)
            || ! in_array($this->signingAlgorithm(), self::SIGNING_ALGORITHMS, true)) {
            return false;
        }

        return $this->clientAuthMethod() === 'none'
            || trim((string) config('authentication.oidc.client_secret')) !== '';
    }

    public function issuer(): string
    {
        return trim((string) config('authentication.oidc.issuer'));
    }

    public function discoveryUrl(): string
    {
        $configured = trim((string) config('authentication.oidc.discovery_url'));

        return $configured !== ''
            ? $configured
            : rtrim($this->issuer(), '/').'/.well-known/openid-configuration';
    }

    public function clientAuthMethod(): string
    {
        return trim((string) config('authentication.oidc.client_auth_method'));
    }

    public function signingAlgorithm(): string
    {
        return trim((string) config('authentication.oidc.id_token_signing_alg'));
    }

    public function usesUserInfo(): bool
    {
        return (bool) config('authentication.oidc.userinfo_enabled');
    }

    public function userInfoUsesBody(): bool
    {
        return (bool) config('authentication.oidc.userinfo_use_body');
    }

    public function postLogoutRedirectUri(): ?string
    {
        $uri = trim((string) config('authentication.oidc.post_logout_redirect_uri'));

        return $uri === '' ? null : $uri;
    }

    /** @param array<string, mixed> $metadata */
    public function assertSupports(array $metadata): void
    {
        if (($metadata['issuer'] ?? null) !== $this->issuer()) {
            throw new UnexpectedValueException('OIDC discovery issuer does not match configured issuer.');
        }

        $responseTypes = $metadata['response_types_supported'] ?? null;
        if (! is_array($responseTypes) || ! in_array('code', $responseTypes, true)) {
            throw new UnexpectedValueException('OIDC provider does not advertise authorization code flow.');
        }

        $authMethods = $metadata['token_endpoint_auth_methods_supported'] ?? ['client_secret_basic'];
        if (! is_array($authMethods) || ! in_array($this->clientAuthMethod(), $authMethods, true)) {
            throw new UnexpectedValueException('OIDC provider does not advertise the configured client authentication method.');
        }

        $algorithms = $metadata['id_token_signing_alg_values_supported'] ?? null;
        if (! is_array($algorithms) || ! in_array($this->signingAlgorithm(), $algorithms, true)) {
            throw new UnexpectedValueException('OIDC provider does not advertise the configured ID-token signing algorithm.');
        }

        $pkceMethods = $metadata['code_challenge_methods_supported'] ?? null;
        if (is_array($pkceMethods) && ! in_array('S256', $pkceMethods, true)) {
            throw new UnexpectedValueException('OIDC provider does not advertise PKCE S256.');
        }

        if ($this->usesUserInfo()
            && (! is_string($metadata['userinfo_endpoint'] ?? null) || $metadata['userinfo_endpoint'] === '')) {
            throw new UnexpectedValueException('OIDC UserInfo is enabled but the provider has no UserInfo endpoint.');
        }
    }
}
