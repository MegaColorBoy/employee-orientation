# Plesk Deployment With Nginx

This guide covers a conventional Plesk Linux domain using Plesk-managed PHP-FPM and nginx. Exact menu names and Laravel Toolkit capabilities vary by Plesk Obsidian version, service plan, installed extensions, and administrator permissions.

Docker Compose remains the local reference environment. Do not deploy its local credentials, Mailpit, phpMyAdmin, MySQL root password, or synthetic Keycloak realm to Plesk.

## Required Runtime

- PHP 8.3 or 8.4; the reference runtime uses PHP 8.4.
- PHP-FPM handler selected for the domain.
- MySQL; the validated reference version is MySQL 8.4.
- Composer 2 or a CI-built artifact containing `vendor/`.
- Node 20.19+ or 22.12+ for Vite 8, or a CI-built artifact containing `public/build/`.
- A continuously supervised queue worker.
- A once-per-minute scheduled task.
- TLS certificate and HTTPS-only public origin.

Required PHP functionality includes PDO MySQL, OpenSSL, mbstring, intl, XML/DOM, ctype, fileinfo, filter, hash, PCRE, tokenizer, session, zip, curl, and OPcache. The CLI used by the documented persistent worker also needs `pcntl` and `posix` for timeouts, signals, and graceful restart behavior.

Verify using the same Plesk PHP binary used by the domain:

```bash
PHP=/opt/plesk/php/<version>/bin/php
COMPOSER=/protected/path/composer.phar
$PHP -v
$PHP -m
$PHP $COMPOSER check-platform-reqs --no-dev
```

Plesk PHP binaries are commonly under `/opt/plesk/php/<version>/bin/php`, but verify the actual installation. The examples below use `$PHP` and `$COMPOSER` from this setup so Composer scripts, Artisan, workers, and scheduled tasks cannot silently use a different system PHP.

## Directory Layout

Recommended atomic layout:

```text
/var/www/vhosts/example.gov/orientation/
├── current -> releases/20260727-001
├── releases/
│   └── 20260727-001/
├── shared/
│   ├── .env
│   └── storage/
└── backups/
```

In Plesk, the Document root field is normally relative to the subscription root. For this example, enter:

```text
orientation/current/public
```

Its resolved host path is `/var/www/vhosts/example.gov/orientation/current/public`.

Never point the domain at the repository root. `.env`, source code, private exports, logs, and deployment metadata must remain outside the public document root.

If the hosting plan does not permit release directories or symlinks, deploy under a stable project directory and still point the domain specifically to its `public/` subdirectory.

## PHP Handler

In Plesk Hosting Settings, choose the approved PHP 8.3/8.4 FPM handler. Plesk may offer PHP-FPM served by Apache, PHP-FPM served by nginx, or a dedicated FPM pool.

Use the same version for:

- Web requests.
- Composer scripts.
- Artisan deployment commands.
- Scheduler tasks.
- Queue workers.

CLI and FPM can have different `php.ini`, extension, memory, and path settings. Verify both.

## Nginx Routing

Laravel requires requests that do not match a public file to reach `public/index.php`.

When nginx proxies to Apache, Laravel's committed `public/.htaccess` can provide front-controller rewriting. Confirm Apache rewrite processing is enabled and nginx is not intercepting dynamic paths as static files.

When nginx processes PHP directly, inspect the complete generated virtual host. Its front-controller routing must be equivalent to:

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

The effective PHP configuration must also:

- Execute only `index.php` as the Laravel front controller rather than every arbitrary `.php` file under `public/`.
- Pass `SCRIPT_FILENAME` using the resolved release path, normally based on `$realpath_root`, so atomic release symlinks resolve consistently.
- Use Plesk's generated PHP-FPM socket and FastCGI parameters.
- Reject other PHP paths and deny hidden files except approved `/.well-known` certificate paths.

Laravel's canonical nginx example uses an index-only PHP location equivalent to `location ~ ^/index\.php(/|$)` and rejects other dot-PHP paths. Treat these as effective-vhost requirements, not blocks to paste into Plesk when matching locations already exist.

Do not paste a complete Laravel `server {}` block into Plesk's Additional nginx directives. Plesk owns the server and PHP-FPM configuration. Do not add a duplicate `location /` when the generated virtual host already defines one. Ask the Plesk administrator to inspect or customize the generated vhost/template if the UI cannot express the fallback safely.

Do not copy Docker's `fastcgi_pass app:9000`; it is container-specific.

Avoid broad “serve static files directly” lists that could bypass Laravel authorization for application-managed paths. Disable directory listing and deny hidden files as defense in depth.

After changes, have the server administrator validate and reload nginx using the host's approved Plesk procedure.

References:

