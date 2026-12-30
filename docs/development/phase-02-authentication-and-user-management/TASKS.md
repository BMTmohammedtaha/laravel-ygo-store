# Phase 02 — Tasks

Status: Implementation complete; automated acceptance checks pass. Browser smoke checks remain pending.
Legend: `[x]` complete · `[ ]` pending · `[~]` in progress · `[-]` deferred.

## A. Database & models

- [x] `create_roles_and_permissions_tables` already exists from the earlier catalog foundation
- [x] Migration `add_store_fields_to_users_table` (phone nullable, avatar_path nullable,
      is_active default true, last_login_at nullable)
- [x] `Role` model (fillable, `permissions()` belongsToMany, `users()` belongsToMany, constants/helpers)
- [x] `Permission` model (fillable, `roles()` belongsToMany)
- [x] Extend `User`: `roles()`, `hasRole()`, `hasAnyRole()`, `hasPermission()`, `isAdmin()`,
      `assignRole()`, `removeRole()`, `syncRoles()`; casts for `is_active`, `last_login_at`
- [x] Role/permission provisioner (`RoleProvisioner`) for idempotent creation

## B. Seeding & factories

- [x] `RolePermissionSeeder`: permission catalog (20 permissions), `admin` + `customer` system roles,
      admin mapped to all permissions, customer none
- [x] Call `RolePermissionSeeder` from `DatabaseSeeder` (idempotent; no demo credentials)
- [x] `UserFactory`: `admin()` state; ensure customer role attachment safe without pre-seeding;
      keep `unverified()` / `withTwoFactor()` states

## C. Authorization wiring

- [x] `Gate::before` for `admin` role (returns true; otherwise evaluates catalog permissions)
- [x] `EnsureAdmin` middleware: requires authenticated user with `admin.access` permission; abort 403
- [x] Register middleware alias `admin` in `bootstrap/app.php`
- [x] Record that store admin is global (not team-scoped); no `team_id` on store data
- [x] Feature tests for Gate/permissions/middleware (test-registered route only; no production probe route)

## D. Registration, profile fields & admin bootstrap

- [x] `CreateNewUser`: assign `customer` role in same DB transaction as user + personal team
- [x] Keep Fortify features/rate limiters intact; update post-login/registration/2FA/passkey/
      email-verification redirects to storefront `/` per approved O-05 (intended URL honored) and
      update affected redirect tests; Teams routes/dashboard stay available (O-02)
- [x] `store:create-admin {email} {--name=}` command (prompt for name/password if missing;
      `Password::defaults()` validation; verified email; create/update; assign admin; no password output)
- [x] Test command create/update/validation/no-duplicate-role behavior
- [-] Defer admin creation activity logging until the Phase 04 `activity_logs` table exists

## E. Auth UI branding (minimal, non-breaking)

- [x] Auth layout/pages use store name/shared `store.name` for title/brand copy where safe
- [x] Keep login/register/forgot/reset/verify/confirm/2FA/passkeys flows and Fortify feature configuration intact

## F. Verification & docs

- [x] All existing auth/settings/teams/dashboard tests pass (redirect assertions updated only for
      approved O-05)
- [x] New RBAC/command/middleware/registration tests pass
- [x] `composer lint:check`, `composer types:check`, `composer test`, frontend checks pass
- [x] Update `TECHNICAL_NOTES.md`, `TESTING.md`, `PROGRESS.md`; completion report; wait for approval
