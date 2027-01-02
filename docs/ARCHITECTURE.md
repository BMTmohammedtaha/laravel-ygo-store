# Architecture

> Status: Approved by owner 2026-12-30; implementation follows phase-by-phase approval. "As-is"
> sections describe the inspected starter. Phase 00 baseline remediation complete.
> Related: `DATABASE_DESIGN.md`, `DECISIONS.md`, `DEVELOPMENT_ROADMAP.md`.

## 1. As-Is Architecture (Starter, Verified)

### 1.1 Stack

| Layer | Current implementation |
|---|---|
| Language/runtime | PHP `^8.3` (requires), local PHP 8.5.14 |
| Backend | Laravel 13.50, Fortify 1.45, Inertia Laravel 3.8, Wayfinder 0.1.23 |
| Frontend | React 19.2, TypeScript 5.7, Inertia React 3, Tailwind CSS v4, shadcn/ui (new-york), Radix UI, lucide-react, sonner |
| Build | `vite-plus` (`vp`), `@inertiajs/vite`, `@laravel/vite-plugin-wayfinder`, `@tailwindcss/vite`, react compiler enabled |
| DB (local) | SQLite (`database/database.sqlite`), database-backed cache/queue/session |
| DB (production target) | MySQL (config present, `pdo_mysql` installed, not used locally yet) |
| Tests/QA | PHPUnit 12.5, Larastan level 7, Pint, `composer ci:check` |

### 1.2 Existing domain code

- **Auth**: Fortify routes (registration, login, logout, forgot/reset password, email verification,
  2FA challenge/setup, passkey verify/register, password confirmation). Custom response classes
  redirect to the current team's dashboard. `CreateNewUser` creates a user + personal team in a DB
  transaction.
- **Teams**: `Team`, `Membership`, `TeamInvitation`, `HasTeams` trait; `EnsureTeamMembership`
  middleware; `TeamPolicy`; settings pages and modals for team CRUD/members/invitations; team
  switcher; `SetTeamUrlDefaults` sets URL defaults for `{current_team}`.
- **Settings**: profile update/delete, password update, 2FA management, passkeys, appearance.
- **Localization (Phase 19, in progress)**: `SetLocale` resolves the authenticated user preference,
  session choice, configured store default, then English; Inertia shares locale/direction/options,
  and `LocaleController` validates guest/session and user preference changes. React catalogs are
  typed in `resources/js/i18n/catalogs.ts`; backend strings use Laravel `lang/{locale}` files.
- **Dashboard**: `/{current_team}/dashboard`, currently placeholder-pattern layout plus pending
  invitations modal.
- **Frontend shell**: `resources/js/app.tsx` resolves layouts by page name (`welcome` → none,
  `auth/*` → AuthLayout, `settings/*`/`teams/*` → AppLayout + SettingsLayout, else AppLayout);
  sidebar default layout; appearance (light/dark/system) via cookie + class.
- **Chisel markers**: `/* @chisel-* */` comments exist in auth/fortify files and are used by the
  installer to enable/disable features. Preserve them; do not break marker pairs.

### 1.3 Gaps relative to the store requirements

No product/card/order/cart/coupon/RBAC/content tables or models; no admin area; no storefront;
no public static pages; no media library; no policy layer beyond TeamPolicy; no checkout/payment
abstraction; no search; no order/inventory logic; no API routes; no image processing service.

## 2. Target Architecture (Proposed)

### 2.1 Principles

1. **Modular monolith** — one Laravel app, Inertia + React frontend, clear domain boundaries by
   folder and naming, not microservices.
2. **Thin controllers, explicit write use-cases** — validation in Form Requests, writes in Action
   classes, reusable domain logic in Services, business rules in models/enums/policies.
3. **Server is the source of truth** — prices, discounts, shipping, tax, stock and totals are always
   recomputed from DB; frontend values are display-only.
4. **Immutable financial history** — orders snapshot purchased data; stock changes are an
   append-only ledger; product soft deletes never destroy order history.
5. **No fake UI** — every button/route either performs a real action or is not rendered yet
   (features are enabled phase by phase).
6. **Backward compatible** — existing auth, settings, teams routes and tests stay working.

### 2.2 Backend layer map

