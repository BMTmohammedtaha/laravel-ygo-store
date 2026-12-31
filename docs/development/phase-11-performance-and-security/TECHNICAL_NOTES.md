# Phase 11 — Technical Notes

## Current implementation notes (2026-12-31)

- `StoreSettingService` already caches all typed setting values under `store.settings.all` and
  clears that key after `set`/`setMany`.
- Added `StorefrontCache` with plain serialized homepage payload (300s) and page payload
  (slug-keyed SHA-1 key, 3600s TTL). `PageObserver` clears old/new slug keys and navigation on
  save/delete. Product, inventory movement, category, banner, homepage section, order, and setting
  mutations invalidate related homepage/navigation keys. Product image/import coverage and cache
  expiry/multi-user tests remain open. Cache keys are direct keys rather than versioned keys.
- Enabled `Model::preventLazyLoading` outside production. The first full-suite run exposed the
  guest cart merge path; it now eager-loads `product.singleDetail.cardPrinting.card`.
- Added response security headers to the web middleware. CSP is production-only to avoid Vite
  HMR conflicts; HSTS is production-only and requires a secure request. CSP browser verification
  against the production build remains open.
- Added recursive Monolog context/extra redaction for password, token, secret, cookie,
  authorization, card, CVV/CVC, and API-key field names. Exception old-input flashing excludes
  password, tokens, and payment credentials.
- No performance index migration or before/after measurements have been produced yet. Existing
  index candidates must be justified by the benchmark/EXPLAIN pass before changing schema.
- Dependency audit: `composer audit` is clean after updating `spomky-labs/cbor-php` 3.5.1 →
  3.5.2 for advisory `PKSA-mrw2-86qh-r9n4` (medium). Production npm dependency audit reports
  zero vulnerabilities; the full dev dependency audit is still pending.

| Route / concern | Before | Current | Notes |
|---|---:|---:|---|
| Static page cache | Not measured | Not measured | Cache invalidation feature test passes; timing/query counts pending |
| Full route benchmark | Not measured | Not measured | 5k/10k deterministic dataset and command remain unimplemented |

### Security header policy

The middleware adds `nosniff`, `SAMEORIGIN`, strict-origin referrer policy, restrictive
permissions policy, and same-origin COOP on all web responses. Production CSP allows same-origin
scripts/connections/assets and inline styles; HSTS is sent only for production HTTPS requests.
The built-app browser pass is required before sign-off.

## Performance dataset & benchmark

- `PerformanceSeeder` (guarded: `if (app()->isProduction()) { throw ... }` or only invoked via
  command with confirmation): deterministic counts — categories (~20 + children), card sets (~60),
  cards (10,000) with printings (~14,000 across sets/rarities/languages/editions), products
  (5,000+: singles ~3,000, decks ~300, sets ~200, sealed ~500, lots ~300, accessories ~700),
  users (~300 customers + staff), coupons (~10), orders (~1,500 across statuses/payments incl.
  paid/partially_refunded/refunded/cancelled) + items/payments/shipments. Use batch `insert()`
  in chunks inside transactions, `DB::disableQueryLog()`, `WithoutModelEvents` for bulk tables
  where safe (set timestamps/ulids manually) to keep runtime reasonable; no real image files
  required (paths referencing tiny generated placeholder file or null; use `image_path` null for
  most, small real files for a few cards/products).
- `BenchmarkStorefront` command (`php artisan storefront:benchmark [--warm] [--routes=...]`):
  - Refuses in production.
  - For each target action, dispatch a real HTTP request through the kernel? Measuring queries
    via `DB::listen` around `app()->handle(Request::create($uri))` captures middleware/session
    queries too and is closest to production; or call controller/service methods directly for
    query-only counts. Prefer kernel requests with authenticated admin user for admin routes
    (`Auth::loginUsingId` / session) and guest for storefront; disable query log overhead per run;
    exclude the benchmark's own queries; run each route twice (cold/warm) when `--warm`.
  - Output table: route, status, queries, time_ms, cache warm/cold; write nothing to cache beyond
    normal app behavior (option `--flush-cache` optional via `Cache::forget`/version bump).
  - Warm-up run discarded; report median of 3 runs per route (document).
- Recorded baseline/after table (fill during implementation):

| Route | Queries before | Queries after | ms before | ms after | Cold/Warm |
|---|---|---|---|---|---|
| `/` (home) | | | | | |
| `/products` | | | | | |
| `/singles` | | | | | |
| `/products/{ulid}` | | | | | |
| `/cards/{slug}` | | | | | |
| `/search?q=...` | | | | | |
| `/cart` | | | | | |
| `/checkout` | | | | | |
| `/admin` | | | | | |
| `/admin/orders` | | | | | |
| `/admin/orders/{ulid}` | | | | | |
| `/admin/reports` | | | | | |
| `/admin/activity-logs` | | | | | |

