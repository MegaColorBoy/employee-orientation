# Configuration Reference

This guide covers shared and production configuration. `.env.example` contains local Docker values and must not be deployed unchanged.

## Configuration Rules

- Keep `.env` outside the public document root and out of version control.
- Store secrets in the approved secret manager or protected hosting configuration.
- Use a unique `APP_KEY`, database password, SMTP credential, and OIDC client secret per environment.
- Use `composer install`, never `composer update`, during deployment.
- Run commands with the same PHP version and extensions as the web application.
- Apply environment changes with `php artisan config:clear` and restart long-running workers.

Do not run `php artisan config:cache` or an unqualified `php artisan optimize` on the current implementation unless `TRUSTED_PROXIES` is supplied as a real process-level environment variable. Trusted proxies are read directly during application bootstrap, and `.env` is not normally loaded after configuration is cached.

Avoid an unqualified `php artisan optimize:clear` on a running environment. It also clears the default application cache, including rate-limit state and scheduler overlap locks. Use `config:clear` for environment changes or `optimize:clear --except=cache` for a deliberate bootstrap-cache reset.

## Application

Production baseline:

```dotenv
APP_NAME="New Employee Orientation Programme"
APP_ENV=production
APP_KEY=<generated-once-secret>
APP_PREVIOUS_KEYS=
APP_DEBUG=false
APP_URL=https://orientation.example.gov
APP_LOCALE=en
APP_FALLBACK_LOCALE=en
```

Generate `APP_KEY` once during initial deployment:

```bash
php artisan key:generate
```

Do not regenerate it during routine deployment. Encrypted queued payloads depend on it. During an approved rotation, retain prior keys in `APP_PREVIOUS_KEYS` until old pending and failed jobs have been processed or deliberately abandoned.

## HTTP Security

```dotenv
TRUSTED_HOSTS=orientation.example.gov
TRUSTED_PROXIES=
FORCE_HTTPS=true
HSTS_ENABLED=true
HSTS_MAX_AGE=31536000
HSTS_INCLUDE_SUBDOMAINS=false
CONTENT_SECURITY_POLICY="default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'; img-src 'self' data: blob:; font-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; connect-src 'self'"
```

`TRUSTED_HOSTS` is comma-separated and should contain only exact application hostnames. Do not include schemes or paths.

Set `TRUSTED_PROXIES` only to actual reverse-proxy addresses. Never use `*` or an unrestricted client range. Confirm Laravel recognizes HTTPS correctly before enabling forced HTTPS, secure cookies, or HSTS.

Enable `HSTS_INCLUDE_SUBDOMAINS` only after every affected subdomain is permanently HTTPS-capable.

See `docs/security.md` for the complete security baseline.

## Authentication

Safe initial production setting:

```dotenv
AUTH_MODE=local
LOCAL_LOGIN_ROUTE_ENABLED=true
OIDC_ENABLED=false
```

Use `docs/authentication-modes.md` before changing modes. Use `docs/oidc-configuration.md` for provider values.

Administration path:

```dotenv
ADMIN_PANEL_PATH=/admin
```

Leading and trailing slashes are normalized. An empty or invalid value falls back to `/admin`. Changing the path affects panel, login, report, and generated administration URLs; it is not a replacement for authorization.

## Database

The supported production database is MySQL. The reference environment uses MySQL 8.4.

```dotenv
DB_CONNECTION=mysql
DB_HOST=<database-host>
DB_PORT=3306
DB_DATABASE=orientation_app
DB_USERNAME=<non-root-application-user>
DB_PASSWORD=<secret>
```

Optional database TLS CA:

```dotenv
MYSQL_ATTR_SSL_CA=/protected/path/to/ca.pem
```

The application user requires normal schema migration and application CRUD privileges on its database. Do not use the MySQL root account as the runtime user.

SQLite is used by isolated tests but is not an equivalent supported shared deployment topology.

## Sessions

```dotenv
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
```

