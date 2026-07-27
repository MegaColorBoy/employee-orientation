# Application Operations

## Ownership and Escalation

- Application owner: `<APPLICATION_OWNER>`
- Operations owner: `<OPERATIONS_OWNER>`
- Database/backup owner: `<DATABASE_OWNER>`
- Security/privacy escalation: `<SECURITY_PRIVACY_CONTACT>`
- Incident escalation channel: `<INCIDENT_CHANNEL>`

Replace these placeholders in the environment-specific runbook. Escalate unexplained data loss, authentication bypass, secret exposure, repeated queue failures, failed backups/restores, retention failures, or unsuccessful rollback immediately.

## Service Health and Smoke Checks

Check container state and application HTTP responses:

```bash
docker compose ps
curl --fail --silent --show-error --output /dev/null http://localhost:8080/up
ADMIN_PANEL_PATH="${ADMIN_PANEL_PATH:-admin}"; ADMIN_PANEL_PATH="${ADMIN_PANEL_PATH#/}"; ADMIN_PANEL_PATH="/${ADMIN_PANEL_PATH%/}"
test "$(curl --silent --show-error --output /dev/null --write-out '%{redirect_url}' "http://localhost:8080${ADMIN_PANEL_PATH}")" = "http://localhost:8080${ADMIN_PANEL_PATH}/login"
curl --fail --silent --show-error --output /dev/null http://localhost:8025/
docker compose exec app php artisan migrate:status
docker compose exec app php artisan schedule:list
docker compose exec app php artisan queue:failed
docker compose logs app nginx queue scheduler
```

The `/up` and Mailpit checks must succeed. Set the shell `ADMIN_PANEL_PATH` to the deployed value before running the check; it defaults to `/admin` and is normalized to include one leading slash. The unauthenticated administration-path check asserts its redirect target is the corresponding login URL. Follow it in a browser and sign in as the explicitly created super administrator. `mysql`, `app`, `queue`, and `scheduler` must be running, and `app` and `nginx` must be healthy. Scheduler logs and `schedule:list` must show the export-prune and activity-log cleanup schedules.

Complete these authenticated functional checks after a fresh deployment and every release:

1. Open `/admin`, sign in, and confirm the dashboard loads without a server error.
2. Create or use controlled test presenters and operational recipients, complete a representative submission, and confirm the database queue processes one notification for each active configured recipient. Check Mailpit, queue logs, and `queue:failed`; do not use real recipient data locally.
3. Open the representative print view at `/orientation/print` for a submitted controlled record and use the admin individual/consolidated print actions. Confirm printable content and authorization; drafts must not be exposed as submitted records.
4. Run a CSV export from the filtered admin orientation-session table, download it as its owner, confirm the expected filtered rows, UTF-8 content, and formula-safe cells, then remove test output if retention cannot wait.
5. Confirm a different user cannot download the private export and that unauthorized users cannot access admin print/export actions.

Print and export checks require authenticated, role-appropriate records and cannot be represented by a universal anonymous `curl`. Record the test users/records and outcome without recording passwords, tokens, topics, or exported personal data.

## Queue Policy

The application uses Laravel's database queue for invitation, password-reset, and orientation-session submission emails. Required mailables and notifications are dispatched after the surrounding database transaction commits.

Operational administrator messages use the active addresses configured by a super administrator under **Settings > Operational recipients**. They do not fall back to users holding an administrator role. Submission remains successful with no active recipients, and an invitation still sends its credential message to the invited user when no operational confirmation recipient exists. Up to 50 addresses may be active; inactive and archived rows do not count toward that limit. Every active address receives a separate encrypted job so recipients are not disclosed to one another.

Invitation credential links and password-reset links are never routed to operational recipients. Before testing administrator notifications, verify the intended active rows and remove or deactivate temporary addresses afterward.

The supported worker policy is:

- Three delivery attempts.
- Ten seconds between attempts.
- Failed jobs retained in the `failed_jobs` table.
- Worker restarted after each deployment.

The Docker Compose `queue` service applies this policy and restarts automatically if its worker process exits.

## Routine Health Check

Check that the queue container is running:

```bash
docker compose ps queue
```

