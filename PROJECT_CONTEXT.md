# Project Context

## Application

New Employee Orientation Programme built with Laravel and Filament.

The application will allow programme administrators to configure orientation programmes and department representatives to submit one orientation session per department and programme.

## Working Agreements

- Do not implement a phase or feature unless explicitly requested.
- Do not create Git commits unless explicitly requested.
- Preserve user changes and review existing code before editing it.
- Do not run destructive commands such as `migrate:fresh` against the development database without explicit approval.
- A host-oriented Composer `setup` script exists, but the documented Docker initialization remains the supported reproducible setup path.
- English is the default locale. The representative interface supports session-based English/Arabic switching and RTL presentation.

## Technology Baseline

- PHP 8.4 in Docker
- Laravel 13
- Filament 5
- Livewire 4
- MySQL 8.4
- Database-backed queues, sessions, and cache
- Nginx and PHP-FPM
- Pest 4
- Larastan and Pint
- Spatie Laravel Permission
- Spatie Laravel Activitylog
- Fortify
- `facile-it/php-openid-client`
- SlimSelect 4.0.7, vendored locally under `public/vendor`
- SweetAlert2 11.26.25, vendored locally for non-administrative dialogs

## Local Services

| Service | URL/Port |
|---|---|
| Application | <http://localhost:8080> |
| Filament | <http://localhost:8080/admin> |
| Filament login | <http://localhost:8080/admin/login> |
| phpMyAdmin | <http://localhost:8082> |
| Mailpit | <http://localhost:8025> |
| MySQL | `localhost:3306` |
| Keycloak | <http://localhost:8081> when the `oidc` profile is enabled |

phpMyAdmin application credentials:

```text
Username: orientation_app
Password: local-app-only
Database: orientation_app
```

## Authentication State

- Filament's built-in login is enabled for the admin panel.
- `AdminPanelProvider` is registered in `bootstrap/providers.php`.
- Fortify provides the application login, password reset, and invitation password-setup flows.
- Public registration remains disabled.
- Users may log in locally by username or email when active and local login is enabled.
- Administrators are redirected to Filament and representatives to `/orientation`.
- Filament retains its built-in `/admin/login` page and enforces explicit panel permission.
- The Filament prefix is configured through `ADMIN_PANEL_PATH`; an unset or empty value falls back to `/admin`.
- Active-user checks run on protected application and Filament requests.
- Provider-neutral OIDC is implemented and remains disabled unless `AUTH_MODE` and complete OIDC configuration explicitly enable it.

## Completed Foundation

### Phase 1

- Docker application stack configured.
- Separate application and Keycloak databases configured.
- Queue worker configured with `restart: unless-stopped`.
- Mailpit available, but mail-delivery verification was deliberately deferred.
- phpMyAdmin added for local database inspection.
- Filament installed and admin login verified.
- Fortify installed with public registration disabled.
- Spatie Permission and Activitylog configuration/migrations published.
- Pest, Larastan, and Pint configured.
- Composer dependencies locked.

### Phase 2

- Domain enums and centralized permission names created.
- Department, session-duration, delivery-method, programme, user-extension, and orientation-session migrations created.
- Migration ordering, foreign keys, rollback definitions, and MySQL index-name limits reviewed.
- Models, relationships, casts, soft deletion, and localized-title support created.
- User model uses Spatie `HasRoles`.
- Factories created for all domain models.
- Idempotent role, permission, duration, and delivery-method seeders created.
- Domain, constraint, enum, localization, and seeder tests drafted.
- User reported that the Phase 2 migrations were executed successfully.
- Seeders and database-backed tests are now exercised by the isolated SQLite test suite.

### Phase 3

- Fortify local login by username or email implemented with throttling and session regeneration.
- Active-user, local-login, authentication-mode, role redirect, timestamp, and audit checks implemented.
- Password reset and broker-backed invitation password setup implemented.
- Filament's built-in admin login preserved with active-user and panel-permission enforcement.
- Policies created for users, departments, reference data, programmes, and orientation sessions.
- Initial super-administrator Artisan command created without a default credential.
- Authentication, password, panel-access, policy, and command tests implemented.
- Filament user management was delivered early from Phase 6 to support testing.
- Administrators can create, view, update, and soft-delete users and generate local passwords without email.

