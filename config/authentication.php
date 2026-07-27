<?php

return [
    'mode' => env('AUTH_MODE', 'local'),
    'local_login_route_enabled' => env('LOCAL_LOGIN_ROUTE_ENABLED', true),
    'oidc' => [
        'enabled' => env('OIDC_ENABLED', false),
        'provider' => env('OIDC_PROVIDER', 'keycloak'),
        'issuer' => env('OIDC_ISSUER'),
        'discovery_url' => env('OIDC_DISCOVERY_URL'),
        'internal_host' => env('OIDC_INTERNAL_HOST'),
        'client_id' => env('OIDC_CLIENT_ID'),
        'client_secret' => env('OIDC_CLIENT_SECRET'),
        'client_auth_method' => env('OIDC_CLIENT_AUTH_METHOD', 'client_secret_basic'),
        'redirect_uri' => env('OIDC_REDIRECT_URI'),
        'post_logout_redirect_uri' => env('OIDC_POST_LOGOUT_REDIRECT_URI'),
        'scopes' => env('OIDC_SCOPES', 'openid profile email'),
        'id_token_signing_alg' => env('OIDC_ID_TOKEN_SIGNING_ALG', 'RS256'),
        'userinfo_enabled' => env('OIDC_USERINFO_ENABLED', true),
        'userinfo_use_body' => env('OIDC_USERINFO_USE_BODY', false),
        'claims' => [
            'subject' => env('OIDC_CLAIM_SUBJECT', 'sub'),
            'email' => env('OIDC_CLAIM_EMAIL', 'email'),
            'email_verified' => env('OIDC_CLAIM_EMAIL_VERIFIED', 'email_verified'),
            'name' => env('OIDC_CLAIM_NAME', 'name'),
            'username' => env('OIDC_CLAIM_USERNAME', 'preferred_username'),
            'groups' => env('OIDC_CLAIM_GROUPS', 'groups'),
        ],
        'metadata_cache_ttl' => env('OIDC_METADATA_CACHE_TTL', 3600),
        'jwks_cache_ttl' => env('OIDC_JWKS_CACHE_TTL', 3600),
    ],
];