- Laravel nginx deployment: <https://laravel.com/docs/13.x/deployment#nginx>
- Plesk document root: <https://support.plesk.com/hc/en-us/articles/12377087631255-How-to-change-the-document-root-for-a-single-domain-on-Plesk>
- Plesk nginx settings: <https://docs.plesk.com/en-US/obsidian/administrator-guide/web-servers/apache-and-nginx-web-servers-linux/adjusting-nginx-settings-for-virtual-hosts.71997/>

## Shared Environment

Create `shared/.env` from `docs/configuration.md`, not by copying local secrets unchanged.

Production minimum:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://orientation.example.gov
APP_KEY=<stable-secret>

TRUSTED_HOSTS=orientation.example.gov
TRUSTED_PROXIES=<actual-proxy-addresses-only>
FORCE_HTTPS=true
SESSION_SECURE_COOKIE=true
HSTS_ENABLED=true
HSTS_INCLUDE_SUBDOMAINS=false

DB_CONNECTION=mysql
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
```

Keep `.env` readable only by the deployment/application group. Never place it beneath `public/` or commit it.

Do not run `config:cache` or an unqualified `optimize` with the current bootstrap unless `TRUSTED_PROXIES` is supplied as a real process environment variable. For environment changes use:

```bash
$PHP artisan config:clear
```

Avoid an unqualified `optimize:clear` on a running environment because it flushes the default database cache, including rate-limit state and scheduler locks. For a deliberate bootstrap-cache reset use `$PHP artisan optimize:clear --except=cache`.

## Release Build

Prefer building and testing an artifact in CI. A release must contain locked production dependencies and built frontend assets.

On a suitable build host:

```bash
$PHP $COMPOSER validate --strict --no-check-publish
$PHP $COMPOSER install --no-dev --no-interaction --prefer-dist --optimize-autoloader
$PHP $COMPOSER audit --locked
$PHP $COMPOSER check-platform-reqs --no-dev
npm ci
npm run build
npm audit
```

Development tests and static analysis should run in CI or staging, never against the production database:

```bash
$PHP artisan test
$PHP $COMPOSER analyse
$PHP $COMPOSER format:check
```

If building directly on Plesk, note that Composer post-autoload scripts execute Laravel package discovery and Filament upgrade commands, so the release tree and writable paths must already be suitable. `npm ci --omit=dev` cannot build this application because Vite is a development dependency.

## Storage And Permissions

Share or persist:

```text
.env
storage/
```

The web, queue, scheduler, and deployment users need controlled group write access to:

```text
storage/
bootstrap/cache/
```

Do not use recursive `0777`. Use the Plesk subscription user and an approved shared group.

Private exports under `storage/app/private/filament_exports` must persist between releases and must not be web-accessible.

Create or refresh the public-storage link:

```bash
$PHP artisan storage:link
```

For atomic releases, make `storage/` itself a release symlink to shared storage before creating `public/storage`. Verify the resulting public link ultimately targets `shared/storage/app/public`, not storage owned by a disposable release.

## Initial Database Setup

Create a dedicated non-root MySQL database user. Then run:

```bash
$PHP artisan config:clear
$PHP artisan migrate --force --seed
$PHP artisan app:create-super-admin
$PHP artisan migrate:status
```

The administrator command prompts for a hidden password. Do not provide the password as a command option on a shared host.

Never run `migrate:fresh` against shared or production data.

## Queue Worker

Preferred worker command:

```bash
/path/to/php /path/to/current/artisan queue:work database \
  --queue=default \
  --sleep=3 \
  --tries=3 \
  --backoff=10 \
  --max-time=3600
```

Use Supervisor, systemd, another approved process monitor, or Plesk Laravel Toolkit where available. The monitor must restart exited workers automatically and capture logs.

Example Supervisor program, adjusted for the actual subscription user and paths:

```ini
[program:orientation-queue]
command=/path/to/php /path/to/current/artisan queue:work database --queue=default --sleep=3 --tries=3 --backoff=10 --max-time=3600
directory=/path/to/current
user=<subscription-user>
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
redirect_stderr=true
stdout_logfile=/path/to/shared/storage/logs/queue-worker.log
stopwaitsecs=70
```

Plesk Laravel Toolkit queue support is version- and permission-dependent and may require relaxed `open_basedir` settings. Do not weaken hosting isolation without security approval.

If persistent processes are unavailable, a periodically invoked bounded worker such as `queue:work --stop-when-empty` is only a limited fallback. It increases delivery latency and is not equivalent to continuous supervision.

Reference: <https://laravel.com/docs/13.x/queues#supervisor-configuration>

## Scheduler

Create a Plesk Scheduled Task of type Command that runs every minute as the subscription user:

```bash
cd /path/to/current && /path/to/php artisan schedule:run >> /path/to/shared/storage/logs/scheduler.log 2>&1
```

Plesk chroot can change visible paths and `PATH`. Use paths visible to the scheduled-task user and the explicit domain PHP CLI binary.

Validate:

```bash
$PHP artisan schedule:list
```

Monitor and rotate the scheduler log. During deployment, disable the Plesk scheduled task, run `$PHP artisan schedule:pause` as defense in depth, and wait for any active `schedule:run` process or scheduled command to finish before migrations and switching. Maintenance mode and `schedule:pause` do not terminate a command that is already running. `schedule:interrupt` only stops Laravel's sub-minute scheduler loop; this application currently has no sub-minute tasks. Run `$PHP artisan schedule:resume` and re-enable the Plesk task only after smoke checks pass.

Reference: <https://docs.plesk.com/en-US/obsidian/customer-guide/scheduling-tasks.65207/>

## TLS And Proxy Settings

Install a valid certificate and enable the Plesk HTTP-to-HTTPS redirect. Set `APP_URL` to the public HTTPS origin.

Confirm Plesk passes the real scheme and host to PHP. Set only actual proxy addresses in `TRUSTED_PROXIES`; an incorrect setting can cause redirect loops, insecure generated URLs, missing HSTS, or rejected hosts.

Validate:

```bash
curl --silent --show-error --head \
  http://orientation.example.gov/
