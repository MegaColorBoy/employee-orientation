# New Employee Orientation Programme
## Laravel + Filament + Docker + Keycloak OIDC Development Plan

> **Purpose:** This document is the implementation guide for building the New Employee Orientation Programme application with Laravel and Filament. It is intended to be used alongside Codex, Claude Code, or similar coding assistants while keeping architectural and implementation decisions under human control.
>
> **Revised stack:** MySQL, Laravel database queues, database-backed sessions/cache where suitable, no Redis, and an explicit approved package list.

---

## 1. Project Scope and Architecture

### 1.1 Objective

Replace the existing standalone Arabic HTML form with a centralized, bilingual web application.

The application will allow:

- Programme administrators to configure orientation programmes and onboard department representatives.
- Department representatives to complete and submit one orientation session form for their department.
- Programme administrators to monitor submissions, reopen forms for correction, print records, and export consolidated data.
- Users to authenticate initially with username/password and later through Workspace ONE OIDC.
- Local development and OIDC testing to run entirely through Docker.

### 1.2 Core technology

- Laravel
- Filament for the administrative panel
- Blade and/or Livewire for the department representative interface
- MySQL 8.x
- Laravel's database queue driver
- Database-backed sessions and cache where appropriate
- Nginx
- PHP-FPM
- Mailpit for local email testing
- Keycloak as the local OIDC provider
- Workspace ONE Access as the production OIDC provider
- Docker Compose for local development

### 1.3 Authentication model

The application will maintain one local `users` table.

A user may authenticate through:

- Local username/password authentication
- OIDC authentication

Both authentication methods resolve to the same Laravel `User` model.

```text
Local login ───────────────┐
                           ├── Laravel User
Keycloak / Workspace ONE ──┘       │
                                   ├── Role
                                   ├── Department
                                   ├── Active status
                                   └── Laravel policies
```

Authentication and authorization must remain separate:

- Keycloak or Workspace ONE authenticates the identity.
- Laravel decides whether that identity has application access.
- Laravel roles and policies decide what the user can do.
- Laravel department assignment decides which records the user can access.

### 1.4 Initial roles

Only the following roles are required:

```text
super_admin
programme_admin
department_representative
```

A viewer role is excluded from the initial release.

### 1.5 Initial workflow

```text
Programme admin creates programme
        ↓
Programme admin creates department representative
        ↓
Invitation email is queued
        ↓
Representative authenticates
        ↓
Representative saves a draft
        ↓
Representative submits the form
        ↓
Programme admins receive a queued email
        ↓
Submitted form becomes read-only
```

Correction flow:

```text
Programme admin reopens submitted form
        ↓
Status changes to draft
        ↓
Representative edits and resubmits
```

There is no approval engine in the initial release.

### 1.6 Out of scope

Do not introduce these unless a confirmed requirement appears:

- Multi-level approval workflow
- Workflow engine
- Rejection or approval statuses
- In-app notifications
- Notification centre or bell icon
- Department manager approval
- External user access
- Mobile application
- Microservices
- Complex reminder escalation
- LDAP authentication
- Automatic OIDC user provisioning
- Role management from Keycloak or Workspace ONE

---

## 2. Repository and Project Setup

### 2.1 Repository structure

Suggested high-level structure:

```text
/
├── app/
│   ├── Actions/
│   ├── Enums/
│   ├── Filament/
│   ├── Http/
│   │   ├── Controllers/
│   │   └── Middleware/
│   ├── Mail/
│   ├── Models/
│   ├── Policies/
│   ├── Services/
│   └── Support/
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── docker/
│   ├── keycloak/
│   ├── nginx/
│   └── php/
├── lang/
│   ├── ar/
│   └── en/
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
├── routes/
├── tests/
│   ├── Feature/
│   └── Unit/
├── compose.yaml
├── Dockerfile
├── .env.example
└── README.md
```

### 2.2 Docker services

The local stack should contain:

```text
nginx
app
queue
mysql
mailpit
keycloak
```

A scheduler container is optional. Do not add it until scheduled tasks exist.

Use one MySQL service with separate databases and credentials for:

```text
orientation_app
keycloak
```

Create the databases and service users through an initialization script mounted under:

```text
docker/mysql/init/
```

The Laravel application and Keycloak must not share the same database user.

### 2.3 Docker Compose profiles

Keycloak should be optional during early development.

```bash
# Laravel stack only
docker compose up -d

# Laravel stack with local OIDC provider
docker compose --profile oidc up -d
```

Only the `keycloak` service should use the `oidc` profile. The MySQL service remains available because it is required by the Laravel application and also hosts the separate Keycloak database when the OIDC profile is enabled.

### 2.4 Development URLs

Example local endpoints:

```text
Application:       http://localhost:8080
Filament admin:    http://localhost:8080/admin by default; configurable through ADMIN_PANEL_PATH
Mailpit:           http://localhost:8025
Keycloak admin:    http://keycloak.localhost:8081/admin
```

Use a hostname such as `keycloak.localhost` rather than relying on `localhost` inside containers.

The Laravel container and browser must resolve the same OIDC issuer hostname.

### 2.5 Keycloak realm import

Store a development realm export in the repository:

```text
docker/keycloak/orientation-realm.json
```

The realm export should include:

- Realm: `orientation`
- Client: `orientation-app`
- Authorization Code flow enabled
- Local redirect URI
- Post-logout redirect URI
- Standard scopes: `openid profile email`
- Test users
- Test credentials
- Claim mappings
- No production secrets

### 2.6 Local test identities

Create predictable Keycloak test users:

```text
superadmin@example.test
programme.admin@example.test
representative@example.test
unprovisioned@example.test
disabled@example.test
```

Expected local application mappings:

| OIDC identity | Local role/status |
|---|---|
| `superadmin@example.test` | `super_admin`, active |
| `programme.admin@example.test` | `programme_admin`, active |
| `representative@example.test` | `department_representative`, active, assigned department |
| `unprovisioned@example.test` | No local application user |
| `disabled@example.test` | Local user exists but inactive |

### 2.7 Initial setup checklist

- [ ] Create Laravel project.
- [ ] Create Git repository.
- [ ] Add `.editorconfig`.
- [ ] Add `.env.example`.
- [ ] Add Dockerfile.
- [ ] Add Compose configuration.
- [ ] Add Nginx configuration.
- [ ] Add MySQL service.
- [ ] Add MySQL initialization script for the application and Keycloak databases.
- [ ] Add database-backed queue worker.
- [ ] Add Mailpit.
- [ ] Add optional Keycloak profile.
- [ ] Add Keycloak realm import.
- [ ] Install and configure Filament.
- [ ] Configure the database queue.
- [ ] Configure database-backed sessions.
- [ ] Configure database-backed cache, or use the file cache locally if preferred.
- [ ] Confirm the `jobs`, `failed_jobs`, `sessions`, and `cache` migrations exist.
- [ ] Confirm migrations run in the application container.
- [ ] Confirm tests run in the application container.
- [ ] Confirm queue jobs process.
- [ ] Confirm Mailpit receives mail.
- [ ] Pin dependencies through lock files.


### 2.8 Package Selection

Keep the dependency list small and explicit. Coding assistants must not install additional packages without explaining the requirement and receiving approval.

#### Target baseline

Use a mutually compatible stable baseline and lock it through `composer.lock`.

Recommended baseline at project creation:

```text
PHP 8.4
Laravel 13
Filament 5
MySQL 8.x
```

If organizational hosting constraints require different versions, select compatible package majors before development begins and record the decision in the README.

#### Required application packages

##### `filament/filament`

Purpose:

- Administrative panel
- CRUD resources
- Dashboard widgets
- Tables, filters, actions, and forms

Filament already brings the required Livewire-based panel components. Do not separately install individual Filament packages unless a concrete need exists.

##### `laravel/fortify`

Purpose:

- Local username/password authentication backend
- Login handling
- Password reset
- Password setup and related authentication actions

Fortify is frontend-agnostic, which allows the application to retain custom bilingual Blade or Livewire authentication screens.

