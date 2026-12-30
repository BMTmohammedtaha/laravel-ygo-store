# Phase 08 — Technical Notes

## Routes (routes/account.php)

All routes: prefix `account`, name `account.`, middleware `['auth', 'verified']` (README §2.4):

```
GET    /account                              account.dashboard
GET    /account/orders                       account.orders.index
GET    /account/orders/{order:ulid}          account.orders.show
GET    /account/profile                      account.profile.edit
PATCH  /account/profile                      account.profile.update
PATCH  /account/password                     account.password.update
GET    /account/addresses                    account.addresses.index
POST   /account/addresses                    account.addresses.store
GET    /account/addresses/{address}/edit     account.addresses.edit
PATCH  /account/addresses/{address}          account.addresses.update
DELETE /account/addresses/{address}          account.addresses.destroy
GET    /account/wishlist                     account.wishlist.index   (Phase 06)
POST   /account/wishlist/{product}           account.wishlist.store   (Phase 06)
DELETE /account/wishlist/{product}           account.wishlist.destroy (Phase 06)
```

- Phase 06 creates the wishlist routes; Phase 08 consolidates all in `routes/account.php`
  (single file, required in `web.php` after auth routes). Keep `{order:ulid}` binding by ULID.
- No new tables/migrations this phase. Uses `orders`, `order_addresses`, `order_items`,
  `payments`, `shipments`, `addresses`, `wishlist_items`, `users`.

## Authorization & ownership

- `OrderPolicy@view`: `$user->id === $order->user_id || $user->hasRole('admin')` /
  `$user->can('orders.view')`? Phase 07 defines `view` as owner or admin (Gate::before grants
  admin). Account controller calls `$this->authorize('view', $order)`; other customer → 403.
  Admin visiting `/account/orders/{order}` gets 200 via policy (documented, harmless) — ensure
  account layout handles admin? It shows their account nav; acceptable. Alternatively restrict to
  owner only in account context (`abort_unless($order->user_id === $request->user()->id, 403)`)
  while admin uses `/admin/orders/{order}`. Choose **owner-only in account context** plus policy
  for confirmation? Confirmation route (Phase 07) allows owner or admin via policy. For account
  order show, use `$request->user()->orders()->where('ulid', $ulid)->firstOrFail()` → 404 for
  others/unknown; simplest and no leak. Document: account order pages are strictly owner-only
  (404 for non-owned), admin views via admin panel. Update `OrderPolicy` usage accordingly:
  confirmation retains policy owner-or-admin; account show owner-scoped query.
- Address resolution: helper `resolveOwnedAddress(Request $request, int|string $id): Address` →
  `$request->user()->addresses()->findOrFail($id)` → 404 for other user's address; use for edit/
  update/delete. Index uses `$request->user()->addresses()->orderByDesc('is_default_shipping')
  ->orderByDesc('is_default_billing')->orderBy('label')->orderBy('id')->get()`. No global
  `Address::find` calls in account code.
- Dashboard queries scoped: `$request->user()->orders()->withCount('items')->latest('placed_at')
  ->limit(5)->get()`; wishlist count `optional($user->wishlist)->items()->count() ?? 0` (avoid
  creating wishlist on dashboard); default addresses: `addresses()->where('is_default_shipping',
  true)->first()`, billing similarly.

## Shared order presentation

Extract from Phase 07 into reusable resource/helper (e.g. `App\Support\Orders\OrderPresenter` or
Inertia resource classes):

- `orderSummary(Order)`: `ulid, order_number, status, payment_status, placed_at (iso +
  formatted), items_count, subtotal_cents, discount_total_cents, shipping_total_cents,
  tax_total_cents, grand_total_cents, currency, formatted totals, coupon_code, is_tax_inclusive?`.
- `orderDetail(Order)`: summary + `items[]` (product_name, sku, product_type, quantity,
  unit_price_cents/line_total_cents formatted, snapshot summary fields per type, product_url if
  product exists & active), `addresses` (shipping/billing snapshots), `shipping_method_name`,
  `payment` (method, method_label from gateway registry fallback humanized key, status, amount,
  paid_at, instructions when pending — call `PaymentGatewayManager` by `payments.method` even if
  disabled later? use gateway instance lookup including disabled for display; fallback
  instructions null; never throw if gateway removed), `shipments[]` (carrier, service,
  tracking_number, safe tracking_url, status, shipped_at, delivered_at), `timeline` (timestamp
  fields present), `customer_note`, `created_at`.