- Query budget tests: use `DB::enableQueryLog()` around request/action in a fresh test; ceiling =
  measured after + small margin; avoid counting session/auth middleware variability by using
  authenticated factory user consistently; assert `count(DB::getQueryLog()) <= ceiling`; also
  assert no lazy-loading exception (enabled). Document ceilings in TECHNICAL_NOTES.

## Lazy loading prevention

```php
// AppServiceProvider::boot()
Model::preventLazyLoading(! app()->isProduction());
```

- Tests run `APP_ENV=testing` (non-production) → violations throw `LazyLoadingViolationException`;
  fix by eager loading in controllers/services/resources or `->load()` explicitly before access
  (explicit `load` allowed), `withCount`/`withExists`, `loadMissing`.
- Common hotspots to verify: `ProductResource` type badges (detail/prnting chain), `CartCalculator`
  items product relations, checkout saved addresses/quote lines, order presenters (items/addresses/
  payments/shipments), admin products index/type details, reports, homepage sections, wishlist
  items, activity log user.
- Production allows lazy loading (no exception) for resilience; eager loads anyway for perf.

## Index migration (validate with EXPLAIN; candidate list)

`add_performance_indexes` (names explicit ≤64 chars, reversible `dropIndex` in `down()`):

- `products`: `products_status_type_created_index [status, type, created_at]`;
  `products_status_featured_created_index [status, is_featured, created_at]`;
  `products_status_stock_index [status, stock_quantity]`.
- `activity_logs`: `activity_logs_created_at_index [created_at]`.
- `inventory_movements`: `inventory_movements_created_at_index [created_at]`;
  `inventory_movements_type_created_index [type, created_at]`.
- `orders`: `orders_placed_at_index [placed_at]`;
  `orders_status_payment_placed_index [status, payment_status, placed_at]`.
- `banners`: `banners_placement_active_sort_index [placement, is_active, sort_order]`.
- `homepage_sections`: `homepage_sections_active_sort_index [is_active, sort_order]`.
- `pages`: `pages_published_index [is_published, published_at]`.

Drop candidates that EXPLAIN shows unused/duplicated (e.g. existing `[type, status]` may overlap
`[status, type, created_at]`; decide after measurements, document). Update DATABASE_DESIGN §9
row `11 | add_performance_indexes (...)` and list in table sections. SQLite test migration up/down.

## Caching design

- Config cache store from `config/cache.php`; no reliance on tags (database/file stores don't
  support tags). Tests use `CACHE_STORE=array` (phpunit.xml default likely array) and may use
  `Cache::spy()`/query counting to verify hits.
- `StoreSetting` cache: load all rows once per request into static property? Avoid cross-request
  staleness in Octane? No Octane; use `Cache::rememberForever('store.settings.all', fn () =>
  StoreSetting::pluck('value','key')->all() → typed decode)`; `set/setMany` persists then
  `Cache::forget('store.settings.all')` (and resets per-request memo). Tests: update via admin
  settings then read service → new value; cache store spy shows remember called.
- `StorefrontCache` (versioned keys):

```php
final class StorefrontCache {
    public const TTL_HOMEPAGE = 300;
    public const TTL_NAV = 600;
    public const TTL_PAGE = 3600;
    public function homepage(Closure $resolver): array;      // remember(key('homepage', version), ttl, resolver)
    public function navigation(Closure $resolver): array;
    public function page(string $slug, Closure $resolver): ?array;
    public function flushHomepage(): void;   // bump version
    public function flushNavigation(): void;
    public function flushPage(string $slug): void; // forget exact key + bump per-slug version? simpler forget using current version key
    public function flushAll(): void;
    private function version(string $area): int; // Cache::rememberForever("storefront.ver.$area", fn () => 1); bump via increment? increment may not exist on all stores? Cache::increment works database/file? Use get+put with forget: Cache::forever(key, (int) Cache::get(key, 1) + 1)
    private function key(string $area, string $suffix = ''): string; // "storefront.{area}.v{n}.{suffix}"
}
```

  - `flushPage($slug)`: forget current version key `storefront.page.v{n}.{$slug}` (if page not
    cached no-op); new version not necessary; or bump a per-slug version; simpler forget key using
    current version + also forget `storefront.page.v{n}.slug.{$slug}` list? Just forget key at
    current version; cached `index`? Only show by slug; good. On flushAll bump all area versions.
  - Homepage resolver closure: existing `HomepageSectionService` output (banners + sections +
    meta-independent data). Serialization: arrays/scalars only (no Eloquent models) — convert
    resources to plain arrays before caching; ensure JSON-serializable for file/database/redis
    stores.
  - Navigation resolver: active category tree (plain arrays with id/name/slug/children/url),
    published policy pages list (slug/title/url), store name/contact (from settings cached
    separately? storefront layout shared props reads settings not cached separately? fine).
  - Page resolver: `Page::published()->where('slug', $slug)->first()` → array (title, excerpt,
    body_html sanitized, meta) or null (cache misses/null via `Cache::remember` with sentinel; null
    cached? avoid caching negative forever; TTL 3600 fine).