### Phase 4

- Department, session-duration, and delivery-method Filament resources implemented.
- Bilingual English and Arabic titles, activation controls, search, filtering, and policies integrated.
- Session durations and delivery methods support administrator-controlled ordering.
- Session duration validation enforces valid minute ranges and one active custom option.
- Reference records support soft deletion and restoration while historical relationships remain resolvable.
- Creation, updates, deletion, restoration, and reordering track the acting administrator.
- Filament reference-resource and authorization tests implemented.

### Phase 5

- Bilingual orientation-programme Filament resource implemented with search, status filtering, soft deletion, and restoration.
- Programme status is changed only through the centralized lifecycle service.
- Main lifecycle is `draft` to `open` to `closed` to `archived`; invalid transitions are rejected.
- An open programme may be reverted to draft only while it has no active or soft-deleted orientation sessions.
- Reverting to draft is audited and allows an accidentally opened test programme to be soft-deleted.
- Submission dates are paired and ordered in CRUD validation and required before opening.
- One-open-programme enforcement runs transactionally with row locking and safe Filament failure notifications.
- Programme open, close, and archive events are explicitly recorded in the activity log.
- Archived programmes are immutable and only drafts may be deleted.
- Active-programme dashboard widget shows the programme and current submission-window state.
- Programme lifecycle, Filament resource, widget, policy, and regression tests implemented.

### Phase 6

- User administration completed with conservative role and department restrictions.
- User creation supports administrator-generated temporary passwords.
- Send and resend invitation actions queue post-commit user invitation Mailables.
- Acting administrators receive a separate token-free queue confirmation email.
- Invitations track first queue time, latest queue time, and acceptance time.
- Resending invalidates the previous password-setup token; accepted invitations cannot be reused.
- Activate, deactivate, enable-local-login, disable-local-login, and super-admin-only OIDC reset actions implemented.
- Account-state changes use confirmed transactional actions and explicit audit events.
- User creation, profile updates, role changes, invitations, acceptance, access changes, and deletion are audited without passwords or tokens.
- Mailpit delivery through the database queue worker was verified for both Phase 6 email templates.
- Role-by-role operating instructions are in `user-onboarding-guide.md`.

## Database Rules

- One orientation session per department and programme is enforced by a composite unique constraint.
- Business reference records use soft deletion.
- Required business references restrict hard deletion.
- Optional historical user references use `nullOnDelete()`.
- Roles are stored through Spatie Permission, not a `users.role` column.
- No default user or password is created by `DatabaseSeeder`.
- Programme and session status values use PHP backed enums stored as strings.

## Roles

```text
super_admin
programme_admin
department_representative
```

## Remaining Phases

### Change Request 001: Presenter and Operational Recipient Configuration (Completed)

- A department-independent bilingual presenter catalogue replaces free-text presenter entry for new sessions.
- Drafts support zero to ten presenters; submissions require one to ten active presenters and preserve employee ID plus bilingual name snapshots on the pivot.
- Legacy nullable representative fields remain for historical fallback only.
- SlimSelect 4.0.7 is served from committed local assets, with no npm or runtime CDN dependency.
- `PresenterSeeder` supplies five deterministic synthetic presenters (`PRES-001` through `PRES-005`) without overwriting or restoring administrator-managed records.
- Super administrators configure up to 50 active operational-recipient addresses; inactive and archived records do not count toward the cap.
- Configured addresses replace role/actor recipients for submission notifications and token-free invitation confirmations. Credential and reset mail remains user-only.
- The user completed functional acceptance of the presenter and operational-recipient workflows and reported that they work correctly.
- The Filament prefix is environment-configurable through `ADMIN_PANEL_PATH`, with `/admin` as the normalized fallback; panel, report, login, and redirect routes follow it.
- SweetAlert2 11.26.25 provides locally hosted success, validation, error, and confirmation dialogs on non-administrative pages, with inline field errors and no-JavaScript fallbacks retained.
- The orientation header now places the transparent logo centered above the hero. The hero uses a balanced responsive text/action layout with equal white language and logout buttons and no action-group background.
- Automated implementation verification passed with 281 tests and 1,650 assertions, 161-file Larastan, dependency audits, production frontend build, default/OIDC Compose validation, applied MySQL migrations, registered admin routes, and live local frontend-asset checksum verification.
- Post-verification visual refinements passed the focused orientation suite, Blade compilation, live health checks, and whitespace validation.