Disable public self-registration. Users are provisioned by an administrator.

##### `spatie/laravel-permission`

Purpose:

- Store roles and permissions in the database
- Assign roles to users
- Support Laravel Gate and policy checks
- Avoid hardcoding authorization solely through a `users.role` column

Initial seeded roles:

```text
super_admin
programme_admin
department_representative
```

Initial permissions should be explicit and seeded, for example:

```text
access_admin_panel
manage_users
manage_departments
manage_reference_data
manage_programmes
view_all_orientation_sessions
reopen_orientation_sessions
export_orientation_sessions
manage_oidc_bindings
submit_department_orientation_session
```

Use Laravel policies for record-level authorization even when Spatie Permission is installed.

##### `spatie/laravel-activitylog`

Purpose:

- Audit important model and business events
- Record the actor, subject, changed properties, and timestamps
- Support administrative investigation without building a custom audit package

Log selected properties and explicit business events. Do not automatically log passwords, tokens, client secrets, reset tokens, or raw OIDC claims.

##### `facile-it/php-openid-client`

Purpose:

- Provider-neutral OpenID Connect implementation
- Authorization Code flow
- Discovery metadata
- ID token and claim validation
- JWKS handling
- Keycloak development integration
- Workspace ONE production integration

Wrap this library behind application-owned services such as:

```text
OidcClient
OidcIdentity
OidcUserResolver
CompleteUserLogin
```

Do not expose package-specific objects throughout controllers, policies, or business services.

#### Required development packages

##### `pestphp/pest`

Primary test runner.

##### `pestphp/pest-plugin-laravel`

Laravel-specific Pest helpers and assertions.

##### `pestphp/pest-plugin-livewire`

Livewire component testing helpers for the representative form and Filament-related components.

##### `larastan/larastan`

Static analysis for Laravel models, services, policies, and application code.

##### `laravel/pint`

Code formatting. Laravel projects often include Pint already; retain it as a development dependency.

Suggested installation shape:

```bash
composer require \
    filament/filament \
    laravel/fortify \
    spatie/laravel-permission \
    spatie/laravel-activitylog \
    facile-it/php-openid-client

composer require --dev \
    pestphp/pest \
    pestphp/pest-plugin-laravel \
    pestphp/pest-plugin-livewire \
    larastan/larastan
```

Install packages incrementally and commit `composer.json` and `composer.lock` after compatibility is verified.

#### Optional package

##### `maatwebsite/excel`

Install only when XLSX export is confirmed as a requirement:

```bash
composer require maatwebsite/excel
```

Do not install it when CSV export is sufficient. Laravel can stream a UTF-8 CSV without an additional package.

#### Packages deliberately excluded

##### `laravel/horizon`

Not required because the application uses Laravel's database queue rather than Redis.

##### `predis/predis` or another Redis client

Not required.

##### `bezhansalleh/filament-shield`

Not required for the initial three-role model. Use Spatie Permission, explicit seeders, Laravel policies, and Filament panel access checks. Shield may be considered only if permission generation becomes difficult to maintain.

##### `spatie/laravel-translatable`

Not required because bilingual database fields use explicit columns such as `title_en` and `title_ar`.

##### `barryvdh/laravel-dompdf`

Not required for the MVP. Use print-friendly HTML and the browser print function. Add a server-generated PDF package only after a confirmed PDF requirement.

##### `laravel/socialite`

Not required for the generic OIDC implementation. Use a dedicated OIDC client that validates discovery metadata, signatures, issuer, audience, state, nonce, and expiration.

##### `laravel/sanctum` or `laravel/passport`

Not required because the application is a server-rendered internal application and does not expose a token-based API.

##### `laravel/telescope`

Optional for temporary local debugging, but not part of the required stack and not intended for production by default.

### 2.9 MySQL-Backed Framework Stores

Recommended local and production configuration:

```env
DB_CONNECTION=mysql

QUEUE_CONNECTION=database
SESSION_DRIVER=database
CACHE_STORE=database
```

For a single-container local setup, `CACHE_STORE=file` is also acceptable. Prefer database sessions when the deployment may later run more than one application replica.

Ensure these framework tables exist:

```text
jobs
failed_jobs
sessions
cache
cache_locks
```

Laravel's default application skeleton may already include some of these migrations. Do not create duplicates.

The queue worker should use the same application image:

```bash
php artisan queue:work database \
    --queue=default \
    --sleep=3 \
    --tries=3 \
    --backoff=10 \
    --max-time=3600
```

Database queues are sufficient for this low-volume internal application. Monitor failed jobs and restart workers during deployments.

---

## 3. Configuration and Feature Flags

### 3.1 Authentication mode

Use a single authentication mode setting:

```env
AUTH_MODE=local
```

Supported values:

```text
local
hybrid
oidc
```

### 3.2 Authentication mode behaviour

| Mode | Local login | OIDC login |
|---|---|---|
| `local` | Enabled | Disabled |
| `hybrid` | Enabled only for eligible users | Enabled |
| `oidc` | Emergency accounts only | Enabled |

### 3.3 Suggested environment variables

```env
AUTH_MODE=local

DB_CONNECTION=mysql
QUEUE_CONNECTION=database
SESSION_DRIVER=database
CACHE_STORE=database

LOCAL_LOGIN_ROUTE_ENABLED=true
OIDC_ENABLED=false
OIDC_AUTO_PROVISION=false

OIDC_PROVIDER=keycloak
OIDC_ISSUER=
OIDC_CLIENT_ID=
OIDC_CLIENT_SECRET=
OIDC_REDIRECT_URI=
OIDC_POST_LOGOUT_REDIRECT_URI=
OIDC_SCOPES="openid profile email"

OIDC_CLAIM_SUBJECT=sub
OIDC_CLAIM_EMAIL=email
OIDC_CLAIM_NAME=name
OIDC_CLAIM_USERNAME=preferred_username
OIDC_CLAIM_GROUPS=groups
```

### 3.4 Rules

- Do not call `env()` outside configuration files.
- Read authentication behaviour through `config()`.
- Do not add Workspace ONE-specific class names to generic OIDC code.
- Do not enable automatic user provisioning.
- Do not store raw ID tokens.
- Do not store access tokens unless a confirmed downstream API requires them.
- Do not use the email address as the permanent OIDC identity after first binding.

### 3.5 User-level local fallback

Add:

```text
users.local_login_enabled
```

Global local login and user-level local login must both permit the login.

```text
Global local route enabled
        AND
Authentication mode permits local login
        AND
User is active
        AND
User.local_login_enabled is true
```

Recommended production policy:

- `super_admin`: local fallback may be enabled.
- `programme_admin`: local fallback disabled unless specifically approved.
- `department_representative`: local fallback disabled after OIDC rollout.

---

## 4. Database Design

### 4.1 `departments`

```text
id
title_en
title_ar
is_active
created_by
updated_by
created_at
updated_at
deleted_at
```

Rules:

- At least one of `title_en` or `title_ar` must be populated.
- Prefer requiring both titles through validation.
- Inactive departments remain available in historical records.
- Do not hard-delete a department referenced by users or sessions.

### 4.2 `session_durations`

```text
id
title_en
title_ar
duration_minutes nullable
is_custom
is_active
sort_order
created_by
updated_by
created_at
updated_at
deleted_at
```

Initial values:

```text
Two hours
Two and a half hours
Three hours
Three and a half hours
Four hours
Full day
Other
```

Rules:

- Only one active duration should normally have `is_custom = true`.
- `custom_duration` is required when the selected duration is custom.
- `duration_minutes` may be null for `Full day` or custom values.

### 4.3 `delivery_methods`

```text
id
title_en
title_ar
is_active
sort_order
created_by
updated_by
created_at
updated_at
deleted_at
```

Initial values:

```text
In person
Presentation
Field visit
```

The original HTML labels this field as the delivery mechanism, not an application process.

### 4.4 `orientation_programmes`

```text
id
title_en
title_ar
submission_opens_at
submission_closes_at
status
created_by
updated_by
created_at
updated_at
deleted_at
```

Statuses:

```text
draft
open
closed
archived
```

