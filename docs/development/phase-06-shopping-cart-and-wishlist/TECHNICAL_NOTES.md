# Phase 06 — Technical Notes

## Schema decisions

- `carts.user_id` nullable unique: one cart per registered user. `carts.token` nullable unique
  string(64): **SHA-256 hash** of the raw guest token; raw token (random 40+ bytes hex/base64url,
  `Str::random(48)`) lives only in the encrypted `cart_token` cookie (Laravel `EncryptCookies`
  already encrypts all cookies; httpOnly, sameSite=lax, secure in production, lifetime 30 days,
  path `/`). Never log the raw token.
- `currency` set from current store currency (`StoreSetting` service) at cart creation; carts do
  not support currency switching (single currency per store config; Phase 09 settings change
  applies to future carts/prices).
- `cart_items.unit_price_cents`: price snapshot when the line was added (or last explicitly
  updated after price change? keep snapshot at add/last-quantity-update; only used to detect
  `price_changed`). Totals always computed from `products.price_cents` live.
- Wishlist tables as designed; wishlists lazily created on first add.

## CartManager

```php
final class CartManager {
    public function current(Request $request, bool $create = true): ?Cart;
    public function forUser(User $user): Cart;            // firstOrCreate
    public function createGuest(Request $request): Cart;   // token hash + queue cookie
    public function tokenFromRequest(Request $request): ?string; // raw from cookie
    public function clearGuestCookie(): void;              // Cookie::forget / queue expired
}
```

- `current()`: if `$request->user()` → `forUser()` regardless of cookie (cookie ignored/cleared on
  next merge); else read `cart_token` cookie, hash, lookup `Cart::where('token', $hash)
  ->whereNull('user_id')`; if missing and `$create` → `createGuest()`; if missing and `!$create`
  → null (shared prop returns count 0 without creating).
- `createGuest`: random token → hash → create cart (currency default, ulid) → queue cookie with
  raw token (`Cookie::queue(cookie('cart_token', $raw, 60*24*30, '/', null, secure, true, false,
  'lax'))`). If cookie set but DB row pruned → new token/cart (old cookie replaced).
- Shared prop middleware `ShareCart`: only when request is Inertia (`$request->inertia()`) or
  always for web; resolves `current($request, create: false)`; `cart` shared prop =
  `['count' => (int) $cart?->items()->sum('quantity')]` (avoid loading full calculator; page
  controllers needing more pass their own `cart` prop or prop merges). Register in `web` group
  after session/auth middleware (in `bootstrap/app.php` or route middleware for storefront/account
  groups; keep admin routes excluded to save queries).

## CartCalculator

Returns plain array (never persisted):

```
items: [{
  id, product_id, ulid, name, url, image, type, badges: [...],
  quantity, max_quantity (stock), unit_price_cents, unit_price_formatted,
  line_total_cents, line_total_formatted,
  price_changed: bool, previous_price_cents (snapshot),
  availability: 'ok' | 'insufficient_stock' | 'unavailable',
  availability_message
}]
subtotal_cents, subtotal_formatted, item_count (sum qty), line_count, currency
has_issues: bool (any unavailable/insufficient/price_changed? separate: has_blocking_issues)
```

- Query: `$cart->items()` with `product` including soft-deleted (`withTrashed`) so unavailable
  rows still render; eager load `images` (primary), type detail chain for badges (reuse
  `ProductCardResource` helpers).
- Availability: unavailable if product missing/trashed or status !== active or stock <= 0;
  insufficient_stock if quantity > stock (and stock > 0); else ok.
- `price_changed` when snapshot !== current price; `unit_price_cents` output = current price.
- Totals: sum of `product.price_cents * quantity` for all lines (include unavailable lines in
  informational subtotal? Decision: subtotal includes all priced lines; flag issues and checkout
  will reject — cart page shows subtotal with note when issues exist; simpler and transparent).
  Document in TECHNICAL_NOTES and checkout revalidates.

## Cart actions

All actions resolve cart first; DB transactions for mutations.