### Phase 7: Representative Form (Completed)

- Step 1 completed: `/orientation` resolves the authenticated representative's department, open programme, submission-window state, and department session.
- Step 1 completed: missing/inactive departments, no open programme, scheduled/active/elapsed windows, drafts, and submitted sessions have explicit page states.
- Step 2 completed: the representative form shell supports session-based English/Arabic switching and LTR/RTL presentation.
- Step 2 completed: selectable durations and delivery methods include active references while preserving a session's selected inactive historical reference.
- Step 3 completed: representatives can create and update incomplete department-locked drafts during the active submission window.
- Step 3 completed: supplied fields receive localized validation, topics are normalized, contradictory custom-duration data is cleared, and selected inactive historical references are preserved.
- Step 3 completed: draft persistence is transactional, policy-authorized, server-owned fields cannot be forged, and saves are audited without storing free-text topic content in the activity properties.
- Step 4 completed: representatives can submit a complete form directly or finalize an existing draft through a separately authorized transactional operation.
- Step 4 completed: submission rechecks programme status/window and department state, requires all final fields and conditional custom duration, prevents repeated transitions, and records a safe audit event.
- Step 4 completed: submitted sessions display all details in a bilingual read-only view, remain visible after programme closure, and escape topic output.
- Submission email delivery remains deferred to Phase 9.
- Step 5 completed: `GET /orientation/print` renders the authenticated representative's own submitted session in a bilingual LTR/RTL browser-print layout.
- Step 5 completed: drafts and cross-department records are not printable, closed-programme submissions remain available, historical reference labels resolve, and output is escaped.
- Representative printing is intentionally separate from the programme-wide administrator printing planned for Phase 8.
- Step 6 completed: representative route registration, the full form lifecycle, authorization boundaries, localization, historical states, and print behavior were reverified.
- Phase 7 exit gate passed with the full project suite, Larastan, Pint, and whitespace validation clean.

### Phase 8: Admin Session Management

- Step 1 completed: programme and super administrators can access a read-only Filament orientation-session list and detail resource.
- Step 1 completed: sessions are searchable by bilingual programme/department titles and presenter, and filterable by programme, department, status, and deletion state.
- Step 1 completed: draft/submitted status labels, nullable submission metadata, escaped topics, and soft-deleted historical relationships display safely in English and Arabic.
- Step 1 completed: representatives cannot access administrator session management, and `view_all_orientation_sessions` no longer grants generic update authority.
- Step 2 completed: programme and super administrators can reopen an actionable submitted session from the Filament list or detail page through a confirmed bilingual action.
- Step 2 completed: reopening is separately policy-authorized, locks programme then session, requires an active submission window, preserves entered details, and clears current submission metadata.
- Step 2 completed: successful transitions are audited as `orientation_session_reopened`; stale/repeated, deleted, unauthorized, and unavailable-programme transitions do not create events.
- Reopen email remains optional and out of scope until its recipient and content rules are explicitly approved.
- Step 3 completed: administrators can open bilingual browser-print views for individual non-deleted draft or submitted sessions from the Filament list and detail pages.
- Step 3 completed: the programme print action requires an explicit programme, includes submitted sessions by default, and includes drafts only through an explicit option.
- Step 3 completed: consolidated reports exclude deleted sessions and other programmes, use deterministic department-ID order, preserve historical relationship labels, and escape all session content.
- Printing uses `view_all_orientation_sessions`; the dedicated export permission remains reserved for CSV export.
- Step 4 completed: the Filament CSV action exports the current session-table filters, search, deletion scope, and sort through the dedicated `export_orientation_sessions` permission.
- Step 4 completed: CSV output has a fixed nine-column schema, UTF-8 BOM and localized values, private owner-only downloads, and formula-injection protection on every column.
- Step 4 completed: exports run synchronously for the bounded programme/department dataset and record `orientation_sessions_exported` metadata without session content.
- The `exports` migration was applied to the local MySQL database. Export file retention/cleanup must be defined before production.
- XLSX remains deferred unless separately approved.
- Step 5 completed: the active-programme dashboard reports active departments, submitted sessions, drafts, not-started departments, and rounded completion percentage from one aggregate query.
- Step 5 completed: dashboard metrics use the latest open programme and live sessions only, remain available outside the submission window, handle zero active departments, and localize in English and Arabic.
- Dashboard monitoring follows `view_all_orientation_sessions` and refreshes every 60 seconds.
- Step 6 completed: administrator session management, reopen, print, export, dashboard metrics, authorization, and localization were reverified.
- Phase 8 exit gate passed with 177 tests and 961 assertions, Larastan, Pint, dependency audit, route inspection, and whitespace validation clean.
- Post-Phase 8 usability pass: all editable Filament resource forms now use clearly grouped sections, explicit field labels, contextual guidance, responsive two-column layouts, and English/Arabic translations.
- User forms separate identity, role assignment, account access, and password settings; department assignment appears only for department representatives.