Rules:

- Opening date must be before closing date.
- A programme in `draft` does not accept submissions.
- A programme in `open` accepts drafts and submissions within its allowed dates.
- A `closed` programme is read-only for representatives.
- An `archived` programme is historical.
- Prefer allowing only one open programme at a time.
- Enforce the one-open-programme rule in a transaction.

### 4.5 `users`

```text
id
name
username
email
password nullable
oidc_issuer nullable
oidc_subject nullable
department_id nullable
is_active
local_login_enabled
invited_at nullable
invitation_sent_at nullable
last_login_at nullable
last_local_login_at nullable
last_oidc_login_at nullable
email_verified_at nullable
remember_token nullable
created_by nullable
updated_by nullable
created_at
updated_at
deleted_at nullable
```

Recommended unique constraints:

```text
username
email
oidc_issuer + oidc_subject
```

Rules:

- `department_id` is required when the user has the `department_representative` role.
- `department_id` may be null for administrators.
- `password` may be null for OIDC-only users.
- `oidc_issuer` and `oidc_subject` should be either both null or both populated.
- A user must not be automatically granted access after successful OIDC authentication.
- The complete raw OIDC claim set must not be used as the primary identity.
- Roles are assigned through Spatie Permission rather than a `users.role` column.

### 4.6 Roles and Permissions

Use the tables published by `spatie/laravel-permission`:

```text
roles
permissions
model_has_roles
model_has_permissions
role_has_permissions
```

Rules:

- Seed role and permission names through version-controlled seeders.
- Assign roles to users through the package relationship.
- Prefer permissions and policies over repeated role-name checks.
- Use a `Gate::before` rule for `super_admin` only when the bypass is deliberate and tested.
- Clear the package permission cache after seeding or changing permission definitions.
- Do not let programme administrators assign or modify the `super_admin` role.

### 4.7 `orientation_sessions`

```text
id
orientation_programme_id
department_id
submitted_by_user_id nullable
representative_user_id nullable
representative_name nullable (legacy fallback only)
topics
session_duration_id
custom_duration nullable
delivery_method_id
status
submitted_at nullable
created_by
updated_by
created_at
updated_at
deleted_at
```

New sessions use a department-independent `presenters` catalogue and an `orientation_session_presenter` pivot. The pivot stores presenter employee ID and English/Arabic name snapshots. Drafts allow zero to ten presenters; submission requires one to ten active presenters. New requests do not write either legacy representative field.

Statuses:

```text
draft
submitted
```

Unique constraint:

```text
orientation_programme_id + department_id
```

Meaning:

> One department has one orientation session submission for one orientation programme.

Rules:

- `department_id` is derived from the representative’s local user account.
- A representative cannot select a different department.
- `submitted_by_user_id` identifies the user who finalized the submission.
- `representative_user_id` is optional.
- `representative_name` is the historical display value for the presenter.
- The submitter and presenter may be different people.
- `topics` is text with one topic per line.
- `submitted_at` is null for drafts.
- A representative cannot modify a submitted session.
- A programme administrator or super administrator may reopen it to draft.
- A reopened record should retain audit history.

### 4.8 Activity Audit Log

Use the `activity_log` table provided by `spatie/laravel-activitylog`.

Audit explicit business events such as:

```text
User created or deactivated
Role or department changed
Invitation sent
OIDC binding created or reset
Programme opened, closed, or archived
Draft saved
Session submitted
Session reopened
```

Configure model logging to include only approved attributes. Do not rely solely on `created_by` and `updated_by` for important state transitions.

### 4.9 Foreign key behaviour

Define deletion behaviour deliberately:

- Departments: restrict deletion when referenced.
- Users: prefer soft deletion; retain historical references.
- Programmes: restrict or soft delete.
- Durations and delivery methods: soft delete or deactivate.
- Orientation sessions: soft delete only by authorized administrators.

### 4.10 Migration checklist

- [ ] Publish and review Spatie Permission migrations and configuration.
- [ ] Publish and review Spatie Activitylog migration and configuration.
- [ ] Confirm framework migrations exist for jobs, failed jobs, sessions, and cache.
- [ ] Create enum strategy.
- [ ] Create departments migration.
- [ ] Create session durations migration.
- [ ] Create delivery methods migration.
- [ ] Create orientation programmes migration.
- [ ] Extend users migration.
- [ ] Create orientation sessions migration.
- [ ] Add unique constraints.
- [ ] Add foreign keys.
- [ ] Add indexes for common filters.
- [ ] Add seeders.
- [ ] Add factories.
- [ ] Test migration rollback.
- [ ] Test fresh migration and seeding.

---

## 5. Enums and State Management

Use PHP enums or centralized constants for status values and stable role names:

```text
UserRoleName
ProgrammeStatus
OrientationSessionStatus
AuthenticationMode
AuthenticationMethod
```

Example conceptual values:

```text
UserRoleName:
- SuperAdmin
- ProgrammeAdmin
- DepartmentRepresentative

ProgrammeStatus:
- Draft
- Open
- Closed
- Archived

OrientationSessionStatus:
- Draft
- Submitted

AuthenticationMode:
- Local
- Hybrid
- Oidc

AuthenticationMethod:
- Local
- Oidc
```

Rules:

- Spatie Permission remains the runtime source of truth for role assignments.
- `UserRoleName` is used for stable seeded names, labels, and tests, not as a replacement for package role assignments.
- Do not spread raw status strings across controllers, views, policies, and Filament resources.
- Define bilingual labels for each enum.
- Define allowed status transitions in one service or action layer.
- Reject invalid state transitions server-side.

Allowed orientation session transitions:

```text
new → draft
draft → draft
draft → submitted
submitted → draft   administrator only
```

---

## 6. Local Authentication

### 6.1 Requirements

Implement local authentication before OIDC.

Features:

- Login by username or email.
- Logout.
- Password setup for invited users.
- Password reset.
- Login throttling.
- Active-user validation.
- `local_login_enabled` validation.
- Session regeneration after login.
- Role-based redirect.
- Login method audit.

### 6.2 Role redirects

```text
super_admin
    → /admin

programme_admin
    → /admin

department_representative
    → /orientation
```

Redirects are for usability only. Authorization must be enforced independently.

### 6.3 Initial super administrator

Create the first super administrator through one of:

- Seeder using environment-provided credentials.
- Dedicated Artisan command.
- Deployment-only bootstrap procedure.

Do not commit a permanent default password.

### 6.4 Local authentication checklist

- [ ] Login by username.
- [ ] Login by email.
- [ ] Rate limiting.
- [ ] Password hashing.
- [ ] Password setup link.
- [ ] Password reset link.
- [ ] Expired link handling.
- [ ] Disabled-user handling.
- [ ] Local-login-disabled handling.
- [ ] Session regeneration.
- [ ] Role redirects.
- [ ] Logout.
- [ ] Authentication method audit.
- [ ] Feature tests.

---

## 7. Filament Administration

### 7.1 Panel access

Only these roles may enter Filament:

```text
super_admin
programme_admin
```

Implement `canAccessPanel()` and Laravel policies.

Do not depend on hidden buttons or navigation visibility as the security control.

### 7.2 Resource ownership

#### Super administrator

May manage:

- All users
- All roles
- All departments
- All session durations
- All delivery methods
- All orientation programmes
- All orientation sessions
- Application configuration
- Audit information

#### Programme administrator

May manage:

- Department representatives
- Departments, if allowed by business ownership
- Session durations
- Delivery methods
- Orientation programmes
- Orientation sessions
- Invitations
- Exports
- Reopening submitted sessions

Restrictions:

- Cannot create or assign `super_admin`.
- Cannot modify a `super_admin`.
- Cannot disable the last active `super_admin`.
- Cannot change technical authentication configuration.

### 7.3 Filament resources

Create resources for:

```text
Departments
Session Durations
Delivery Methods
Orientation Programmes
Users
Orientation Sessions
```

### 7.4 Admin dashboard

Suggested widgets:

```text
Active programme
Submission opening date
Submission deadline
Total active departments
Submitted departments
Draft departments
Not-started departments
Completion percentage
Recent submissions
```