- Invalidation wiring: use Eloquent observers registered in `AppServiceProvider` (or `#[ObservedBy]`
  attributes):
  - `ProductObserver`: saved/deleted/restored/forceDeleted → `flushHomepage()` (featured/new
    arrivals/best seller ordering stock? stock updated via InventoryService updating product →
    saved event triggers; verify InventoryService uses model save/update or raw update — if raw,
    flush explicitly in InventoryService after movements) + maybe flushNavigation? product counts
    in category nav yes! category_nav shows product counts → flushNavigation on product changes
    too. Also `ProductImage` changes (primary image) → flushHomepage.
  - `InventoryMovementObserver::created` → flushHomepage + flushNavigation (stock/availability/
    product counts).
  - `ProductCategoryObserver` saved/deleted → flushNavigation + flushHomepage (category nav).
  - `BannerObserver`, `HomepageSectionObserver` saved/deleted → flushHomepage.
  - `PageObserver` saved/deleted → flushPage(slug; also old slug if changed via `getOriginal`) +
    flushNavigation (policy links from published pages).
  - `OrderObserver` saved/deleted? Status changes/placement affect best sellers → flushHomepage;
    but order created updates via model events; use `OrderObserver::saved/deleted` → flushHomepage
    (cheap version bump; best sellers only section but fine TTL). Or explicit calls in actions;
    observer covers all.
  - `StoreSetting` set/setMany → flush settings cache + `flushAll()` (store name/currency/contact
    affect cached homepage/nav/page? page body independent but safe; document).
  - `Coupon`/shipping methods CRUD: not cached storefront data except maybe nav? no; skip.
  - Tests for each observer/invalidation path: warm cache (perform GET), mutate entity, GET again
    returns updated data; also assert cache key version changed (or old key not used). Use
    `Cache::flush()` in test setup / RefreshDatabase + array store resets per test.
- Rate limiting outer concerns: no caching of checkout/admin/account responses; Inertia shared
  props computed per request (settings cache only).

## Image delivery

- `ImageProcessor` contract (Phase 03): confirm method returns stored paths/sizes; use
  `thumb_path` (max width ~400px webp/jpg) for `ProductCard`, cart rows, wishlist rows, listing
  table thumbnails, admin tables, order item snapshots? Order snapshots store path; use thumb for
  lists.
- `<img>` attributes: `width`/`height` from DB when available (product_images width/height; cards
  width/height? schema lacks card dimensions — add `width`/`height`? optional; use aspect classes
  if unknown), `loading="lazy"`, `decoding="async"` except above-the-fold hero/product gallery
  main image (`loading="eager"` `fetchpriority="high"` for hero banner and product main image).
- Hero banner: background image or `<img>` with fetchpriority high; avoid CSS background lazy
  issues.
- No new dependency; document sizes (thumb 400px, stored main max 1600px, jpg/webp quality 80-85
  per ImageProcessor settings from Phase 03).

## Security details

### SecurityHeaders middleware

```php
final class SecurityHeaders {
    public function handle(Request $request, Closure $next): Response {
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        if (! app()->environment('local')) {
            $response->headers->set('Content-Security-Policy', $this->csp());
        }
        if (app()->isProduction() && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        return $response;
    }
    private function csp(): string {
        return "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'";
    }
}
```

- Register in `bootstrap/app.php` `$middleware->web(append: [SecurityHeaders::class])` so all
  web responses incl. Inertia pages/print/error pages get headers; `/up` health may also inherit
  or not (fine). For `/search/suggestions` JSON also gets headers (web group).