### Phase 9: Email Queue and Operations (Completed)

- Active configured operational-recipient addresses receive separate queued notifications for each successful orientation-session submission transition; administrator roles are not implicit recipients.
- Submission emails contain localized programme, department, presenter, submitter, timestamp, and secured Filament record-link snapshots without session topics.
- Invitation, invitation-confirmation, and submission Mailables render localized English/Arabic HTML and plain text; HTML output uses explicit LTR/RTL direction.
- Absolute links in queued emails are built from trusted `APP_URL` rather than the incoming request host.
- Required Mailables dispatch after commit with three attempts and ten-second backoff; all application email queue payloads are encrypted.
- Locked draft-to-submitted transitions prevent duplicate queueing from repeated browser requests; a reopened and successfully resubmitted session intentionally creates a new notification.
- Database-queue integration tests verify that submission jobs are absent before commit and discarded on rollback.
- `docs/operations.md` documents queue health checks, failed-job inspection/retry/removal, stopped-worker recovery, SMTP outages, deployment restarts, duplicate-delivery boundaries, and payload security.
- Docker and Composer development workers use the same three-attempt, ten-second-backoff policy.
- Phase 9 exit gate passed with 190 tests and 1,026 assertions, Larastan, Composer validation/audit, task-file Pint, and whitespace validation clean.

### Phase 10: Security, Errors, and Audit (Completed)

- All application responses receive CSP, anti-framing, MIME-sniffing, referrer, permissions-policy, and correlation-ID headers; HSTS and HTTPS enforcement are production-configurable.
- Trusted-host enforcement rejects arbitrary hosts in every environment, trusted proxies require explicit addresses, and generated email/reset links use trusted `APP_URL`.
- Nginx and PHP version headers are suppressed. Production cookie, proxy, HTTPS, CSP, incident-response, and dependency-review requirements are documented in `docs/security.md`.
- Controlled bilingual 403/404/419/429/500/503 pages hide technical details and expose only a safe support reference for correlation.
- Recursive all-channel log filtering redacts structured secrets, bearer credentials, key/value secrets, and exception messages while retaining sanitized trace locations. Sensitive fields are also excluded from validation flash data.
- Password reset and password update endpoints have dedicated rate limits in addition to existing login and invitation throttles.
- Programme and reference-data create/update/delete/restore/reorder events are audited with changed field names or record IDs, not changed values. Administrator password changes have a dedicated token-free audit event.
- User role changes and deletion now lock active super administrators and reauthorize fresh state transactionally, preserving the last-active-super-admin invariant.
- A nullable unique database guard enforces one open programme across processes; its migration preflights legacy duplicates before DDL and is safe to retry after partial DDL.
- Session uniqueness conflicts are classified narrowly and return a localized concurrent-change response instead of exposing database errors.
- All private exports are pruned after 30 days by the running scheduler; metadata is retained when file deletion fails. Activity logs are cleaned weekly with 365-day retention.
- Direct URL authorization has an explicit guest/representative matrix across administrative resources.
- The open-programme invariant migration was applied to local MySQL, and the local scheduler service is running.
- Phase 10 exit gate passed with 210 tests and 1,160 assertions, Larastan, Composer/npm audits, Composer/Compose validation, production frontend build, task-file Pint, live header checks, and whitespace validation clean.