“Not started” is calculated:

```text
Active departments
minus
Departments with an orientation session for the active programme
```

Do not create placeholder session records for all departments.

### 7.5 User onboarding flow

1. Programme administrator creates the user.
2. Administrator assigns:
   - Name
   - Username
   - Email
   - Department
   - Role
   - Active status
   - Local-login status
3. Administrator saves the user.
4. Administrator selects **Send invitation**.
5. The application queues the invitation email.
6. Invitation timestamps are recorded.

### 7.6 Filament actions

Users:

```text
Send invitation
Resend invitation
Activate
Deactivate
Enable local login
Disable local login
Reset OIDC binding   super_admin only
```

Orientation sessions:

```text
View
Edit, where permitted
Reopen
Print
Soft delete, super_admin only
Restore, super_admin only
```

Programmes:

```text
Open
Close
Archive
```

### 7.7 Admin implementation checklist

- [ ] Panel access implementation.
- [ ] Department resource.
- [ ] Session duration resource.
- [ ] Delivery method resource.
- [ ] Orientation programme resource.
- [ ] User resource.
- [ ] Orientation session resource.
- [ ] Policies for all resources.
- [ ] Programme dashboard.
- [ ] User onboarding action.
- [ ] Invitation action.
- [ ] Reopen action.
- [ ] Export action.
- [ ] Print action.
- [ ] Arabic and English labels.
- [ ] Authorization feature tests.

---

## 8. Department Representative Interface

### 8.1 Design

Reproduce the existing Arabic form as a custom Laravel page.

Recommended implementation:

- Blade for the layout.
- Livewire for form state and server interaction.
- Reuse the visual structure of the uploaded HTML.
- Support Arabic RTL and English LTR.

Suggested route:

```text
/orientation
```

### 8.2 Form fields

- Department
- Representative name
- Topics
- Session duration
- Custom duration
- Delivery method

### 8.3 Department behaviour

For a department representative:

- Department is derived from `auth()->user()->department_id`.
- Department is displayed but not editable.
- The backend must ignore any client-submitted department ID that differs from the authenticated user’s assignment.

### 8.4 Session loading

When the user opens the form:

1. Resolve the active programme.
2. Verify that the user has a department.
3. Search by:
   - `orientation_programme_id`
   - `department_id`
4. Load an existing draft or submitted session.
5. Show an empty form if no record exists.
6. Show an informational page if no programme is open.
7. Show a read-only view if the session is submitted.

### 8.5 Save draft

Draft behaviour:

- Allow incomplete data.
- Validate any fields that are supplied.
- Normalize topics.
- Use an upsert or transactional create/update flow.
- Set:
  - `status = draft`
  - `submitted_at = null`

### 8.6 Submit

Submission validates:

- Programme exists.
- Programme is open.
- Current time is inside the submission window.
- User is active.
- User has a department.
- Department is active, unless historical handling says otherwise.
- Representative name is present.
- Topics are present.
- Duration is selected.
- Custom duration is supplied when required.
- Delivery method is selected.
- A competing submission does not exist.

After submission:

```text
status = submitted
submitted_at = current timestamp
submitted_by_user_id = authenticated user
```

The session becomes read-only for the representative.

### 8.7 Topics normalization

Before saving:

- Convert line endings consistently.
- Trim leading and trailing whitespace.
- Remove empty lines.
- Optionally remove duplicate adjacent lines.
- Preserve topic order.
- Enforce a maximum total length.
- Escape output in views.

### 8.8 Form implementation checklist

- [ ] Arabic design recreated.
- [ ] English design supported.
- [ ] RTL/LTR switching.
- [ ] Department locked.
- [ ] Draft save.
- [ ] Final submit.
- [ ] Read-only submitted state.
- [ ] No-open-programme screen.
- [ ] Deadline-passed screen.
- [ ] Missing-department screen.
- [ ] Validation messages.
- [ ] Custom-duration behaviour.
- [ ] Print view.
- [ ] Mobile responsiveness.
- [ ] Accessibility labels.
- [ ] Feature tests.

---

## 9. Orientation Session Business Logic

### 9.1 Centralize business actions

Recommended action classes:

```text
ResolveActiveOrientationProgramme
CreateOrientationSessionDraft
SaveOrientationSessionDraft
SubmitOrientationSession
ReopenOrientationSession
NormalizeOrientationTopics
```

Do not place the complete business logic directly inside:

- Livewire components
- Filament page classes
- Controllers
- Mail classes

### 9.2 Submission transaction

Submitting should run in a transaction.

Suggested sequence:

1. Lock or re-read the programme.
2. Reconfirm programme status and deadline.
3. Resolve the user department.
4. Lock or retrieve the department’s session record.
5. Validate the current state.
6. Update session fields.
7. Set status and submitted timestamp.
8. Persist audit event.
9. Dispatch post-commit email job.

Do not send email before the database transaction commits.

### 9.3 Reopen transaction

1. Confirm administrator permission.
2. Lock the session.
3. Confirm status is submitted.
4. Change status to draft.
5. Clear current `submitted_at`, or retain submission history in audit logs.
6. Persist audit event.
7. Optionally queue a reopened email only if added later.

### 9.4 Duplicate protection

Use both:

- Application logic
- Database unique constraint

Handle a unique constraint violation gracefully with a user-friendly message.

### 9.5 Idempotency

Prevent accidental repeated actions:

- Double-click submit.
- Browser retry.
- Repeated Livewire request.
- Queue retry.
- Repeated OIDC callback.

Submission mail must not be sent multiple times for the same successful transition.

Possible approaches:

- Dispatch mail only when status changes from draft to submitted.
- Persist a submission event ID.
- Use a unique queued job.
- Use an outbox table if reliability requirements later justify it.

---

## 10. Routes

### 10.1 Public routes

```text
GET  /
GET  /login
POST /login
POST /logout
GET  /forgot-password
POST /forgot-password
GET  /reset-password/{token}
POST /reset-password
GET  /invitation/{token}
POST /invitation/{token}/password
```

Local login routes must respect `AUTH_MODE` and feature flags.

### 10.2 OIDC routes

```text
GET  /auth/oidc/redirect
GET  /auth/oidc/callback
POST /auth/oidc/logout
GET  /auth/oidc/logout/complete
```

Do not name the routes after Workspace ONE.

### 10.3 Representative routes

```text
GET  /orientation
POST /orientation/draft
POST /orientation/submit
GET  /orientation/print
```

When Livewire is used, only the page route may be explicit, but the conceptual operations must remain separately authorized and tested.

### 10.4 Filament routes

```text
/admin/*
```

Filament routes must be protected by:

- Authentication
- Active user validation
- Panel access
- Policies

### 10.5 Language routes

Possible approach:

```text
POST /locale/{locale}
```

Allowed locales:

```text
ar
en
```

Reject unsupported values.

### 10.6 Health routes

Suggested:

```text
GET /health/live
GET /health/ready
```

`live` should confirm the process is responding.

`ready` may verify essential dependencies such as:

- MySQL database
- Availability of the database-backed session, cache, and queue tables

Do not expose secrets or detailed infrastructure information.

---

## 11. Middleware

### 11.1 Suggested middleware

```text
SetLocale
EnsureUserIsActive
EnsureLocalLoginIsAvailable
EnsureOidcLoginIsAvailable
EnsureUserHasDepartment
EnsureOrientationProgrammeIsOpen
EnsureWithinSubmissionWindow
RedirectUserByRole
AddSecurityHeaders
RequestCorrelationId
```

### 11.2 Middleware responsibilities

#### `SetLocale`

- Read locale from session.
- Fall back to user preference if added.
- Fall back to application default.
- Set Laravel locale.
- Set text direction metadata.

#### `EnsureUserIsActive`

- Reject inactive users on every protected request.
- Do not rely only on login-time validation.
- Log the user out when disabled.

#### `EnsureLocalLoginIsAvailable`

Check:

- Authentication mode.
- Global local-login route setting.
- User-level `local_login_enabled`, after user resolution.
- Appropriate rate limiting.

