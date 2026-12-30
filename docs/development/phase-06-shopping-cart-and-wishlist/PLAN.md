# Phase 06 — Shopping Cart and Wishlist

## Objective

Deliver a real, server-authoritative shopping cart for guests and authenticated users, with a
guest cart cookie, merge-on-login, stock- and status-validated add/update/remove operations,
server-side price recalculation, a working cart page and header cart count, plus an
authenticated wishlist with toggle and page. No checkout button or fake actions in this phase.

## Scope

### In scope

- Migrations/models: `carts`, `cart_items`, `wishlists`, `wishlist_items` per DATABASE_DESIGN §4.5.
- `CartManager` (resolve/create current cart for user or guest cookie; issue hashed/encrypted
  cookie), `CartCalculator` (fresh totals from current product prices, availability, price-change
  flags, item count), cart actions (`AddToCart`, `UpdateCartItem`, `RemoveCartItem`,
  `ClearCart`) with stock/status validation and transaction/locking on quantity changes.
- Guest cart: `cart_token` httpOnly cookie (30 days, encrypted by Laravel cookies; DB stores
  SHA-256 hash of random token); cart persists across visits; `carts:prune` command removes stale
  guest/empty carts and their items.
- Merge-on-login: listener on `Illuminate\Auth\Events\Login` merges guest cart into user cart
  (sum quantities clamped to stock; active/in-stock products only; unavailable lines dropped;
  attach guest cart when user has none; delete guest cart; clear cookie; transaction). Works for
  all login paths including Fortify 2FA completion.
- Cart routes per ARCHITECTURE: `GET /cart`, `POST /cart/items`, `PATCH /cart/items/{cartItem}`,
  `DELETE /cart/items/{cartItem}`, `DELETE /cart`. All under `web` middleware; no auth required.
  `{cartItem}` scoped to current cart (ownership check → 404). CSRF protected.
- Validation rules: product exists + `status = active` + not soft-deleted; requested quantity
  integer 1..stock; resulting quantity ≤ stock; inactive/out-of-stock/draft/archived rejected with
  field/validation errors; per-cart max distinct lines (e.g. 100) and max quantity per line = stock;
  stock change between page load and submit surfaces clear error.
- Cart page (`/cart`): line items (image, name/type/condition badges, link to product, unit price,
  quantity selector 1..stock, line total, remove), price-change notice when current price differs
  from `unit_price_cents` at add time (totals always current), availability warnings when product
  became unavailable or quantity exceeds current stock, subtotal and item count, empty state with
  links to catalogs. **No checkout button in Phase 06** (checkout arrives Phase 07; no dead UI).
  Guests see informational "Sign in to keep your cart across devices" link (no fake modal).
- Header cart icon with real item count from shared Inertia prop (`cart.count`), rendered in
  `StoreLayout`; count updates after add/update/remove/clear. Shared prop middleware
  (`ShareCart`) only queries when cart/cookie exists; avoid creating a cart on every page view.
- `AddToCartButton` + `QuantitySelector` on product detail (replacing the read-only availability
  from Phase 05): quantity selector capped to stock, disabled with explicit out-of-stock message
  when unavailable, success toast/flash, validation errors displayed inline. Product cards remain
  link-only (no quick-add, no dead buttons); card listing rows continue linking to product detail.
- Wishlist: `WishlistManager` (one wishlist per user, created lazily), routes in
  `routes/account.php`: `GET /account/wishlist` (`account.wishlist.index`),
  `POST /account/wishlist/{product}` (toggle/add), `DELETE /account/wishlist/{product}` (remove) —
  all `auth`, `verified`; `{product}` must be active to add (archived/draft rejected 404/validation);
  removing allowed regardless of product state. Toggle returns back with flash toast (Inertia);
  product detail receives `wishlisted` boolean for authenticated users; wishlist page lists active
  products plus unavailable-state rows for items whose products are no longer active, with remove
  action and "Add to cart" for available products (real cart action). Guest clicking wishlist
  button is redirected by `auth` middleware to login with intended URL (no client-side fake).