```
app/
├── Actions/                 # Write use-cases (single-purpose, transaction-aware)
│   ├── Fortify/             # existing
│   ├── Teams/               # existing
│   ├── Cart/                # AddToCart, UpdateCartItem, RemoveCartItem, MergeGuestCart
│   ├── Checkout/            # PlaceOrder, ApplyCoupon
│   ├── Orders/              # TransitionOrderStatus, CancelOrder, RecordPayment, RefundOrder, CreateShipment
│   └── Catalog/             # CreateProduct, UpdateProduct, ArchiveProduct, AdjustStock, ImportProducts
├── Concerns/                # existing traits + store traits (HasUlid, HasMoney helpers as needed)
├── Console/Commands/        # store:create-admin, orders:expire-unpaid, carts:prune, imports
├── Data/                    # small readonly DTOs (cart totals, payment result, import rows)
├── Enums/                   # ProductType, ProductStatus, CardType, CardAttribute, CardEdition, DeckZone,
│                            # SealedType, AccessoryType, OrderStatus, PaymentStatus, CouponType, ...
├── Events/                  # OrderPlaced, OrderStatusChanged, PaymentRecorded, ProductStockAdjusted
├── Exceptions/              # InsufficientStockException, InvalidOrderTransitionException
├── Http/
│   ├── Controllers/
│   │   ├── Storefront/      # Home, Catalog, Product, Card, Search, Page, Contact
│   │   ├── Cart/            # CartController
│   │   ├── Checkout/        # CheckoutController
│   │   ├── Account/         # AccountDashboard, Order, Address, Profile, Wishlist
│   │   ├── Admin/           # Dashboard, Products, ProductImages, Stock, Cards, CardSets, ReferenceData,
│   │   │                    # Orders, Shipments, Customers, Coupons, Banners, HomepageSections, Pages,
│   │   │                    # Settings, ShippingMethods, Users, Roles, Reports, ActivityLogs, Imports/Exports
│   │   └── Settings/, Teams/ # existing
│   ├── Middleware/          # existing + EnsureAccountActive (Phase 09), SecurityHeaders (Phase 11)
│   ├── Requests/            # Form Requests grouped by domain (Storefront/, Cart/, Checkout/, Account/, Admin/)
│   └── Resources/           # optional API resources for JSON endpoints (search suggestions)
├── Jobs/                    # ImportProductsJob, ExportProductsJob, BulkCreateProductsJob, GenerateReportJob?, SendQueuedNotifications
├── Listeners/               # MergeGuestCartOnLogin, SendOrderNotifications, LogOrderActivity
├── Models/                  # existing + Product, ProductImage, ProductCategory, Card, CardPrinting, CardSet,
│                            # Archetype, CardRarity, CardCondition, Language, Deck, DeckCard, details models,
│                            # InventoryMovement, Cart, CartItem, Wishlist, WishlistItem, Address, Order,
│                            # OrderItem, OrderAddress, Payment, Shipment, ShippingMethod, Coupon, CouponUsage,
│                            # Banner, HomepageSection, Page, StoreSetting, ContactMessage, ActivityLog,
│                            # Role, Permission, BulkProductBatch
├── Notifications/           # OrderConfirmation, OrderStatusChanged, PaymentReceived, LowStock, ContactMessage
├── Policies/                # existing TeamPolicy + ProductPolicy, OrderPolicy, AddressPolicy, WishlistPolicy,
│                            # CartPolicy? (cart ownership), CouponPolicy, RolePolicy, UserPolicy
├── Providers/               # existing + StoreServiceProvider? (only if needed; prefer AppServiceProvider bindings)
├── Rules/                   # existing + domain rules (ValidCouponCode, etc. as needed)
└── Services/
    ├── Catalog/             # ProductQueryBuilder (filters/sort), ProductService, ProductImageService, CardImportService
    ├── Search/              # SearchService, SearchSuggestionService
    ├── Cart/                # CartManager, CartCalculator, CartPresenter
    ├── Checkout/            # CheckoutService, ShippingCalculator, TaxCalculator, CouponService, OrderNumberGenerator
    ├── Inventory/           # InventoryService (lock, adjust, ledger, low-stock events)
    ├── Orders/              # OrderStatusService, OrderSnapshotBuilder, PaymentService
    ├── Payments/            # Contracts/PaymentGateway, Gateways/ManualGateway, CashOnDeliveryGateway, GatewayManager
    ├── Content/             # StoreSettingService (typed cached settings), PageRenderer
    ├── Media/               # ImageProcessor (GD: resize/WebP thumbnails), UploadValidator
    └── Audit/               # ActivityLogger
```

Naming: singular domain models; plural tables; enum-backed string columns; Form Requests named
`Store{Model}Request` / `Update{Model}Request`; actions as verbs (`PlaceOrder`, `AddToCart`).
Services are stateless and injected via constructor. Use `DB::transaction()` at the action boundary.

