# Phase 2: Database and Domain Foundation

## 1. Objective

Build the application data model required to support multiple orientation programmes and exactly one orientation session per department per programme.

This phase establishes migrations, enums, models, relationships, factories, seeders, constraints, and domain-level tests. It does not implement user interfaces or business workflows.

## 2. Phase Boundary

### Included

- Application enums and stable role/permission names.
- Application database migrations.
- Spatie Permission integration with the `User` model.
- Roles and permissions seeding.
- Initial reference-data seeding.
- Eloquent models, casts, and relationships.
- Model factories.
- Database constraints and indexes.
- Domain and migration tests.

### Excluded

- Filament resources and dashboards.
- Representative forms.
- Local login, invitations, and password setup.
- Policies and detailed authorization rules.
- Programme status actions and transition services.
- Submission and reopening actions.
- Email delivery.
- OIDC and Keycloak integration.
- CSV or print functionality.

## 3. Decisions

### 3.1 Database conventions

- Use MySQL `utf8mb4` through the existing application connection.
- Use unsigned big integer primary and foreign keys.
- Use PHP backed enums with string database columns instead of MySQL enum columns.
- Use soft deletion for business records that can appear in history.
- Use nullable `created_by` and `updated_by` foreign keys so seeders and system operations do not require an artificial user.
- Use `restrictOnDelete()` for referenced business data that must not be hard-deleted.
- Use `nullOnDelete()` for optional historical user references.
- Do not modify the original users migration. Add a new migration that extends the existing table.
- Keep role assignments in Spatie Permission tables; do not add a `role` column to `users`.

### 3.2 Localization conventions

- Store bilingual reference titles in explicit `title_en` and `title_ar` columns.
- English remains the current application default.
- A localized title helper should return the requested locale, then the alternate locale, then a stable fallback.
- Do not install a translation package for model attributes.

### 3.3 State conventions

- Store enum values as lowercase snake-case strings.
- Enums provide stable values and labels but do not replace database role assignments.
- State transition enforcement belongs to later action classes, not models or migrations in this phase.

## 4. Implementation Order

1. Create enums and stable permission-name definitions.
2. Create reference-data migrations.
3. Create the orientation programme migration.
4. Extend the users table.
5. Create the orientation sessions migration.
6. Create models, casts, and relationships.
7. Add Spatie `HasRoles` support to `User`.
8. Create role, permission, and reference-data seeders.
9. Create factories and useful factory states.
10. Add domain and constraint tests.
11. Verify fresh migration, seeding, rollback, formatting, and static analysis.

## 5. Enums and Stable Names

Create enums under `app/Enums`.

### 5.1 `UserRoleName`

Values:

```text
super_admin
programme_admin
department_representative
```

### 5.2 `ProgrammeStatus`

Values:

```text
draft
open
closed
archived
```

### 5.3 `OrientationSessionStatus`

Values:

```text
draft
submitted
```

### 5.4 Authentication enums

These may be defined now for stable naming but will not be used until later phases.

`AuthenticationMode`:

```text
local
hybrid
oidc
```

`AuthenticationMethod`:

```text
local
oidc
```

### 5.5 Permission names

Keep permission names in one enum or centralized definition:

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

Avoid scattering these strings across seeders and tests.

## 6. Migrations

Create one migration for each domain table or table alteration. Review generated names and ordering before running them.

### 6.1 `departments`

Columns:

```text
id
title_en
title_ar
is_active default true
created_by nullable
updated_by nullable
created_at
updated_at
deleted_at
```

Constraints and indexes:

- Index `is_active`.
- `created_by` and `updated_by` reference `users.id` with `nullOnDelete()`.
- Prefer validation requiring both titles; the database columns may remain non-nullable.

### 6.2 `session_durations`

Columns:

```text
id
title_en
title_ar
duration_minutes nullable unsigned small integer
is_custom default false
is_active default true
sort_order default 0 unsigned integer
created_by nullable
updated_by nullable
created_at
updated_at
deleted_at
```

Constraints and indexes:

- Index `is_active` and `sort_order` for lookup queries.
- Actor foreign keys use `nullOnDelete()`.
- The rule allowing only one active custom option remains application logic.

### 6.3 `delivery_methods`

Columns:

```text
id
title_en
title_ar
is_active default true
sort_order default 0 unsigned integer
created_by nullable
updated_by nullable
created_at
updated_at
deleted_at
```

Constraints and indexes:

- Index `is_active` and `sort_order`.
- Actor foreign keys use `nullOnDelete()`.

### 6.4 `orientation_programmes`

Columns:

```text
id
title_en
title_ar
submission_opens_at nullable
submission_closes_at nullable
status default draft
created_by nullable
updated_by nullable
created_at
updated_at
deleted_at
```

Constraints and indexes:

- Index `status`.
- Index the submission date range if programme-window queries require it.
- Actor foreign keys use `nullOnDelete()`.
- Opening-before-closing and one-open-programme rules remain transactional application logic.

### 6.5 Extend `users`

Add:

```text
username nullable initially
oidc_issuer nullable
is_active default true
local_login_enabled default true
invited_at nullable
invitation_sent_at nullable
last_login_at nullable
last_local_login_at nullable
last_oidc_login_at nullable
created_by nullable
updated_by nullable
deleted_at nullable
```

Constraints and indexes:

- Add a unique index to `username`.
- Retain the existing unique index on `email`.
- Add a composite unique index on `oidc_issuer` and `oidc_subject`.
- `department_id` references `departments.id` with restricted deletion.
- Actor references use `nullOnDelete()`.
- Keep `password` unchanged in this phase unless OIDC-only users must be created immediately. Making it nullable can be deferred to the authentication/OIDC phase.
- The rule requiring a department for representatives is application validation, because roles are stored in a separate table.

### 6.6 `orientation_sessions`

Columns:

```text
id
orientation_programme_id
department_id
submitted_by_user_id nullable
representative_user_id nullable
representative_name nullable for drafts
topics nullable text for drafts
session_duration_id nullable for drafts
custom_duration nullable
delivery_method_id nullable for drafts
status default draft
submitted_at nullable
created_by nullable
updated_by nullable
created_at
updated_at
deleted_at
```

Constraints and indexes:

- Unique constraint on `orientation_programme_id` and `department_id`.
- Programme and department foreign keys use restricted deletion.
- Duration and delivery-method foreign keys use restricted deletion.
- Optional submitter and representative user references use `nullOnDelete()`.
- Actor references use `nullOnDelete()`.
- Index `status`, `submitted_at`, and common foreign-key filters.
- Submission completeness is application validation; nullable draft fields are intentional.

## 7. Models and Relationships

### 7.1 `Department`

- Uses `SoftDeletes`.
- Has many users.
- Has many orientation sessions.
- Has creator and updater relationships.
- Casts `is_active` to boolean.
- Provides localized title access through one reusable method or concern.

### 7.2 `SessionDuration`

- Uses `SoftDeletes`.
- Has many orientation sessions.
- Casts `is_custom` and `is_active` to boolean.
- Casts `duration_minutes` and `sort_order` to integers.
- Provides localized title access.

### 7.3 `DeliveryMethod`

- Uses `SoftDeletes`.
- Has many orientation sessions.
- Casts `is_active` to boolean and `sort_order` to integer.
- Provides localized title access.

### 7.4 `OrientationProgramme`

- Uses `SoftDeletes`.
- Has many orientation sessions.
- Casts `status` to `ProgrammeStatus`.
- Casts submission boundaries to immutable datetimes if the project adopts immutable date handling consistently.
- Provides localized title access.

### 7.5 `User`

- Uses `SoftDeletes` and Spatie `HasRoles`.
- Belongs to a department.
- Has many submitted orientation sessions.
- Has many represented orientation sessions.
- Casts active and local-login flags to booleans.
- Casts login and invitation timestamps to datetimes.
- Keeps sensitive fields hidden.
- Does not implement role-specific authorization rules in this phase.

### 7.6 `OrientationSession`

- Uses `SoftDeletes`.
- Belongs to a programme.
- Belongs to a department.
- Belongs to a session duration.
- Belongs to a delivery method.
- Belongs to optional submitter and representative users.
- Casts `status` to `OrientationSessionStatus`.
- Casts `submitted_at` to a datetime.

## 8. Seeders

### 8.1 Roles and permissions

Create an idempotent seeder that:

1. Clears the Spatie permission cache.
2. Creates or updates all permission names using the `web` guard.
3. Creates or updates all three roles.
4. Assigns every application permission to `super_admin`.
5. Assigns administrative programme, reference-data, user, session, reopen, and export permissions to `programme_admin`.
6. Assigns only `submit_department_orientation_session` to `department_representative`.
7. Clears the permission cache again.

