# Deployment and Rollback

## Scope and Ownership

Docker Compose in this repository is the reproducible local deployment. It bind-mounts the checkout and uses local-only credentials; it is not a production topology or immutable release image.

- Application owner: `<APPLICATION_OWNER>`
- Deployment owner: `<DEPLOYMENT_OWNER>`
- Database owner: `<DATABASE_OWNER>`
- Security/privacy escalation: `<SECURITY_PRIVACY_CONTACT>`
- Incident escalation channel: `<INCIDENT_CHANNEL>`

Replace these placeholders in the environment runbook before operating a shared deployment. Record the release commit, deployer, start/end time, backup identifier, migration result, smoke-test result, and any accepted risk for every deployment.

## Fresh Local Deployment

From a fresh checkout, ensure the documented ports are unused and run:

If the host user is not UID/GID `1000`, first set `WWWUSER=$(id -u)` and `WWWGROUP=$(id -g)` in `.env`; these build arguments keep bind-mounted files portable and require rebuilding the PHP services after a change.

```bash
cp .env.example .env
docker compose build app queue scheduler
docker compose run --rm --no-deps app composer install --no-interaction
docker compose run --rm --no-deps assets npm ci
docker compose run --rm --no-deps assets npm run build
docker compose run --rm --no-deps app php artisan key:generate
docker compose up -d mysql mailpit
docker compose run --rm app php artisan migrate --seed
docker compose run --rm --no-deps app php artisan storage:link
docker compose run --rm app php artisan app:create-super-admin
docker compose up -d app nginx queue scheduler phpmyadmin
docker compose ps
```

`composer install` and `npm ci` consume the committed lock files. The npm build validates and builds the committed Vite/Tailwind entry points even though some current custom pages use inline styles. Do not commit `.env`, generated keys, passwords, database dumps, private exports, or queue payloads. `migrate --seed` runs `DatabaseSeeder`, including roles, permissions, session durations, delivery methods, and departments, but creates no user or default password.

The first MySQL startup creates the application database/user through the official image variables and creates the separate Keycloak database/user through `docker/mysql/init/01-keycloak-database.sh`. Those actions run only for an empty `mysql_data` volume. Never run `docker compose down -v` against data that must be retained.

To start optional Keycloak without changing local authentication mode:

```bash
docker compose --profile oidc up -d keycloak
docker compose ps mysql keycloak
```

Keycloak starts as a blank future identity provider: no realm, client, realm import, or application OIDC provider configuration is committed. The application remains in `AUTH_MODE=local` because OIDC integration is not implemented. Port `8081` is localhost-only, and this profile deliberately has no process-based Compose healthcheck; `docker compose ps` confirms container state, not HTTP readiness. Wait for <http://localhost:8081> to respond or inspect `docker compose logs keycloak` before provider setup.

## Release Deployment

Before deployment:

1. Identify the current and target commits and review all migrations and queue-job changes between them.
2. Run the project test, static-analysis, formatting, dependency-audit, and frontend-build checks.
3. Confirm a recent tested backup and take a pre-deployment backup using `docs/operations.md`.
4. Confirm an owner and rollback decision-maker are available.
5. Inspect queue logs and capture concrete pending/failed state. Drain old jobs when the release changes serialized job classes, encrypted state, or dependencies:

```bash
docker compose exec app php artisan queue:failed
docker compose exec app php artisan tinker --execute="dump(['pending' => DB::table('jobs')->count(), 'failed' => DB::table('failed_jobs')->count()]);"
```

For this bind-mounted stack, changing the checkout changes live container code immediately. Stop writers and traffic before selecting the target commit. Enter maintenance while the old app is still running, stop every code-consuming service, select the reviewed target in a clean checkout, then build the target runtime before running Composer inside it:

```bash
docker compose stop queue scheduler
docker compose exec app php artisan down --retry=60
docker compose stop nginx app
# Select the reviewed target commit in the clean checkout here.
docker compose build app queue scheduler
docker compose run --rm --no-deps app composer install --no-interaction --prefer-dist
docker compose run --rm --no-deps assets npm ci
docker compose run --rm --no-deps assets npm run build
docker compose up -d mysql mailpit
docker compose run --rm app php artisan migrate --force
docker compose run --rm --no-deps app php artisan optimize:clear
docker compose up -d app
docker compose up -d scheduler nginx phpmyadmin
docker compose exec app php artisan up
curl --fail --silent --show-error --output /dev/null http://localhost:8080/up
ADMIN_PANEL_PATH="${ADMIN_PANEL_PATH:-admin}"; ADMIN_PANEL_PATH="${ADMIN_PANEL_PATH#/}"; ADMIN_PANEL_PATH="/${ADMIN_PANEL_PATH%/}"
test "$(curl --silent --show-error --output /dev/null --write-out '%{redirect_url}' "http://localhost:8080${ADMIN_PANEL_PATH}")" = "http://localhost:8080${ADMIN_PANEL_PATH}/login"
docker compose up -d queue
docker compose exec app php artisan tinker --execute="dump(['pending' => DB::table('jobs')->count(), 'failed' => DB::table('failed_jobs')->count()]);"
```