- Confirmation page (Phase 07) can adopt the same presenter to avoid drift.
- Tracking URL safety: output only if `filter_var($url, FILTER_VALIDATE_URL)` and scheme in
  `http/https`; React anchor adds `target="_blank" rel="noopener noreferrer nofollow"`.
- Payment method label: `PaymentGatewayManager::labelForKey($key)` returning gateway `name()` or
  `Str::headline($key)` fallback.

## Profile update

`UpdateProfileRequest`:

```php
'name' => ['required', 'string', 'max:255'],
'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users')->ignore($this->user()->id)],
'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-.\s]{6,30}$/'],
```

- Controller: `$data = $request->validated()`; `$emailChanged = strtolower($user->email) !==
  $data['email']`; `$user->fill([...])`; if emailChanged: `$user->email_verified_at = null;`
  `$user->forceFill(...)->save();` if emailChanged: `$user->sendEmailVerificationNotification()`
  (User implements `MustVerifyEmail`). Unchanged email keeps `email_verified_at`. Flash toast,
  redirect back to `account.profile.edit`. Note: after email change, current request still
  authenticated; next request to `verified` routes triggers verification notice; test both.
- `lowercase` rule normalizes? Laravel's `lowercase` validates; add `prepareForValidation` to
  strtolower(trim) email so user input mixed-case accepted. Unique check after normalization.
- Phone kept as entered (trimmed); empty string → null via `ConvertEmptyStringsToNull`.
- Existing starter profile settings routes unchanged.

## Password update

- Request: `current_password` => `['required', 'current_password']`; `password` =>
  `['required', 'string', Password::default(), 'confirmed', 'max:255']`; use
  `Laravel\Fortify\Rules\Password`? Starter/Fortify uses `Password::default()` in
  `UpdateUserPassword` validation or `PasswordValidationRules::passwordRules()`. Inspect existing
  starter `app/Actions/Fortify/PasswordValidationRules.php` (if present in Laravel 13 starter)
  and reuse its `passwordRules()` method in the request to guarantee identical rules. Document
  actual API found during implementation.
- Controller: `$user->update(['password' => Hash::make($validated['password'])])` (or `password`
  hashed cast — starter User has `'password' => 'hashed'`; then assign plain and save; match
  starter conventions); flash toast; redirect back. Do not log out current session; other sessions
  remain as Fortify default (document).
- No password change notification required; optional security email skipped (not requested).

## Address service & default rules

Extend/reuse `AddressService` (Phase 07 `saveFromCheckout` should delegate to same default logic):

```php
createForUser(User $u, array $data): Address       // transaction; default flags resolved
updateForUser(Address $a, array $data): Address    // transaction; defaults re-balanced
deleteAddress(Address $a): void                    // delete; no auto-promotion
setDefault(Address $a, string $type, bool $on): void
```

- Data keys: `label?, first_name, last_name, company?, phone?, line_1, line_2?, city, state?,
  postal_code, country, is_default_shipping (bool), is_default_billing (bool)`.
- Create: defaults requested from data; if user has no address with `is_default_shipping` → force
  `is_default_shipping = true` (even if unchecked? "first address becomes default if none exists"
  — decision: if request did not specify flag false explicitly? Simpler deterministic: when user
  has no default shipping address AND no addresses at all? Hmm if user has addresses but no
  default and adds new one unchecked, don't force. Rule: auto-default only when the user has **no
  addresses** (first address) for each flag independently: first address gets both defaults
  true; later addresses use submitted booleans. Checkout-created first address same. Document and
  test.)
- Setting a requested default true: within transaction `Address::where('user_id', $u->id)
  ->whereKeyNot($a->id)->where($column, true)->update([$column => false])` before saving target
  true. Independent per column (shipping/billing). Both true => clear both columns on others.
- Update: if `is_default_shipping` true → clear others' shipping; if false → simply set false on
  target (may leave zero defaults). Same billing. Do not auto-promote.
- Delete: `$address->delete()`; if it was default, no default remains (user picks another).
  Orders use snapshots → unaffected (test).