#### `EnsureOidcLoginIsAvailable`

Check:

- OIDC enabled.
- Authentication mode permits OIDC.
- Required configuration is present.

#### `EnsureUserHasDepartment`

Apply to representative routes.

Do not apply to administrators.

#### `EnsureOrientationProgrammeIsOpen`

Use for form operations that require an open programme.

For the read-only page, it may be better to return a controlled state rather than a hard 403 response.

#### `EnsureWithinSubmissionWindow`

Apply to draft and submit operations according to the agreed business rule.

#### `AddSecurityHeaders`

Include suitable headers after testing compatibility:

- `X-Content-Type-Options`
- `Referrer-Policy`
- Frame restrictions
- Content Security Policy
- Permissions Policy

### 11.3 Avoid middleware misuse

Do not use middleware for record-level authorization.

Examples that belong in policies, not middleware:

- Whether this representative may update this orientation session.
- Whether a programme admin may reopen this record.
- Whether a user may assign a role.

---

## 12. Policies and Authorization

### 12.1 Policies

Create policies for:

```text
DepartmentPolicy
SessionDurationPolicy
DeliveryMethodPolicy
OrientationProgrammePolicy
OrientationSessionPolicy
UserPolicy
```

### 12.2 Common policy methods

```text
viewAny
view
create
update
delete
restore
forceDelete
```

Custom methods:

```text
submit
reopen
sendInvitation
assignRole
resetOidcBinding
```

### 12.3 User policy rules

- Only `super_admin` may create another `super_admin`.
- A `programme_admin` may create a `department_representative`.
- A `programme_admin` cannot change their own role.
- A `programme_admin` cannot edit a `super_admin`.
- No one may disable or delete the last active `super_admin`.
- Resetting an OIDC binding is restricted to `super_admin`.
- Department assignment is required for representatives.

### 12.4 Orientation session policy rules

#### Department representative

May:

- View own department’s session.
- Create a draft for own department.
- Update own department’s draft.
- Submit own department’s draft.

May not:

- View another department’s session.
- Change department.
- Edit a submitted session.
- Reopen a session.
- Delete a session.

#### Programme administrator

May:

- View all sessions.
- Edit where the business allows.
- Reopen a submitted session.
- Print and export.
- Soft delete only if explicitly permitted.

#### Super administrator

May perform all supported actions, subject to critical safeguards.

### 12.5 Programme policy rules

- Only administrators may create programmes.
- Opening and closing actions must validate date rules.
- Do not allow multiple open programmes unless deliberately supported.
- Archived programmes should normally be immutable.

---

## 13. Edge Cases

### 13.1 User and authentication edge cases

- User authenticates through OIDC but is not locally provisioned.
- Local user exists but is inactive.
- Local user exists but has no role.
- Representative has no department.
- Email claim is missing.
- Email claim differs only by case.
- OIDC identity is already bound to another user.
- User account is already bound to another OIDC issuer/subject.
- Two first-login requests attempt binding simultaneously.
- OIDC provider is unavailable.
- OIDC callback state is invalid.
- Nonce is invalid.
- Token is expired.
- Issuer is incorrect.
- Audience is incorrect.
- Signature verification fails.
- OIDC provider returns an error.
- User cancels login.
- User is removed from Workspace ONE application entitlement.
- Local password remains enabled after OIDC rollout.
- Emergency local login is attempted by a non-eligible user.

### 13.2 Programme edge cases

- No programme exists.
- No programme is open.
- More than one programme is marked open because of bad data.
- Programme opens in the future.
- Programme deadline has passed.
- Administrator closes programme while a representative has the form open.
- Administrator changes deadline while a draft is being edited.
- Programme is archived while sessions exist.
- Opening and closing dates use different timezone assumptions.

Use one application timezone consistently and display dates in the user-facing timezone.

### 13.3 Session edge cases

- Two representatives belong to the same department.
- Both open an empty form.
- Both try to save simultaneously.
- Both try to submit simultaneously.
- User double-clicks Submit.
- Submitted session is reopened while the user is viewing it.
- Duration option becomes inactive after a draft selected it.
- Delivery method becomes inactive after a submission selected it.
- Department becomes inactive after historical submission.
- Custom duration is supplied with a non-custom option.
- Custom duration is omitted for the custom option.
- Topics contain only whitespace.
- Topics contain HTML or scripts.
- Extremely long topics.
- Representative name changes after submission.
- Presenter is not an application user.
- Submitter is not the presenter.
- Soft-deleted user appears in historical session.
- Session is submitted after the deadline due to stale browser state.

### 13.4 Email edge cases

- SMTP unavailable.
- Queue worker stopped.
- Job fails and retries.
- Invitation email sent twice.
- Submission email sent twice.
- Email address changed after invitation.
- Password setup link expires.
- User uses an old invitation after a newer one was issued.
- Programme admin list is empty.
- A programme admin is inactive.
- Transaction rolls back after mail job was dispatched.

### 13.5 Localization edge cases

- Translation key missing.
- Arabic title missing but English title exists.
- English title missing but Arabic title exists.
- User switches language while editing.
- Validation messages display in the wrong locale.
- Emails queue in one locale and send after the user changes locale.
- Arabic text appears incorrectly in print/export.
- Mixed Arabic and English content breaks alignment.

---

## 14. Bilingual and RTL Setup

### 14.1 Supported locales

```text
ar
en
```

Decide and document the default locale.

Recommended default for this application:

```text
ar
```

### 14.2 Translation areas

Translate:

- Client-side navigation
- Form labels
- Buttons
- Help text
- Validation messages
- Error pages
- Status labels
- Filament navigation
- Filament resource labels
- Table headings
- Filters
- Actions
- Dashboard widgets
- Emails
- Print views
- Authentication pages
- Access-denied messages
- OIDC failure messages

### 14.3 Locale persistence

Recommended order:

1. Explicit user/session choice.
2. Stored user preference, if later added.
3. Application default.

Store locale in session.

A future optional user column:

```text
preferred_locale
```

is not required for MVP.

### 14.4 Direction handling

```text
Arabic → dir="rtl"
English → dir="ltr"
```

Do not solve RTL only by reversing individual components.

Ensure layout support for:

- Page direction
- Navigation
- Forms
- Select controls
- Validation messages
- Tables
- Modals
- Print views
- Emails

### 14.5 Bilingual model display

Create reusable accessors or helpers such as:

```text
localizedTitle()
```

Fallback rule:

```text
Requested locale title
        ↓
Other language title
        ↓
Stable identifier or placeholder
```

Avoid duplicating fallback expressions across the codebase.

### 14.6 Email locale

Queue email with the intended locale captured at dispatch time.

Examples:

- Invitation email may use the new user’s preferred/default locale.
- Submission email may use each administrator’s preferred/default locale.
- If no preference exists, use the application default.

### 14.7 Bilingual checklist

- [ ] Arabic translation files.
- [ ] English translation files.
- [ ] Locale middleware.
- [ ] Locale switcher.
- [ ] RTL/LTR layout.
- [ ] Localized enum labels.
- [ ] Localized Filament resources.
- [ ] Localized validation messages.
- [ ] Localized auth pages.
- [ ] Localized emails.
- [ ] Localized print views.
- [ ] Bilingual database field validation.
- [ ] Localization feature tests.

---

## 15. Email Queue

### 15.1 Scope

No in-app notifications are required.

Use queued Laravel Mailables for:

1. User invitation/password setup.
2. Orientation session submitted.

Do not build:

- Notification centre
- Database notifications
- Browser notifications
- Reminder engine
- Escalation engine

### 15.2 Invitation email

Include:

- Application name
- Programme information, when available
- User role
- Department
- Submission deadline
- Login or password setup link
- Link expiry
- Support contact or programme admin contact

Behaviour by authentication mode:

#### Local

- Provide password setup link.
- Provide local login URL.

#### Hybrid

- Present OIDC login as the preferred method.
- Include local setup/login only when the user is locally eligible.

#### OIDC

- Provide OIDC login URL.
- Do not create a password setup link for OIDC-only users.

