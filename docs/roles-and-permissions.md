# Roles And Permissions

Laravel roles, permissions, account state, departments, and policies are authoritative. OIDC provider groups and assignments do not grant application permissions.

## Roles

The application defines exactly three roles:

```text
super_admin
programme_admin
department_representative
```

Roles and permissions are seeded idempotently with:

```bash
php artisan db:seed --class=RoleAndPermissionSeeder --force
```

Normal fresh deployment uses `php artisan migrate --force --seed` instead. Seeding does not create a user or default password.

## Permission Matrix

| Permission | Super administrator | Programme administrator | Department representative |
|---|---:|---:|---:|
| Access administration panel | Yes | Yes | No |
| Manage users | Yes | Yes | No |
| Manage departments | Yes | Yes | No |
| Manage reference data | Yes | Yes | No |
| Manage programmes | Yes | Yes | No |
| View all orientation sessions | Yes | Yes | No |
| Reopen orientation sessions | Yes | Yes | No |
| Export orientation sessions | Yes | Yes | No |
| Manage OIDC bindings | Yes | No | No |
| Manage operational recipients | Yes | No | No |
| Submit department orientation session | Seeded permission only | No | Yes |

Policies add record- and state-specific restrictions beyond this matrix.

Although `super_admin` receives every seeded permission, normal administrator forms do not assign administrators to departments. Session submission requires a department, so representatives are the supported users of the submission workflow.

## Super Administrator

Super administrators receive every defined permission. They can:

- Manage all user role types.
- Manage operational recipients.
- Reset OIDC bindings after an approved identity replacement.
- Delete or restore orientation sessions where policy permits.
- Access every programme, reference-data, monitoring, print, and export function.

Create the first account interactively:

```bash
php artisan app:create-super-admin
```

The command requires seeded roles and permissions and refuses to overwrite an existing user. Avoid passing `--password` on a shared command line because shell history and process listings may expose it.

The application prevents deleting, deactivating, or demoting the last active super administrator. This safeguard counts active role holders; it does not prove that the surviving administrator has local login enabled or a known working emergency password. Operations must verify that separately.

## Programme Administrator

Programme administrators can manage programmes, departments, reference data, representatives, orientation sessions, reports, reopen actions, and exports.

User-management restrictions are policy-enforced:

- They see and manage department representatives only.
- They cannot create or modify super administrators or programme administrators.
- They cannot reset OIDC bindings.
- They cannot manage operational recipients.

## Department Representative

Representatives use `/orientation` and can work only with their assigned department.

They can:

- Create or update their department's draft during an active submission window.
- Submit their department's complete session.
- View and print their department's submitted session.

They cannot access Filament administration or another department's records. Ownership is based on department assignment, not on which individual representative originally created the record.

A representative must have a department before the account is operational.

## User Administration Safeguards

Administrators cannot use the user-management resource to:

- Edit their own account.
- Change their own role.
- Activate or deactivate themselves.
- Change their own local-login flag.
- Send themselves an invitation.
- Reset their own OIDC binding.

Inactive and deleted users are rejected from protected requests. Disabling local login prevents future credential login but does not immediately terminate an existing session.

## OIDC Provisioning

OIDC never creates local users or imports provider groups as roles. Before first OIDC login:

1. Create the local account.
2. Assign the approved role.
3. Assign a department for representatives.
4. Confirm active state.
5. Use the canonical provider email.

First login binds the validated provider issuer and subject. Subsequent authentication resolves that binding and does not modify the local role, department, name, username, or email.

Only a super administrator can reset a binding. Treat reset as an identity-security operation and verify the replacement identity before allowing another first-binding login.

## Operational Recipients

Operational recipients are not an application role. They are configured email destinations for submission notifications and token-free invitation confirmations. Only super administrators may manage them.

Administrator role membership does not automatically make a user an operational email recipient.

## Login Destinations

| Role | Default destination |
|---|---|
| `super_admin` | `/admin` |
| `programme_admin` | `/admin` |
| `department_representative` | `/orientation` |

The administration prefix follows `ADMIN_PANEL_PATH`.

See `docs/authentication-modes.md` for login eligibility and `user-onboarding-guide.md` for user operating procedures.