- Wishlist page uses existing `AccountLayout` (built in Phase 00/02 shell); navigation entries only
  for live routes (account dashboard/orders/addresses arrive Phase 08). A minimal account nav/header
  consistent with the layout is acceptable without dead links.
- Enum requests/actions: `AddToCartRequest`, `UpdateCartItemRequest` (`quantity`), etc.
- Activity logs: no admin activity logging for cart actions; storefront actions not logged in
  activity_logs (document).

### Out of scope

- Checkout, coupons, shipping/tax, order creation (Phase 07); account dashboard/order history/
  address book/profile pages (Phase 08); admin cart management (never); persistent multi-currency
  carts (single store currency).

## Approach

1. Migrations + models (`Cart`, `CartItem`, `Wishlist`, `WishlistItem`) with enums/casts/relations;
   update DATABASE_DESIGN if any column differs (e.g. `token` hashed).
2. `CartManager` + middleware/shared prop + cookie handling; `CartCalculator` unit tests first.
3. Cart actions + controllers/requests + ownership scoping; feature tests for guest/auth/stock/
   inactive/price change/ownership.
4. Merge-on-login listener + tests across all merge branches; `carts:prune` command + tests.
5. React: `CartProvider`-style shared prop hook, `QuantitySelector`, `AddToCartButton`,
   `WishlistButton`, cart page, header count; wire product detail and wishlist page.
6. Wishlist manager/routes/controller + tests; UI + accessibility; full checks; docs; completion
   report.

## Deliverables

- `carts`, `cart_items`, `wishlists`, `wishlist_items` migrations/models; `CartManager`,
  `CartCalculator`, cart actions, requests, `CartController`; `MergeGuestCartOnLogin` listener;
  `carts:prune` command; `WishlistManager`, `WishlistController`, `WishlistItem` handling;
  shared `cart` Inertia prop middleware; React components/pages (`cart.tsx`, wishlist page,
  `AddToCartButton`, `QuantitySelector`, `WishlistButton`, header cart badge); tests.

## Dependencies

- Phase 03 products/inventory/status; Phase 05 product detail/storefront layout; Phase 02 auth
  events and account layout; Phase 00 cookie/session config.

## Risks

- Guest cart cookie lifecycle — always set/refresh cookie only when cart created/used; keep
  httpOnly + encrypted + sameSite=lax; never expose raw token; hashing in DB prevents token leak
  from DB dump; handle multiple tabs/devices (same cookie token; last write wins with DB state).
- Merge races/complexity — single transaction, lock user cart row, clamp to current stock, drop
  unavailable items, never exceed stock; clear guest cookie even on partial merge; log warnings in
  session flash if lines were clamped.
- Stale price/stock in cart — never trust stored `unit_price_cents` for totals; recalc every
  render; block checkout later when line invalid; show explicit messages now.
- Route binding IDOR on `{cartItem}` — resolve current cart first and check `cart_id`, return 404
  otherwise; tests for cross-cart access (guest A vs guest B, user A vs user B).
- Inertia partial reloads / shared props — share cart summary lazily via middleware; avoid N+1
  queries on every storefront page; tests assert header count.
- Wishlist auth UX — rely on server `auth` middleware; Inertia handles 409 redirect for XHR
  requests; retain intended URL.
- CSRF/large quantity abuse — validated integers; max line quantity = stock; rate limiting optional
  (Phase 11); no negative/overflow quantities.

## Exit Criteria

- Guests can add/update/remove/clear cart across requests via cookie; authenticated users have
  persistent user carts; guest cart merges on login per documented rules.
- Cart totals always match current DB prices; price-change notice works; cannot add beyond stock;
  cannot add/update inactive/out-of-stock/archived products; quantity/stock validation tested.
- Cart page and header count reflect real state; empty state honest; no checkout/dead button.
- Cross-cart item access denied (404); guest carts not accessible after another user's login.
- Wishlist toggle/list/remove works for authenticated verified users; guests redirected to login;
  wishlist page shows real items with add-to-cart for available products.
- `carts:prune` removes stale carts; tests cover pruning.
- Full checks pass; docs updated; completion report delivered for approval.
