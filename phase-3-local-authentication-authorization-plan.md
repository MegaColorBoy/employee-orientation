# Phase 3: Local Authentication and Authorization

## 1. Objective

Implement secure local authentication with Laravel Fortify and enforce role- and permission-based authorization across the application without replacing or redirecting Filament's built-in `/admin/login` flow.

The phase is complete when all three roles can authenticate locally, inactive or local-login-disabled accounts cannot retain protected access, administrators can access only the Filament panel, representatives are directed to their application area, password setup and reset work, and authorization is covered by feature and policy tests.

## 2. Current State

- Fortify is installed and uses the `web` guard, but no application Fortify provider, views, actions, or custom authentication logic exist.
- Fortify views and all optional features are disabled.
- Fortify's configured home path is `/admin`, which is not valid for representatives.
- Filament owns `/admin/login` through `AdminPanelProvider::login()` and currently has no explicit panel access gate.
- The `User` model already contains `username`, `is_active`, `local_login_enabled`, login timestamps, role support, and soft deletion.
- Roles and permissions are defined and seeded through Spatie Permission.
- The authentication mode enums exist, but there is no application authentication configuration or route enforcement.
- No policies, active-user middleware, initial-super-admin command, or authentication feature tests exist.

## 3. Phase Boundary

### Included

- Fortify-backed login by username or email at `/login`.
- Logout at `/logout`.
- Password-forgotten and password-reset flows.
- One-time password setup for provisioned users, using Laravel's password broker tokens.
- Authentication mode and local-login feature-flag configuration.
- Login throttling, session regeneration, active-user checks, and per-user local-login checks.
- Role-based post-login redirects.
- Local-login timestamp and audit-event recording.
- Initial super-administrator Artisan command.
- Filament panel access checks without replacing Filament authentication pages or routes.
- Baseline policies for the six existing domain models.
- Authentication, panel-access, middleware, command, and policy tests.

### Excluded

- Public registration.
- User CRUD and invitation sending, which remain Phase 6 work.
- Representative orientation form behavior, which remains Phase 7 work.
- Filament resources and their UI integration, which begin in Phase 4.
- OIDC routes, identity binding, and provider integration.
- Queued authentication or invitation email operations beyond Laravel's password-reset notification.
- Arabic and RTL authentication screens; Phase 3 will use accessible English views that can be localized later.

## 4. Authentication Architecture

### 4.1 Shared guard, separate entry points

Continue using the existing `web` session guard and `users` provider. Do not add a second user table or guard.

Keep the two login entry points separate:

```text
/login        Fortify-backed application login
/admin/login  Filament's built-in admin login
```

Do not remove `AdminPanelProvider::login()`, replace Filament's login page, or point Filament at the Fortify login route. Sharing the `web` guard allows a valid administrator session created by either entry point to work normally, while panel authorization remains independent.

### 4.2 Local authentication configuration

Add an application-owned authentication configuration containing:

```text
AUTH_MODE=local
LOCAL_LOGIN_ROUTE_ENABLED=true
```

Parse `AUTH_MODE` through `AuthenticationMode` and fail safely for unsupported values. Local routes are available only when the mode and feature flag allow them. The design must remain compatible with later `hybrid` and `oidc` modes without implementing OIDC now.

Update `.env.example` and the local application URL to document Docker's `http://localhost:8080` endpoint.

### 4.3 Fortify provider

Create and register `FortifyServiceProvider` to configure:

- Login, forgot-password, reset-password, and password-setup views.
- A custom `Fortify::authenticateUsing()` callback.
- A named login rate limiter based on normalized login value and IP address.
- Password reset behavior and password validation rules.
- A custom successful-login response that redirects by role.

Enable only Fortify password-reset functionality. Keep registration, email verification, two-factor authentication, and passkeys disabled.

### 4.4 Credential resolution

Use one form field named `login` and resolve users by normalized email or username.

Authentication succeeds only when all conditions are true:

- The user exists and is not soft deleted.
- The supplied password is valid.
- `is_active` is true.
- `local_login_enabled` is true.
- Local authentication is globally available.

Return a generic credential error for all account-specific failures to avoid disclosing whether an account exists, is inactive, or has local login disabled. Preserve Fortify's rate limiting and Laravel's session regeneration behavior.

### 4.5 Role redirects

After successful local authentication:

```text
super_admin              -> /admin
programme_admin          -> /admin
department_representative -> /orientation
unknown/no authorized role -> safe logout and /login with an authorization error
```

Redirects are usability behavior only. Middleware, `canAccessPanel()`, gates, and policies remain the security controls.

### 4.6 Login bookkeeping

After a successful local login:

- Set `last_login_at` and `last_local_login_at` in one update.
- Record an explicit activity event identifying the local authentication method.
- Do not log credentials, password values, reset tokens, session IDs, or request payloads.

## 5. Password Workflows