### 15.3 Submission email

Recipients:

```text
All active programme_admin users
```

Optionally include a configured group mailbox.

Include:

- Programme
- Department
- Presenter
- Submitter
- Submission timestamp
- Link to Filament record

### 15.4 Queue rules

- Use Laravel's database queue.
- Set `QUEUE_CONNECTION=database`.
- Ensure `jobs` and `failed_jobs` tables exist.
- Dispatch mail only after transaction commit.
- Configure retry count and backoff.
- Record failed jobs.
- Do not expose sensitive OIDC data in job payloads.
- Ensure jobs are idempotent where possible.
- Monitor queue worker health.
- Restart workers after deployment.

### 15.5 Local testing

Use Mailpit.

Checklist:

- [ ] Invitation HTML renders.
- [ ] Invitation plain text renders.
- [ ] Submission HTML renders.
- [ ] Submission plain text renders.
- [ ] Arabic email renders RTL.
- [ ] English email renders LTR.
- [ ] Links use correct application URL.
- [ ] Queue job retries.
- [ ] Failed job is visible.
- [ ] Duplicate email prevention tested.

---

## 16. Print and Export

### 16.1 Individual print view

Include:

- Programme
- Department
- Presenter
- Topics
- Duration
- Delivery method
- Submission status
- Submission date

Support Arabic and English.

### 16.2 Consolidated print view

Programme administrators should be able to print all submitted sessions for one programme.

Decide:

- Include only submitted sessions by default.
- Allow drafts only through an explicit filter.
- Preserve department order or configured sort order.

### 16.3 Export

Initial export formats:

```text
CSV
XLSX, if a supported package is approved
```

Columns:

```text
Programme
Department
Presenter
Topics
Duration
Delivery method
Status
Submitted by
Submitted at
```

### 16.4 Export rules

- Enforce policies.
- Apply current filters.
- Sanitize spreadsheet formula-like values.
- Use UTF-8.
- Test Arabic content.
- Record who exported data if auditing requires it.

---

## 17. Audit and Operational Logging

### 17.1 Audit events

Capture:

```text
User created
User updated
User activated
User deactivated
Role changed
Department changed
Local login enabled/disabled
Invitation sent
Invitation resent
Local login successful
OIDC login successful
OIDC binding created
OIDC binding reset
Draft created
Draft updated
Session submitted
Session reopened
Programme created
Programme opened
Programme closed
Programme archived
Reference data changed
```

### 17.2 Avoid logging

Do not log:

- Passwords
- Password reset tokens
- Client secrets
- Authorization codes
- Access tokens
- ID tokens
- Session cookies
- Full raw OIDC claims unless explicitly sanitized

### 17.3 Application logs

Include:

- Request/correlation ID.
- Actor user ID where known.
- Event category.
- Safe context.
- Exception trace in protected server logs.
- User-friendly error messages in the UI.

### 17.4 Queue monitoring

At minimum:

- Failed jobs table.
- Queue worker logs.
- Operational procedure to retry failed jobs.
- Health visibility for stopped workers.

A queue dashboard is not required for the MVP. Use Laravel's failed-job commands, application logs, and a simple operational runbook.

---

## 18. Error Handling

Define controlled pages/messages for:

```text
Authentication required
Account inactive
Application access not granted
Department not assigned
No programme open
Programme not yet open
Submission deadline passed
Session already submitted
OIDC provider unavailable
OIDC validation failed
Invalid or expired invitation
Invalid or expired password reset
Email queued but delivery pending
Unexpected application error
```

Rules:

- Do not display stack traces in production.
- Do not reveal whether a specific account exists during password reset.
- Do not reveal OIDC token internals.
- Log technical details with a correlation ID.
- Provide a support reference where useful.

---

## 19. Security Hardening

### 19.1 Application security

- CSRF protection.
- Session regeneration after authentication.
- Secure cookies in HTTPS environments.
- HTTP-only cookies.
- Appropriate SameSite setting.
- Login throttling.
- Password strength requirements.
- Password reset expiry.
- Mass-assignment protection.
- Output escaping.
- Validation of uploaded data, though file uploads are not currently required.
- Content Security Policy.
- Frame protection.
- Referrer policy.
- MIME sniffing protection.
- Production HTTPS enforcement.
- Secrets outside source control.
- Dependency auditing.
- Production debug disabled.

### 19.2 OIDC security

Validate:

```text
state
nonce
issuer
audience
signature
expiration
authorization code exchange
redirect URI
```

Additional rules:

- Use Authorization Code flow.
- Use discovery metadata where supported.
- Cache discovery and signing keys safely.
- Handle signing-key rotation.
- Do not accept unsigned tokens.
- Do not trust claims before token validation.
- Bind first login by verified email only.
- Use issuer and subject for subsequent login.
- Prevent one OIDC identity from binding to multiple users.
- Prevent one user from binding to multiple identities without explicit reset.
- Restrict OIDC-binding reset to super administrators.

### 19.3 Emergency local login

Controls:

- Only named super administrators.
- Strong unique passwords.
- Local-login flag required.
- Rate limiting.
- Audit every use.
- Restrict by network where feasible.
- Rotate password after emergency use.
- Never use a shared account.

---

## 20. Keycloak OIDC Implementation

### 20.1 Provider-neutral classes

Prefer names such as:

```text
OidcRedirectController
OidcCallbackController
OidcLogoutController
OidcClient
OidcIdentity
OidcUserResolver
CompleteUserLogin
```

Avoid:

```text
WorkspaceOneController
WorkspaceOneUser
WorkspaceOneLoginService
```

### 20.2 Normalized identity

Map provider claims into an internal immutable object:

```text
issuer
subject
email
name
username
groups
```

Business code should consume the normalized identity rather than raw token claims.

### 20.3 First-login binding

1. Search by `oidc_issuer + oidc_subject`.
2. If found, validate local user is active.
3. If not found:
   - Require a verified email claim.
   - Search a pre-provisioned active user by normalized email.
   - Confirm that user has no existing OIDC binding.
   - Persist issuer and subject inside a transaction.
4. Complete the normal Laravel login.
5. Record `last_oidc_login_at`.

### 20.4 No automatic provisioning

When OIDC succeeds but no local user exists:

- Deny application access.
- Show a controlled message.
- Do not create a default-role user.
- Do not infer role from arbitrary claims.
- Do not infer department from unapproved claims.

### 20.5 Keycloak checklist

- [ ] Realm import works.
- [ ] Client redirect URI configured.
- [ ] Client secret configured.
- [ ] Discovery endpoint reachable by browser and Laravel.
- [ ] Login redirect works.
- [ ] Callback validation works.
- [ ] First-login binding works.
- [ ] Existing binding works.
- [ ] Unprovisioned user denied.
- [ ] Disabled user denied.
- [ ] Missing email handled.
- [ ] Duplicate binding prevented.
- [ ] Logout tested.
- [ ] Hybrid mode tested.
- [ ] OIDC-only mode tested.
- [ ] Local fallback tested.
- [ ] Key rotation behaviour tested where practical.

---

## 21. Workspace ONE Transition

The production provider should require configuration changes, not business-logic rewrites.

### 21.1 Required values

```text
Issuer
Client ID
Client secret
Redirect URI
Post-logout redirect URI
Scopes
Claim mapping
```

### 21.2 Validation tasks

Confirm:

- Exact issuer.
- Authorization endpoint.
- Token endpoint.
- JWKS endpoint.
- UserInfo endpoint, if used.
- Client authentication method.
- Stable `sub` behaviour.
- Email claim availability.
- Username claim.
- Name claim.
- Group claim format, if requested.
- Application entitlement behaviour.
- MFA and conditional-access behaviour.
- Logout behaviour.
- Session expiry.
- Redirect URI requirements.

### 21.3 Rollout sequence