curl --fail --silent --show-error --output /dev/null \
  https://orientation.example.gov/up
curl --silent --show-error --head \
  https://orientation.example.gov/
```

Confirm HTTP redirects to the exact HTTPS host, then inspect secure-cookie, HSTS, CSP, framing, MIME-sniffing, referrer, permissions-policy, and request-ID headers. Verify untrusted forwarding headers cannot change the generated public host or scheme. Leave `TRUSTED_PROXIES` empty when PHP-FPM receives the client connection directly; otherwise trust only the actual Plesk proxy addresses.

## Normal Release Procedure

1. Record current and target release identifiers.
2. Confirm a recent tested database and private-export backup.
3. Review migrations and queue payload compatibility.
4. Inspect pending and failed jobs.
5. Stop the queue worker, disable the Plesk scheduled task, pause the scheduler, and wait for active scheduled commands to finish.
6. Enter maintenance mode on the current release.
7. Prepare the new locked and built release.
8. Link shared `.env` and `storage/` and verify permissions.
9. From the new release, clear configuration and run reviewed forward-compatible migrations.
10. Abort on any failed command; do not switch, leave maintenance mode, or restart workers after a failed migration.
11. Atomically update `current` on the same filesystem.
12. Clear non-cache bootstrap artifacts and reload PHP-FPM/OPcache through Plesk if required.
13. Exit maintenance mode from the new current release.
14. Run health and authenticated role smoke tests.
15. Resume and re-enable scheduling, then restart the supervised queue worker.
16. Monitor logs, pending jobs, failed jobs, scheduler, mail, and OIDC.

Run inspection, scheduler pause, and maintenance commands from the old current release:

```bash
$PHP artisan queue:failed
$PHP artisan tinker --execute="dump([
    'pending' => DB::table('jobs')->count(),
    'failed' => DB::table('failed_jobs')->count(),
]);"
$PHP artisan schedule:pause
$PHP artisan down --retry=60
```

Run preparation and migration from the new release directory before switching:

```bash
$PHP artisan config:clear
$PHP artisan migrate --force
$PHP artisan storage:link
$PHP artisan migrate:status
$PHP artisan schedule:list
```

The release and `current.next` symlink must be on the same filesystem. An administrator can perform an atomic switch with the platform-approved equivalent of:

```bash
ln -s releases/20260727-001 current.next
mv -Tf current.next current
```

After the switch, run from the new `current` directory:

```bash
$PHP artisan optimize:clear --except=cache
$PHP artisan up
```

Complete the documented smoke checks. Only after they pass:

```bash
$PHP artisan schedule:resume
```

Re-enable the Plesk scheduled task and restart the worker through Supervisor, systemd, or Plesk's process manager. Do not rely on `queue:restart` when the worker has already been deliberately stopped.

When OIDC is enabled:

```bash
$PHP artisan app:check-oidc-provider
```

`/up` alone is insufficient. Test local emergency access, every role destination, a controlled queued email, private export authorization, and provider login/logout as applicable.

## Rollback

Rollback application code, not schema, unless the database owner approves a full restore during an outage.

1. Stop the supervised queue and pause or disable the Plesk scheduled task.
2. Capture pending and failed jobs.
3. Enter maintenance mode.
4. Confirm the previous release can run against the forward database schema and current queued payloads.
5. Switch `current` to the previous built release.
6. Keep the shared `.env`, `APP_KEY`, storage, database, and private exports.
7. Clear non-cache bootstrap artifacts with `$PHP artisan optimize:clear --except=cache` and reload PHP-FPM if necessary.
8. Run smoke tests before resuming the scheduler and restarting the queue.

Do not run `migrate:rollback` automatically. If old code is incompatible with the forward schema, roll forward with a fix or invoke the approved backup-restore procedure.

See `docs/deployment.md`, `docs/operations.md`, and `docs/security.md` for the full release, backup, recovery, and hardening policies.