Do not create a permanent administrator password in source control.

### 8.2 Session durations

Seed predictable records in display order:

| English | Arabic | Minutes | Custom |
|---|---|---:|---|
| Two hours | ساعتان | 120 | No |
| Two and a half hours | ساعتان ونصف | 150 | No |
| Three hours | ثلاث ساعات | 180 | No |
| Three and a half hours | ثلاث ساعات ونصف | 210 | No |
| Four hours | أربع ساعات | 240 | No |
| Full day | يوم كامل | null | No |
| Other | أخرى | null | Yes |

Use an idempotent key such as a stable English title rather than inserting duplicates on repeated runs.

### 8.3 Delivery methods

Seed predictable records in display order:

| English | Arabic |
|---|---|
| In person | حضورياً |
| Presentation | عرض تقديمي |
| Field visit | زيارة ميدانية |

### 8.4 Root seeder

`DatabaseSeeder` should invoke role/permission and reference-data seeders. It should not create production credentials.

## 9. Factories

Create factories for:

- Department
- Session duration
- Delivery method
- Orientation programme
- User
- Orientation session

Useful factory states:

- Active and inactive reference records.
- Custom session duration.
- Draft, open, closed, and archived programmes.
- Active and inactive users.
- Draft and submitted orientation sessions.
- Department representative with an assigned department.

Factories should create valid records by default. Deliberately invalid combinations belong inside individual tests.

## 10. Tests

### 10.1 Enum tests

- Enum backing values remain stable.
- Labels return an English fallback and can support Arabic later.

### 10.2 Model tests

- Every declared relationship returns the expected model type.
- Boolean, datetime, and enum casts work correctly.
- Localized titles use the requested title and fallback correctly.
- Soft-deleted records remain available when explicitly queried with trashed records.

### 10.3 Constraint tests

- Duplicate role and permission names are prevented per guard.
- Duplicate usernames are prevented.
- Duplicate OIDC issuer/subject pairs are prevented when both values exist.
- A department cannot have two sessions for the same programme.
- Referenced programmes, departments, durations, and delivery methods cannot be hard-deleted.
- Optional historical user references can become null if a hard deletion is deliberately performed.

### 10.4 Seeder tests

- All expected roles exist.
- All expected permissions exist.
- Each role receives the intended permissions.
- Re-running seeders does not create duplicates.
- Reference records are complete, ordered, and idempotent.
- Exactly one seeded session duration is custom.

### 10.5 Migration tests

- `migrate:fresh --seed` succeeds against the Docker MySQL database.
- All migrations roll back successfully against a disposable database.
- A fresh migrate can run again after rollback.

Never run destructive migration verification against a database containing required development data.

## 11. Quality Checks

Run before considering the phase complete:

```bash
docker compose exec app php artisan migrate:fresh --seed
docker compose exec app composer test
docker compose exec app composer analyse
docker compose exec app composer format:check
docker compose exec app composer audit
```

Use a disposable database before running `migrate:fresh`.

## 12. Completion Checklist

- [ ] Enums and centralized permission names created.
- [ ] Department migration and model created.
- [ ] Session-duration migration and model created.
- [ ] Delivery-method migration and model created.
- [ ] Orientation-programme migration and model created.
- [ ] Users table extended safely.
- [ ] Orientation-session migration and model created.
- [ ] Foreign-key deletion behavior reviewed.
- [ ] Unique constraints and filter indexes reviewed.
- [ ] Model casts and relationships implemented.
- [ ] `User` uses Spatie `HasRoles`.
- [ ] Roles and permissions seeded idempotently.
- [ ] Reference data seeded idempotently.
- [ ] Factories and useful states created.
- [ ] Domain and constraint tests pass.
- [ ] Fresh migration and seeding pass on MySQL.
- [ ] Rollback passes on a disposable database.
- [ ] Pest tests pass.
- [ ] Larastan passes.
- [ ] Pint passes.
- [ ] Composer security audit passes.

## 13. Exit Gate

Phase 2 is complete when:

1. A fresh database can be migrated and seeded without manual correction.
2. The domain supports multiple orientation programmes.
3. The database guarantees one orientation session per department per programme.
4. Roles, permissions, and reference data are reproducible through seeders.
5. Models expose the required relationships and enum casts.
6. Database constraints, tests, static analysis, and formatting checks pass.

After this gate, Phase 3 can implement local authentication and authorization against a stable domain model.
