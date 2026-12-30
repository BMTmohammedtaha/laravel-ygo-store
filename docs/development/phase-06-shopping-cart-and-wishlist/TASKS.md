# Phase 06 — Tasks

Status: Not started (blocked by Phase 05 approval).
Legend: `[x]` complete · `[ ]` pending · `[~]` in progress · `[-]` deferred.

## A. Schema & models

- [ ] Migrations `create_carts_tables` (`carts`, `cart_items`), `create_wishlists_tables`
      (`wishlists`, `wishlist_items`) with FKs/indexes/uniques; verify up/down on SQLite
- [ ] Models `Cart`, `CartItem`, `Wishlist`, `WishlistItem` with relations, casts, ULID generation
      for carts
- [ ] Verify DATABASE_DESIGN notes: `carts.token` stores SHA-256 hash, unique; cookie carries raw
      token encrypted; document in TECHNICAL_NOTES
- [ ] Factories for carts/items/wishlists

## B. Cart engine

- [ ] `CartManager`: resolve user cart / guest cart from cookie hash; create guest cart + queue
      encrypted httpOnly cookie (30 days, sameSite lax, secure in production); hash helper;
      clear cookie helper; lookup without creating for shared prop
- [ ] `CartCalculator`: `calculate(Cart)` → items with current product, unit price, line total,
      price_changed flag, availability (ok/insufficient_stock/unavailable), subtotal, count;
      clamps nothing silently (reports); eager loads images + detail badges
- [ ] Actions (transactions + validation): `AddToCart` (active only, stock cap, existing line sums
      quantity, snapshot unit_price_cents on add/price change? update snapshot on add only),
      `UpdateCartItem` (1..stock, active check), `RemoveCartItem`, `ClearCart`
- [ ] Ownership: controller resolves item by id within current cart only → 404 otherwise
- [ ] Unit tests: `CartCalculator` totals/price change/availability; actions stock boundaries
- [ ] `carts:prune` command (guest carts idle > 30 days; empty carts idle > 7 days; configurable
      options; chunked deletes; items cascade) + test

## C. Cart routes, controller, shared prop

- [ ] `routes/cart.php` or storefront additions: `cart.show`, `cart.items.store`,
      `cart.items.update`, `cart.items.destroy`, `cart.destroy`
- [ ] Form Requests: `AddToCartRequest` (product_id exists, quantity int 1..), `UpdateCartItemRequest`
      (quantity int 1..); controller validates stock/status through actions, maps DomainException/
      ValidationException to field errors or 422
- [ ] `ShareCart` middleware (Inertia shared `cart: {count}` only; no cart creation on GET pages;
      resolves guest cookie hash/user cart) registered in `web` group for storefront/account pages
- [ ] Feature tests: guest cart persistence across requests (cookie), separate guest carts,
      user cart persistence, add existing product increments + caps, stock exceeded rejected,
      inactive/out-of-stock/draft/archived rejected, update/remove/clear, cross-cart 404,
      totals from current price, price change flag when product price changes after add,
      max lines guard, unauthenticated access allowed

## D. Merge on login

- [ ] `MergeGuestCartOnLogin` listener on `Illuminate\Auth\Events\Login`: locate guest cart via
      cookie → transaction: lock user cart, merge lines (sum clamped to stock; skip inactive/
      out-of-stock; drop unavailable), attach guest cart if no user cart, delete guest cart,
      clear cookie, flash notice when clamped/dropped
- [ ] Register listener in `AppServiceProvider`/event discovery; works for Fortify login, 2FA
      completion, remember-me login, registration auto-login (if applicable)
- [ ] Tests: guest→user with no user cart (attach), with existing user cart (sum + clamp),
      unavailable items dropped, out-of-stock dropped, no guest cart no-op, cookie cleared,
      next request header count correct, user cart not exposed to other guests

## E. Cart UI

- [ ] Shared TS types `CartSummary`, `CartItem`; hook `useCart()` reading shared prop
- [ ] Header cart icon + live count badge in `StoreLayout` (link `/cart`), mobile menu entry
- [ ] `QuantitySelector` (min 1, max stock, accessible +/- buttons and input, disabled states)
- [ ] `AddToCartButton` on product detail: quantity selector, submit via Inertia POST, loading/
      disabled state, inline errors, flash toast, out-of-stock disabled state; remove Phase 05
      read-only placeholder note
- [ ] Cart page `storefront/cart.tsx`: line items, badges, remove, quantity updates (debounced or
      on change with pending state), subtotal, count, price-change notice, stock warnings,
      unavailable row states (remove allowed), empty state with catalog links, guest sign-in hint;
      no checkout button
- [ ] Toast/flash rendering for cart actions (existing Phase 00/01 mechanism)
- [ ] Feature/Inertia tests for cart page props (items, totals, warnings, count) + component logic
      where valuable

## F. Wishlist

- [ ] `WishlistManager` (getOrCreate for user; add/toggle/remove; only active products addable)
- [ ] `WishlistController@index/store/destroy`; routes `account.wishlist.index` (GET
      `/account/wishlist`), `store` (POST `/account/wishlist/{product}`), `destroy` (DELETE
      `/account/wishlist/{product}`) with `auth`,`verified`; toggle semantics documented
- [ ] Account wishlist page under `AccountLayout`: product cards with availability, remove
      button, add-to-cart for available products, unavailable item handling, empty state;
      account nav only live links
- [ ] `WishlistButton` on product detail (`wishlisted` prop), POST/DELETE via Inertia, guest click
      triggers server auth redirect to login with intended URL
- [ ] Tests: guest redirected to login (GET page + POST/DELETE), verified user toggle add/remove,
      idempotent add, duplicate prevented, archived/draft product add rejected, existing wishlist
      item of archived product shown as unavailable, wishlist index renders real items, unique
      constraint respected

## G. Quality & wrap-up

- [ ] N+1 check on cart page/shared prop (assert query count reasonable); eager loads in place
- [ ] Accessibility: quantity controls labels/keyboard, cart table semantics, live region for
      count updates, wishlist button aria-pressed
- [ ] Update `TECHNICAL_NOTES.md`, `TESTING.md`, `DATABASE_DESIGN.md` (token hashing note),
      `PROGRESS.md`, `DECISIONS.md` if new decisions
- [ ] Full checks: tests, lint, PHPStan, TS types, build, `npm run check`
- [ ] Completion report; wait for approval
