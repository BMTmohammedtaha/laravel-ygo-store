# Phase 02 — Authentication and User Management

## Objective

Reuse the starter's Fortify authentication for customers, add a global RBAC layer and admin access
control independent of the starter Teams feature, add store-relevant user fields, and provide a
safe CLI bootstrap for the first administrator — keeping existing auth/settings/teams features and
tests green, with post-login redirects updated per approved O-02/O-05.

## Scope

### In scope

- Migrations: `roles`, `permissions`, `permission_role`, `role_user`; add `users.phone`,
  `users.avatar_path`, `users.is_active` (default true), `users.last_login_at`.
- Models: `Role`, `Permission`; extend `User` with `roles()`, `hasRole()`, `hasPermission()`,
  `isAdmin()`, `assignRole()`, `syncRoles()` (as needed); `is_active`/`last_login_at` casts.
- `RolePermissionSeeder` (roles `admin` + `customer`, permission catalog from DATABASE_DESIGN §4.1,
  admin gets all, customer none; idempotent) and a small `Role::ensure()` helper or provisioner so
  registration/tests never fail if the seeder was not run.
- `Gate::before` (admin role bypass) and user permission checks; `EnsureAdmin` middleware registered
  as alias `admin` (checks `can('admin.access')`), ready for the Phase 04 admin route group.
- `CreateNewUser`: assign `customer` role inside the existing registration transaction; preserve
  personal team creation.
- `UserFactory`: `admin()` state (assigns admin role after create), default customer role assignment
  where safe; existing states (`unverified()`, `withTwoFactor()`) preserved.
- Console command `store:create-admin {email} {--name=}` (interactive name/password when missing;
  password validated via `Password::defaults()`; marks email verified; creates or updates user,
  assigns `admin` role; refuses empty/invalid input; never prints the password).
- Auth pages: store-branded copy/identity using shared `store` props where safe; Fortify features
  (registration, reset, verification, 2FA, passkeys, password confirmation) remain enabled and
  unchanged functionally.
- Approved O-05 redirect change: post-login, registration, 2FA, passkey and email-verification
  responses land on the storefront `/` (intended URL still honored) instead of
  `/{current_team}/dashboard`; update the affected starter redirect assertions. Teams routes,
  dashboard and settings remain available (O-02). Admin landing on `/admin` is switched on in
  Phase 04 when that route exists.
- Tests for RBAC, middleware, command, registration role, admin bypass, guest/customer denials,
  and the updated post-login redirects.

### Out of scope

- Admin UI/pages (Phase 04 onward, including switching the admin landing redirect to `/admin`),
  customer `/account` pages (Phase 08), account deactivation enforcement middleware (Phase 09 —
  `is_active` field is added now), admin user/role management UI (Phase 09), email changes/profile
  UI (Phase 08), removing Teams routes/settings/support.

## Approach

1. Add migrations + models + seeder + `User` methods; write unit tests for role/permission checks.
2. Register permission-aware `Gate::before` behavior in `AppServiceProvider` and the `admin`
   middleware alias in `bootstrap/app.php`; use the alias in the existing admin route group.
3. Update `CreateNewUser` transaction to attach the customer role; keep validation and team creation.
4. Add `store:create-admin` command with hidden Symfony console password prompts; test via Laravel
   Artisan command helpers.
5. Update `UserFactory` for consistent roles; ensure existing tests remain green.
6. Verify with a test-only route registered inside tests; do not add a production probe route.
7. Lightly brand auth pages (title/description/logo text) without touching Fortify endpoints.

## Deliverables

- Migrations, `Role`/`Permission` models, `User` RBAC methods, seeder, middleware, command, factory
  updates, tests.
- `docs/DATABASE_DESIGN.md` / `TECHNICAL_NOTES.md` updated if implementation deviates.

## Dependencies

- Phase 01 (shared props/error handling/settings).

## Risks

- `Gate::before` over-broad if it checks the wrong role name; test customer denial explicitly.
- Factory/seeder ordering in tests (roles table empty under `RefreshDatabase`): use idempotent
  `ensure` helper inside factory/action rather than assuming seeding.
- Existing tests may assume `User` fillable fields/redirects; keep attributes compatible and update
  only the redirect assertions covered by approved O-05.
- Command password handling must not log/echo secrets; validate with production password rules.
- `EnsureAdmin` alone is insufficient for ownership checks later — policies added in later phases.

## Exit Criteria

- The complete existing and new test suite passes (133 tests, 699 assertions; redirect assertions
  updated only for approved O-05).
- Post-login/registration/2FA/passkey/verification redirects land on `/` (or the intended URL);
  Teams routes/dashboard still work.
- RBAC tests pass: admin has all permissions; customer has none; `Gate::before` works; unknown role
  denied; permission checks via `can()`.
- Middleware tests: guest → redirect to login; customer → 403; admin → 200 on a test-registered
  route protected by `admin`; JSON requests get 403 JSON.
- `store:create-admin` creates verified admin and assigns role; re-running for existing user
  updates/assigns without duplicate roles; invalid input fails cleanly.
- New registration assigns `customer` role + personal team (existing registration tests extended).
- `composer ci:check` (or equivalent set) passes; completion report presented.