- `AddToCart::handle(Cart $cart, Product $product, int $quantity)`:
  - Product must be `active` and not trashed; `stock_quantity >= 1`; else `ValidationException`
    (message "This product is not available for purchase." / "This product is out of stock.").
  - Lock existing line (`CartItem::where(cart_id, product_id)->lockForUpdate()->first()`);
    newQty = existing + qty; if newQty > stock → `ValidationException` "Only X available"
    (field `quantity`).
  - Guard max distinct lines (100) when adding new line.
  - Upsert line with `quantity`, `unit_price_cents = product.price_cents` (only update snapshot
    when created; for existing line keep original snapshot so price-change notice persists;
    quantity sum only).
- `UpdateCartItem::handle(Cart $cart, CartItem $item, int $quantity)`: verify ownership; product
  must be active + not trashed else validation "Remove this item"; quantity ≥ 1 and ≤ stock;
  update quantity; do not change snapshot (or update snapshot when user explicitly changes quantity
  to current price? Decision: keep original snapshot; price-change notice remains until checkout/
  re-add; simpler consistent). Document.
- `RemoveCartItem`, `ClearCart`: delete; clear leaves cart row.
- Errors: throw `ValidationException::withMessages(['quantity' => ...])` (Inertia converts to 422
  + `errors` prop; frontend displays inline and via toast). For product-level add errors use
  `product_id` or `quantity` key; document keys.
- Controllers: `CartController@show` (Inertia `storefront/cart` with calculator payload + meta),
  `@storeItem` (`AddToCartRequest`: product_id required integer exists; quantity required integer
  min 1 max 999; controller loads Product non-trashed? include trashed → validation in action),
  `@updateItem` (route-model binding `{cartItem}` by id; controller checks `$item->cart_id ===
  $cart->id` → `abort(404)`; `UpdateCartItemRequest`), `@destroyItem`, `@destroy` (clear).
  Success: `back()` with flash toast (or redirect to `/cart` after add? Decision: redirect back to
  product page with toast; header count updates; `AddToCartButton` uses `router.post(..., {
  preserveScroll: true })`; on success Inertia reloads props).
- Route model binding: `{cartItem}` implicit binding by id; ownership check inside controller
  (cannot use scoped binding because current cart is request-dependent; manual check is fine).

## Merge-on-login

`app/Listeners/MergeGuestCartOnLogin.php`:

```php
public function handle(Login $event): void {
    $request = request();
    $raw = $request->cookie('cart_token');
    if (!$raw) return;
    $guest = Cart::where('token', hash('sha256', $raw))->whereNull('user_id')->first();
    if ($guest) {
        DB::transaction(function () use ($event, $guest) {
            $userCart = Cart::firstOrCreate(['user_id' => $event->user->getKey()], ['currency' => ...]);
            // if $guest->id === $userCart->id impossible (guest user_id null)
            // lock both rows ordered by id to avoid deadlocks
            foreach ($guest->items()->with('product')->get() as $gItem) {
                $product = $gItem->product; // withTrashed?
                if (!$product || $product->trashed() || $product->status !== Active || $product->stock_quantity < 1) continue;
                $existing = CartItem::where('cart_id', $userCart->id)->where('product_id', $product->id)->lockForUpdate()->first();
                $target = $existing ? min($product->stock_quantity, $existing->quantity + $gItem->quantity) : min($product->stock_quantity, $gItem->quantity);
                if ($existing) { $existing->update(['quantity' => $target]); }
                else { $userCart->items()->create([... snapshot current price ...]); }
                // notice when clamped: session()->flash('cart_merge_notice', ...)
            }
            // Option: use user cart existing snapshot for existing lines; new lines snapshot current price
            $guest->delete();
        });
    }
    Cookie::queue(Cookie::forget('cart_token'));
}
```

- Edge: user has no cart and guest has items → could just attach (`user_id`, `token = null`) to
  preserve snapshots; but clamping against current stock is still needed. Simpler uniform merge
  into `firstOrCreate` user cart; attach optimization optional if no existing cart and all lines
  valid — choose uniform merge (clear semantics, tested).
