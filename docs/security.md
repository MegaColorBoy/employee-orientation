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
```

Enable HSTS only after HTTPS and proxy forwarding are verified. Keep application secrets outside source control and restrict access to `.env`, database backups, private exports, queue tables, failed jobs, and logs.

When a reverse proxy is introduced, configure only its actual addresses in `TRUSTED_PROXIES`. Do not trust every proxy by default. `FORCE_HTTPS` redirects direct insecure requests to the trusted `APP_URL`; trusted proxy headers allow Laravel to recognize requests whose TLS connection terminated at the proxy.

## Browser Security

Application responses set MIME-sniffing, frame, referrer, permissions, and Content Security Policy headers. The current CSP blocks external content, objects, alternate base URLs, and framing while retaining inline script/style allowances required by Filament, Livewire, and the current print views.

Treat removal of `unsafe-inline` and `unsafe-eval` as a future tightening task requiring browser tests and migration of inline application code. Do not tighten the policy in production without testing login, Filament actions, Livewire updates, representative forms, print views, and export downloads.

## Correlation IDs

Every application response includes `X-Request-ID`. A valid incoming identifier is preserved; invalid or missing values are replaced with a UUID. Unexpected-error pages show this identifier as a support reference, and exception logs include it with the authenticated actor ID when available.

Support staff should request this reference from users and search protected application logs for the matching `request_id`. Do not ask users to send passwords, reset links, session cookies, authorization codes, or tokens.

## Sensitive Data

The logging processor recursively redacts password, token, authorization, cookie, credential, and client-secret fields, plus bearer credentials and common key/value secrets in messages. Exception handling also prevents these fields from being flashed back to the session.

Application audit events record identifiers, state transitions, and changed field names. They must not record passwords, setup/reset links, tokens, raw session topics, exported rows, or raw OIDC claims.

Queued email payloads are encrypted. Private exports are owner-restricted and automatically pruned according to `EXPORT_RETENTION_DAYS`.

## Audit Retention

Activity-log retention is 365 days. The scheduler runs `activitylog:clean --days=365` weekly. Any change requires approval from the application owner and security/privacy stakeholders. Access to audit records is operational and database-controlled; there is no end-user audit browser.

## Dependency Review

Run before each release:

```bash
docker compose exec app composer audit
npm audit
```

Investigate advisories before deployment. Record accepted risks and compensating controls rather than silently ignoring findings.
