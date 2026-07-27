# Authentication Modes

This guide explains the runtime authentication choices. Every successful login creates the same Laravel `web`-guard session. The identity provider proves identity; Laravel remains authoritative for account state, roles, permissions, departments, and policies.

## Controls

Three environment variables control authentication:

```dotenv
AUTH_MODE=local
LOCAL_LOGIN_ROUTE_ENABLED=true
OIDC_ENABLED=false
```

`AUTH_MODE` accepts only `local`, `hybrid`, or `oidc`. Any other value fails closed.

| Mode | Local credentials | OIDC | Intended use |
|---|---|---|---|
| `local` | Eligible active users | Disabled | Initial setup, local development, or provider rollback |
| `hybrid` | Eligible active users | Enabled when fully configured | Staging and controlled rollout |
| `oidc` | Eligible super administrators only | Enabled when fully configured | Approved provider-first operation with emergency access |

`OIDC_ENABLED=true` does not override `AUTH_MODE=local`. OIDC is available only in `hybrid` or `oidc` mode with complete valid provider configuration.

`LOCAL_LOGIN_ROUTE_ENABLED=false` disables all credential-based login, including emergency super-administrator access, password setup, and password reset. Do not disable it until the provider rollout and emergency-access policy have been approved.

## Local Mode

Recommended baseline:

```dotenv
AUTH_MODE=local
LOCAL_LOGIN_ROUTE_ENABLED=true
OIDC_ENABLED=false
```

Users may sign in with their username or email when all of these conditions are true:

- The account exists and is not soft deleted.
- `is_active` is enabled.
- `local_login_enabled` is enabled.
- The user supplies the correct password.

The application login is `/login`. The Filament login uses the normalized administration prefix plus `/login`, and defaults to `/admin/login`.

## Hybrid Mode

Recommended Workspace ONE staging and rollout baseline:

```dotenv
AUTH_MODE=hybrid
LOCAL_LOGIN_ROUTE_ENABLED=true
OIDC_ENABLED=true
```

Eligible users can use either local credentials or OIDC. When OIDC is available, the landing-page portal links initiate OIDC. The direct local login routes remain available.

Use hybrid mode to:

- Validate provider discovery, claims, binding, MFA, conditional access, and logout.
- Confirm each role reaches the correct workspace.
- Test provider outage and rollback procedures.
- Preserve local access while users complete OIDC acceptance.

## OIDC Mode

Provider-first baseline:

```dotenv
AUTH_MODE=oidc
LOCAL_LOGIN_ROUTE_ENABLED=true
OIDC_ENABLED=true
```

Ordinary users cannot authenticate with local credentials, even if they still have passwords and `local_login_enabled=true`. Local credentials remain usable only by active, non-deleted users holding the `super_admin` role with local login enabled.

There is no separate emergency URL or emergency-account flag. Emergency administrators use the normal `/login` or Filament login route. Restrict these routes at the reverse proxy if the approved operating model requires network-limited emergency access.

`oidc` mode also prevents ordinary users from using local invitation password setup and password reset. Complete or deliberately retire those workflows before switching modes.

## Login Destinations

| Role | Destination |
|---|---|
| `super_admin` | Filament panel, default `/admin` |
| `programme_admin` | Filament panel, default `/admin` |
| `department_representative` | `/orientation` |
| No recognized role | Login denied |

The same destination rules apply to local and OIDC login.

## Session Behavior

- Successful login regenerates the Laravel session ID.
- Protected requests reject inactive or deleted users.
- Disabling `local_login_enabled` does not immediately terminate an existing session.
- Existing sessions are not continuously checked against provider entitlement or provider account state.
- Application logout destroys the Laravel session even when provider logout is unavailable. The dedicated OIDC logout endpoint may resolve the provider logout URL before invalidating the local session.
- When OIDC is available, standard and Filament logout may also redirect to the provider logout endpoint.

If immediate provider-driven revocation is required, define and approve a separate forced-reauthentication, webhook, or introspection design.

## Mode Changes

After changing authentication environment values, run:

```bash
php artisan config:clear
```

When enabling OIDC, also run:

```bash
php artisan app:check-oidc-provider
php artisan route:list --path=auth/oidc
```

Mode change checklist:

1. Confirm at least one named super administrator has a known strong local password.
2. Confirm that account is active, not deleted, locally enabled, and can access the panel.
3. Record the change owner and rollback decision-maker.
4. Clear cached configuration.
5. Test representative and administrator login destinations.
6. Test local emergency login.
7. Monitor controlled authentication failures and provider availability.

Rollback from provider login by restoring `AUTH_MODE=hybrid` or `local`, confirming intended users have local login enabled, and clearing cached configuration.

See `docs/oidc-configuration.md` for provider setup and `docs/roles-and-permissions.md` for authorization boundaries.
