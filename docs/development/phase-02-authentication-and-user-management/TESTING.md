# Phase 02 — Testing & Acceptance

## Automated Tests

**Automated result: pass.** `composer test` passes 133 tests and 699 assertions. Frontend typecheck,
lint, and build also pass. Manual browser smoke checks were not run.

| Check | Result |
|---|---|
| `composer lint:check` | Pass |
| `composer types:check` | Pass — 0 errors |
| `composer test` | Pass — 133 tests, 699 assertions |
| `npm run types:check` | Pass |
| `npm run check` | Pass — 106 files formatted, 100 linted |
| `npm run build` | Pass — optional `fontaine` notice and large app chunk warning |

### RBAC (Unit/Feature)

- Role/permission seeder: creates 2 system roles, 20 permissions, admin has all, customer has none;
  idempotent on re-run.
- `User::hasRole`, `hasPermission`, `assignRole`, `syncRoles`, `isAdmin` behavior.
- `Gate::before`: admin can arbitrary ability; customer cannot `admin.access`; customer with a
  directly assigned permission can that ability.
- Provisioner `ensure()` works without prior seeding (fresh `RefreshDatabase`).

### Admin middleware (Feature, test-registered route)

- Guest accessing `auth + admin` route redirects to login.
- Authenticated customer receives 403 (HTML error page for HTML; JSON 403 for `Accept: application/json`).
- Authenticated admin receives 200.
- The test route isolates `auth + admin`; the production admin group also requires `verified`.

### Registration & command

- Registration creates user, personal team (existing behavior) and assigns `customer` role; no admin
  permissions; existing registration tests still pass.
- `store:create-admin` creates a verified admin with admin role (Symfony console prompts asserted
  through Laravel's command test helpers); rerun for an existing user assigns role without duplicate pivots.
- Invalid email fails validation; password failing `Password::defaults()` is rejected; output does
  not contain the password.

### Regression

- All existing tests pass (auth, settings, teams, dashboard, example) — especially Fortify login,
  2FA, passkeys, email verification, password reset/confirmation; redirect assertions updated for
  approved O-05 (storefront landing) and tested for intended-URL preservation.
- Teams routes, settings, invitations and dashboard still return 200 for members (O-02).

## Acceptance Criteria

1. Admin routes can be protected with `admin` middleware; guests redirected, customers get 403,
   admins allowed; only `can:admin.access` controls access (no team role involved).
2. `admin` and `customer` roles + permission catalog exist and are seeded idempotently.
3. New registrations receive the `customer` role; admin login/bootstrap works via
   `store:create-admin`; no default/hardcoded admin credentials exist anywhere.
4. `users` has `phone`, `avatar_path`, `is_active` (default true), `last_login_at` columns with
   correct casts; existing user behavior unchanged.
5. Existing Fortify features and all starter tests remain green (redirect assertions updated only
   per approved O-05; Teams functionality preserved per O-02).
6. No production placeholder admin/account pages or dead links added.
7. `composer lint:check`, `composer types:check`, `composer test`, `npm run types:check`,
   `npm run check`, `npm run build` pass.

## Manual Checks

- Register a new account → redirected to storefront `/` (approved O-05); inspect DB: customer role
  pivot exists and personal team exists. Log in → storefront; team dashboard remains reachable.
- Run `php artisan store:create-admin owner@example.com` → follow prompts → log in → confirm access
  to a test-protected route (or wait for Phase 04 admin dashboard; no production probe route).
- 2FA challenge/response fallback and passkey response fallback are covered by tests. Full browser
  login smoke through passkey setup was not run.
- Auth pages compile with store branding. Browser console smoke was not run.
