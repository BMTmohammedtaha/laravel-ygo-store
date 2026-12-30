# Phase 11 — Performance and Security

## Objective

Harden the application for production load and hostile input: profile and optimize queries on a
realistic large dataset, eliminate N+1s, add targeted indexes, introduce cache layers with tested
invalidation, optimize image delivery, and complete a security audit with fixes (validation,
authorization, uploads, XSS/markdown, CSRF, rate limits, security headers, session config,
dependency audit, error handling/log redaction). Measurements and sign-offs are documented.

## Scope

### In scope

- **Performance dataset & profiling**:
  - `PerformanceSeeder` (non-production; invoked explicitly via `db:seed --class=PerformanceSeeder`
    or dedicated artisan command `storefront:seed-performance` refusing to run when
    `app()->isProduction()`): deterministic generator for 5,000+ active/draft/archived products
    across all six types, 10,000+ cards with printings/sets/rarities/languages/conditions,
    categories, orders/payments/coupons/users for order/report pages; images use placeholder
    paths or generated small files (Storage optional; no huge disk usage).
  - `BenchmarkStorefront` artisan command (`storefront:benchmark`, non-production guard):
    boots request-like queries for key routes (home, each catalog, product detail, card detail,
    search, search suggestions, cart, checkout quote, admin products/orders/dashboard, reports,
    activity logs), counts SQL queries via `DB::listen`, measures wall time (ms), outputs table;
    supports warm cache vs cold. Used for before/after measurements.
  - Automated query-budget tests (`PerformanceQueryBudgetTest`): assert query count ceilings for
    key routes/services on seeded fixture (home, catalog, product detail, card detail, search,
    cart, checkout page, order confirmation, admin orders index/show, admin dashboard) after
    fixes; document ceilings.
  - Record before/after measurements table in TECHNICAL_NOTES (dataset size, environment,
    queries, timings cold/warm) and note any remainders.
- **N+1 elimination**: enable `Model::preventLazyLoading(! app()->isProduction())` in
  `AppServiceProvider::boot()` (tests run non-production → catch violations); fix all lazy-loading
  violations found across storefront/account/admin/print/resources (eager-load maps, `load`,
  `withCount`, `withExists`); verify no query explosion via benchmark/budget tests.
- **Index review**: `EXPLAIN`/query plan review on SQLite + documented MySQL plan notes for top
  queries (catalog lists, search, admin lists, expiry command, reports, activity logs); add
  migration `add_performance_indexes` for justified composite indexes only (candidates:
  `products [status, type, created_at]`, `[status, is_featured, created_at]`,
  `[status, stock_quantity]`; `activity_logs [created_at]`; `inventory_movements [created_at]`,
  `[type, created_at]`; `orders [placed_at]`, `[status, payment_status, placed_at]`; `banners
  [placement, is_active, sort_order]`; `homepage_sections [is_active, sort_order]`; `pages
  [is_published, published_at]`; final list driven by measurements). Reversible migration;
  update DATABASE_DESIGN §9 (row 11) and indexes.
- **Caching with invalidation**:
  - `StoreSetting` cache (all settings loaded once per request/cache store; invalidated on
    `set/setMany`), tested immediate reflection after update and cache usage.
  - `StorefrontCache` service + versioned keys (no cache tags assumption — database/file stores):
    - homepage payload (banners + resolved sections, TTL 300s);
    - navigation data (category tree, published policy page links/footer, TTL 600s);
    - static page content by slug (`page:{slug}`, TTL 3600s);
  - Invalidation hook: central `flushHomepage()`, `flushNavigation()`, `flushPage($slug)`,
    `flushAll()`; called from model observers/actions on product mutations (create/update/archive/
    restore/images/import), inventory stock changes (sale/cancellation/return/adjustment —
    affects in-stock ordering/low-stock), category CRUD, banner/homepage section CRUD, page
    create/update/delete/publish, order placement/status/cancel/refund/expiry (best sellers),
    settings update (currency/name/store contact etc. affect view data), coupon CRUD (display? no
    cached storefront coupon data; settings only), review all cached payload dependencies. Tests:
    warm cache → mutate via admin/action → next request reflects change; TTL expiry via
    `Carbon::setTestNow`; public pages unaffected functionally with cache on/off.
  - Cache store config: default database/file in existing config; tests use array cache; document
    `CACHE_STORE` production recommendation (redis/database) in Phase 12.