- Listener registered for `Login` event; runs during login request before redirect; cookie
  forget queued on response. On 2FA challenge, `Login` fires after 2FA verification in Fortify
  (same event) — covered.
- Guest cart cookie for logged-in user: `AddToCart` for authenticated user always writes to user
  cart (ignores stale cookie); `ShareCart` uses user cart; leftover cookie cleared on next login
  or by merge listener. Optionally controller clears guest cookie if logged-in and cookie present
  — add small cleanup in `CartManager::current()`? Avoid side effects on GET; leave to login.
- Flash notice: if any line clamped or dropped, `session()->flash('toast', ...)` with clear
  message; cart page shows generic availability if needed.

## Wishlist

- Routes in `routes/account.php` (required in `web.php` in Phase 06; expanded Phase 08):
  `GET /account/wishlist` → `WishlistController@index` (`account.wishlist.index`),
  `POST /account/wishlist/{product}` → `@store` (`account.wishlist.store`),
  `DELETE /account/wishlist/{product}` → `@destroy` (`account.wishlist.destroy`); middleware
  `auth`, `verified`; prefix `account`, name `account.`.
- `{product}` binding: for `store` resolve product including trashed? Use `Product::withTrashed()
  ->where('ulid', ...)`? Route key is `ulid` (model getRouteKeyName) → implicit binding 404 for
  trashed/unknown; `store` additionally rejects `status !== active` (validation error/404) —
  decision: 404 for non-active to avoid revealing drafts; document. `destroy`: resolve by ulid
  including trashed (`withTrashed()->where('ulid', ...)->firstOrFail()`) so users can remove items
  whose product was archived (wishlist_items FK cascade on product hard delete only; soft-deleted
  product row still exists).
- `store` semantics: toggle — if item exists, do nothing (idempotent add) or remove? Route map
  says "Toggle/add"; choose add idempotent (`firstOrCreate`), remove via DELETE (clearer for tests
  and UI `aria-pressed`); document.
- Index: current user's wishlist items with `withTrashed` products eager loaded + availability;
  render available ones with `ProductCard`/wishlist rows + remove + `AddToCartButton`-like add
  action (qty 1) for available; unavailable shown with label and remove only. Pass `wishlistCount`.
- `WishlistManager` helper: `has(User, Product): bool` used by `ProductController@show` to pass
  `wishlisted` (false for guests; no query for guests).
- Product detail: `WishlistButton` posts/deletes via Inertia; for guests, button still submits and
  server redirects to login (Inertia XHR gets 409 → `window.location` redirect handled by Inertia
  automatically); test via regular request `assertRedirect(route('login'))`. UI shows login hint
  text? Keep button label "Sign in to save" for guests? Prefer: button "Add to wishlist"; clicking
  redirects to login; document guest behavior. Could pass `auth.user` shared prop (existing).

## Prune command

`php artisan carts:prune {--days=30} {--empty-days=7}`: delete guest carts (`user_id null`,
`updated_at < now - days`), and empty carts (no items, `updated_at < now - empty-days`) for any
owner? Only guest empty carts? Delete empty user carts too (recreated lazily) — safe; delete
`carts` rows (items cascade). Return counts; chunk by id. Register schedule in Phase 07
(`Schedule::command('carts:prune')->daily()`); can register in `routes/console.php` now if schedule
exists (Laravel 11+ `routes/console.php`), tests assert command deletes right rows.

## Shared props / frontend typing

- `HandleInertiaRequests::share` already shares auth/user/team; add `cart` via middleware (or in
  `HandleInertiaRequests` calling `CartManager` — middleware cleaner). Ensure admin pages don't
  pay query cost (guest no create; admin user without cart → one query; acceptable or exclude
  admin route prefix).
- TS types: `CartShared = { count: number }` added to `SharedData`; cart page props typed
  `CartPageProps`; `WishlistPageProps`.
- `QuantitySelector` props: `value`, `min=1`, `max`, `onChange`, `disabled`, `size`; input
  numeric with clamping on blur; accessible labels (`aria-label="Decrease quantity"` etc.).