### 5.1 Password reset

Use Fortify and Laravel's existing `users` password broker and `password_reset_tokens` table.

Provide:

```text
GET  /forgot-password
POST /forgot-password
GET  /reset-password/{token}
POST /reset-password
```

The flow must use generic responses, enforce the broker's expiry and throttle settings, validate password confirmation and strength, hash the new password through the existing model cast, and invalidate the token after use.

### 5.2 Initial password setup

Use the same password broker token infrastructure instead of adding a second plaintext invitation-token column.

Provide application-owned setup endpoints:

```text
GET  /invitation/{token}?email=...
POST /invitation/{token}/password
```

Password setup must verify the broker token, active state, local-login eligibility, and invitation eligibility before changing the password. The endpoint and form will be implemented in Phase 3; token generation, invitation tracking, and sending will be connected to user administration in Phase 6.

Expired, invalid, already-used, disabled-user, and local-login-disabled cases must fail safely. Do not automatically authenticate the user after password setup; redirect them to `/login` so the normal account checks and audit path apply.

## 6. Request Authorization

### 6.1 Active-user middleware

Create `EnsureUserIsActive` middleware for every authenticated application and Filament request.

If the authenticated user is inactive or soft deleted:

- Log out the current guard.
- Invalidate the session and regenerate the CSRF token.
- Redirect browser requests to the appropriate login page with a generic message.
- Return an authentication error for non-browser requests.

This check must run on every protected request, not only during login.

### 6.2 Local-login availability

Create a focused local-login check used by Fortify authentication and password workflows. It evaluates:

- `AUTH_MODE`.
- `LOCAL_LOGIN_ROUTE_ENABLED`.
- The resolved user's `local_login_enabled` flag where applicable.

When local login routes are globally disabled, expose no usable local authentication workflow. Use a consistent not-found or unavailable response without leaking account state.

### 6.3 Representative route placeholder

Add an authenticated `/orientation` placeholder page so the representative redirect has a valid destination before Phase 7. Protect it with:

- `auth`.
- Active-user middleware.
- `submit_department_orientation_session` permission.

Do not implement the orientation form in this phase.

## 7. Filament Isolation and Access

Filament must retain its current panel provider, route prefix, built-in login page, and authentication middleware.

Implement `FilamentUser::canAccessPanel()` on `User` with these requirements:

- The panel is the `admin` panel.
- The user is active and not soft deleted.
- The user has `access_admin_panel` permission.

Add active-user middleware to Filament's authenticated middleware stack. Do not add Fortify route middleware to Filament and do not replace Filament's login response.

Expected behavior:

| User | `/admin/login` | Authenticated `/admin` access |
|---|---:|---:|
| Guest | Available | Redirect to Filament login |
| Active super admin | Available | Allowed |
| Active programme admin | Available | Allowed |
| Representative | Available | Denied |
| Inactive administrator | Available | Denied and session cleared |
| Administrator without permission | Available | Denied |

This intentionally preserves Filament's authentication user experience while adding the authorization that the panel currently lacks.

## 8. Policies

Create policies for:

```text
DepartmentPolicy
SessionDurationPolicy
DeliveryMethodPolicy
OrientationProgrammePolicy
OrientationSessionPolicy
UserPolicy
```

Use `PermissionName` values rather than duplicated permission strings. Rely on Laravel policy auto-discovery unless explicit registration is required by tests.

### 8.1 Baseline permission mapping

| Model | Administrative permission |
|---|---|
| Department | `manage_departments` |
| SessionDuration | `manage_reference_data` |
| DeliveryMethod | `manage_reference_data` |
| OrientationProgramme | `manage_programmes` |
| User | `manage_users` |
| OrientationSession administration | `view_all_orientation_sessions`, `reopen_orientation_sessions`, `export_orientation_sessions` |
| Representative session access | `submit_department_orientation_session` plus same-department ownership |

### 8.2 Record-level rules

- Representatives may view and modify only their own department's orientation session.
- Representatives cannot modify submitted sessions or change department ownership.
- Reopen and export checks use their dedicated permissions.
- Programme administrators cannot manage super administrators or assign the `super_admin` role.
- Only super administrators may perform super-administrator lifecycle operations or reset OIDC bindings.
- Last-active-super-administrator protection belongs in `UserPolicy` and the later user mutation action; Phase 3 tests the policy decision, while Phase 6 implements the mutation UI and transaction.
- Add a deliberate, tested `Gate::before` super-admin bypass only if policy methods otherwise become repetitive. Custom safety rules concerning super-admin accounts must not be bypassed.

Policies should expose standard methods (`viewAny`, `view`, `create`, `update`, `delete`, `restore`, and `forceDelete`) and applicable custom methods (`submit`, `reopen`, `export`, `sendInvitation`, `assignRole`, and `resetOidcBinding`). Methods for later-phase workflows may be present and tested without adding those workflows now.