- Verify production Vite build works with CSP: inspect built `resources/js/app.tsx`; Inertia's
  root blade `app.blade.php` includes `@vite` and `@inertia` (data-page JSON attribute, not
  inline script); Wayfinder none runtime; check fonts imported via CSS from self (Vite bundles
  `@fontsource`? If starter links `fonts.bunny.net` in blade/CSS, either self-host or allow
  `https://fonts.bunny.net` in `style-src`/`font-src` — inspect and document; prefer keep starter
  fonts untouched and extend CSP to actual sources with comment, or move font import into Vite
  bundle if already bundled). Manual browser console check for CSP violations on key pages
  (home, catalog, product, checkout, admin); script tag inline? none expected (if Vite injects
  inline module preload? Vite build uses external module scripts + modulepreload links; fine).
  Dev/local: CSP skipped (Vite HMR websocket/inline preamble) — test `headers` only in non-local
  env via `app()->detectEnvironment`? Tests run `testing` env (not local) → headers present; Vite
  HMR not used in tests; fine.
- CSP tests: `$this->get('/')->assertHeader('Content-Security-Policy', ...)`; HSTS absent in
  testing (not production); unit-test header logic with `app()->detectEnvironment(fn() =>
  'production')` + `Request::create('https://...')`? `$request->isSecure()` with server
  `HTTPS=on`; or test middleware directly with mocked app env. Document.

### Rate limiters (AppServiceProvider::boot)

```php
RateLimiter::for('contact', fn (Request $r) => Limit::perMinute(5)->by($r->ip()));
RateLimiter::for('search-suggestions', fn (Request $r) => Limit::perMinute(30)->by($r->ip()));
RateLimiter::for('checkout', fn (Request $r) => Limit::perMinute(10)->by($r->user()?->id ?: $r->ip()));
RateLimiter::for('admin-product-lookup', fn (Request $r) => Limit::perMinute(60)->by($r->user()?->id ?: $r->ip()));
```

- Confirm existing Phase 05/07 limiters match; consolidate definitions; tests for each 429 with
  isolated IP/user and `RateLimiter::clear`/`Cache::flush()` between tests (array cache store
  resets per test if cache config array).
- Fortify login/register/password-reset throttles: verify existing starter tests/behavior
  (Fortify default `LoginRateLimiter`/`PasswordResetRateLimiter`); add regression test if absent.

### Validation/authorization audit

- Route middleware inventory test:

```php
foreach (Route::getRoutes() as $route) {
    if (str_starts_with($route->uri(), 'admin/')) {
        // assert middleware contains 'auth', 'verified' (except maybe login? none), 'admin' or can:*, etc.
    }
}
```

  Exclude documented exceptions (none expected other than maybe `/admin` root uses `admin` group
  middleware). Verify account routes include `auth`,`verified`; cart routes public; checkout
  includes `auth`,`verified`,`throttle:checkout`.
- Review every FormRequest/controller for `$request->all()`/`input()` passed to `create/update/
  fill`; replace with `validated()`/explicit arrays. Ensure route model binding by ulid/slug
  scoped; nested resources (product images, card printings, order shipments, contact message
  route binding by id fine admin-only) verified with ownership checks.
- Search raw SQL review: all LIKE bindings via query builder; escape `%`/`_` user input? LIKE
  wildcard injection isn't SQLi but affects results (searching `%` matches all); escape with
  `addcslashes($term, '%_\\')` and `ESCAPE '\\'` clause for predictability (SQLite/MySQL both
  support `LIKE ? ESCAPE '\'`); document/test (`%` literal search yields no unintended full
  match).
- SQL injection manual check: product search with `' OR 1=1 --`, filters numeric injection —
  bound params, validation; tests assert safe behavior.

### Uploads

- Rules centralized (`ImageRules::image()` / request rules): `['required','image','mimes:jpg,
  jpeg,png,webp','max:5120','dimensions:max_width=6000,max_height=6000']` (dimensions optional
  guard); count limits (product max 10, printing 1, card 1, card set 1, banner 1); reject SVG
  explicitly via mimes whitelist; filenames generated UUID/ULID + extension from validated mime;
  ImageProcessor re-encodes via GD (`imagecreatefrom*` → `imagejpeg/imagewebp`) stripping EXIF/
  extra payloads; storage disk `public`; never serve original uploaded bytes directly. Verify
  Phase 03/04/09 code paths use this; tests upload fake image + disguised php/svg and assert
  rejection/no file written.

### XSS/markdown

- `MarkdownContent` render: server returns sanitized HTML via `MarkdownRenderer` (`Str::markdown`
  `html_input => strip`, `allow_unsafe_links => false`); React uses `dangerouslySetInnerHTML`
  only there (grep audit); raw markdown never rendered client-side.
- URL validation: banner `link_url` internal path `/...` not `//` or absolute http(s) validated
  via `filter_var` with scheme check; tracking URLs http/https; external links React
  `rel="noopener noreferrer nofollow"`.
