# Keycloak Development Provider

The optional Compose profile imports `docker/keycloak/orientation-realm.json`. It is local development infrastructure, not a production provider configuration.

## Start and Verify

Use a fresh initialized MySQL volume or reconcile the documented Keycloak database account before startup:

```bash
docker compose --profile oidc up -d keycloak
docker compose logs keycloak
curl --fail http://keycloak.localhost:8081/realms/orientation/.well-known/openid-configuration
docker compose exec app php -r 'echo file_get_contents("http://keycloak.localhost:8081/realms/orientation/.well-known/openid-configuration");'
```

The browser and application use `http://keycloak.localhost:8081/realms/orientation` as the same issuer. `OIDC_INTERNAL_HOST=keycloak` tells the package adapter to route that public hostname to the Compose service only for server-side HTTP connections; issuer and Host validation remain public and unchanged. Leave this override empty when the public issuer resolves normally. The application callback remains `http://localhost:8080/auth/oidc/callback`.

Set `AUTH_MODE=hybrid`, `OIDC_ENABLED=true`, and the `.env.example` OIDC values, then run `docker compose exec app php artisan optimize:clear`.

## Synthetic Identities

The imported realm contains only synthetic development identities:

```text
superadmin@example.test
programme.admin@example.test
representative@example.test
unprovisioned@example.test
disabled@example.test
```

Enabled test identities use the local-only password `Orientation-Test-2026!`. Pre-provision the first three in the application with matching emails and appropriate roles. Leave `unprovisioned@example.test` absent to verify denial. The disabled provider identity verifies provider-side denial. Never reuse these credentials or import this realm into a shared environment.

## Existing-Volume Credential Drift

The Keycloak database user is created only when `mysql_data` is empty. Changing Compose environment values later does not alter that database account. If logs report access denied, do not delete a retained volume. A database owner must authenticate with the actual existing MySQL administrative credential, alter only the Keycloak database user's password to the currently approved value, verify its grant remains limited to the Keycloak database, restart Keycloak, and record the change. If the administrative credential is unavailable, recover it through the approved database procedure rather than bypassing authentication.

## Acceptance

Verify first binding, existing binding after changing the provider email, unprovisioned and inactive denial, state cancellation, role destinations, local emergency access in OIDC mode, provider logout, and a signing-key rotation with overlapping old/new keys. Browser acceptance is required because redirects, cookies, and provider sessions cannot be proven by unit tests alone.