Review recent worker output for connection, SMTP, or repeated job errors:

```bash
docker compose logs queue
```

List jobs that exhausted all attempts:

```bash
docker compose exec app php artisan queue:failed
docker compose exec app php artisan tinker --execute="dump(['pending' => DB::table('jobs')->count(), 'failed' => DB::table('failed_jobs')->count()]);"
```

A healthy local queue has a running `queue` container, a pending count that drains to zero, a zero or explained failed count, and no recurring errors in its logs. `queue:failed` supplies the individual failed-job records; the query supplies concrete totals. Mailpit at <http://localhost:8025> can be used to confirm local email delivery.

## Recovering Failed Jobs

1. Inspect `docker compose logs queue` and `php artisan queue:failed` to identify the cause.
2. Correct the database, SMTP, configuration, or application issue before retrying.
3. Retry one failed job by UUID:

```bash
docker compose exec app php artisan queue:retry <uuid>
```

4. Retry all failed jobs only after confirming the underlying issue affected the whole batch:

```bash
docker compose exec app php artisan queue:retry all
```

5. Verify that the retry leaves the queue and does not return to `failed_jobs`.
6. Remove a permanently abandoned failed record only after documenting why it must not be retried:

```bash
docker compose exec app php artisan queue:forget <uuid>
```

Do not use `queue:flush` during routine recovery because it removes every failed-job record.

## Stopped Worker

If the `queue` service is stopped, queued records remain in the database and no email is delivered until processing resumes.

```bash
docker compose up -d queue
docker compose logs queue
```

If the container is running but is no longer processing jobs, restart it and review the logs:

```bash
docker compose restart queue
docker compose logs queue
```

## SMTP Outage

An unavailable SMTP server causes the worker to retry each email up to three times. After the final failure, Laravel records the job in `failed_jobs`.

Restore SMTP connectivity, confirm the configured host and credentials, then retry the affected jobs. Avoid repeatedly retrying while SMTP remains unavailable.

## Deployment

Run database migrations before allowing workers to process newly deployed jobs. After application files and configuration are updated, request a graceful worker restart:

```bash
docker compose exec app php artisan migrate --force
docker compose exec app php artisan queue:restart
docker compose ps queue
docker compose logs queue
docker compose exec app php artisan queue:failed
```

The Compose restart policy starts a new queue worker after the existing process exits. Confirm that the worker is running the new release and that no deployment-related jobs failed.

The complete release, forward-migration, queue-compatibility, and rollback policy is in [`deployment.md`](deployment.md).

## Duplicate-Delivery Boundary

The application queues submission mail only for a successful locked transition from draft to submitted. Repeated browser requests against an already submitted session do not queue another email. A reopened session that is submitted again is a new successful transition and intentionally produces a new notification.

Initial invitation requests are also idempotent under a user-row lock. A duplicate or stale initial-send action does not create a token or queue mail after an invitation has already been sent. The separately confirmed resend action intentionally replaces the existing setup token and queues a new invitation.

SMTP delivery is inherently at least once if a provider accepts a message immediately before a worker crashes. Operators should not manually retry an ambiguous failure until they have checked the provider or Mailpit for evidence of delivery.

## Security

- Invitation audit events never contain password-setup tokens.
- All application email queue payloads are encrypted; invitation and reset jobs contain temporary credential URLs only inside the encrypted command. Keep the exact `APP_KEY` with every backup and release while pending or failed encrypted payloads exist. A rollback or restore with a different key cannot decrypt them; if rotating, retain the old key in `APP_PREVIOUS_KEYS` until compatibility is tested and all old payloads are drained or deliberately abandoned.
- Submission notifications contain summary metadata and a secured Filament link, not session topics.
- Access to the `jobs`, `failed_jobs`, application logs, and queue database must be restricted to operators.

## Export Retention

Private CSV exports and their metadata are retained for 30 days by default. The scheduler runs `orientation-exports:prune` daily and deletes both the private file directory and database record.

Run the cleanup manually when required:

```bash
docker compose exec app php artisan orientation-exports:prune
```

Override the retention window for an approved one-off cleanup:

```bash
docker compose exec app php artisan orientation-exports:prune --days=30
```