### Phase 11: Local Application Completion (Completed)

- Custom landing, authentication, representative, error, email, print, and administrative surfaces completed accessibility, responsive, English/Arabic, RTL, mixed-direction, focus, validation-announcement, and print-safety reviews.
- Local and Filament credential paths enforce the same local-authentication eligibility, panel authorization, login timestamps, and audit evidence. Administrators can switch locale from Filament login and the authenticated topbar.
- All custom Filament resources, tables, filters, actions, validation, notifications, exceptions, and record values are localized and direction-aware.
- Invitation, submission, and password-reset delivery use encrypted post-commit queue jobs with three attempts, ten-second backoff, captured locale, trusted links, and genuine HTML/plain-text alternatives. Invitation intent is lock-protected and idempotent.
- Queue exhaustion, encrypted database payloads, failed-job recording, retry recovery, forgetting, and transaction rollback are covered by integration tests without exposing tokens or URLs.
- Print workflows cover representative, administrator, consolidated, draft/submitted, historical, Arabic, escaping, empty, and print-safe output cases.
- CSV downloads now require an unexpired relative signature, active authenticated owner, current export permission, CSV format, completed metadata, and required private files. Retention also removes safely aged orphan directories.
- Fresh Docker deployment now builds PHP 8.4, provisions non-root MySQL application credentials and reference data, and runs app, queue, scheduler, Mailpit, and optional blank Keycloak services with documented health checks.
- `docs/deployment.md`, `docs/operations.md`, and `docs/security.md` cover local setup, shared deployment validation, queue compatibility, backups, isolated restore validation, approved restoration, application rollback, export recovery, and incident ownership.
- An integrated local-mode test joins real administrator login, representative creation/invitation/password setup, real representative login, draft/reload/submit/print, queued notification evidence, administrator review/print, roles, audits, and null OIDC identity fields.
- No current business workflow requires an OIDC binding, provider, claim, or token. Existing nullable identity fields and the optional blank Keycloak profile remain Phase 12 scaffolding.
- Phase 11 exit gate passed with 263 tests and 1,542 assertions, all policy tests, 136-file Larastan, Composer/npm audits, Composer and default/OIDC Compose validation, production frontend build, changed-file Pint, live health/redirect/Mailpit checks, migration and schedule verification, and whitespace validation clean.
- Repository-wide Pint still reports only the intentionally preserved `single_line_comment_spacing` issue in the user-owned `AdminPanelProvider.php` comment.

### Phase 12: Keycloak OIDC (Completed)

