# Workspace ONE Staging Acceptance

Workspace ONE is external to Docker and must be validated against a dedicated staging tenant and client. Local Keycloak remains the repeatable development baseline; passing Keycloak tests does not prove Workspace ONE entitlement, MFA, conditional-access, claim, session, or logout behavior.

## Required Provider Evidence

Obtain and record through the approved secret/change process:

- Exact issuer and discovery URL.
- Authorization, token, JWKS, optional UserInfo, and optional end-session endpoints.
- Authorization Code and PKCE S256 support.
- Approved client-authentication method.
- Approved RSA ID-token signing algorithm.
- Exact callback and post-logout URI requirements.
- Stable subject behavior.
- Email, verified-email, name, username, and optional groups claim names and JSON types.
- Entitlement, disabled-user, MFA, conditional-access, session-expiry, and logout behavior.

Do not place client secrets, tokens, authorization codes, raw claims, or production tenant metadata containing secrets in the repository or tickets.

## Staging Configuration

Begin in hybrid mode with a tested named emergency super administrator:

```dotenv
APP_URL=https://orientation-staging.example.gov
AUTH_MODE=hybrid
LOCAL_LOGIN_ROUTE_ENABLED=true

OIDC_ENABLED=true
OIDC_PROVIDER=workspace_one
OIDC_ISSUER=https://workspace-one-staging.example
OIDC_DISCOVERY_URL=
OIDC_INTERNAL_HOST=
OIDC_CLIENT_ID=staging-client-id
OIDC_CLIENT_SECRET=staging-secret-from-secret-manager
OIDC_CLIENT_AUTH_METHOD=client_secret_basic
OIDC_REDIRECT_URI=https://orientation-staging.example.gov/auth/oidc/callback
OIDC_POST_LOGOUT_REDIRECT_URI=https://orientation-staging.example.gov/auth/oidc/logout/complete
OIDC_SCOPES="openid profile email"
OIDC_ID_TOKEN_SIGNING_ALG=RS256
OIDC_USERINFO_ENABLED=true
OIDC_USERINFO_USE_BODY=false

OIDC_CLAIM_SUBJECT=sub
OIDC_CLAIM_EMAIL=email
OIDC_CLAIM_EMAIL_VERIFIED=email_verified
OIDC_CLAIM_NAME=name
OIDC_CLAIM_USERNAME=preferred_username
OIDC_CLAIM_GROUPS=
```

Use an explicit discovery URL, different approved RSA algorithm, supported client-authentication method, or disabled UserInfo only when confirmed by tenant metadata and claim samples. An empty groups mapping prevents an unused provider-specific group shape from blocking login. Never weaken state, nonce, PKCE S256, issuer, audience, expiry, signature, `azp`, typed claims, or local authorization.

Apply and preflight:

```bash
php artisan config:clear
php artisan app:check-oidc-provider
php artisan route:list --path=auth/oidc
```

The preflight must pass before browser testing, but it does not perform token exchange or entitlement acceptance.

## User Preparation

Pre-provision one active local user for each role with the canonical provider-verified email. Matching trims and compares email case-insensitively:

- `super_admin`
- `programme_admin`
- `department_representative` with an assigned department

Also prepare controlled inactive, unprovisioned, disabled-provider, and unentitled identities. Do not use provider groups to grant Laravel roles or departments. Do not copy Keycloak or staging issuer/subject bindings into production.

## Browser Acceptance

Verify and record:

1. Discovery, authorization redirect, callback, token exchange, and UserInfo where enabled.
2. First binding by verified email and subsequent login by stable issuer/subject.
3. Correct role destinations and existing Laravel authorization boundaries.
4. Denial of unprovisioned, inactive, disabled-provider, and unentitled users.
5. Missing/wrong claims, cancellation, malformed callback, timeout, and replay behavior.
6. MFA, conditional access, device policy, and provider session expiry.
7. Application and Filament logout, upstream provider-session termination, and post-logout return.
8. Client-secret rotation and signing-key overlap/rotation.
9. English/Arabic controlled failures without tokens or raw claims in logs and audits.
10. Local emergency login during a simulated provider outage.

If entitlement removal must terminate an existing Laravel session immediately, stop rollout and define an approved introspection, webhook, or forced-reauthentication design. The current active-user middleware does not continuously query provider entitlements.

## Production Promotion

Register a separate production client and repeat preflight and browser acceptance. Keep production in `hybrid` mode until approval. Move to `oidc` mode only after normal users have accepted OIDC, provider monitoring and rollback ownership are assigned, and named emergency credentials are tested. Production bindings must be created against the production issuer rather than copied from staging.
