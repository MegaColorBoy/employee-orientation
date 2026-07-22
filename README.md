# New Employee Orientation Programme

Laravel 13 and Filament 5 application for managing bilingual employee orientation programmes.

## Requirements

- Docker with Docker Compose
- Ports `8080`, `8025`, `1025`, and `3306` available locally

## First-Time Setup

```bash
cp .env.example .env
docker compose up -d
docker compose run --rm app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
docker compose exec app php artisan storage:link
docker compose exec app php artisan make:filament-user --panel=admin
docker compose up -d queue
docker compose up -d scheduler
```

## Local URLs

- Application: <http://localhost:8080>
- Filament: <http://localhost:8080/admin>
- Mailpit: <http://localhost:8025>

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
docker compose --profile oidc up -d
```

## PhpStorm

Configure a Docker Compose PHP CLI interpreter using the `app` service. Set the project path mapping to `/var/www/html` and use the repository's `composer.json` and `phpunit.xml` files.

## Operations

Queue monitoring, failed-job recovery, SMTP outage handling, and deployment restart procedures are documented in [`docs/operations.md`](docs/operations.md).

Production hardening, trusted hosts, secure cookies, CSP compatibility, correlation IDs, sensitive-data handling, and audit retention are documented in [`docs/security.md`](docs/security.md).