- **Image delivery optimization**: use `thumb_path` for cards/cart/listing tables, full `path`
  for detail gallery; `loading="lazy"` + `decoding="async"` for below-fold images; LCP hero/banner
  eager + `fetchpriority="high"`; explicit width/height attributes from stored dimensions to
  prevent layout shift; alt text present; verify ImageProcessor variant sizes are used
  everywhere; document. No new image library.
- **Security audit & fixes**:
  - Validation coverage review of every controller/FormRequest: no unvalidated `$request->all()`
    used for writes; route filter params whitelisted; search/suggestions query validation;
    numeric bounds; file upload rules. Add missing validation/tests.
  - Authorization sweep: route inventory test asserting every `/admin/*` route has `auth`,
    `verified`/`admin`/permission middleware (or is a documented exception); route inventory of
    account/cart/checkout; ownership tests re-verified (cart items, addresses, orders, wishlist,
    checkout saved addresses, downloads/print views); no IDOR in nested admin routes
    (`{image}`, `{printing}`, `{shipment}`, `{contactMessage}`, `{import}`).
  - Uploads hardening audit: product/card/banner images validated mime/size/count, GD re-encoding
    via `ImageProcessor` (strips metadata, no SVG), random storage filenames, old file cleanup,
    storage disk public separation; tests for disallowed mime (svg, php, html, oversized) and
    stored filename never user-controlled.
  - XSS/markdown audit: static page Markdown sanitized (`html_input => strip`,
    `allow_unsafe_links => false`), `MarkdownContent` only consumer of
    `dangerouslySetInnerHTML`; banner links/tracking URLs validated schemes; all other user/admin
    content escaped (React + Blade print views); tests with `<script>`, `javascript:` payloads
    in product names, order notes, contact messages, page markdown, banner URL, tracking URL.
  - CSRF audit: verify web middleware intact, no `validateCsrfTokens(except)` entries; all
    mutations via Inertia/forms; JSON suggestions GET only; document.
  - Rate limiting audit/implementation: named limiters in `AppServiceProvider` (contact 5/min IP,
    search-suggestions 30/min IP, checkout 10/min user/IP, admin product lookup 60/min user, plus
    Fortify login/register/reset throttles verification); ensure tests for 429 on each; document
    limiter matrix.
  - Security headers middleware (`SecurityHeaders`, appended to web group and applied to all
    responses): `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`,
    `Referrer-Policy: strict-origin-when-cross-origin`,
    `Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()`,
    `Cross-Origin-Opener-Policy: same-origin` (verify not breaking OAuth none), and CSP:
    production policy `default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline';
    img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self'; object-src 'none';
    base-uri 'self'; form-action 'self'; frame-ancestors 'self'` (adjust for self-hosted fonts/
    Vite assets; disabled or relaxed in local dev when Vite HMR needs inline/ws; verify
    production build works with CSP via browser test/manual); HSTS
    `Strict-Transport-Security: max-age=31536000; includeSubDomains` only when
    `app()->isProduction() && $request->isSecure()`; tests assert headers present/values on web
    responses, HSTS only in prod/https (config/request mocking), CSP works with built app
    (manual check).
  - Session/config hardening review: document production env requirements
    (`APP_DEBUG=false`, `APP_ENV=production`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`,
    `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, `SESSION_DRIVER=database` or redis,
    `LOG_LEVEL`, `TRUSTED_PROXIES` Phase 12); ensure defaults safe via `.env.example` comments
    (Phase 12 finalizes); verify `config/session.php` http_only true/default same_site lax.
  - Dependency audit: run `composer audit` and `npm audit` (including dev where relevant); record
    output summary; fix high/critical via compatible minor/patch updates if available; document
    any unresolved advisories with severity/mitigation/upgrade plan; re-run tests/build after
    updates.
  - Error handling & log redaction: production error pages (`resources/views/errors/403,404,
    419,429,500,503.blade.php`) store-branded, no stack traces; confirm `APP_DEBUG=false`
    rendering; `bootstrap/app.php` exception config: `dontFlash` includes sensitive fields
    (password, password_confirmation, current_password, token, card fields), custom
    `RedactSensitiveData` Monolog tap/processor masking keys (`password*`, `*token*`, `cookie`,
    `authorization`, `secret`, `card`, `cvv`, `x-xsrf-token`) configured for app log channels with
    unit tests; audit code for logging sensitive values (none).
  - Security checklist (OWASP-oriented) + sign-off recorded in TECHNICAL_NOTES/TESTING:
    authentication, access control, injection/SQLi (bound params in SearchService, no raw
    interpolation), XSS, CSRF, uploads, rate limiting, headers, session/cookies, secrets config,
    dependency audit, error handling/redaction, IDOR, privilege escalation, business logic
    (price/stock server-authoritative, coupon rules).