- Provider-neutral Authorization Code flow is implemented behind the application-owned `OidcClient` contract and Facile adapter, with discovery, bounded metadata/JWKS caching, RS256 validation, and optional local backchannel routing for a canonical public issuer.
- Redirect state is one-time session data and includes cryptographically random state, nonce, and PKCE S256 verifier; malformed, missing, cancelled, and replayed callbacks fail closed before unsafe processing.
- ID tokens require valid signature, issuer, audience, expiry, nonce, and algorithm. Multi-audience tokens require the application client as `azp`, and UserInfo must return the same subject.
- Only typed allowlisted claims enter immutable normalized identities. Tokens, authorization codes, client secrets, and raw claims are neither persisted nor audited.
- First login binds a pre-provisioned active authorized user by verified normalized email inside a transaction; subsequent login resolves only by issuer and subject. No account, role, permission, or department is auto-provisioned.
- Local, hybrid, and OIDC-only modes are enforced. OIDC-only local fallback is restricted to named active super administrators with local login enabled and remains rate limited and audited.
- Application and Filament logout responses destroy the Laravel session and use provider end-session discovery when OIDC is available, with safe local fallback.
- Bilingual controlled OIDC failures, role destinations, audit events, existing super-admin binding reset, landing/login entry points, and representative logout are integrated.
- The committed Keycloak realm imports the local client, PKCE policy, group mapper, and deterministic synthetic identities. Browser and container share the public `keycloak.localhost` issuer while `OIDC_INTERNAL_HOST` supplies local server-side routing.
- Protocol tests cover signed token acceptance; invalid issuer, audience, expiry, signature, and unsigned tokens; nonce, PKCE, `azp`, UserInfo subject consistency, typed claims, binding states, replay, modes, emergency access, localization, and logout.
- `docs/authentication.md`, `docs/oidc.md`, and `docs/keycloak-development.md` document setup, security boundaries, rollout, rollback, credential/key rotation, emergency access, and existing-volume credential drift.
- The user approved resetting only the separate local Keycloak database after its historical partial schema blocked Liquibase. The application database was not modified. Keycloak then applied all 148 changesets and imported the committed `orientation` realm successfully.
- The regular Compose Keycloak 26.0.8 service is running on internal and host port `8081`. Host and application discovery return the canonical `http://keycloak.localhost:8081/realms/orientation` issuer.
- Local `.env` now enables `hybrid` mode and OIDC with the committed development client, `OIDC_INTERNAL_HOST=keycloak`, exact callback/logout URIs, typed claim mappings, and the corrected `KEYCLOAK_DB_DATABASE` variable name. No secrets were added to tracked files.
- The running Compose provider passed authorization redirect, state, nonce, PKCE S256, synthetic-user authentication, authorization-code exchange, ID-token validation, UserInfo subject verification, verified-email normalization, and provider-aware application routing checks.
- The MySQL root password exposed to the running container still did not authenticate the database root account; Keycloak database reset succeeded through the scoped Keycloak database user. Reconcile the root credential separately before any operation that requires database-root access.
- Phase 12 exit gate passed with 328 tests and 1,784 assertions, 175-file Larastan, Composer/npm audits, Composer and default/OIDC Compose validation, production frontend build, OIDC route inspection, Blade compilation, live Keycloak protocol verification, and whitespace validation clean.

### Phase 13: Workspace ONE Integration

- Provider-neutral readiness is implemented without introducing a Workspace ONE SDK dependency. Explicit discovery URLs, confidential and public clients, `client_secret_basic`, `client_secret_post`, `client_secret_jwt`, `none`, RS256/RS384/RS512, optional UserInfo, package-supported GET/body UserInfo behavior, and optional provider logout are configurable behind the existing `OidcClient` contract.
- Discovery metadata must match the configured issuer and advertise Authorization Code flow, the selected client-authentication method, selected signing algorithm, optional PKCE S256 metadata, and required UserInfo endpoint. Unsafe or mismatched configurations fail closed before an authorization URL is accepted.
- `php artisan app:check-oidc-provider` performs a non-secret discovery and authorization-capability preflight. It does not authenticate a user and does not replace browser acceptance.
- Keycloak-style and Workspace ONE-style compatibility tests cover supported capability combinations, public PKCE clients, mismatch rejection, optional UserInfo/logout, and ID-token-only identity normalization.
- `docs/workspace-one-staging.md` defines tenant evidence, secret handling, hybrid-mode configuration, local user preparation, browser acceptance, entitlement/session limitations, production promotion, and rollback gates.
- The Nginx Compose health probe now keeps its IPv4 loopback target while sending the trusted `Host: localhost` header, so trusted-host enforcement and container health checks agree.
- Separate implementation-backed operator guides now cover production configuration, troubleshooting, Plesk PHP-FPM/nginx deployment, authentication modes, OIDC provider configuration, and roles/permissions. The README indexes these guides, and the active onboarding guide now reflects operational-recipient confirmations and implemented session administration.
- Real Workspace ONE tenant registration, claim mapping, entitlement and disabled-user denial, MFA/conditional access, session expiry, logout, client-secret rotation, signing-key rotation, and production promotion remain staging-only work and are not declared complete.

The local application and standards-compliant Keycloak OIDC implementation are finished through Phase 12.

## Resume Point

