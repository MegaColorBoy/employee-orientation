# Troubleshooting

Use the same PHP CLI version as the deployed web application. On Plesk this may be `/opt/plesk/php/<version>/bin/php` rather than the system `php` command.

Start with safe diagnostics:

```bash
php artisan about --only=environment
php artisan config:clear
php artisan migrate:status
php artisan schedule:list
php artisan queue:failed
```

Check the application log, PHP-FPM log, nginx log, queue-worker log, and provider audit log. Use the response `X-Request-ID` or displayed support reference when present to correlate an incident; very early trusted-host failures may not have one. Never collect passwords, client secrets, authorization codes, access tokens, ID tokens, reset tokens, raw claims, or private export contents in a ticket.

## Application Returns 500

Check:

- `APP_KEY` exists and has not changed unexpectedly.
- `APP_DEBUG=false` remains set in production.
- `storage/` and `bootstrap/cache/` are writable by PHP-FPM.
- Composer dependencies match `composer.lock`.
- The selected CLI and FPM PHP versions satisfy platform requirements.
- Required migrations are applied.
- Database credentials and network access work.

Commands:

```bash
composer check-platform-reqs --no-dev
php artisan optimize:clear --except=cache
php artisan migrate:status
```

Do not enable production debug output to diagnose the incident. Use controlled logs and correlation IDs.

## Health Endpoint Fails

Test the trusted public host, not an arbitrary IP Host header:

```bash
curl --fail --silent --show-error --output /dev/null \
  https://orientation.example.gov/up
```

A 400 response often means the request Host is absent from `TRUSTED_HOSTS`. A redirect loop usually means Laravel does not recognize the proxy's HTTPS information or `TRUSTED_PROXIES` is wrong.

`/up` is a shallow boot check. A successful response does not prove queue, mail, scheduler, storage, database workflow, backup, or OIDC health.

## Routes Return 404 On Plesk

Confirm the domain document root is the Laravel `public/` directory.

If nginx proxies to Apache, confirm Apache rewrite processing is enabled and `public/.htaccess` is honored.

If nginx processes PHP directly, confirm the generated virtual host sends missing files to `public/index.php`, equivalent to:

```nginx
try_files $uri $uri/ /index.php?$query_string;
```

Do not add a duplicate `location /` block to Plesk's additional nginx directives. Ask the server administrator to inspect the generated virtual host when necessary.

## Login Is Rejected

For local login, verify:

- `AUTH_MODE` is valid.
- `LOCAL_LOGIN_ROUTE_ENABLED=true`.
- The account is active and not deleted.
- `local_login_enabled=true`.
- In `oidc` mode, the user holds `super_admin`.
- Administrators have `access_admin_panel`.

Users can log in by username or email. Login is rate limited; repeated attempts may return 429 until the limiter expires.

For a user with no recognized role, successful credential verification is followed by logout and access denial.

## OIDC Routes Return 404

The OIDC redirect and callback intentionally return 404 when OIDC is unavailable. Verify:

```dotenv
AUTH_MODE=hybrid
OIDC_ENABLED=true
```

Also confirm issuer, client ID, redirect URI, signing algorithm, client-authentication method, and required secret are valid.

Run:

```bash
php artisan config:clear
php artisan app:check-oidc-provider
php artisan route:list --path=auth/oidc
```

## OIDC Preflight Fails

Common causes:

- Application runtime cannot resolve or reach the discovery host.
- Discovery URL is incorrect.
- Discovery `issuer` does not exactly match `OIDC_ISSUER`.
- Provider does not advertise Authorization Code flow.
- Selected client-authentication method is unsupported.
- Selected RSA signing algorithm is unsupported.
- Provider advertises PKCE methods but omits S256.
- UserInfo is enabled but no UserInfo endpoint exists.
- TLS certificate or CA trust is invalid.

`OIDC_INTERNAL_HOST` is for local/private connection routing only. Leave it empty on normal staging and production deployments.

## Provider Reports Redirect URI Mismatch

The registered and configured values must be character-for-character identical:

```text
https://<host>/auth/oidc/callback
https://<host>/auth/oidc/logout/complete
```

Check scheme, host, port, path, and trailing slash. Ensure `APP_URL`, forced HTTPS, and trusted proxy handling generate the expected public origin.

## OIDC Response Is Invalid Or Expired

Common causes:

- Login was opened in one browser session and completed in another.
- Session cookies were blocked, expired, or overwritten.
- The callback was refreshed or replayed after one-time state consumption.
- Multiple simultaneous login attempts replaced the current flow.
- The provider returned an unexpected or expired authorization response.
- Application and provider clocks differ significantly.

Start a new login from `/auth/oidc/redirect`; do not reuse the callback URL.

## OIDC Account Is Not Authorized

Verify the local user:

- Exists before first login.
- Uses the canonical provider email; matching is trimmed and case-insensitive.
- Is active and not deleted.
- Has one recognized local role.
- Has a department when the role is representative.
- Is not already bound to a different identity.

First login requires a strict Boolean verified-email claim with value `true`. Later login resolves only by stored issuer and subject.

Provider assignment or groups do not create local access. Conversely, existing Laravel sessions are not continuously revoked when provider entitlement changes.

## OIDC Claim Validation Fails

Obtain a redacted claim schema from the provider owner without copying tokens into tickets. Confirm configured claim names and JSON types:

- Subject: non-empty string.
- Email: string.
- Verified email: Boolean.
- Name: optional string.
- Username: optional string.
- Groups: optional array of strings.

Flat claim names are supported; nested claim paths and group objects are not.

When UserInfo is enabled, ID-token and UserInfo subjects must match.

## Provider Logout Does Not End SSO

Confirm discovery includes `end_session_endpoint` and `OIDC_POST_LOGOUT_REDIRECT_URI` is configured and registered.

The current integration does not send `id_token_hint`, and it does not validate returned logout state. Some providers require an ID-token hint or provider-specific parameters. Record the staging behavior and implement the provider requirement before production if needed.

Laravel destroys its own session even when provider logout cannot be constructed.

## 419 Or Session Loss

Check:

- The `sessions` table exists.
- The database connection is stable.
- `SESSION_DOMAIN`, `SESSION_PATH`, `SESSION_SECURE_COOKIE`, and `SESSION_SAME_SITE` match the public origin.
- HTTPS is recognized correctly behind the proxy.
- All web instances share the same database-backed session store and `APP_KEY`.
- Server and browser clocks are reasonable.

Do not work around secure-cookie problems by disabling CSRF protection.

## Queue Is Not Processing

Inspect:

```bash
php artisan queue:failed
php artisan tinker --execute="dump([
    'pending' => DB::table('jobs')->count(),
    'failed' => DB::table('failed_jobs')->count(),
]);"
```

Confirm a process monitor is running the database worker with the same release, `.env`, `APP_KEY`, PHP version, and filesystem access as the web application.

After deployment:

```bash
php artisan queue:restart
```

Review payload compatibility before retrying old failed jobs. Queue delivery is at least once; assess duplicate-email impact before retrying an ambiguous failure.

## Email Is Not Delivered

Confirm:

- SMTP host, port, scheme, credentials, sender, and EHLO domain.
- The queue worker is running.
- The job did not enter `failed_jobs`.
- Network/firewall policy permits SMTP.
- The intended operational recipients are active in application configuration.

Application mail is queued. A successful web request does not prove SMTP delivery.

## Scheduler Is Not Running

Confirm the Plesk scheduled task runs every minute with the correct PHP binary and project directory:

```bash
php artisan schedule:list
```

The scheduler user needs the same environment, database access, cache tables, and writable storage as the application. Plesk chroot may change visible absolute paths.

## Exports Fail

Confirm:

- `storage/app/private/filament_exports` is writable.
- Private storage is not served by nginx.
- The authenticated user owns the export and still has export permission.
- The signed URL has not expired or been modified.
- Required export metadata and files both exist.

Do not move private exports into `public/` to work around permissions.

## Permission Changes Do Not Appear

Run the idempotent seeder and clear permission/config caches:

```bash
php artisan db:seed --class=RoleAndPermissionSeeder --force
php artisan config:clear
```

Do not grant provider groups directly as Laravel roles. Confirm the account has the intended local role and any required department assignment.

## Safe Recovery Order

1. Capture the release identifier, request ID, timestamps, and affected role without secrets.
2. Check application, PHP-FPM, nginx, worker, and provider logs.
3. Confirm environment and service health.
4. Clear runtime caches only when configuration drift is plausible.
5. Stop queue processing before changing code that affects serialized jobs.
6. Enter maintenance mode before migrations or release rollback.
7. Prefer a forward fix; never run `migrate:fresh` or an automatic production rollback.

See `docs/operations.md` for backup, queue recovery, and incident procedures.