- Validation rules reused from checkout address validation (extract `AddressRules` class or
  `AddressRequest` base; fields: first_name/last_name required string max 100; company nullable
  max 150; phone nullable max 30 regex; line_1 required max 255; line_2 nullable max 255; city
  required max 100; state nullable max 100; postal_code required max 20; country required size:2
  uppercase via prepareForValidation; label nullable max 50; booleans).
- Concurrency: transaction with `lockForUpdate` on user's addresses when toggling defaults
  (SQLite ignores lock; semantics tested single-threaded; note MySQL concurrency documented).

## Account dashboard props

```
user: {name, email, phone, email_verified_at}
recentOrders: orderSummary[] (5)
defaultShippingAddress: address|null
defaultBillingAddress: address|null
wishlistCount: int
meta: {title, noindex: true}
```

- Address presenter: `label?, full_name, company, phone, line_1, line_2, city, state,
  postal_code, country, formatted_lines[]`.

## Layout & React routing

- `AccountLayout` props: `title`, `meta`, children; renders `AccountNav` (links with active class
  based on `usePage().url` prefix matching: `/account` exact for dashboard; `/account/orders...`;
  `/account/addresses...`; `/account/wishlist`; `/account/profile`; Security link plain `<a>`
  href `/settings/security` or Inertia Link (settings is Inertia route — use `<Link>`); Continue
  shopping `<Link href="/">`).
- Mobile: horizontal scrollable tabs or collapsible menu with `aria-current="page"` on active;
  desktop sidebar sticky. Ensure only live routes linked.
- Pages: `resources/js/pages/account/dashboard.tsx`, `orders/index.tsx`, `orders/show.tsx`,
  `profile.tsx`, `addresses/index.tsx`, `addresses/edit.tsx`, `wishlist.tsx` (or existing
  `storefront/wishlist` moved to `account/wishlist.tsx`; keep component path consistent and
  update Phase 06 references).
- Forms use Inertia `useForm`; PATCH/DELETE via `router.patch/delete` with `preserveScroll` and
  `onError`; success relies on server flash toast; address create form can live on index page
  (collapsible) posting to `account.addresses.store`; edit page is dedicated per route.
- `OrderItemsSummary` displays snapshots from server; never fetch product prices live.

## Storefront header integration

- Account menu for authenticated users: link to `/account` ("My Account") replacing/alongside
  existing settings links; keep logout; admin users additionally see Admin link (Phase 04/07
  header already added). Guests see Sign in/Register. Storefront layout was built Phase 05 with
  this conditional; Phase 08 updates the auth menu destination for customers to `/account`.

## Tests notes

- Email verification notification: when changing email, `Notification::fake()` then assert
  `Notification::sent($user, VerifyEmail::class)`; note Laravel sends `VerifyEmail` notification
  class (`Illuminate\Auth\Notifications\VerifyEmail`). Ensure event listener/notification queued?
  `sendEmailVerificationNotification()` sends immediately (not queued by default) — assert.
- After email change, subsequent GET `/account` (verified middleware) redirects to
  `verification.notice`; test with `$this->actingAs($user->refresh())->get(route('account.dashboard'))`.
- Address cross-user tests: user B trying GET edit/PATCH/DELETE user A's address → 404; user A
  address unchanged; index of B doesn't include A.
- Defaults tests: create first address with false flags → both forced true; create second with
  `is_default_shipping=true, is_default_billing=false` → first shipping false first billing true,
  second shipping true billing false; set billing default on second → first billing false; toggle
  first shipping true → second shipping false; delete default → none default; PATCH setting both
  false clears target; PATCH address with other user's id → 404.
- Password: `current_password` wrong → error `current_password`; password too short/not
  confirmed → error `password`; success → `Hash::check` true, flash; response redirect.
- Profile: duplicate other user's email → error `email`; same own email allowed unchanged
  (verified stays); email change to new unique → email_verified_at null + notification; uppercase
  email normalized lowercase.

## Pitfalls

- `verified` middleware on account routes: `User` must implement `MustVerifyEmail` (starter does);
  tests creating unverified user redirect to verification notice. Use verified user factory/state
  in tests.
- Phone regex validation on empty string: ConvertEmptyStringsToNull handles before validation.
- Route `account.addresses.edit` per route map; index create form posts to store, edit page
  PATCHes update; delete buttons on index and edit page.
- Ensure no `Address::findOrFail` unscoped usage; all account address endpoints resolve via
  user's relation.
- Wishlist page file relocation: keep tests referencing route names, not component paths, or
  update both.
