# OIDC Provider Configuration

This is the operator guide for configuring Keycloak, Workspace ONE, or another compatible OpenID Connect provider. Protocol design and security rationale are documented in `docs/oidc.md`.

## Provider Model

All providers use the same application adapter. `OIDC_PROVIDER` is a descriptive label used in diagnostics; it does not select a different PHP implementation or enforce a provider allowlist.

Documented labels are:

```dotenv
OIDC_PROVIDER=keycloak
OIDC_PROVIDER=workspace_one
```

Provider behavior is determined by the issuer, discovery metadata, client registration, signing algorithm, UserInfo setting, and claim mappings.

## Supported Capabilities

- Authorization Code flow.
- PKCE S256.
- Exact state and nonce validation.
- Standard or explicit discovery URL.
- `client_secret_basic`, `client_secret_post`, `client_secret_jwt`, and public `none` clients.
- RS256, RS384, and RS512 ID-token signatures.
- Optional UserInfo.
- Optional discovered provider logout.
- Flat configurable claim names.

Encrypted ID tokens, encrypted/signed UserInfo responses, nested claim paths, `private_key_jwt`, and automatic account provisioning are not implemented.

## Provider Registration

Register a confidential web client unless the provider owner explicitly approves a public client. Configure:

- Authorization Code grant.
- PKCE S256.
- Exact callback URI: `https://<application-host>/auth/oidc/callback`.
- Exact post-logout URI when supported: `https://<application-host>/auth/oidc/logout/complete`.
- Scopes required for the approved claims, normally `openid profile email`.
- The provider-approved client-authentication method.
- Assigned staging users or groups.

Use separate clients and secrets for development, staging, and production. Never copy issuer/subject bindings between environments with different issuers.

## Discovery Evidence

Obtain the discovery URL from the provider owner and inspect it from the application runtime:

```bash
curl --fail --silent --show-error \
  https://identity.example.gov/.well-known/openid-configuration
```

Confirm:

- `issuer` exactly matches the configured issuer.
- `response_types_supported` contains `code`.
- `token_endpoint_auth_methods_supported` contains the selected method. If omitted, the OIDC default is `client_secret_basic`.
- `id_token_signing_alg_values_supported` contains the selected RSA algorithm.
- `code_challenge_methods_supported` contains `S256` when the provider publishes this metadata.
- `userinfo_endpoint` exists when UserInfo is enabled.
- `end_session_endpoint` exists if upstream logout is required.

## Environment Reference

```dotenv
AUTH_MODE=hybrid
LOCAL_LOGIN_ROUTE_ENABLED=true
OIDC_ENABLED=true

OIDC_PROVIDER=workspace_one
OIDC_ISSUER=https://identity.example.gov
OIDC_DISCOVERY_URL=https://identity.example.gov/.well-known/openid-configuration
OIDC_INTERNAL_HOST=

OIDC_CLIENT_ID=orientation-staging
OIDC_CLIENT_SECRET=<secret-manager-value>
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

OIDC_METADATA_CACHE_TTL=3600
OIDC_JWKS_CACHE_TTL=3600
```

`OIDC_DISCOVERY_URL` may be empty when discovery uses the standard path under `OIDC_ISSUER`.

`OIDC_INTERNAL_HOST` is only for local/container routing where the public issuer hostname must connect to a private DNS target. Leave it empty on ordinary staging and production systems. It changes the connection target, not issuer validation.

The metadata and JWKS cache values are seconds. Lowering them increases provider traffic; increasing them delays metadata refresh. Signing-key rotation must include enough overlap for the configured JWKS cache and token lifetime.

## Claim Requirements

The configured subject must resolve to a non-empty string.

First binding also requires:

- A non-empty string email.
- A strict Boolean verified-email value of `true`.
- A pre-provisioned active local user whose canonical email matches after trimming and case normalization.

Do not map the verified-email setting to an email string, `"true"`, `1`, or another truthy value. If the provider does not supply a trustworthy Boolean verification claim, stop and approve a different first-binding process.

Name and username are optional strings. Groups are optional; when mapped and present, they must be an array containing only strings. Provider groups never create Laravel users, roles, permissions, or department assignments.

When UserInfo is enabled, its `sub` must match the ID-token `sub`. Disable UserInfo only when every required identity claim is present in the validated ID token:

```dotenv
OIDC_USERINFO_ENABLED=false
```

## Local User Preparation

Before first login, create the local user through Filament and:

- Use the canonical organizational email returned by the provider.
- Assign exactly the approved local role.
- Assign a department to a representative.
- Keep the account active.
- Decide whether local login remains enabled during hybrid rollout.

The current user form and database require a local password even for OIDC users. Generate a strong value and control whether it is usable with `local_login_enabled` and the selected authentication mode.

First login binds `oidc_issuer` and `oidc_subject`. Later login uses only that binding; provider email or profile changes do not update the local user. Only a super administrator may reset a binding after an approved identity replacement.

## Apply And Preflight

```bash
php artisan config:clear
php artisan app:check-oidc-provider
php artisan route:list --path=auth/oidc
```

The preflight checks local configuration, discovery, advertised capabilities, and authorization URL construction. It does not authenticate a user, exchange a code, validate real claims, test MFA/conditional access, prove entitlement, or verify logout.

Start browser authentication at:

```text
https://<application-host>/auth/oidc/redirect
```

Do not browse directly to the callback URL.

## Logout Limitations

The application destroys its local session even when provider logout is unavailable. The dedicated OIDC logout endpoint resolves the provider logout URL before invalidating the local session, while framework logout responses run after local logout. Provider logout is used only when discovery supplies an end-session endpoint and a post-logout URI is configured.

The current request supplies `client_id`, `post_logout_redirect_uri`, and `state`. It does not supply `id_token_hint`, and the returned logout state is not validated. Confirm actual Workspace ONE behavior in staging. If the provider requires an ID-token hint or a stricter logout profile, implement and review that requirement before production promotion.

## Acceptance

Complete the browser matrix in `docs/workspace-one-staging.md`. Keycloak and preflight success do not prove Workspace ONE claims, entitlement, MFA, conditional access, session expiry, or logout.

For local Keycloak, use `docs/keycloak-development.md`.
