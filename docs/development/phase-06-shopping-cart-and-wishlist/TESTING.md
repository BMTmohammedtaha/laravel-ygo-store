# Phase 06 — Testing & Acceptance

## Automated Tests (Feature unless noted)

### Guest cart

- First add as guest creates cart (`user_id` null, `token` = sha256 of cookie raw token, cookie set
  httpOnly) and item; response redirects back with flash.
- Subsequent add/update/remove in a new request with the same cookie reuses the same cart.
- Two different guests (different/missing cookies) have isolated carts; items of cart B cannot be
  updated/deleted via cart A's session URL (`{cartItem}` from B → 404).
- Product detail/catalog GET without cart cookie does not create a cart/cookie.
- Cart persists across requests; stale/invalid cookie token creates a fresh cart on next add.

### Authenticated cart

- `actingAs` add writes to user's cart (unique per user); cookie not needed; persists across
  sessions; user cart independent from guests.
- Registering/logging in later uses user cart.

### Add / update / remove / clear validation

- Add valid product quantity 1 and stock quantity; adding same product again sums quantity;
  snapshot `unit_price_cents` stored from product at first add.
- Add quantity > stock → 422 `quantity`; add to out-of-stock active product → 422; add draft/
  archived/trashed product → 422; quantity 0/negative/non-integer → 422.
- Add existing line exceeding stock → 422 with "Only X available"; line unchanged.
- Update quantity 1..stock works; 0/negative/>stock/inactive product rejected; update item of
  another cart → 404.
- Remove item deletes row; clear deletes all items (cart remains); flash messages.
- Max distinct lines (100) enforced (test at limit with lightweight products).
- CSRF not tested in PHPUnit (framework); routes under `web` middleware asserted via route
  middleware list if desired.

### Cart calculator / totals

- Subtotal equals sum(current product price × quantity), ignoring stored snapshot; item count =
  sum quantities; formatted values correct.
- Price change after add: `price_changed` true, previous snapshot exposed, line/subtotal use new
  price.
- Product archived or out-of-stock after add: availability `unavailable`; quantity > stock:
  `insufficient_stock`; normal `ok`. Unavailable rows still render with remove available.
- Currency set from settings on cart creation (default USD) exposed in payload.

### Merge on login

- Guest cart + user with no cart: after login user has items (merged into user cart), guest cart
  deleted, `cart_token` cookie forgotten; header count reflects merged count.
- Guest cart + existing user cart: same product quantities sum; clamped to stock when sum exceeds;
  different products combined; user cart `id` unchanged.
- Guest items inactive/out-of-stock/trashed dropped; existing user lines preserved.
- No guest cart/cookie → login unaffected.
- Login via Fortify route (`POST /login`) triggers merge (integration test); 2FA login path
  documented/covered if feasible.
- After login as user A, a guest cookie from another browser cannot access A's cart.

### Prune command

- `carts:prune` deletes guest carts older than threshold with items cascade; keeps recent guest
  carts; deletes empty carts older than empty threshold; keeps carts with items unless guest-stale;
  reports counts.

### Wishlist

- Guest GET `/account/wishlist` redirects to login; guest POST/DELETE redirects to login
  (intended URL preserved where applicable) and creates no rows.
- Verified user POST adds product to own wishlist; repeated POST idempotent (one row); DELETE
  removes; removing missing item returns success/404 as documented (idempotent OK).
- Adding draft/archived/trashed product is rejected (404/validation) with no row.
- Wishlist index shows active products with availability + add-to-cart; wishlisted product later
  archived still appears as unavailable with remove working.
- Product detail passes `wishlisted` true/false for auth users and false for guests.
- Toggle from product detail updates state; unverified user redirected to verification notice.

### Shared prop / UI

- Inertia shared `cart.count` matches DB for guest and auth on storefront/product/cart pages;
  zero for no cart without creating DB rows.
- Cart page component/props: items, totals, warnings, empty state; header count badge present in
  layout (component test or prop assertion).
- Product detail renders `AddToCartButton` with max=stock/disabled out-of-stock; no checkout link
  exists anywhere in Phase 06.

## Acceptance Criteria

1. Carts (`carts`, `cart_items`) and wishlists (`wishlists`, `wishlist_items`) migrations/models
   exist with constraints per DATABASE_DESIGN; reversible on SQLite.
2. Guests can manage a cookie-backed cart; authenticated users have persistent carts; guest cart
   merges correctly on login per documented rules (clamping/dropping unavailable items).
3. All cart mutations validate stock/status/ownership server-side; totals always recalculated
   from current prices; price-change and availability warnings shown; no negative/over-stock.
4. Cart page and header count reflect real state; no fake checkout/wishlist controls; empty states
   honest.
5. Wishlist toggle/page works for verified authenticated users; guests redirected; unavailable
   handling correct.
6. `carts:prune` works and is tested.
7. Full checks pass (`composer test`, lint, PHPStan, `npm run types:check`, `npm run build`,
   `npm run check`); completion report delivered.

## Manual Checks

- Add multiple products as guest, navigate away/back, confirm cart persists and count badge
  updates; inspect cookie attributes in DevTools (httpOnly, sameSite, expiry).
- Register/login with guest cart (same and different lines) and verify merged quantities and
  clamped-stock notice.
- Change product price in admin, reload cart: price-change notice and updated totals.
- Archive product in cart: unavailable warning, remove works, checkout absent.
- Wishlist as guest (redirect to login then add), toggle from product detail, wishlist page add
  to cart, remove, empty state.
- Keyboard/accessibility pass on quantity selector, cart table, wishlist button (aria-pressed),
  header count (aria-label).
- Responsive check 375/768/1280 for cart/wishlist pages.


## Verification (2026-12-31)

- `php artisan test --compact`: 184 tests, 1263 assertions passed (full suite; includes all
  Phase 06 feature and calculator tests).
- `composer test`: passed (Pint, Larastan level 7 with 0 errors, full PHPUnit suite).
- `npm run types:check`: passed (`tsc --noEmit`).
- `npm run check`: passed (130 files formatted; 124 files linted with no warnings/errors).
- `npm run build`: passed (Vite production build; only the pre-existing main-chunk size warning).
- SQLite migration smoke check: fresh migrate, rollback and re-migrate succeeded (wishlist
  migration added; carts migration already existed in baseline).
- Not yet performed: manual browser/responsive/accessibility smoke review and completion approval.