### 2.3 Target directory structure (frontend)

```
resources/js/
├── app.tsx                         # layout resolver extended (see below)
├── components/
│   ├── ui/                         # existing shadcn primitives (unchanged)
│   ├── store/                      # ProductCard, CardListingCard, ProductGrid, ProductFilters, SearchBar,
│   │                               # SearchSuggestions, PriceDisplay, ConditionBadge, RarityBadge, StockBadge,
│   │                               # QuantitySelector, AddToCartButton, WishlistButton, CartSummary, Pagination,
│   │                               # ProductGallery, OrderStatusBadge, SectionHeading, EmptyState, Breadcrumbs
│   ├── account/                    # AccountNav, AddressForm, OrderSummaryCard, AddressCard, ProfileForm
│   └── admin/                      # AdminDataTable, DashboardStatCard, ProductForm (per type), ImageUploader,
│                                   # StockAdjuster, FilterBar, FormField, ConfirmDialog, MarkdownEditor
├── layouts/
│   ├── store/store-layout.tsx      # header (nav, search, cart, account), footer, flash toasts
│   ├── account/account-layout.tsx  # StoreLayout + account sidebar/nav
│   ├── admin/admin-layout.tsx      # admin sidebar + topbar + breadcrumbs
│   ├── auth/*, settings/*, app/*   # existing (kept for starter pages)
├── pages/
│   ├── storefront/                 # home, catalog, product, card, search, advanced-search, page
│   ├── cart/                       # show
│   ├── checkout/                   # show, confirmation
│   ├── account/                    # dashboard, orders/index, orders/show, addresses, profile, wishlist
│   ├── admin/                      # dashboard, products/*, cards/*, card-sets/*, reference data,
│   │                               # orders/*, customers/*, coupons/*, banners/*, homepage/*, pages/*,
│   │                               # settings/*, shipping-methods/*, users/*, roles/*, reports/*,
│   │                               # activity-logs/*, inventory/*
│   └── auth/, settings/, teams/    # existing
├── lib/                            # utils, formatMoney, query-string helpers, pagination helpers
├── types/                          # existing + store.ts, product.ts, order.ts, cart.ts, admin.ts ...
└── actions/, routes/, wayfinder/   # generated by Wayfinder (ignored by lint/format)
```

Layout resolution in `app.tsx` (append to existing switch, preserving existing rules):

- `storefront/*`, `cart/*`, `checkout/*` → `StoreLayout`
- `account/*` → `[StoreLayout, AccountLayout]` (or `AccountLayout` renders store shell)
- `admin/*` → `AdminLayout`
- existing `auth/*`, `settings/*`, `teams/*`, default → unchanged

### 2.4 Route map

Conventions: named routes everywhere; Wayfinder helpers on the frontend; route files split and
required from `routes/web.php`. Existing routes (`/`, `/{current_team}/dashboard`, `/settings/*`,
Fortify auth routes, `/invitations/*`) remain.

**Public storefront** (`routes/storefront.php`, no auth)

| Method | URI | Name | Purpose |
|---|---|---|---|
| GET | `/` | `home` | Homepage (existing route name kept; component becomes storefront home) |
| GET | `/products` | `products.index` | All products catalog |
| GET | `/singles` | `singles.index` | Singles catalog |
| GET | `/decks` | `decks.index` | Decks catalog |
| GET | `/sets` | `sets.index` | Product sets catalog (`set` products) |
| GET | `/card-sets` | `card-sets.index` | Card sets browse (release sets and card counts) |
| GET | `/sealed` | `sealed.index` | Sealed catalog |
| GET | `/lots` | `lots.index` | Lots catalog |
| GET | `/playmats` | `playmats.index` | Playmats catalog (`accessory` + subtype `playmat`) |
| GET | `/sleeves` | `sleeves.index` | Sleeves catalog (`accessory` + subtype `sleeves`) |
| GET | `/accessories` | `accessories.index` | All accessories |
| GET | `/products/{product:ulid}` | `products.show` | Product detail (all types; gallery, availability and type-specific composition) |
| GET | `/cards/{card:slug}` | `cards.show` | Card detail + all sellable listings (condition/rarity/edition/language/price/stock) |
| GET | `/cards` | `cards.index` | Public card database |
| GET | `/search` | `search.index` | Search results across products, cards, and sets |
| GET | `/search/suggestions` | `search.suggestions` | JSON suggestions (debounced, rate-limited) |
| GET | `/advanced-search` | `search.advanced` | Advanced search + filters |
| GET | `/cart` | `cart.show` | Cart page |
| POST | `/cart/items` | `cart.items.store` | Add product |
| PATCH | `/cart/items/{cartItem}` | `cart.items.update` | Update quantity |
| DELETE | `/cart/items/{cartItem}` | `cart.items.destroy` | Remove item |
| DELETE | `/cart` | `cart.destroy` | Clear cart |
| GET | `/about` | `pages.about` | About us (from `pages`) |
| GET | `/faq` | `pages.faq` | FAQ content from `pages` |
| GET | `/shipping-policy` | `pages.shipping-policy` | Published shipping policy page |
| GET | `/return-policy` | `pages.return-policy` | Published return policy page |
| GET | `/privacy-policy` | `pages.privacy-policy` | Published privacy policy page |
| GET | `/terms` | `pages.terms` | Published terms page |
| GET | `/pages/{slug}` | `pages.show` | Other published static pages |
| GET | `/contact` | `contact.show` | Contact page |
| POST | `/contact` | `contact.store` | Persist message and queue store notification |
| POST | `/contact` | `contact.store` | Submit contact message (rate-limited) |
| GET | `/faq` | `pages.faq` | FAQ |
| GET | `/shipping-policy` | `pages.shipping` | Shipping policy |
| GET | `/return-policy` | `pages.returns` | Return policy |
| GET | `/privacy-policy` | `pages.privacy` | Privacy policy |
| GET | `/terms` | `pages.terms` | Terms and conditions |
| GET | `/pages/{page:slug}` | `pages.show` | Additional published static pages |