- **Performance/security test notes**: documented results, benchmark tables, dependency audit
  summary, manual security verification steps (IDOR/privilege attempts, XSS payloads, upload
  abuse, header inspection via curl).

### Out of scope

- Infrastructure/CDN/server tuning, Redis setup, MySQL migration deployment, backups (Phase 12);
  new features; framework major upgrades; penetration test by external party.

## Approach

1. Add performance seeder + benchmark command; capture baseline metrics and N+1 violations with
   `preventLazyLoading` enabled.
2. Fix N+1s, add measured indexes, implement caching + invalidation observers, image delivery
   tweaks; re-run benchmarks/budget tests; record before/after.
3. Security audits in order: validation → authorization → uploads → XSS/markdown → CSRF → rate
   limits → headers → error handling/log redaction → dependency audit; fix issues, add regression
   tests after each area.
4. Full checks (tests, lint, PHPStan, TS, frontend tests, build, audits); update docs; completion
   report; wait for approval.

## Deliverables

- `PerformanceSeeder`, `BenchmarkStorefront` command, query-budget tests, `preventLazyLoading`,
  `add_performance_indexes` migration (measured list), `StorefrontCache` + observer hooks +
  tests, image attribute/variant updates, `SecurityHeaders` middleware + tests, rate limiter
  matrix + tests, error views, log redaction tap + tests, dependency audit results, security &
  performance sign-off documentation.

## Dependencies

- Phases 00–10 complete; existing image processing and caches config; seeded test factories;
  CI/frontend test tooling from Phase 10.

## Risks

- `preventLazyLoading` in tests exposes many hidden N+1s → budget time; fix systematically with
  eager loads/resources; avoid disabling globally (only production off).
- Seeder/benchmark memory/time on SQLite with 5k products/10k cards — use chunked inserts
  (`insert` batches, `WithoutModelEvents` where safe except FKs), disable query log during seeding,
  keep benchmark command opt-in; document runtime.
- Cache invalidation gaps → stale homepage/nav/pages after admin edits; centralize invalidation
  hooks + comprehensive tests for each mutation type; use versioned keys; TTL safety net; never
  cache per-user/cart/auth data; avoid caching admin/checkout responses with sensitive data.
- CSP breaking production UI (inline styles from Radix popper/animations, fonts, Vite assets,
  Inertia bootstrap) → verify with built assets in browser (Phase 10/11 manual), start with
  documented policy that allows `'unsafe-inline'` for styles only; ensure no inline `<script>`
  needed in production; if third-party font domain used, self-host or extend `font-src`; test
  headers at HTTP level and page renders.
- Security header conflicts (X-Frame-Options vs print/popups; no iframes used) — SAMEORIGIN safe.
- Rate limiter regressions blocking legit flows/tests → clear limiter keys per test/IP isolation,
  document thresholds; verify checkout legitimate repeated attempts within window.
- Dependency updates breaking build — update patch/minor only; run full suite + build; record
  before/after versions; if no fix, document mitigation.
- Log redaction tap misconfiguration hiding useful logs — only mask known sensitive keys; unit
  test processor; keep stack traces intact in local.
- Index migrations on SQLite vs MySQL index name length/composite — explicit short index names,
  test up/down on SQLite; document MySQL.
- Measurement noise — note environment and use median of runs; document methodology honestly.

## Exit Criteria

- Benchmark before/after table documented (queries + ms cold/warm for key routes, dataset 5k
  products/10k cards); query-budget tests enforce ceilings; no lazy-loading violations
  (non-production); indexes added only where measured/justified and reversible; documented.
- Caching active for settings/homepage/navigation/static pages with tested invalidation on all
  relevant mutations and TTL behavior; no stale-data test failures; no user-specific data cached.
- Image variants/lazy-loading/width-height/fetchpriority applied and verified via tests/component
  assertions.
- Security audit checklist completed and signed off: validation/authorization/upload/XSS/CSRF/
  rate-limit/header/session/dependency/error-redaction items implemented with tests; headers
  verified; production CSP compatible (manual evidence); rate limits return 429 tested; dependency
  audit has no unresolved critical/high (or documented mitigation approved); error pages exist;
  log redaction unit tested.
- All checks pass (`composer test`, lint, PHPStan, `npm run types:check`, `npm run check`,
  `npm run test:frontend`, `npm run build`, `composer ci:check`); docs updated; completion report
  delivered for approval.