Run the health and functional smoke checks in `docs/operations.md`. Keep the previous release available until checks pass.

## Migration Policy

Production/shared migrations are forward-only. Never use `migrate:fresh`, and do not use `migrate:rollback` after the new release has accepted traffic or jobs. Each migration must be reviewed for backup requirements, lock duration, data conversion, and compatibility with both the previous and target application versions.

Use expand-and-contract changes across releases for destructive schema work: add compatible schema first, deploy code that tolerates both forms, backfill and verify, then remove obsolete schema in a later approved release. A failed migration is repaired with a new forward migration unless the database owner explicitly chooses full backup restoration during an outage.

## Queue Compatibility

Laravel database queue payloads serialize job/Mailable class names and state, and application email payloads are encrypted. A release must retain compatibility with already queued and failed payloads: do not rename/remove serialized classes, change constructor/state assumptions, or discard the current `APP_KEY` while such payloads exist. Prefer additive changes and compatibility across one release boundary. During key rotation, retain the prior key in `APP_PREVIOUS_KEYS` until old payload decryption is tested and all old jobs are drained or explicitly abandoned.

If compatibility cannot be retained, stop/drain the queue before deployment, inventory failed jobs, deploy only after pending old payloads reach zero, and document how any abandoned jobs will be recreated. Do not bulk retry old failed jobs under new code until compatibility and duplicate-delivery impact are reviewed.

## Application Rollback

Rollback is an application-code decision, not an automatic schema rollback:

1. Record current failed/pending-job state, stop the queue and scheduler, enter maintenance while the current app runs, then stop Nginx and the app.
2. Confirm the previous application release is compatible with the current forward schema and queued payloads.
3. In a clean release checkout, select the recorded previous commit. Do not overwrite an uncommitted working tree.
4. Reinstall that release's locked Composer/npm dependencies, rebuild assets and PHP images, and clear caches.
5. Start the application and scheduler, then start the queue only after queue compatibility is confirmed.
6. Run all smoke checks and monitor logs and failed jobs.

Commands include the traffic-safe stop and must begin before the previous release is selected:

```bash
docker compose exec app php artisan queue:failed
docker compose exec app php artisan tinker --execute="dump(['pending' => DB::table('jobs')->count(), 'failed' => DB::table('failed_jobs')->count()]);"
docker compose stop queue scheduler
docker compose exec app php artisan down --retry=60
docker compose stop nginx app
# Select the recorded previous commit in the clean checkout here.
docker compose build app queue scheduler
docker compose run --rm --no-deps app composer install --no-interaction --prefer-dist
docker compose run --rm --no-deps assets npm ci
docker compose run --rm --no-deps assets npm run build
docker compose run --rm --no-deps app php artisan optimize:clear
docker compose up -d app
docker compose up -d scheduler nginx phpmyadmin
docker compose exec app php artisan up
curl --fail --silent --show-error --output /dev/null http://localhost:8080/up
ADMIN_PANEL_PATH="${ADMIN_PANEL_PATH:-admin}"; ADMIN_PANEL_PATH="${ADMIN_PANEL_PATH#/}"; ADMIN_PANEL_PATH="/${ADMIN_PANEL_PATH%/}"
test "$(curl --silent --show-error --output /dev/null --write-out '%{redirect_url}' "http://localhost:8080${ADMIN_PANEL_PATH}")" = "http://localhost:8080${ADMIN_PANEL_PATH}/login"
# Start only after confirming old code can decrypt and process the captured payloads.
docker compose up -d queue
docker compose exec app php artisan queue:failed
docker compose exec app php artisan tinker --execute="dump(['pending' => DB::table('jobs')->count(), 'failed' => DB::table('failed_jobs')->count()]);"
```

Do not run `migrate:rollback` as part of application rollback. If the previous application cannot run on the forward schema, roll forward with a fix or invoke the database-owner-approved restore plan. Restoring a backup is destructive, causes loss of data written after that backup, and requires an outage plus explicit application/database owner approval.