**Customer account** (`routes/account.php`, `auth`; `verified` where appropriate; prefix `/account`, name `account.*`)

| Method | URI | Name | Purpose |
|---|---|---|---|
| GET | `/account` | `account.dashboard` | Customer dashboard overview |
| GET | `/account/orders` | `account.orders.index` | Order history (filter/paginate) |
| GET | `/account/orders/{order:ulid}` | `account.orders.show` | Order detail + tracking |
| GET | `/account/profile` | `account.profile.edit` | Profile form |
| PATCH | `/account/profile` | `account.profile.update` | Update name/email/phone (email change resets verification) |
| PATCH | `/account/password` | `account.password.update` | Change password (reuses Fortify validation; or link to `/settings/security`) |
| GET | `/account/addresses` | `account.addresses.index` | Address book |
| POST | `/account/addresses` | `account.addresses.store` | Create address |
| GET | `/account/addresses/{address}/edit` | `account.addresses.edit` | Edit address (or modal) |
| PATCH | `/account/addresses/{address}` | `account.addresses.update` | Update address |
| DELETE | `/account/addresses/{address}` | `account.addresses.destroy` | Delete address |
| GET | `/account/wishlist` | `account.wishlist.index` | Wishlist |
| POST | `/account/wishlist/{product}` | `account.wishlist.store` | Toggle/add product to wishlist (JSON or redirect) |
| DELETE | `/account/wishlist/{product}` | `account.wishlist.destroy` | Remove from wishlist |

**Checkout & orders** (`routes/checkout.php`, `auth` + rate limit `checkout`)

| Method | URI | Name | Purpose |
|---|---|---|---|
| GET | `/checkout` | `checkout.show` | Checkout page (address, shipping method, payment method, coupon, summary) |
| POST | `/checkout/coupon` | `checkout.coupon.apply` | Apply coupon to checkout/cart (server-validated) |
| DELETE | `/checkout/coupon` | `checkout.coupon.remove` | Remove applied coupon |
| POST | `/checkout` | `checkout.store` | Place order (transaction) |
| GET | `/orders/{order:ulid}/confirmation` | `orders.confirmation` | Order confirmation (owner only) |

**Admin** (`routes/admin.php`, `auth`, `verified`, `can:admin.access`; prefix `/admin`, name `admin.*`)