- Phase 12 is complete and Phase 13 provider-readiness preparation is implemented; no Git commit has been created.
- Change Request 001 is implemented and its core workflows have passed user functional acceptance. The latest orientation-header visual refinements await only optional visual confirmation.
- The next acceptance step requires the real Workspace ONE staging tenant: register its client, apply exact metadata and claims, run the preflight, pre-provision controlled local users, and execute `docs/workspace-one-staging.md` before production enablement.
- The current local runtime is in `hybrid` mode with OIDC enabled, Keycloak running, and the realm imported. The provider preflight passes. A post-change live authorization-code run completed provider authentication and reached the expected application denial because no matching synthetic users currently exist in the local application database; no development data was created solely for verification.
- Enabled synthetic Keycloak users are `superadmin@example.test`, `programme.admin@example.test`, `representative@example.test`, and `unprovisioned@example.test`, using the local-only password documented in `docs/keycloak-development.md`; `disabled@example.test` remains intentionally disabled.
- Optional local checks are successful role routing after deliberately pre-provisioning a synthetic user, provider logout, print/responsive review, and external email-client rendering. Replace deployment ownership/escalation placeholders before any shared deployment.
- Operator documentation is complete in `docs/configuration.md`, `docs/troubleshooting.md`, `docs/plesk-deployment.md`, `docs/authentication-modes.md`, `docs/oidc-configuration.md`, and `docs/roles-and-permissions.md`; README links them. Two independent final reviews found no remaining medium/high documentation findings.
- Environment changes should use `php artisan config:clear`. An unqualified `optimize:clear` also flushes the database cache used for rate limits and scheduler locks; deployment documentation uses `optimize:clear --except=cache` only for deliberate bootstrap-cache cleanup. Current direct bootstrap access to `TRUSTED_PROXIES` also means `config:cache` requires that value as a real process environment variable.
- Plesk deployment requires the document root at `public/`, Plesk-managed PHP-FPM/nginx front-controller handling, the matching explicit CLI PHP binary, shared protected `.env` and storage, a supervised database queue worker, and a monitored once-per-minute scheduler. Follow `docs/plesk-deployment.md` rather than the Docker release commands.
- Repository-wide Pint reports only the intentionally preserved `single_line_comment_spacing` issue on `//FilamentInfoWidget::class,` in `app/Providers/Filament/AdminPanelProvider.php`.
- Latest Phase 11 exit gate: 263 tests and 1,542 assertions, 136-file Larastan, dependency audits, frontend build, default/OIDC Compose validation, live health checks, migrations, and schedules passed.
- Latest post-CR_001 gate: 281 tests and 1,650 assertions, 161-file Larastan, dependency audits, frontend build, Compose validation, MySQL migrations, configurable admin routes, and local SlimSelect/SweetAlert2 delivery passed. User functional acceptance of the core workflows is complete.
- Latest Phase 12 gate: 328 tests and 1,784 assertions, 175-file Larastan, dependency audits, frontend build, default/OIDC Compose validation, OIDC route and Blade checks, live Keycloak realm/discovery/code-exchange/token/UserInfo verification, and whitespace validation passed.
- Latest Phase 13 readiness gate: 351 tests and 1,820 assertions, 177-file Larastan, focused Pint, npm audit, production frontend build, Compose validation, live Keycloak capability preflight, live authorization-code unprovisioned-user denial, and whitespace validation passed. Repository-wide Pint retains only the known `AdminPanelProvider.php` comment issue. The current Composer advisory refresh was blocked by unavailable Packagist network access; dependencies and the lock file were unchanged.

## Reference Documents

- `orientation-programme-development-plan-revised.md`
- `phase-2-database-domain-plan.md`
- `phase-3-local-authentication-authorization-plan.md`
- `user-onboarding-guide.md`
- `docs/configuration.md`
- `docs/troubleshooting.md`
- `docs/plesk-deployment.md`
- `docs/authentication-modes.md`
- `docs/oidc-configuration.md`
- `docs/roles-and-permissions.md`

## Common Checks

```bash
docker compose ps
docker compose exec app composer analyse
docker compose exec app composer format:check
docker compose exec app composer audit
docker compose exec app php artisan app:check-oidc-provider
docker compose exec app php artisan route:list --path=admin
```

Database-backed tests may apply migrations to the configured test database. Confirm the test connection before running them.
