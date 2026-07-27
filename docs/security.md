# Security Operations

## Production Baseline

Production configuration must use:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://orientation.example.gov
TRUSTED_HOSTS=orientation.example.gov
TRUSTED_PROXIES=10.0.0.10,10.0.0.11
FORCE_HTTPS=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
HSTS_ENABLED=true
HSTS_MAX_AGE=31536000
HSTS_INCLUDE_SUBDOMAINS=true
CONTENT_SECURITY_POLICY="default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'; img-src 'self' data: blob:; font-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; connect-src 'self'"
```

`HSTS_MAX_AGE` is seconds. `HSTS_INCLUDE_SUBDOMAINS=true` protects every subdomain and must be enabled only when all subdomains are permanently HTTPS-capable; this application does not emit the HSTS preload directive. Enable HSTS only after HTTPS and proxy forwarding are verified. Keep application secrets outside source control and restrict access to `.env`, database backups, private exports, queue tables, failed jobs, and logs.

`.env.example` and Compose defaults are local-only examples. Shared and production environments must generate unique `APP_KEY`, MySQL root/application/Keycloak passwords, and Keycloak bootstrap administrator credentials in an approved secret manager. Do not pass application passwords on command lines, commit `.env`, or reuse local examples. Rotate any value that enters source control, logs, shell history, tickets, or chat, and notify `<SECURITY_PRIVACY_CONTACT>`.

The application connects as the non-root MySQL application user. Keycloak uses a separate database and user. Do not grant either account access to the other's database, and do not configure the application with the MySQL root account. Bind database and administrative ports only to approved interfaces; the supplied Compose bindings are for a developer workstation, not public exposure.

When a reverse proxy is introduced, configure only its actual addresses in `TRUSTED_PROXIES`. Do not trust every proxy by default. `FORCE_HTTPS` redirects direct insecure requests to the trusted `APP_URL`; trusted proxy headers allow Laravel to recognize requests whose TLS connection terminated at the proxy.

## Browser Security

Application responses set MIME-sniffing, frame, referrer, permissions, and Content Security Policy headers. The current CSP blocks external content, objects, alternate base URLs, and framing while retaining inline script/style allowances required by Filament, Livewire, and the current print views.

Treat removal of `unsafe-inline` and `unsafe-eval` as a future tightening task requiring browser tests and migration of inline application code. Do not tighten the policy in production without testing login, Filament actions, Livewire updates, representative forms, print views, and export downloads.

## Correlation IDs

Every application response includes `X-Request-ID`. A valid incoming identifier is preserved; invalid or missing values are replaced with a UUID. Unexpected-error pages show this identifier as a support reference, and exception logs include it with the authenticated actor ID when available.

Support staff should request this reference from users and search protected application logs for the matching `request_id`. Do not ask users to send passwords, reset links, session cookies, authorization codes, or tokens.

## Sensitive Data

The logging processor recursively redacts password, token, authorization, cookie, credential, and client-secret fields, plus bearer credentials and common key/value secrets in messages. Exception handling also prevents these fields from being flashed back to the session.

Application audit events record identifiers, state transitions, counts, and changed field names. They must not record passwords, setup/reset links, tokens, raw session topics, operational-recipient email addresses, exported rows, or raw OIDC claims.

OIDC uses authorization code flow with state, nonce, PKCE S256, discovery, signature/issuer/audience/expiry validation, multi-audience authorized-party validation, and ID-token/UserInfo subject consistency. Client secrets, authorization codes, ID/access tokens, and raw claims must never enter logs, activity properties, queues, or persistent application storage. Automatic user, role, permission, and department provisioning is prohibited. Shared environments must rotate provider client secrets and emergency passwords through the approved secret-management and incident processes described in `docs/oidc.md`, `docs/oidc-configuration.md`, and `docs/authentication-modes.md`.

Queued email payloads are encrypted, including invitation and password-reset jobs that contain temporary credential URLs and per-address operational messages. Raw `jobs` and `failed_jobs` payloads do not expose those URLs, tokens, or recipient addresses, but access to both tables remains restricted because payload metadata and failure details are operationally sensitive. Private exports are owner-restricted and automatically pruned according to `EXPORT_RETENTION_DAYS`.

Backups and exported CSV files contain sensitive operational or personal data. Encrypt them at rest and in transit, authorize access by least privilege, record access where required, and apply approved retention. A retention hold must identify owner, reason, scope, and expiry; it must not be implemented by silently disabling scheduler cleanup.

## Audit Retention

Activity-log retention is 365 days. The scheduler runs `activitylog:clean --days=365` weekly. Any change requires approval from the application owner and security/privacy stakeholders. Access to audit records is operational and database-controlled; there is no end-user audit browser.

## Dependency Review

Run before each release:

```bash
docker compose exec app composer audit
docker compose run --rm --no-deps assets npm audit
```

Investigate advisories before deployment. Record accepted risks and compensating controls rather than silently ignoring findings.