| Group | Routes |
|---|---|
| Dashboard | `GET /admin` → `admin.dashboard` |
| Products | resource `/admin/products` (index, create, store, show, edit, update, destroy = archive); `POST /admin/products/{product}/images`; `PATCH /admin/products/{product}/images/{image}` (primary/alt/sort); `DELETE /admin/products/{product}/images/{image}`; `POST /admin/products/{product}/stock` (adjust); `GET /admin/products/{product}/stock` (ledger); `POST /admin/products/bulk` (bulk action); `GET/POST /admin/products/bulk-create` (queued bulk creation, `products.bulk_create`); `GET/POST /admin/products/import`; `GET /admin/products/export`; `GET /admin/products/generate-sku`; `GET /admin/products/generate-slug`; `GET /admin/products/ygoprodeck/search`; `POST /admin/products/ygoprodeck/stage`. Product-owner admins are scoped to `owner_id = auth user`; null-owned products are global-admin-only. |
| Card data | resource `/admin/cards`; nested printings `/admin/cards/{card}/printings`; `/admin/card-sets`; `/admin/archetypes`; `/admin/rarities`; `/admin/conditions`; `/admin/languages`; `/admin/categories`; card import `GET/POST /admin/card-imports` |
| Orders | `GET /admin/orders`; `GET /admin/orders/{order}`; `PATCH /admin/orders/{order}/status`; `PATCH /admin/orders/{order}/payment`; `POST /admin/orders/{order}/cancel`; `POST /admin/orders/{order}/refund`; `POST /admin/orders/{order}/shipments`; `PATCH /admin/orders/{order}/shipments/{shipment}`; `GET /admin/orders/{order}/invoice`; `GET /admin/orders/{order}/packing-slip` |
| Customers | `GET /admin/customers`; `GET /admin/customers/{user}`; `PATCH /admin/customers/{user}/status` |
| Marketing/content | resource `/admin/coupons`; resource `/admin/banners`; resource `/admin/homepage-sections`; resource `/admin/pages`; `/admin/contact-messages` (index/show/mark read) |
| Configuration | `GET/PATCH /admin/settings` (groups: general, currency, tax, checkout, notifications); resource `/admin/shipping-methods`; `GET /admin/payment-methods` (enabled gateway toggles) |
| Access control | resource `/admin/users` (admin/staff users); resource `/admin/roles` (permissions matrix); `GET /admin/activity-logs`; `GET /admin/reports` (sales, products, inventory) |

**JSON/API surface**: Includes `GET /search/suggestions` and the admin-only YGOPRODeck lookup/stage
endpoints used by the product create form. Other interactions use Inertia requests. Laravel Sanctum and
`/api/*` are intentionally not added until an external client exists.

### 2.5 Request lifecycle examples

**Catalog listing**: route → `CatalogController@index` → `ProductQueryBuilder` (validates/whitelists
filter+sort query params, applies `status=active`, type/category scope, joins for single filters,
eager loads card printing/card/images) → `paginate(24)->withQueryString()` → `Inertia::render`
with products, filter options (sets, rarities, languages, editions, conditions, archetypes, price
bounds) and current filters.

**Add to cart**: `StoreCartItemRequest` → `CartController@store` → `CartManager::resolveCart()`
(user cart or guest cart identified by encrypted `cart_token` cookie) → `AddToCart` action:
begin transaction, lock/read product, reject inactive/non-purchasable, check existing qty + new qty
≤ stock, upsert `cart_items`, commit → redirect back with toast. Cart minimum is validated at
checkout again; stock is reserved only at order placement.

**Place order** (`PlaceOrder` action, DB transaction):
1. Resolve authenticated user's cart with items (`lockForUpdate` on product rows in deterministic
   product-id order to avoid deadlocks).
2. Validate cart not empty; every product `active`; requested quantity ≤ `stock_quantity`.
3. Recompute line prices from `products.price_cents`; apply validated coupon via `CouponService`;
   compute shipping via `ShippingCalculator` for selected active method; compute tax via
   `TaxCalculator`.
4. Create `orders` (status `pending`, payment_status `pending`, order number, snapshots),
   `order_addresses` (shipping + billing when different), `order_items` (with `product_snapshot`
   JSON), `payments` (method, pending, amount = grand total), `coupon_usages` (if coupon).
5. Decrement stock through `InventoryService::decrement()` for each item, writing `inventory_movements`
   rows (`sale`, reference order) — guard `stock_quantity >= qty`, throw `InsufficientStockException`
   to roll back the whole order.
6. Delete cart items / mark cart consumed.
7. Dispatch `OrderPlaced` after commit (`DB::afterCommit`) for queued confirmation email + activity log.
8. Redirect to `orders.confirmation`.

Payment status remains `pending`; admin (or future gateway callback) calls `PaymentService` to
record payment → order payment_status `paid` (+ optional order status confirmation workflow).

### 2.6 Authentication & authorization

- **Customers**: existing Fortify (session, verified email, 2FA, passkeys) unchanged. Registration
  additionally assigns the seeded `customer` role inside the existing `CreateNewUser` transaction.
  Per approved O-05, post-login/registration/2FA/passkey/verification responses land on the
  storefront `/` (intended URL honored) in Phase 02; admins land on `/admin` once Phase 04 adds the
  dashboard. Teams routes/settings/dashboard remain available (O-02).
