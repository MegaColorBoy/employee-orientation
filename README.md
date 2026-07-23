# New Employee Orientation Programme

Laravel 13 and Filament 5 application for managing bilingual employee orientation programmes.

## Requirements

- Docker with Docker Compose
- Ports `8080`, `8082`, `8025`, `1025`, and `3306` available locally

## First-Time Setup

These commands use only Docker. Values copied from `.env.example` are intentionally local-only; do not reuse them in a shared or production environment.

Set `WWWUSER=$(id -u)` and `WWWGROUP=$(id -g)` in `.env` before building when your host user is not UID/GID `1000`. This keeps files created through bind mounts writable by the host user.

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
```

The super-administrator command prompts for identity and a hidden password; no default account is seeded. MySQL initialization creates `orientation_app` for the non-root `orientation_app` user. Initialization scripts run only when the `mysql_data` volume is empty, so changing database credentials later does not update an existing volume.

MySQL is the supported Docker deployment database. The image and isolated test configuration support SQLite, but the Compose topology, database queue, concurrent services, health checks, backup procedure, and optional Keycloak service are designed and validated for MySQL. SQLite is therefore not offered as an equivalent deployment alternative.

## Local URLs

- Application: <http://localhost:8080>
- Filament: <http://localhost:8080/admin> by default; configure `ADMIN_PANEL_PATH` to use another prefix
- Mailpit: <http://localhost:8025>
- phpMyAdmin: <http://localhost:8082>

## Common Commands

```bash
# Container status
docker compose ps

# Application logs
docker compose logs -f app nginx queue

# Run tests
docker compose exec app php artisan test

# Run static analysis
docker compose exec app composer analyse

# Check code formatting
docker compose exec app composer format:check

# Clear cached configuration while changing .env values
docker compose exec app php artisan optimize:clear

# Start the optional Keycloak service
docker compose --profile oidc up -d keycloak
```

The optional OIDC profile has a database ready on every fresh MySQL volume, but application OIDC integration is not implemented yet. Starting Keycloak does not change `AUTH_MODE=local`.

Keycloak starts blank: this repository intentionally supplies no realm, client, or application provider configuration until the future OIDC phase. Port `8081` is bound only to localhost, and Compose container state indicates startup rather than Keycloak HTTP readiness; wait for the login page at <http://localhost:8081> or inspect `docker compose logs keycloak` before using it.

The committed Vite/Tailwind pipeline is still installed and built by `npm ci` and `npm run build`. Some current custom pages render styles inline, but the build remains a release validation for the committed frontend entry points rather than an assertion that every page consumes the generated bundle.

SlimSelect `4.0.7` is committed under `public/vendor/slim-select/4.0.7` and served locally by the application. It is not installed through npm and does not require a runtime CDN connection. The committed checksums identify the exact JavaScript and CSS downloaded from the versioned jsDelivr package URLs.

SweetAlert2 `11.26.25` is committed under `public/vendor/sweetalert2/11.26.25` and provides success, error, validation, and confirmation dialogs on non-administrative pages. Filament continues to use its native notification system. SweetAlert2 is served locally and its committed checksums identify the downloaded JavaScript and CSS.

The Composer `setup` and `dev` scripts are host-tool conveniences, not substitutes for the Docker sequence above: they require host PHP, Composer, Node/npm, and reachable configured services. `setup` now migrates and seeds all reference data; `dev` runs the web server, queue, scheduler, logs, and Vite together. Do not run `setup` against a shared environment.

## PhpStorm

Configure a Docker Compose PHP CLI interpreter using the `app` service. Set the project path mapping to `/var/www/html` and use the repository's `composer.json` and `phpunit.xml` files.

## Operations

Fresh deployment, release migration, and rollback procedures are documented in [`docs/deployment.md`](docs/deployment.md).

Health checks, smoke tests, backups, queue recovery, scheduler checks, and retention are documented in [`docs/operations.md`](docs/operations.md).

Production hardening, trusted hosts, secure cookies, CSP compatibility, correlation IDs, sensitive-data handling, and audit retention are documented in [`docs/security.md`](docs/security.md).