1. Complete application locally.
2. Complete Keycloak OIDC.
3. Deploy to staging using local login.
4. Register staging Workspace ONE application.
5. Set `AUTH_MODE=hybrid`.
6. Test selected users.
7. Confirm claims and binding.
8. Resolve provider-specific differences.
9. Test disabled and unentitled users.
10. Test logout.
11. Register production application.
12. Deploy production in hybrid mode.
13. Validate all roles.
14. Change normal access to `AUTH_MODE=oidc`.
15. Retain controlled emergency local login.

---

## 22. Automated Testing Strategy

### 22.1 Unit tests

Test:

- Enum labels.
- Topic normalization.
- Programme date rules.
- Active-programme resolution.
- Session transition rules.
- Custom-duration logic.
- Authentication-mode behaviour.
- OIDC claim normalization.
- Role rules.

### 22.2 Feature tests

Test:

- Local login.
- Local login disabled.
- Inactive user.
- Password setup.
- Password reset.
- Role redirect.
- Filament access.
- User onboarding.
- Invitation queueing.
- Programme creation.
- Programme opening.
- Duplicate open-programme prevention.
- Draft save.
- Final submission.
- Submission email queueing.
- Duplicate session prevention.
- Double submit.
- Deadline enforcement.
- Reopening.
- Read-only submitted form.
- Language switch.
- Arabic validation messages.
- English validation messages.
- Print access.
- Export access.

### 22.3 Policy tests

Test every role against every meaningful action.

Example matrix:

| Action | Super admin | Programme admin | Representative |
|---|---:|---:|---:|
| Access Filament | Yes | Yes | No |
| Manage super admins | Yes | No | No |
| Create representative | Yes | Yes | No |
| Manage programmes | Yes | Yes | No |
| View all sessions | Yes | Yes | No |
| View own department session | Yes | Yes | Yes |
| Edit submitted session | Controlled | Controlled | No |
| Reopen session | Yes | Yes | No |
| Submit own draft | N/A | N/A | Yes |

### 22.4 OIDC tests

Test:

- Valid login.
- First binding.
- Existing binding.
- Missing email on first binding.
- Wrong issuer.
- Wrong audience.
- Expired token.
- Invalid state.
- Invalid nonce.
- Invalid signature.
- Unprovisioned user.
- Disabled local user.
- Already-bound identity.
- Already-bound local account.
- Repeated callback.
- Provider error callback.

### 22.5 Concurrency tests

Test:

- Two draft creates for same department/programme.
- Two final submits.
- Programme closing during submit.
- OIDC binding race.
- Reopening while another update is in progress.

---

## 23. Implementation Phases and Checklists

### Phase 1 — Project foundation

- [ ] Laravel project created.
- [ ] Docker environment operational.
- [ ] MySQL connected.
- [ ] Application and Keycloak databases initialized separately.
- [ ] Database queue tables migrated.
- [ ] Database session and cache tables migrated.
- [ ] Queue worker operational.
- [ ] Mailpit operational.
- [ ] Filament installed.
- [ ] Fortify installed and configured without public registration.
- [ ] Spatie Permission installed, published, and seeded.
- [ ] Spatie Activitylog installed and published.
- [ ] OIDC client package installed or deliberately deferred until the OIDC phase.
- [ ] Pest and Larastan configured.
- [ ] Arabic and English base layouts created.
- [ ] Coding standards configured.
- [ ] Test suite runs in Docker.
- [ ] README startup instructions written.

**Exit gate:** A new developer can clone the repository, start the stack, run migrations, and access the application.

---

### Phase 2 — Database and domain foundation

- [ ] Application migrations created.
- [ ] Spatie Permission migrations reviewed.
- [ ] Activitylog migration reviewed.
- [ ] Roles and permissions seeded.
- [ ] Foreign keys created.
- [ ] Unique constraints created.
- [ ] Enums created.
- [ ] Models created.
- [ ] Relationships created.
- [ ] Factories created.
- [ ] Seeders created.
- [ ] Initial reference data seeded.
- [ ] Migration rollback tested.
- [ ] Domain unit tests written.

**Exit gate:** The domain model supports multiple programmes and one session per department per programme.

---

### Phase 3 — Local authentication and authorization

- [ ] Local login implemented.
- [ ] Password setup implemented.
- [ ] Password reset implemented.
- [ ] Initial super admin command or seeder created.
- [ ] Active-user middleware created.
- [ ] Local-login checks created.
- [ ] Role redirect created.
- [ ] Panel access implemented.
- [ ] Policies created.
- [ ] Authentication feature tests completed.

**Exit gate:** All roles authenticate locally and are limited to their authorized areas.

---

### Phase 4 — Filament reference data

- [ ] Department resource.
- [ ] Session duration resource.
- [ ] Delivery method resource.
- [ ] Localized labels.
- [ ] Activation/deactivation.
- [ ] Sorting.
- [ ] Policies.
- [ ] Feature tests.

**Exit gate:** Administrators can configure all lookup data without database access.

---

### Phase 5 — Orientation programme administration

- [ ] Programme resource.
- [ ] Programme status actions.
- [ ] Date validation.
- [ ] One-open-programme rule.
- [ ] Dashboard active-programme widget.
- [ ] Open/close/archive audit events.
- [ ] Feature tests.

**Exit gate:** Programme administrators can create and operate a complete collection cycle.

---

### Phase 6 — User onboarding

- [ ] User resource.
- [ ] Role restrictions.
- [ ] Department requirement for representatives.
- [ ] Local-login flag.
- [ ] Invitation timestamps.
- [ ] Send invitation action.
- [ ] Resend invitation action.
- [ ] Queued invitation Mailable.
- [ ] Mailpit testing.
- [ ] Policy tests.

**Exit gate:** Programme administrators can onboard and invite representatives safely.

---

### Phase 7 — Representative form

- [ ] Arabic form reproduced.
- [ ] English version created.
- [ ] Locale switching.
- [ ] Active programme resolution.
- [ ] Department locking.
- [ ] Draft save.
- [ ] Submit.
- [ ] Custom duration.
- [ ] Topic normalization.
- [ ] Read-only submitted view.
- [ ] No-programme state.
- [ ] Deadline state.
- [ ] Missing-department state.
- [ ] Print view.
- [ ] Responsive tests.
- [ ] Feature tests.

**Exit gate:** A representative can complete the full form lifecycle locally.

---

### Phase 8 — Admin session management

- [ ] Orientation session Filament resource.
- [ ] Filters.
- [ ] Status display.
- [ ] Reopen action.
- [ ] Print action.
- [ ] Export action.
- [ ] Dashboard counts.
- [ ] Not-started calculation.
- [ ] Policies.
- [ ] Audit events.
- [ ] Feature tests.

**Exit gate:** Programme administrators can monitor and manage all submissions.

---

### Phase 9 — Database Email Queue and Operational Behaviour

- [ ] Submission Mailable.
- [ ] Programme-admin recipient resolution.
- [ ] Post-commit dispatch.
- [ ] Queue retry settings.
- [ ] Failed job procedure.
- [ ] Duplicate email prevention.
- [ ] Arabic templates.
- [ ] English templates.
- [ ] Queue health documentation.
- [ ] Tests.

**Exit gate:** Required emails are queued reliably without in-app notifications.

---

### Phase 10 — Security, error handling, and audit

- [ ] Security headers.
- [ ] Production cookie settings.
- [ ] Rate limiting.
- [ ] Error pages.
- [ ] Correlation ID.
- [ ] Sensitive-data log filtering.
- [ ] Activity logging.
- [ ] Critical admin safeguards.
- [ ] Last-super-admin protection.
- [ ] Direct URL authorization tests.
- [ ] Dependency review.

**Exit gate:** Core security and audit requirements are covered before OIDC work begins.

---

### Phase 11 — Local application completion

- [x] All local functional tests pass.
- [x] All policy tests pass.
- [x] All bilingual screens reviewed.
- [x] Emails reviewed.
- [x] Print views reviewed.
- [x] Export reviewed.
- [x] Queue failure handling tested.
- [x] Local deployment documentation complete.
- [x] No business logic depends on OIDC.

**Exit gate:** The entire application is usable with local authentication.

---

### Phase 12 — Keycloak OIDC