- **Admin**: no separate guard. New global RBAC:
  - Tables `roles`, `permissions`, `permission_role`, `role_user` (Phase 02).
  - Seeded roles: `admin` (system, all permissions), `customer` (no admin permissions).
  - `User::roles()`, `hasRole()`, `hasPermission()`, `isAdmin()`.
  - `Gate::before(fn (User $u) => $u->hasRole('admin') ? true : null)`; granular permissions for
    future staff roles; `can:admin.access` middleware on the admin route group.
  - Policies for ownership checks (orders, addresses, wishlists) and admin capabilities; Form
    Requests authorize via policies or `$this->user()->can(...)`.
- **Admin bootstrap**: `php artisan store:create-admin {email} {--name=}` interactive password
  prompt (or creates/updates user and assigns `admin` role); `DatabaseSeeder` in local/test may seed
  a known local admin only when explicitly requested.
- **Account status** (`users.is_active`, Phase 09): inactive users are blocked from admin/customer
  actions and new logins; existing sessions invalidated by middleware.
- **2FA/passkeys**: remain available; admin 2FA enforcement is an operational setting (Phase 09/12).
- **Teams**: preserved as-is; not used for store authorization. A user can still own a personal team
  created at registration (consumed by existing tests and starter pages).

### 2.7 Frontend architecture

- **Routing/data**: Inertia pages receive typed props from controllers; GET filters reflected in
  query string (shareable/bookmarkable URLs, browser back/forward works). Form submissions use
  Inertia `<Form>` or `useForm`; validation errors returned as standard Laravel bags.
- **State**: no global state library; cart count, currency, auth, flash toast, store settings come
  from shared Inertia props (`HandleInertiaRequests`). Local UI state via hooks. Search suggestions
  fetched client-side with debounce + abort controller.
- **Components**: presentational store components in `components/store/*` (named exactly as
  required: `ProductCard`, `CardListingCard`, `ProductGrid`, `ProductFilters`, `SearchBar`,
  `SearchSuggestions`, `PriceDisplay`, `ConditionBadge`, `RarityBadge`, `StockBadge`,
  `QuantitySelector`, `AddToCartButton`, `WishlistButton`, `CartSummary`, `Pagination`,
  `Breadcrumbs`, `ProductGallery`, `OrderStatusBadge`, `AdminDataTable`, `DashboardStatCard`).
  Components accept typed props and never calculate authoritative totals/prices (formatting only via
  `formatMoney(cents, currency)`).
- **Styling**: Tailwind v4 tokens in `resources/css/app.css`, shadcn primitives; brand tokens
  (primary/ accent / chart / semantic stock colors) added in Phase 01; light + dark themes
  supported; mobile-first responsive breakpoints; accessible focus states, labels, aria attributes.
- **Wayfinder**: route helpers generated by Vite plugin; names must stay stable. Pages use
  generated helpers for internal links/forms where practical.
- **Shared props** (extended in Phase 01): `auth.user` (id, name, email, roles, is_admin,
  email_verified_at), `store` (name, currency code/symbol, tax flags), `cart` (`item_count`,
  subtotal preview for header), `flash` (`toast`, `status`), `appearance` existing.
  Keep existing `name`, `sidebarOpen`, `currentTeam`, `teams` for starter pages/tests.

### 2.8 Money, pricing and tax

- Integer minor units (`*_cents`, `BIGINT`/`UNSIGNED BIGINT`) everywhere; currency code `CHAR(3)`
  on orders/payments/carts (single store currency in v1, default `USD` via `store_settings`).
- Display helper formats via `Intl.NumberFormat` on frontend and a PHP `Money` formatter for
  admin/print views.
- Calculations use integer arithmetic; percentage discounts use basis points (`value` in `% * 100`,
  e.g. 1500 = 15.00%) with floor/round-half-up rule defined in `CouponService`, capped by
  `max_discount_cents`, and allocated at order level (not per line) in v1.
- Tax: single rate (`tax.rate_bps`), `tax.prices_include_tax` flag, optional shipping tax;
  computed on discounted merchandise subtotal. Rounding documented in Phase 07 tests.

### 2.9 Inventory integrity

- `products.stock_quantity` unsigned integer, `low_stock_threshold` nullable.
- All mutations go through `InventoryService` (`adjust`, `set`, `increment`, `decrement`), each
  writing an `inventory_movements` row (delta, before, after, type, reference, user, note) within a
  transaction; reads use `lockForUpdate` before stock checks in checkout.
