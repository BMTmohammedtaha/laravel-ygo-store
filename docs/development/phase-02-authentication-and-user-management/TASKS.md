# Phase 02 — Tasks

Status: Not started (blocked by Phase 01 approval).
Legend: `[x]` complete · `[ ]` pending · `[~]` in progress · `[-]` deferred.

## A. Database & models

- [ ] Migration `create_roles_and_permissions_tables` (roles, permissions, permission_role, role_user)
- [ ] Migration `add_store_fields_to_users_table` (phone nullable, avatar_path nullable,
      is_active default true, last_login_at nullable)
- [ ] `Role` model (fillable, `permissions()` belongsToMany, `users()` belongsToMany, constants/helpers)
- [ ] `Permission` model (fillable, `roles()` belongsToMany)
- [ ] Extend `User`: `roles()`, `hasRole()`, `hasAnyRole()`, `hasPermission()`, `isAdmin()`,
      `assignRole()`, `removeRole()`, `syncRoles()`; casts for `is_active`, `last_login_at`
- [ ] Role/permission provisioner (`RoleProvisioner` or `Role::ensure`) for idempotent creation

## B. Seeding & factories

- [ ] `RolePermissionSeeder`: permission catalog (20 permissions), `admin` + `customer` system roles,
      admin mapped to all permissions, customer none
- [ ] Call `RolePermissionSeeder` from `DatabaseSeeder` (idempotent; no demo credentials)
- [ ] `UserFactory`: `admin()` state; ensure customer role attachment safe without pre-seeding;
      keep `unverified()` / `withTwoFactor()` states

## C. Authorization wiring

- [ ] `Gate::before` for `admin` role (returns true; otherwise null)
- [ ] `EnsureAdmin` middleware: requires authenticated user with `admin.access` permission; abort 403
- [ ] Register middleware alias `admin` in `bootstrap/app.php`
- [ ] Decide/record that store admin is global (not team-scoped); no `team_id` on store data
- [ ] Unit/feature tests for Gate/permissions/middleware (test-registered route only; no production probe route)

## D. Registration, profile fields & admin bootstrap

- [ ] `CreateNewUser`: assign `customer` role in same DB transaction as user + personal team
- [ ] Keep Fortify features/rate limiters intact; update post-login/registration/2FA/passkey/
      email-verification redirects to storefront `/` per approved O-05 (intended URL honored) and
      update affected redirect tests; Teams routes/dashboard stay available (O-02)
- [ ] `store:create-admin {email} {--name=}` command (prompt for name/password if missing;
      `Password::defaults()` validation; verified email; create/update; assign admin; no password output)
- [ ] Test command create/update/validation/no-duplicate-role behavior
- [ ] Optionally log admin creation event (`activity_logs` table arrives Phase 04; skip until then)

## E. Auth UI branding (minimal, non-breaking)

- [ ] Auth layout/pages use store name/shared `store.name` for title/brand copy where safe
- [ ] Verify login/register/forgot/reset/verify/confirm/2FA/passkeys flows untouched functionally

## F. Verification & docs

- [ ] All existing auth/settings/teams/dashboard tests pass (redirect assertions updated only for
      approved O-05)
- [ ] New RBAC/command/middleware/registration tests pass
- [ ] `composer lint:check`, `composer types:check`, `composer test`, frontend checks pass
- [ ] Update `TECHNICAL_NOTES.md`, `TESTING.md`, `PROGRESS.md`; completion report; wait for approval
