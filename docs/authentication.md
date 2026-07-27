# Authentication Modes

The application uses Laravel's `web` guard for every authenticated session. The identity provider authenticates the person; local roles, permissions, account state, panel access, department ownership, and policies remain authoritative for application access.

## Modes

| `AUTH_MODE` | Local credentials | OIDC |
|---|---|---|
| `local` | Active users with local login enabled | Disabled |
| `hybrid` | Active users with local login enabled | Enabled when fully configured |
| `oidc` | Named active super administrators with local login enabled only | Enabled when fully configured |

An unknown mode fails closed. `LOCAL_LOGIN_ROUTE_ENABLED=false` disables every credential login, including emergency access. `OIDC_ENABLED=true` alone is insufficient: OIDC also requires `hybrid` or `oidc` mode and complete provider configuration.

## OIDC Access

OIDC never provisions a user, role, permission, or department. Before first sign-in, an administrator must create an active local user with the canonical organization email and assign the approved application role and department. Matching trims and compares email case-insensitively. First sign-in requires a verified email and binds the local user to the validated issuer and subject. Later sign-ins resolve only by issuer and subject.

Only a super administrator can reset a binding. A reset is appropriate after an approved provider identity replacement, not for routine email changes. Binding creation and reset are audited without raw identity values.

## Emergency Access

OIDC-only mode permits local credentials only for named super administrators that are active, have `local_login_enabled`, and have the panel permission supplied by the role. Each account must have a unique strong password. Never share an emergency account.

Every emergency credential use creates a `local_login` audit event and is rate limited. Restrict the local login route by network at the reverse proxy where feasible. After use, review the event, investigate the OIDC outage, rotate the password, and record the incident owner and outcome.

## Rollout

1. Configure and test OIDC in `hybrid` mode.
2. Pre-provision users and confirm each role's destination and authorization boundaries.
3. Disable local login per user after successful OIDC acceptance, retaining named emergency super administrators.
4. Change to `oidc` only after provider availability, logout, backup, monitoring, and rollback checks pass.
5. To roll back provider login, restore `AUTH_MODE=hybrid` or `local`, clear configuration cache, and confirm approved users' local-login flags before communicating fallback access.

See `docs/authentication-modes.md` for the complete operator guide, `docs/oidc-configuration.md` for provider setup, `docs/oidc.md` for protocol controls, and `docs/keycloak-development.md` for the local provider.