- [ ] Keycloak profile added.
- [ ] Realm import committed.
- [ ] Generic OIDC configuration.
- [ ] OIDC redirect.
- [ ] OIDC callback.
- [ ] Token validation.
- [ ] Normalized identity.
- [ ] First-login binding.
- [ ] Existing-user login.
- [ ] Unprovisioned user denial.
- [ ] Disabled user denial.
- [ ] Hybrid mode.
- [ ] OIDC mode.
- [ ] Logout.
- [ ] OIDC tests.

**Exit gate:** The application works locally with a standards-compliant OIDC provider.

---

### Phase 13 — Workspace ONE integration

- [ ] Staging application registered.
- [ ] Claims confirmed.
- [ ] Issuer and endpoints confirmed.
- [ ] Hybrid rollout tested.
- [ ] Role redirection tested.
- [ ] Application entitlement tested.
- [ ] Disabled-user behaviour tested.
- [ ] Logout tested.
- [ ] Production registration completed.
- [ ] Emergency local accounts reviewed.
- [ ] Production OIDC enabled.

**Exit gate:** Workspace ONE replaces Keycloak through configuration with minimal provider-specific adjustment.

---

## 24. Deployment and Operations

### 24.1 Deployment checklist

- [ ] Production environment variables.
- [ ] Application key.
- [ ] Database credentials.
- [ ] Mail configuration.
- [ ] OIDC credentials.
- [ ] HTTPS.
- [ ] DNS.
- [ ] Database migrations.
- [ ] Seed reference data, roles, and permissions.
- [ ] Database queue tables verified.
- [ ] Queue worker process.
- [ ] Log storage.
- [ ] Backup.
- [ ] Health checks.
- [ ] Initial super administrator.
- [ ] Rollback procedure.
- [ ] Smoke tests.

### 24.2 Release process

Suggested:

1. Build immutable image.
2. Run automated tests.
3. Deploy to staging.
4. Run migrations.
5. Restart queue workers.
6. Run smoke tests.
7. Obtain functional and security approval.
8. Deploy same image to production.
9. Run production migrations.
10. Restart queue workers.
11. Test login and form access.
12. Monitor errors and queue failures.

### 24.3 Backup

Document:

- Database backup frequency.
- Retention.
- Restore test process.
- Recovery point objective.
- Recovery time objective.
- Who owns restore approval.

### 24.4 Secret rotation

Document rotation for:

- Database password.
- SMTP credentials.
- OIDC client secret.
- Emergency local administrator passwords.
- Laravel application key, noting that changing it has session and encrypted-data impact.

---

## 25. Documentation Deliverables

Maintain:

```text
README.md
docs/architecture.md
docs/database.md
docs/authentication.md
docs/authorization.md
docs/oidc.md
docs/keycloak-development.md
docs/deployment.md
docs/operations.md
docs/testing.md
docs/user-guide.md
docs/admin-guide.md
```

The documentation should explain decisions, not merely commands.

---

## 26. AI-Assisted Development Guardrails

This project may use Codex, Claude Code, or similar assistants to accelerate repetitive work. The developer remains responsible for design, review, testing, and approval.

### 26.1 Rules for coding assistants

Every implementation request should require the assistant to:

1. Inspect the existing code before changing anything.
2. Summarize the current implementation.
3. Identify affected files.
4. Preserve existing architecture and naming.
5. Make the smallest coherent change.
6. Use only the packages approved in Section 2.8 unless a new dependency is explicitly justified and approved.
7. Avoid changing unrelated code.
8. Add or update tests.
9. Run relevant tests and static checks.
10. Report unresolved risks.
11. Never fabricate successful test results.
12. Never delete migrations or rewrite applied migration history.
13. Never weaken authorization to make tests pass.
14. Never bypass feature flags.
15. Never store secrets in source code.
16. Never automatically enable OIDC auto-provisioning.
17. Never add workflow statuses that are not approved.
18. Never introduce a repository-wide refactor without explicit approval.

### 26.2 Recommended task prompt template

```text
Inspect the current codebase before making changes.

Task:
[Describe one bounded task.]

Requirements:
[List exact functional requirements.]

Authorization:
[List who may perform the action.]

Validation and edge cases:
[List required cases.]

Constraints:
- Preserve current architecture and naming.
- Do not modify unrelated files.
- Do not add packages outside the approved package list without explaining the exact requirement, alternatives considered, maintenance impact, and receiving approval.
- Do not weaken policies or middleware.
- Do not change existing database migrations that may have been applied.
- Add or update automated tests.
- Run the relevant test subset.
- Report changed files, tests run, failures, assumptions, and risks.

Before editing:
1. Summarize the current relevant implementation.
2. Propose the smallest implementation approach.
3. Identify database, policy, middleware, route, localization, and test impact.

After editing:
1. List changed files.
2. Explain key decisions.
3. Show test results.
4. Identify anything that still needs manual verification.
```

### 26.3 Development discipline

Prefer:

- One phase at a time.
- One bounded feature per coding-agent prompt.
- Small commits.
- Tests in the same commit as the implementation.
- Human review before proceeding to the next phase.
- Database snapshots before risky migration work.
- Explicit review of policies and middleware after every admin feature.

Avoid prompts such as:

```text
Build the entire application.
Fix everything.
Implement all authentication and authorization.
Refactor the whole codebase to best practices.
```

### 26.4 Phase gate review

At the end of each phase:

- Review changed files.
- Run all relevant tests.
- Review routes.
- Review policies.
- Review migrations.
- Review bilingual strings.
- Review error paths.
- Commit only after the phase exit gate is met.

---

## 27. Definition of Done

A feature is complete only when:

- Functional requirements are implemented.
- Server-side validation exists.
- Authorization is enforced through policy or middleware as appropriate.
- Arabic and English labels/messages exist.
- Edge cases are handled.
- Tests are written and passing.
- No secrets are committed.
- Audit behaviour is implemented where required.
- Email is queued after commit where applicable.
- Error handling is user-friendly.
- Documentation is updated.
- The implementation has been manually reviewed.

The MVP is complete when:

- Docker setup is reproducible.
- Local authentication works.
- All three roles work.
- Filament administration is complete.
- User onboarding works.
- Invitation email works.
- Programmes can be created and opened.
- Representatives can save drafts and submit.
- Programme admins receive submission email.
- Submitted forms are read-only.
- Admins can reopen forms.
- Arabic and English work on client and admin sides.
- Print and export work.
- Policies and middleware are tested.
- Keycloak OIDC works.
- Workspace ONE can be introduced through configuration and claim mapping.
- Deployment and operations documentation exists.

---

## 28. Recommended Immediate Development Order

```text
1. Docker and Laravel foundation
2. Database schema and enums
3. Local authentication
4. Roles, middleware, and policies
5. Filament reference data
6. Orientation programme administration
7. User onboarding and invitation mail
8. Representative form
9. Orientation session lifecycle
10. Admin monitoring, reopen, print, and export
11. Bilingual review
12. Audit, security, and error handling
13. Full local test pass
14. Keycloak OIDC
15. Workspace ONE staging integration
16. Production rollout
```

---

## 29. Key Architectural Decisions

The following decisions should remain stable unless deliberately revised:

1. Laravel owns authorization through Spatie Permission, Laravel Gates, and policies.
2. Workspace ONE and Keycloak provide authentication only.
3. Users are pre-provisioned locally.
4. OIDC auto-provisioning is disabled.
5. One department has one session per programme.
6. Session lifecycle is only `draft` and `submitted`.
7. Reopening is an administrative correction, not an approval workflow.
8. The presenter may differ from the submitter.
9. `representative_name` remains as a historical snapshot.
10. Client form is custom Blade/Livewire, not Filament.
11. Filament is limited to administrators.
12. No viewer role in MVP.
13. No in-app notifications.
14. Required emails use queued Mailables.
15. Arabic and English are supported throughout the application.
16. OIDC classes remain provider-neutral.
17. Local login remains available during development.
18. Production local fallback is restricted to emergency super administrators.
19. Database constraints back up application validation.
20. Coding assistants may accelerate implementation but may not make unreviewed architectural decisions.
