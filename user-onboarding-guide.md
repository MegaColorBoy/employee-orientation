# User Onboarding Guide

## 1. Purpose

This guide explains how to create and onboard local users for each application role, what email is generated, and where each user is directed after authentication.

## 2. Local Services

| Service | URL |
|---|---|
| Application login | <http://localhost:8080/login> |
| Filament admin login | <http://localhost:8080/admin/login> by default |
| User administration | <http://localhost:8080/admin/users> by default |
| Mailpit | <http://localhost:8025> |

The Docker queue worker must be running for invitation emails to reach Mailpit:

```bash
docker compose ps queue mailpit
```

## 3. Role Matrix

| Role | Who may create it | Department required | Destination after local login |
|---|---|---:|---|
| `super_admin` | Existing super administrator | No | `/admin` |
| `programme_admin` | Super administrator | No | `/admin` |
| `department_representative` | Super or programme administrator | Yes | `/orientation` |

Programme administrators can see and manage department representatives only. They cannot create, edit, disable, or invite super administrators or other programme administrators.

## 4. Common Creation Flow

1. Sign in at the configured Filament administration path (`/admin/login` by default).
2. Open **Users**.
3. Select **New user**.
4. Enter the user's name, username, and email address.
5. Select the permitted role.
6. Select a department when the role is `department_representative`.
7. Keep **Active** and **Local login enabled** on.
8. Generate a temporary password or enter one manually.
9. Record and transfer a generated temporary password securely if it will be used before invitation acceptance.
10. Save the user.
11. Select **Send invitation** from the user table, view page, or edit page.
12. Confirm the action.

Saving a user does not send email automatically. **Send invitation** is a separate deliberate action.

## 5. Invitation Email Flow

When an administrator selects **Send invitation**, the application:

1. Verifies the administrator may manage the target user.
2. Verifies the user is active and local login is enabled.
3. Verifies representatives have a department.
4. Generates a Laravel password-broker token.
5. Records the first invitation time in `invited_at`.
6. Records the latest queue time in `invitation_sent_at`.
7. Queues the user invitation after the database transaction commits.
8. Queues a separate token-free confirmation to each active configured operational recipient.
9. Records an audit event without storing the token or setup URL.

Mailpit displays the user message and one confirmation for each active operational recipient. If no operational recipient is configured, only the user message is queued.

| Recipient | Content |
|---|---|
| New user | Role, department, current programme details when available, setup link, login link, expiry, and administrator contact |
| Operational recipient | Target user, role, and queue timestamp; no setup token or setup URL |

The user follows **Set your password**, chooses a password, and is redirected to the application login. Acceptance records `invitation_accepted_at`. The setup link cannot be reused afterward.

## 6. Resending an Invitation

Use **Resend invitation** only while the invitation is pending.

Resending:

- Preserves the original `invited_at` timestamp.
- Updates `invitation_sent_at`.
- Replaces the previous password-broker token.
- Invalidates the previous setup link.
- Queues a new user email and token-free operational-recipient confirmations.
- Records a `user_invitation_requeued` audit event.

After invitation acceptance, resend is hidden. The normal **Forgot password** flow should be used for future password recovery.

## 7. Super Administrator Onboarding

### First super administrator

Create the first super administrator with the secure Artisan command:

```bash
docker compose exec app php artisan app:create-super-admin
```

The command prompts for credentials and does not contain or display a permanent default password.

### Additional super administrators

1. Sign in as an existing super administrator.
2. Create the user through **Users**.
3. Assign `super_admin`.
4. Generate a temporary password.
5. Save and send the invitation.
6. Confirm the user email and configured operational-recipient confirmations in Mailpit.

Expected access:

- Filament admin panel.
- User and role administration.
- Reference data and programme administration.
- All seeded application permissions.

Safety behavior:

- The last active super administrator cannot be disabled, deleted, or demoted.
- Users cannot change their own role or account state through the user resource.

## 8. Programme Administrator Onboarding

1. Sign in as a super administrator.
2. Create a user and assign `programme_admin`.
3. Do not assign a department unless future requirements explicitly require one.
4. Generate a temporary password.
5. Save and send the invitation.
6. Confirm the invitation and any configured operational-recipient confirmations in Mailpit.
7. Have the user set a password and sign in at `/admin/login`.

Expected access:

- Filament admin panel.
- Department representatives.
- Departments, durations, delivery methods, and programmes.
- Orientation-session monitoring, detail, reopen, print, and export workflows.

Restrictions:

- Cannot see or manage super administrators.
- Cannot see or manage other programme administrators.
- Cannot assign administrator roles.
- Cannot reset OIDC bindings.

## 9. Department Representative Onboarding

1. Sign in as a super administrator or programme administrator.
2. Create a user and assign `department_representative`.
3. Select the representative's department.
4. Generate a temporary password.
5. Keep the account active and local login enabled.
6. Save and send the invitation.
7. Confirm the invitation and any configured operational-recipient confirmations in Mailpit.
8. Have the user open the setup link and choose a password.
9. Have the user sign in at `/login` with username or email.

Expected access:

- Redirect to `/orientation` after login.
- Access only to the representative's assigned department workflow.
- No Filament admin-panel access.

The representative can open `/orientation`, switch between English and Arabic, save incomplete drafts, and submit the completed session for the assigned department while the programme submission window is active. Submitted sessions become read-only, remain available after programme closure, and can be printed from the representative workspace.

## 10. Account Access Actions

The user table, view page, and edit page provide confirmed actions:

| Action | Effect |
|---|---|
| Activate | Allows the account to use protected application areas |
| Deactivate | Logs the user out on the next protected request and blocks login |
| Enable local login | Allows username/email and password authentication |
| Disable local login | Blocks future local authentication |
| Reset OIDC binding | Clears issuer and subject; super administrator only |

These state fields are read-only on the edit form. Changes must use the confirmed actions so authorization and audit behavior cannot be bypassed.

For OIDC onboarding, create and authorize the local account before first organization sign-in. Use the canonical provider-verified email; matching trims and compares email case-insensitively. OIDC never creates an account or imports a role or department. The first successful sign-in creates the issuer/subject binding; later email changes do not replace that stable identity. Use reset binding only after an approved identity replacement investigation.

In `oidc` mode, local credential access is restricted to named super administrators with local login enabled. Programme administrators and representatives cannot use local fallback even if they retain a password.

## 11. Mailpit Verification

1. Open <http://localhost:8025>.
2. Send an invitation from Filament.
3. Confirm a user invitation appears.
4. Confirm one token-free queue-confirmation message appears for each active operational recipient.
5. Open the user invitation and follow the setup button.
6. Complete password setup.
7. Confirm the user can sign in at the expected route.

If messages do not appear, check:

```bash
docker compose ps queue mailpit
docker compose logs --tail=100 queue
docker compose exec app php artisan queue:failed
```

## 12. Expected Audit Events

The onboarding workflow records events such as:

```text
user_created
user_updated
user_role_changed
user_invitation_queued
user_invitation_requeued
user_invitation_accepted
user_activated
user_deactivated
user_local_login_enabled
user_local_login_disabled
user_oidc_binding_reset
oidc_binding_created
oidc_login
user_deleted
```

Passwords, invitation tokens, setup URLs, and raw OIDC identifiers are not stored in activity properties.