- Admin product create sets initial stock via inventory service (`initial`/`import` movement).
- Order placement decrements (`sale`), cancellation restocks (`cancellation`), returns/refunds can
  restock via explicit admin action (`return`), admin edits create `adjustment` movements.
- Stock never below zero: DB guard + service check + transaction rollback; friendly error identifies
  the affected product.
- Low stock notification when `stock_quantity <= low_stock_threshold` (per-product or store default)
  after a decrease/restock crossing threshold (queued notification to admin users; debounced via
  cache to avoid spam).

### 2.10 Search

- `SearchService`: global query across products (name, sku), cards (name, archetype), card sets
  (name, code), card printings (set code, card number), accessories (brand/model). Normalized
  lowercase `search_name` columns/`whereLike` for SQLite+MySQL portability; whitelisted filters;
  relevance ordering (exact > prefix > contains) via `CASE` expressions; paginated results grouped
  by type (Products, Cards, Sets) or unified with type badges.
- `SearchSuggestionService`: top 8 suggestions (cards/products/sets) with type, name, subtitle
  (set code / SKU), URL; JSON endpoint with debounce, min length 2, rate limiter (60/min/IP).
- Optional MySQL FULLTEXT index added conditionally (`if driver === mysql`) in Phase 11 if
  measured need; SQLite tests use LIKE fallback. No Scout/external search engine dependency.

### 2.11 Media

- Public disk (`storage/app/public`, `php artisan storage:link`) with directories per domain:
  `products/{ulid}/`, `cards/{ulid}/`, `sets/{slug}/`, `banners/{ulid}/`, `pages/{ulid}/`.
- Upload validation: `image`, mimes `jpg,jpeg,png,webp`, max 5 MB, max dimensions, server-side
  re-encode via GD (`ImageProcessor`) into WebP + thumbnail sizes (e.g., 400px, 800px, original cap),
  randomized filenames, EXIF stripped (re-encode). SVG never accepted. `ProductImage` stores path,
  width/height, alt, primary flag, sort.
- Card images may come from import URL (`image_source_url`); local upload preferred. Import job
  downloads only when explicitly requested; failure leaves URL and logs warning (no hard dependency
  on external hosts).

### 2.12 Payments, shipping, coupons

- **Payments**: `App\Services\Payments\Contracts\PaymentGateway` (`key`, `label`,
  `isEnabled()`, `initiate(Order): PaymentInitiation`, `supportsRefund()`, `refund(Payment, amount)`).
  v1 gateways: `manual` (bank transfer instructions collected in settings, payment recorded by
  admin) and `cash_on_delivery` (payment recorded on delivery by admin). `GatewayManager` lists
  enabled gateways from settings. Order placement always creates a `pending` payment; only
  `PaymentService::markPaid()` / gateway callbacks change it. No card data is stored or processed.
- **Shipping**: `shipping_methods` table; `ShippingCalculator` returns cost for method + cart
  (flat `rate_cents`, optional `free_over_cents` on merchandise subtotal after discounts, v1; weight
  rules deferred). Selected method id + name + cost are snapshotted on the order.
- **Coupons**: `CouponService::validate(code, user, items)` checks active window, usage limits,
  per-user limits, min order, scope (all/products/categories) and returns discount cents + reason;
  application re-validated inside `PlaceOrder`; `coupon_usages` recorded; usage count checked under
  lock to prevent races.

### 2.13 Events, jobs, notifications, scheduler

- Events: `OrderPlaced` → queued `SendOrderConfirmation` (mail), `LogOrderActivity`;
  `OrderStatusChanged` → queued customer notification; `PaymentRecorded` → receipt notification;
  `ProductStockAdjusted` → low-stock check/notification. Stock changes themselves are synchronous
  inside the checkout transaction, not listeners.
- Jobs (database queue): product CSV import, product CSV export, bulk updates, bulk product creation
  (`BulkCreateProductsJob` with `BulkProductBatch` pending/processing/completed/failed tracking and
  owner-scoped recent-batch status/results UI), image derivative generation if slow, queued
  notifications. Bulk product creation validates the request before dispatch, then resolves
  YGOPRODeck data and writes catalog/products/stock/images atomically in the job; provider or
  validation failures mark the batch failed with per-row/general errors and leave no partial
  products. Local default `QUEUE_CONNECTION=database`; tests use `sync`. Production requires a
  worker (`php artisan queue:work`).
- Scheduler (`routes/console.php`): `orders:expire-unpaid` (configurable hours, cancels + restocks),
  `carts:prune` (older than 30 days), optional `activity:prune`. Documented cron `schedule:run`.