- `AddToCartButton` props: `product` ({id, stock_status, stock_quantity?}), disabled when not
  purchasable; local qty state; `router.post(route('cart.items.store'), { product_id, quantity },
  { preserveScroll: true, onError: setErrors })`; on success toast from flash; show `errors.quantity`.
- Cart page quantity change: PATCH; disable control while processing; errors show inline and item
  refreshed from server props (Inertia partial reload default). Use `router.patch(route(
  'cart.items.update', item.id), { quantity }, { preserveScroll: true, only: ['cart','items', ...] })`
  — simpler: full reload preserving scroll; ensure no race with rapid clicks (debounce/blur).
- Header cart icon: `<Link href={route('cart.show')}>` with badge; `aria-label="Cart, N items"`.

## Tests notes

- Use `withCookie(config('session.cookie'), ...)` only for session; for `cart_token` use
  `withUnencryptedCookie('cart_token', $raw)`? EncryptCookies decrypts cookies; in tests pass
  encrypted cookie via `EncryptCookies` or use `$this->withCredentials()`? Standard approach:
  call first request to create cart, capture cookie from response via
  `$response->getCookie('cart_token', false)` (decrypted) then send `withCookie('cart_token',
  $value)` on subsequent requests; assert DB hash matches sha256 of raw. Write helper in test.
- Guest persistence test: GET product → POST add with cookie jar → response cookie set; next GET
  with cookie shows item/count.
- Merge test: simulate guest cookie + `actingAs` + fire login? Use `$this->post(route('login'),
  [...])` with cookie; assert merged cart + cookie forgotten.
- Stock boundary: product stock 2; add 2 ok; add 1 more → 422 with `quantity` error; new request
  update to 3 → 422.
- Price change: add at 1000; update product price 1200; GET cart → `price_changed` true,
  line total 1200, subtotal uses 1200.
- Cross-cart: create two guest carts; use cart A to PATCH item of cart B → 404.
- Inactive product in cart: archive/draft after add → cart page availability unavailable; update
  rejected; remove works.


## Implementation Notes (2026-12-31)

- Baseline already contained `2026_12_30_000004_create_carts_tables.php`; Phase 06 added
  `2026_12_31_000005_create_wishlists_tables.php`. Both were verified with migrate, rollback and
  re-migrate on SQLite.
- `CartManager` stores `hash('sha256', $raw)` in `carts.token`; the raw 48-character token is
  queued only in the httpOnly, sameSite=lax, secure-in-production `cart_token` cookie (30 days,
  path `/`). `hashToken()` is public for tests. `CartCalculator` exposes both `calculate(Cart)` and
  `handle(Cart)` (alias) and eager loads product presentation relations.
- Login merge uses uniform merge: `MergeGuestCartOnLogin` locks/merges the guest cart into the
  user's `firstOrCreate` cart, creates a user cart when none existed, deletes the guest row in
  every merge branch, and clears the cookie whenever a raw token was present (including stale
  tokens). Any clamped or dropped guest line queues a warning toast; existing user lines are
  preserved.
- `AddToCart` validates product availability/stock before the controller lazily creates a guest
  cart, so rejected guest adds do not leave an empty cart row. `AddToCartRequest` and
  `UpdateCartItemRequest` require integer `quantity` in `1..999`.
- Wishlist POST is idempotent add (`firstOrCreate`), DELETE removes; the UI button reflects and
  toggles `wishlisted` state via separate POST/DELETE requests. `WishlistManager` provides
  `forUser()`/`getOrCreate()`, `add()`, `remove()`, `has()`, `toggle()` and `count()`; index order
  is stable ascending id.
- `ShareCart` is appended to the `web` middleware group and skips `admin`/`admin/*`.
  `CartController@show` renders the existing `cart/show` component path (not `storefront/cart`)
  and includes compatibility top-level `items`, `subtotal_cents` and `meta` props alongside the
  full `cart` payload.
- `carts:prune` clamps option values to at least 1 day; it prunes stale guest carts first, then
  empty carts (including empty user carts), and uses `chunkById` deletes with DB cascades.