Use the database session driver in shared deployment. `SESSION_DOMAIN=null` is appropriate for a single host. Review SameSite behavior if the deployment introduces cross-site embedding or a provider behavior that differs from ordinary top-level OIDC redirects.

## Cache And Queue

```dotenv
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
EXPORT_RETENTION_DAYS=30
```

The database cache supports scheduler overlap locks. The database queue is required for invitation, password-reset, and submission email delivery.

Run a continuously supervised worker:

```bash
php artisan queue:work database \
  --queue=default \
  --sleep=3 \
  --tries=3 \
  --backoff=10 \
  --max-time=3600
```

The default database queue `retry_after` is 90 seconds and the normal worker timeout is 60 seconds. Keep worker timeout below `retry_after` when changing either value.

## Scheduler

Run every minute:

```cron
* * * * * cd /path/to/application && /path/to/php artisan schedule:run >> /path/to/storage/logs/scheduler.log 2>&1
```

Scheduled work:

- Private export pruning daily at 02:00 application time.
- Activity-log cleanup weekly with 365-day retention.

The application timezone is UTC.

## Mail

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=<smtp-host>
MAIL_PORT=<smtp-port>
MAIL_USERNAME=<secret-if-required>
MAIL_PASSWORD=<secret-if-required>
MAIL_FROM_ADDRESS=noreply@example.gov
MAIL_FROM_NAME="${APP_NAME}"
MAIL_EHLO_DOMAIN=orientation.example.gov
```

Use `smtp` for ordinary SMTP/STARTTLS and `smtps` only when the approved mail service requires implicit TLS. The value may be null when appropriate for the configured transport. Mailpit values are development-only. Test queued delivery through the production worker, not only direct SMTP connectivity.

Operational submission recipients and token-free invitation confirmations are configured in the application by a super administrator. Administrator role membership does not automatically receive those messages.

## Logging

Recommended file baseline:

```dotenv
LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=warning
LOG_DAILY_DAYS=14
LOG_DEPRECATIONS_CHANNEL=null
```

Choose retention according to the approved security and records policy. Normal application channels pass through sensitive-data redaction; the emergency fallback logger used during logging-configuration failures does not provide the same guarantee. Operators must avoid logging tokens, authorization codes, secrets, raw OIDC claims, passwords, or exported personal data.

Most application-handled responses include an `X-Request-ID` correlation value. Very early failures, including some trusted-host rejections, may occur before an ID is assigned. Use the ID when present without asking users for secrets.

## Files And Exports

The PHP-FPM user, queue worker, scheduler, and deployment user require appropriate shared write access to:

```text
storage/
bootstrap/cache/
```

Private exports are stored under `storage/app/private/filament_exports` and must never be served by nginx. Back up export metadata and private files at the same recovery point.

Avoid recursive world-writable permissions. Use a deployment group shared by the web and CLI process users.

## Password Hashing

```dotenv
BCRYPT_ROUNDS=12
```

Benchmark changes on production-equivalent hardware before increasing this value; login, invitations, and password reset are intentionally rate limited but excessive work factors can still affect capacity.

## Docker-Only Values

These `.env.example` variables belong to local Docker infrastructure and should not be copied into a normal Plesk application configuration:

```text
WWWUSER
WWWGROUP
MYSQL_ROOT_PASSWORD
KEYCLOAK_DB_DATABASE
KEYCLOAK_DB_USERNAME
KEYCLOAK_DB_PASSWORD
KEYCLOAK_ADMIN
KEYCLOAK_ADMIN_PASSWORD
```

Do not deploy the committed synthetic Keycloak realm or its credentials to a shared environment.

## Apply And Inspect

```bash
php artisan config:clear
php artisan about --only=environment
php artisan config:show security
php artisan migrate:status
php artisan schedule:list
php artisan queue:failed
```

When OIDC is enabled:

```bash
php artisan app:check-oidc-provider
```

`GET /up` proves that Laravel can boot and serve a request. It does not prove database, storage, queue, scheduler, mail, backup, or OIDC functionality.
