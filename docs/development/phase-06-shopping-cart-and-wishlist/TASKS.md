# Phase 06 — Tasks

Status: Complete — implemented; all automated checks pass; awaiting owner approval.
Legend: `[x]` complete · `[ ]` pending · `[~]` in progress · `[-]` deferred.

## A. Schema & models

- [x] Migrations `create_carts_tables` (`carts`, `cart_items`, already present in baseline
      `2026_12_30_000004`), `create_wishlists_tables` (`wishlists`, `wishlist_items`, added in
      `2026_12_31_000005`) with FKs/indexes/uniques; verified migrate/down/up on SQLite
- [x] Models `Cart`, `CartItem`, `Wishlist`, `WishlistItem` with relations, casts, ULID generation
      for carts
- [x] Verify DATABASE_DESIGN notes: `carts.token` stores SHA-256 hash, unique; cookie carries raw
      token encrypted; document in TECHNICAL_NOTES
- [x] Factories for carts/items/wishlists

## B. Cart engine

- [x] `CartManager`: resolve user cart / guest cart from cookie hash; create guest cart + queue
      encrypted httpOnly cookie (30 days, sameSite lax, secure in production); hash helper;
      clear cookie helper; lookup without creating for shared prop
- [x] `CartCalculator`: `calculate(Cart)` → items with current product, unit price, line total,
      price_changed flag, availability (ok/insufficient_stock/unavailable), subtotal, count;
      clamps nothing silently (reports); eager loads images + detail badges
- [x] Actions (transactions + validation): `AddToCart` (active only, stock cap, existing line sums
      quantity, snapshot unit_price_cents on add/price change? update snapshot on add only),
      `UpdateCartItem` (1..stock, active check), `RemoveCartItem`, `ClearCart`
- [x] Ownership: controller resolves item by id within current cart only → 404 otherwise
- [x] Unit tests: `CartCalculator` totals/price change/availability; actions stock boundaries
- [x] `carts:prune` command (guest carts idle > 30 days; empty carts idle > 7 days; configurable
      options; chunked deletes; items cascade) + test

## C. Cart routes, controller, shared prop

- [x] `routes/cart.php` or storefront additions: `cart.show`, `cart.items.store`,
      `cart.items.update`, `cart.items.destroy`, `cart.destroy`
- [x] Form Requests: `AddToCartRequest` (product_id exists, quantity int 1..), `UpdateCartItemRequest`
      (quantity int 1..); controller validates stock/status through actions, maps DomainException/
      ValidationException to field errors or 422
- [x] `ShareCart` middleware (Inertia shared `cart: {count}` only; no cart creation on GET pages;
      resolves guest cookie hash/user cart) registered in `web` group for storefront/account pages
- [x] Feature tests: guest cart persistence across requests (cookie), separate guest carts,
      user cart persistence, add existing product increments + caps, stock exceeded rejected,
      inactive/out-of-stock/draft/archived rejected, update/remove/clear, cross-cart 404,
      totals from current price, price change flag when product price changes after add,
      max lines guard, unauthenticated access allowed

## D. Merge on login

- [x] `MergeGuestCartOnLogin` listener on `Illuminate\Auth\Events\Login`: locate guest cart via
      cookie → transaction: lock user cart, merge lines (sum clamped to stock; skip inactive/
      out-of-stock; drop unavailable), uniform merge into `firstOrCreate` user cart (guest cart
      deleted, whether or not the user had a cart), clear cookie, flash warning toast when
      clamped/dropped
- [x] Register listener in `AppServiceProvider`/event discovery; works for Fortify login, 2FA
      completion, remember-me login, registration auto-login (if applicable)
- [x] Tests: guest→user with no user cart (merged into new user cart, guest row deleted), with
      existing user cart (sum + clamp, user cart id unchanged), unavailable items dropped,
      out-of-stock dropped, no guest cart no-op, cookie cleared, next request header count
      correct, user cart not exposed to other guests

## E. Cart UI

- [x] Shared TS types `CartSummary`, `CartItem`; hook `useCart()` reading shared prop
- [x] Header cart icon + live count badge in `StoreLayout` (link `/cart`), mobile menu entry
- [x] `QuantitySelector` (min 1, max stock, accessible +/- buttons and input, disabled states)
- [x] `AddToCartButton` on product detail: quantity selector, submit via Inertia POST, loading/
      disabled state, inline errors, flash toast, out-of-stock disabled state; remove Phase 05
      read-only placeholder note
- [x] Cart page `pages/cart/show.tsx` (existing component path; docs also referred to
      `storefront/cart.tsx`): line items, badges, remove, quantity updates (on change with
      pending state), subtotal, count, price-change notice, stock warnings, unavailable row
      states (remove allowed), empty state with catalog links, guest sign-in hint; no checkout
      button
- [x] Toast/flash rendering for cart actions (existing Phase 00/01 mechanism)
- [x] Feature/Inertia tests for cart page props (items, totals, warnings, count) + component logic
      where valuable

## F. Wishlist

- [x] `WishlistManager` (`forUser`/`getOrCreate` for user; idempotent `add`, `remove`, `has`,
      `toggle`; only active products addable via controller check)
- [x] `WishlistController@index/store/destroy`; routes `account.wishlist.index` (GET
      `/account/wishlist`), `store` (POST `/account/wishlist/{product}`), `destroy` (DELETE
      `/account/wishlist/{product}`) with `auth`,`verified`; semantics: POST is idempotent add,
      DELETE removes (UI button reflects `wishlisted` state)
- [x] Account wishlist page under `AccountLayout`: product cards with availability, remove
      button, add-to-cart for available products, unavailable item handling, empty state;
      account nav only live links
- [x] `WishlistButton` on product detail (`wishlisted` prop), POST/DELETE via Inertia, guest click
      triggers server auth redirect to login with intended URL
- [x] Tests: guest redirected to login (GET page + POST/DELETE), verified user toggle add/remove,
      idempotent add, duplicate prevented, archived/draft product add rejected, existing wishlist
      item of archived product shown as unavailable, wishlist index renders real items, unique
      constraint respected

## G. Quality & wrap-up

- [x] N+1 check on cart page/shared prop (assert query count reasonable); eager loads in place
- [x] Accessibility: quantity controls labels/keyboard, cart table semantics, live region for
      count updates, wishlist button aria-pressed
- [x] Update `TECHNICAL_NOTES.md`, `TESTING.md`, `DATABASE_DESIGN.md` (token hashing note),
      `PROGRESS.md`, `DECISIONS.md` if new decisions
- [x] Full checks: tests, lint, PHPStan, TS types, build, `npm run check`
- [x] Completion report; wait for approval