- Notifications: Laravel mail and database notifications; purchase-owner notifications are grouped
  by owner, queued after order commit, and deduplicated by `(order_id, owner_key)`. Local
  `MAIL_MAILER=log`; production SMTP configured via env.

### 2.14 Caching

- `StoreSettingService` caches all settings under one key, flushed on update.
- Homepage curated/aggregate queries cached briefly with explicit invalidation on product/banner/
  section/order changes; category navigation cached; static pages cached per slug with invalidation.
- Database cache store is default; avoid cache tags (not supported by database driver) — use
  explicit keys. Cart, checkout, account, admin lists are never cached.

### 2.15 Security architecture

- CSRF via Laravel/Inertia automatically; session cookie hardened in Phase 11 (`secure`, `httponly`,
  `same_site=lax`).
- Authorization at three layers: route middleware (`auth`, `verified`, `can:admin.access`),
  policies (`OrderPolicy`, `AddressPolicy`), Form Request validation/authorization.
- Mass assignment protected via `#[Fillable]` attributes (Laravel 13 convention used by starter)
  or `$fillable`; never `$guarded = []`.
- Output escaping by React; Markdown rendering via `Str::markdown` with `html_input=strip` and
  `allow_unsafe_links=false`; no raw user HTML.
- Upload validation + re-encode; storage outside public webroot with symlink; no script execution.
- Rate limiters: login/2FA/passkeys existing; search suggestions, contact form, checkout, coupon
  attempts, admin imports.
- Prices/stock/discounts/totals never accepted from request; only product IDs, quantities, method
  IDs, address fields and coupon code are accepted.
- Security headers middleware in Phase 11 (`X-Content-Type-Options`, `X-Frame-Options`,
  `Referrer-Policy`, `Permissions-Policy`; CSP evaluated against Inertia inline scripts).
- Logging: application log + `activity_logs` for admin/customer significant actions; no secrets or
  payment data logged.

### 2.16 Testing and quality tooling

- PHPUnit 12 feature/unit tests under `tests/Feature/{Storefront,Cart,Checkout,Account,Admin,Auth}/...`
  with `RefreshDatabase`, model factories, `assertInertia`, `Notification::fake()`, `Event::fake()`,
  `Http::fake()` for future external adapters.
- Add `$this->withoutVite()` in `Tests\TestCase::setUp()` so HTTP tests do not require built
  assets (fixes baseline Vite-manifest failures); keep `assertInertia` page existence checks.
- Static analysis: Larastan level 7 (`composer types:check`); formatting Pint; frontend `tsc --noEmit`
  and `vp check` (lint/format).
- Frontend component tests: introduce Vitest + Testing Library in Phase 10 (pending confirmation of
  `vite-plus` test runner support) for critical presentational components.
- CI workflow updated to install node deps and run `composer ci:check`; build verification job.
- Concurrency tests: application logic tested on SQLite; a MySQL-only locking test documents
  oversell prevention under parallel requests (skipped on SQLite with explicit reason).

## 3. Deployment Topology (Target)

- Single PHP-FPM/Octane-compatible Laravel app behind HTTPS reverse proxy; MySQL 8+; Redis optional
  (database drivers work out of the box); queue worker (`php artisan queue:work`) and scheduler
  (`php artisan schedule:run` via cron) required; persistent `storage/` for uploads; optional Node
  SSR server only if Inertia SSR is enabled (otherwise disable SSR and serve client-rendered Inertia
  with the Blade root view). Detailed runbook in Phase 12.

## 4. Conventions

- PHP: PSR-12 via Pint, strict typing where practical, typed properties/returns, enums for finite
  states, no business logic in controllers beyond orchestration.
- DB: snake_case plural tables, singular models, `_id` foreign keys, `_cents` money, `ulid`
  business keys, timestamps, soft deletes only where history/reference requires (`products`,
  `users`? users are deleted via existing profile deletion; orders keep snapshots with nullable FK).
- React/TS: function components, typed props, no `any`, existing shadcn patterns, `cn()` utility,
  PascalCase components, kebab-case page files matching starter convention, Wayfinder route helpers.
- No comments unless explaining non-obvious business rules; no placeholder/fake data in UI; seeders
  provide clearly-labelled reference/demo data only for local environments.
- Documentation updated in the same phase as code: `TASKS.md` checkboxes, `TECHNICAL_NOTES.md`
  decisions/deviations, `TESTING.md` results, `PROGRESS.md` status, `DECISIONS.md` new ADRs.