Production must run Laravel's scheduler. Restrict `EXPORT_RETENTION_DAYS` to a positive value approved by the data owner.

The local Docker environment runs `php artisan schedule:work` in the `scheduler` service. Check it alongside the queue worker:

```bash
docker compose ps scheduler
docker compose logs scheduler
```

Review scheduler logs after the daily window and alert `<OPERATIONS_OWNER>` if pruning fails. Export owners must not treat the private export directory as permanent storage. Any retention exception requires an expiry date and approval from `<APPLICATION_OWNER>` and `<SECURITY_PRIVACY_CONTACT>`.

## Database Backups

Back up both application and Keycloak databases before every shared-environment deployment and on the schedule approved by `<DATABASE_OWNER>`. Store backups encrypted outside the application host with access controls, retention, and deletion policy approved by the data owner. Never place dumps in the repository or web-accessible storage.

For a local operator-controlled backup directory outside the repository:

```bash
umask 077
docker compose exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -uroot --single-transaction --routines --triggers --databases "$MYSQL_DATABASE" "$KEYCLOAK_DB_DATABASE"' > /secure/backup/location/orientation.sql
test -s /secure/backup/location/orientation.sql
sha256sum /secure/backup/location/orientation.sql | tee /secure/backup/location/orientation.sql.sha256
```

Capture the release commit, migration status, UTC timestamp, database engine version, dump checksum, storage location, and operator in the backup record. A successful command is not proof of recoverability: `<DATABASE_OWNER>` must periodically restore into an isolated disposable MySQL instance, run migration/status and data-integrity checks, and document recovery time and recovery point results.

Private export files under `storage/app/private/filament_exports` correspond to metadata in the database dump. Back them up with the same recovery point rather than silently regenerating them:

```bash
if [ -d storage/app/private/filament_exports ]; then
    tar --create --gzip --file=/secure/backup/location/orientation-private-exports.tar.gz -C storage/app/private filament_exports
else
    tar --create --gzip --file=/secure/backup/location/orientation-private-exports.tar.gz --files-from=/dev/null
fi
tar --list --gzip --file=/secure/backup/location/orientation-private-exports.tar.gz >/dev/null
sha256sum /secure/backup/location/orientation-private-exports.tar.gz | tee /secure/backup/location/orientation-private-exports.tar.gz.sha256
```

An empty archive is the explicit recovery record when no private exports exist at the backup point.

If policy intentionally excludes these short-lived files, record that decision and recovery point, remove stale export metadata after restoration, and require users to generate new exports. Do not restore database metadata that advertises unavailable files without this cleanup.

Validate every database backup in an isolated disposable container, never against the current Compose volume. Supply a unique test password through a protected environment file, then run:

```bash
umask 077
printf 'MYSQL_ROOT_PASSWORD=%s\n' "$RESTORE_ROOT_PASSWORD" > /secure/backup/location/restore-check.env
docker run --detach --name orientation-restore-check --env-file /secure/backup/location/restore-check.env mysql:8.4
until docker exec orientation-restore-check mysqladmin ping --silent; do sleep 2; done
docker exec -i orientation-restore-check sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot' < /secure/backup/location/orientation.sql
docker exec orientation-restore-check sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot --batch --execute="SHOW DATABASES; USE orientation_app; SELECT COUNT(*) AS migrations FROM migrations; CHECK TABLE jobs, failed_jobs;"'
docker stop orientation-restore-check
docker rm orientation-restore-check
rm /secure/backup/location/restore-check.env
```

The database owner must add application-specific row-count and relationship checks. When exports are included, restore them into a separate test checkout with `tar --extract --gzip --file=/secure/backup/location/orientation-private-exports.tar.gz -C /path/to/test-checkout/storage/app/private`, then verify owner-authorized downloads. Configure the backed-up `APP_KEY`, run `php artisan migrate:status`, `/up`, queue decryption/processing, and the full smoke checklist, then record results. The displayed cleanup removes only the explicitly disposable validation container after checks pass; if a command fails, preserve it for investigation and clean it up deliberately.