## 9. Initial Super Administrator

Create an idempotent, non-interactive-capable Artisan command, for example:

```text
php artisan app:create-super-admin
```

The command should:

- Accept name, email, username, and password through secure prompts or explicit deployment options.
- Never contain or print a default password.
- Validate unique normalized email and username values.
- Require a strong confirmed password when interactive.
- Create an active user with local login enabled.
- Assign the seeded `super_admin` role.
- Fail clearly if roles and permissions have not been seeded.
- Refuse to silently overwrite an existing account.

Tests must invoke the command with options so they do not depend on interactive input.

## 10. Views and Validation

Create a small shared guest layout and English authentication views for:

- Login.
- Forgot password.
- Reset password.
- Password setup.

Requirements:

- Accessible labels and validation summaries.
- CSRF protection.
- Password-manager-compatible field names and autocomplete attributes.
- Generic authentication failure messages.
- No public registration links.
- A clearly separate link to the administrative login where appropriate, without redirecting `/admin/login` through Fortify.

## 11. Implementation Sequence

1. Add authentication configuration and environment examples.
2. Create and register the Fortify provider.
3. Add login request handling, account checks, rate limiting, role redirect response, and login bookkeeping.
4. Add the authentication views and enable only the required Fortify routes.
5. Add password setup endpoints backed by the password broker.
6. Add active-user and local-authentication middleware/configuration checks.
7. Add the protected `/orientation` placeholder.
8. Implement `FilamentUser::canAccessPanel()` and add active-user middleware to the panel without changing Filament login ownership.
9. Create the six policies and authorization rules.
10. Add the initial-super-administrator command.
11. Add focused tests, then run formatting, static analysis, and the full test suite.
12. Update `PROJECT_CONTEXT.md` only after the exit gate is verified.

## 12. Test Plan

### 12.1 Fortify routes and login

- `/login` renders while local authentication is enabled.
- Public registration remains unavailable.
- Valid email and password authenticate.
- Valid username and password authenticate.
- Login matching is normalized as intended.
- Invalid credentials return a generic error.
- Inactive, soft-deleted, and local-login-disabled users cannot authenticate.
- Login is rate limited by normalized login and IP.
- Successful login regenerates the session.
- Successful login updates both local-login timestamps and records a safe audit event.
- Logout invalidates the authenticated session.

### 12.2 Redirects

- Super administrators redirect to `/admin`.
- Programme administrators redirect to `/admin`.
- Representatives redirect to `/orientation`.
- Users without an authorized role do not receive protected access.

### 12.3 Password reset and setup

- Reset links can be requested without account enumeration.
- Valid reset tokens change the password.
- Invalid and expired tokens are rejected.
- Tokens cannot be reused.
- Password confirmation and strength rules are enforced.
- Valid invitation/setup tokens set a password for an eligible user.
- Setup rejects inactive and local-login-disabled users.
- Setup does not bypass the normal login flow.

### 12.4 Persistent account enforcement

- An authenticated user disabled after login is logged out on the next protected request.
- A representative with the required permission can reach `/orientation`.
- A user without the permission receives `403`.
- Globally disabled local routes are unavailable.

### 12.5 Filament regression and access

- `/admin/login` remains available and is still served by Filament.
- Existing Filament login behavior remains functional for authorized administrators.
- Active super and programme administrators can enter `/admin`.
- Representatives cannot enter `/admin`, including when already authenticated through Fortify.
- Inactive administrators cannot retain panel access.
- Possessing an admin role without `access_admin_panel` does not grant panel access.
- Fortify's `/login` route does not replace or shadow `/admin/login`.

### 12.6 Policies and command

- Test each role against every meaningful policy action.
- Test representative same-department and cross-department session access.
- Test dedicated reopen and export permissions.
- Test restrictions around super-administrator management and role assignment.
- Test creation of the initial super administrator and refusal to overwrite an existing user.

## 13. Verification Commands

Run inside Docker:

```bash
docker compose exec app php artisan route:list
docker compose exec app php artisan test
docker compose exec app composer analyse
docker compose exec app composer format:check
```

Also verify manually:

```text
http://localhost:8080/login
http://localhost:8080/admin/login
http://localhost:8080/forgot-password
```

Do not run `migrate:fresh` against the development database. Tests should continue using the configured isolated test database.

## 14. Exit Gate

Phase 3 is complete only when:

- All three roles authenticate locally by username or email.
- Password setup and reset are verified.
- Inactive and local-login-disabled users are rejected and cannot retain sessions.
- Role redirects resolve to valid, authorized destinations.
- Filament's built-in admin login remains intact.
- Only users with `access_admin_panel` can enter Filament.
- Policies enforce role, permission, and record-level boundaries.
- The initial super administrator can be created without a committed default password.
- Authentication, panel, middleware, command, and policy tests pass.
- Pint and Larastan pass.