- Payload tests: product name/description/short description, category names, card text, page
  title/body/excerpt/meta, contact name/subject/message, order customer note, admin notes/refund
  reason, coupon code/description, banner title/subtitle/link_label — stored raw (escaped on
  output) or sanitized; HTTP responses/print views/Inertia props not containing executable HTML
  (assert `<script>` absent where rendered; Inertia props JSON escaped `\u003C`? Inertia data-page
  attribute escapes; test rendered response does not contain `<script>alert` unescaped).
- CSP as defense-in-depth (above).

### CSRF

- Web middleware includes `ValidateCsrfToken` (Laravel 11+ `ValidateCsrfToken`); Inertia axios
  sends `X-XSRF-TOKEN` automatically; forms use Inertia `useForm`/`router`. No
  `validateCsrfTokens(except: [...])` additions. Document that `/search/suggestions` is GET
  read-only JSON. Tests: not required to simulate CSRF token (Laravel disables middleware in unit
  tests? `WithoutMiddleware` not used; CSRF middleware is disabled in testing env by default —
  document manual curl check: POST without token → 419).

### Error pages, redaction

- `resources/views/errors/{403,404,419,429,500,503}.blade.php`: minimal inline CSS (self-contained
  so CSP allows inline style; `style-src 'unsafe-inline'` already), store name from settings
  (wrap in try/catch fallback config app.name in case DB unavailable for 500/503), message,
  links Home/Store; no stack traces; status codes preserved automatically by Laravel error view
  resolution. Tests: `$this->get('/does-not-exist')->assertNotFound()->assertSee('Page not
  found')`; `abort(403)` test route? Use a real protected page as customer → 403 view content;
  429 via throttle; 419 hard to trigger in tests (document manual); 500 view existence test via
  view render or manual `APP_DEBUG=false`.
- `bootstrap/app.php` `withExceptions`: `$exceptions->dontFlash(['password','password_confirmation',
  'current_password','token','card_number','cvv','cvc']);` (framework defaults include password/
  password_confirmation/current_password? add all explicitly).
- Log redaction: configure Monolog tap class `App\Logging\RedactSensitiveData` (invokable
  `__invoke(Logger $logger)` pushing processor or customizing formatter) via `config/logging.php`
  channels tap or `Log::tap`? Simpler implement `RedactSensitiveData` processor class with
  `__invoke(LogRecord $record): LogRecord` masking keys recursively in `context` and
  `extra`; configure `tap => [RedactSensitiveData::class]` on stack/single/daily channels; unit
  test processor directly with crafted record + integration test `Log::info('test', ['password'
  => 'secret', 'order' => ['token' => 'abc']])` and read log file? Use `Log::spy`/Monolog test
  handler; document sensitive keys regex: `/pass(word)?|token|secret|cookie|authorization|card|
  cvv|cvc|api[_-]?key/i` → `[REDACTED]`; preserve non-sensitive keys.
- Audit code: no `Log::info($request->all())`, no logging payment/customer secrets; greps.

### Dependency audit

- Run `composer audit --no-dev`? Use `composer audit` (includes dev) and `npm audit` /
  `npm audit --omit=dev`; capture summary counts; remediate high/critical compatible updates
  (`composer update package --with-dependencies` / `npm audit fix`), re-run full checks + build.
  Record versions/date; if unfixable advisory, document ID/severity/mitigation and note owner
  acceptance needed. Note starter lockfiles (composer.lock; npm/pnpm lockfile verify).

## Checklist (to complete during phase; final in TESTING/TECHNICAL_NOTES)

- [ ] Authn/authz: Fortify flows, 2FA/passkeys, inactive block, RBAC, route sweep, IDOR tests
- [ ] Input validation & SQLi: requests validated, bound queries, LIKE escaped
- [ ] XSS/output: sanitized markdown, escaped outputs, URL schemes, CSP
- [ ] CSRF: web middleware intact, no exceptions
- [ ] Uploads: whitelist/re-encode/random names/limits/cleanup
- [ ] Rate limits: matrix configured + 429 tests
- [ ] Headers: middleware + tests; HSTS prod; CSP verified production build
- [ ] Sessions/cookies: secure defaults + prod env notes (`SESSION_ENCRYPT`, `SESSION_SECURE_COOKIE`,
      `SESSION_HTTP_ONLY`, `SESSION_SAME_SITE`, `APP_DEBUG=false`)
- [ ] Dependencies: audit results, fixes, residual risk
- [ ] Errors/logging: custom pages, dontFlash, redaction, no debug leakage
- [ ] Business logic: server-authoritative pricing/stock/coupons (Phases 07/09 tests),
      ownership checks
