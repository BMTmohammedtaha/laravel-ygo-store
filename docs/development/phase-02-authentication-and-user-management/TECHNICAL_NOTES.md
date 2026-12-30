# Phase 02 — Technical Notes

## RBAC design

- Tables/columns per `DATABASE_DESIGN.md` §4.1. Roles are global; `team_members.role` remains
  workspace-only and is never consulted for store admin.
- Seeded permissions: `admin.access`, `dashboard.view`, `products.view`, `products.manage`,
  `inventory.manage`, `cards.manage`, `orders.view`, `orders.manage`, `orders.refund`,
  `customers.view`, `customers.manage`, `marketing.manage`, `content.manage`, `shipping.manage`,
  `tax.manage`, `settings.manage`, `users.manage`, `roles.manage`, `reports.view`, `activity.view`.
- Roles: `admin` (`is_system=true`, label "Administrator", all permissions), `customer`
  (`is_system=true`, label "Customer", no admin permissions). System roles cannot be deleted or
  renamed (enforced in Phase 09 UI/actions).
- `Gate::before(fn (User $user) => $user->hasRole('admin') ? true : null)` gives admins full
  capability; other roles use explicit permissions. `hasPermission()` checks any assigned role's
  permissions (eager-load `roles.permissions` where listing users).
- `admin.access` gate: middleware `EnsureAdmin` uses `$request->user()?->can('admin.access')`;
  guests are handled by the preceding `auth` middleware (redirect to login), customers get 403.

## Provisioning roles without fragile seeding

Tests use `RefreshDatabase` and do not automatically run seeders. Provide
`App\Support\Roles::ensure(string $name): Role` (or `Role::ensure`) that `firstOrCreate`s a role with
its default label/system flag and, for `admin`, syncs all permissions using the canonical
permission map. `RolePermissionSeeder`, `CreateNewUser`, `store:create-admin` and `UserFactory`
use it, so role assignment is safe regardless of seeding order. `DatabaseSeeder` still calls
`RolePermissionSeeder` for production setup. Keep the permission map in one class
(e.g. `App\Support\PermissionCatalog`) consumed by seeder and provisioner.

## User model changes

- Add `phone` (nullable string 30), `avatar_path` (nullable string), `is_active` (bool default
  true), `last_login_at` (nullable timestamp) to the migration and `#[Fillable]`/casts.
- `is_active` enforcement (blocking login/active sessions) is implemented in Phase 09; do not add
  half-enforced checks now. Existing users default to active.
- Preserve `HasTeams`, 2FA, passkey traits and attribute-based `#[Fillable]`/`#[Hidden]`.

## Admin bootstrap command

`php artisan store:create-admin {email} {--name=}`:

1. Validate email (and name if provided); prompt for name via `Laravel\Prompts\text` when missing.
2. If user exists: assign admin role, set `is_active=true`, mark email verified if unverified;
   do not overwrite existing password unless prompted in interactive mode (document behavior).
3. If new: prompt for password + confirmation (hidden input) validated with `Password::defaults()`;
   create user with verified email; assign admin role.
4. Upsert admin role via provisioner; output success message without password.
5. Tests: create new admin; attach role to existing user; reject invalid email/weak password;
   running twice does not duplicate pivot rows.

Alternative non-interactive provisioning for automation: seed via `DatabaseSeeder` with env-provided
credentials is intentionally avoided (no default credentials). Document manual command in Phase 12
runbook.

## Registration integration

`CreateNewUser::create()` currently wraps user + personal team in `DB::transaction`. Inside the same
transaction, attach the `customer` role via provisioner. Validation, `ProfileValidationRules` and
`PasswordValidationRules` stay intact. Per approved O-05, the custom Fortify response classes
(`LoginResponse`, `RegisterResponse`, `TwoFactorLoginResponse`, `PasskeyLoginResponse`,
`VerifyEmailResponse`) redirect to the storefront `/` (or the intended URL) instead of
`/{current_team}/dashboard`; update the corresponding starter redirect assertions. Tests for
registration should assert user, personal team and customer role all exist.

## Factory considerations

`UserFactory::configure()` currently creates a personal team via `afterCreating`. Extend to attach
the `customer` role safely (using provisioner) and add `admin()` state that syncs `admin` role
(replacing `customer`). Avoid DB queries if the roles table is unavailable (e.g., unit tests without
migrations) — guard with `Schema::hasTable('roles')` or only attach in feature tests; document.

## Middleware & test-only route

Register alias in `bootstrap/app.php`:
`$middleware->alias(['admin' => EnsureAdmin::class]);`

Do not create a production admin placeholder route in this phase. Feature tests register a
temporary route inside the test (`Route::middleware(['web','auth','admin'])->get('/_test/admin', ...)`)
and assert guest redirect, customer 403, admin 200, JSON 403 for customer. The real admin group is
added in Phase 04.

## Auth UI

Auth pages already use `AuthLayout`; use shared `store.name` for headings/page titles where it does
not affect `assertInertia` tests. Do not rename page components, route names or props asserted by
tests (`auth/login`, `auth/register`, `twoFactorEnabled`, `passkeys`, `teamInvitation`, etc.).
Keep Chisel markers intact.

## Out-of-scope notes

- Post-login/registration destination is the storefront `/` (O-05); admin landing switches to
  `/admin` in Phase 04. Teams routes/dashboard/settings remain available (O-02).
- Account deactivation middleware and login rejection: Phase 09.
- Profile/address CRUD: Phase 08.
- Admin users/roles UI: Phase 09.
- Activity logging of admin creation: add once `activity_logs` exists (Phase 04).
