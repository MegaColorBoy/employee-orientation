# Application Operations

## Queue Policy

The application uses Laravel's database queue for invitation and orientation-session submission emails. Required Mailables are dispatched after the surrounding database transaction commits.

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
```

A healthy local queue has a running `queue` container, no recurring errors in its logs, and no unexplained failed jobs. Mailpit at <http://localhost:8025> can be used to confirm local email delivery.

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

## Duplicate-Delivery Boundary

The application queues submission mail only for a successful locked transition from draft to submitted. Repeated browser requests against an already submitted session do not queue another email. A reopened session that is submitted again is a new successful transition and intentionally produces a new notification.

SMTP delivery is inherently at least once if a provider accepts a message immediately before a worker crashes. Operators should not manually retry an ambiguous failure until they have checked the provider or Mailpit for evidence of delivery.

## Security

- Invitation audit events never contain password-setup tokens.
- All application email queue payloads are encrypted; invitation payloads contain a temporary password-setup URL.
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