Restoration is destructive when pointed at an existing environment. Obtain explicit application/database owner approval, verify the dump checksum and isolated restore drill, record the exact `APP_KEY` version, and take a final backup. Then run the following only against the approved designated environment:

```bash
export RESTORE_SQL=/secure/backup/location/orientation.sql
export RESTORE_EXPORTS=/secure/backup/location/orientation-private-exports.tar.gz
sha256sum --check /secure/backup/location/orientation.sql.sha256
docker compose exec app php artisan down --retry=60
docker compose stop queue scheduler nginx app phpmyadmin
docker compose --profile oidc stop keycloak
docker compose exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -uroot --single-transaction --routines --triggers --databases "$MYSQL_DATABASE" "$KEYCLOAK_DB_DATABASE"' > /secure/backup/location/pre-restore-final.sql
test -s /secure/backup/location/pre-restore-final.sql
docker compose exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot --execute="DROP DATABASE IF EXISTS \`$MYSQL_DATABASE\`; DROP DATABASE IF EXISTS \`$KEYCLOAK_DB_DATABASE\`;"'
docker compose exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot' < "$RESTORE_SQL"
rm -rf storage/app/private/filament_exports
mkdir -p storage/app/private
tar --extract --gzip --file="$RESTORE_EXPORTS" -C storage/app/private
docker compose up -d app
docker compose exec app php artisan migrate:status
docker compose exec app php artisan config:clear
docker compose up -d nginx scheduler phpmyadmin
docker compose up -d queue
docker compose exec app php artisan up
```

If private exports were intentionally excluded, do not run the archive extraction. Instead, remove restored export metadata under a database-owner-approved procedure before reopening traffic so the UI does not advertise missing files. Restore the exact backed-up `APP_KEY` before starting workers; otherwise encrypted pending and failed jobs cannot be decrypted. After restoration, run database integrity checks, `/up`, the full smoke checklist, authenticated role tests, queue processing, scheduler checks, and failed-job review before reopening access. Keep `pre-restore-final.sql` until recovery is formally accepted. Never improvise this procedure against an unapproved environment.

## Shared-Environment Validation

Run and record these checks against the actual production/shared configuration before opening traffic:

```bash
docker compose config --quiet
docker compose exec app php artisan about --only=environment
docker compose exec app php artisan config:show security
docker compose exec app php artisan migrate:status
docker compose exec app php artisan schedule:list
docker compose exec app php artisan queue:failed
docker compose exec app php artisan tinker --execute="dump(['pending' => DB::table('jobs')->count(), 'failed' => DB::table('failed_jobs')->count()]);"
curl --fail --silent --show-error --output /dev/null https://orientation.example.gov/up
test "$(curl --silent --show-error --output /dev/null --write-out '%{redirect_url}' https://orientation.example.gov/admin)" = https://orientation.example.gov/admin/login
curl --silent --show-error --head https://orientation.example.gov/admin
```

Confirm `APP_ENV=production`, debug is off, the URL/host/proxy values match the environment, HTTPS and secure-cookie behavior are correct, CSP/HSTS headers match the approved policy, `/admin` redirects to the approved login URL, unauthorized print/export access is denied, migrations are complete, queue totals are understood, the scheduler is active, SMTP reaches the approved provider, backups and restore drills are current, storage is writable, private exports follow the recorded backup policy, and logs contain request IDs without secrets. Run authenticated role, submission, mail, print, export, localization, and retention checks with controlled data before approval.

For `hybrid` or `oidc` deployments, also verify provider discovery and signing keys from the application runtime, exact callback/post-logout registration, client authentication, first and existing binding, all role destinations, inactive/unprovisioned denial, provider and local logout, and named emergency access. Record the provider configuration owner and last client-secret/emergency-password rotation dates. Follow `docs/oidc.md` and `docs/oidc-configuration.md` for provider operation and `docs/authentication-modes.md` for rollout or rollback.

Run `php artisan app:check-oidc-provider` after every provider configuration or credential change and before browser acceptance. Workspace ONE environments must complete `docs/workspace-one-staging.md`; a successful preflight or Keycloak test is not evidence that tenant entitlements, MFA, conditional access, session expiry, or logout have passed.
