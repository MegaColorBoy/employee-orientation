# OpenID Connect

## Flow and Trust Boundary

The provider-neutral routes are:

```text
GET  /auth/oidc/redirect
GET  /auth/oidc/callback
POST /auth/oidc/logout
GET  /auth/oidc/logout/complete
```

The application uses Authorization Code flow with PKCE S256. Redirect initiation stores cryptographically random state, nonce, and PKCE verifier in the Laravel session. Callback processing consumes that state once before code exchange, rejects missing or mismatched state, and rejects missing nonce or PKCE data.

`FacileOidcClient` is the only package adapter. It uses discovery, cached metadata/JWKS, Authorization Code flow, PKCE S256, the configured client-authentication method, an approved RSA ID-token algorithm, and the exact redirect URI. The package validates signature, issuer, audience, expiry, and nonce. Application checks additionally require the exact nonce and the client ID as `azp` for multi-audience tokens. When UserInfo is enabled, its subject must match the ID-token subject. Only configured, correctly typed claims enter `OidcIdentity`.

Raw tokens, authorization codes, provider errors, and raw claims are not persisted or audited. The callback logs only a safe exception class with the request correlation context. User-facing failures are controlled and bilingual.

## Configuration

Use the variables documented in `.env.example`. Shared environments must source the client secret from the approved secret manager. The issuer must be identical in discovery and token claims and reachable by the browser and application runtime. Callback and post-logout URIs must exactly match provider registration.

`OIDC_DISCOVERY_URL` may override the standard discovery path without changing strict issuer validation. Supported client-authentication methods are `client_secret_basic`, `client_secret_post`, `client_secret_jwt`, and `none`; a secret is mandatory except for `none`. Supported ID-token algorithms are `RS256`, `RS384`, and `RS512`; unsigned and symmetric tokens remain prohibited. The selected client-authentication method, signing algorithm, code response type, issuer, optional UserInfo endpoint, and PKCE S256 when the provider publishes PKCE metadata are checked before an authorization URL is accepted.

UserInfo defaults to required GET/Bearer behavior. Set `OIDC_USERINFO_ENABLED=false` only when the approved provider places every required typed identity claim in its validated ID token. `OIDC_USERINFO_USE_BODY=true` selects the package's form-body UserInfo request. When UserInfo is enabled, ID-token/UserInfo subject comparison remains mandatory.

Provider logout is optional for login compatibility. If either the discovered end-session endpoint or `OIDC_POST_LOGOUT_REDIRECT_URI` is absent, Laravel still destroys its local session and returns home. Provider-specific logout requirements such as `id_token_hint` must be confirmed during staging acceptance.

`OIDC_INTERNAL_HOST` is a local/container backchannel DNS override for the public issuer hostname. It changes connection routing only and must not change issuer validation or provider metadata. Leave it empty unless the runtime needs a private route to the same provider.

Automatic provisioning is intentionally unsupported. Groups are normalized for future approved use but do not grant roles, permissions, or department access.

## Secret Rotation

1. Create or stage a new provider client secret through an approved change.
2. Update `OIDC_CLIENT_SECRET` in the secret manager and deployment environment without exposing it in shell history or logs.
3. Run `php artisan config:clear` and restart application processes.
4. Test redirect, callback, all role destinations, and logout.
5. Revoke the old secret only after successful validation.
6. Record the operator, time, client, test result, and rollback decision.

If the provider cannot overlap secrets, schedule a maintenance window and retain tested local emergency access.

## Failure and Key Rotation

Discovery and signing keys are cached for bounded TTLs. A provider signing-key rotation must retain old verification keys for at least the maximum token lifetime plus cache TTL. If a provider rotates without overlap, temporarily reduce `OIDC_JWKS_CACHE_TTL`, clear the application cache under an approved procedure, and validate login before restoring the normal TTL.

Provider outage, malformed responses, token-validation failures, unknown users, inactive users, and identity conflicts deny login. Existing Laravel sessions continue to receive active-user checks; use the normal incident process if policy requires forced session invalidation.

Application logout always destroys the Laravel session first. OIDC-aware representative logout then uses the discovered provider end-session endpoint when available and falls back to local completion if provider logout cannot be built.

Run `php artisan app:check-oidc-provider` after configuring an environment. The command performs a non-secret discovery and authorization-capability preflight; it does not authenticate a user or replace browser acceptance.
