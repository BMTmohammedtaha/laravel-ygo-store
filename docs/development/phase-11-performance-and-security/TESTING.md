# Phase 11 — Testing & Acceptance

## Automated Tests

### Implemented slice verification (2026-12-31)

- `php artisan test tests/Feature/PhaseElevenSecurityTest.php` — passed (4 tests, 48 assertions).
- Full `php artisan test` — passed after fixing the lazy-loading violation in guest-cart merge
  (215 tests, 1,919 assertions). PHP startup emitted a local Redis extension ABI warning; tests
  use SQLite and passed.
- Header presence, recursive log-context redaction, and static-page cache invalidation have
  focused regression coverage. The remaining acceptance checks below are open.
- `composer audit` initially found the medium severity `spomky-labs/cbor-php` advisory
  `PKSA-mrw2-86qh-r9n4`; updated the locked dependency from 3.5.1 to 3.5.2. A subsequent
  `composer audit` is clean. `npm audit --omit=dev --audit-level=high` reports zero vulnerabilities;
  full development dependency audit remains to be recorded.
- `vendor/bin/pint --test` passes. `composer types:check` still reports the existing 13 Larastan
  errors documented before this phase; the new code adds no Larastan findings.

### Performance

- `PerformanceSeeder` runs only in non-production (guard test/command check); deterministic
  counts; chunked seeding completes without memory/timeouts on local SQLite (document runtime).
- `BenchmarkStorefront` command: runs on seeded dataset, outputs query counts/time per route,
  refuses in production; results recorded (before/after table in TECHNICAL_NOTES).
- Query budget tests: key routes/services under documented ceilings on fixtures; tests fail if
  queries regress above ceilings; authenticated admin and guest contexts covered.
- `preventLazyLoading` enabled in testing: full existing + new suite passes without
  `LazyLoadingViolationException` (any lazy access fixed with eager loads).
- Index migration `add_performance_indexes`: up/down on SQLite; indexes exist as documented;
  query plans reviewed (notes); no duplicate redundant index kept without rationale.

### Caching & invalidation

- Settings: first read caches; updating via settings admin reflects immediately (no stale value);
  cache store used (spy/query count).
- Homepage: second request served from cache (resolver/query not repeated); admin product
  update/create/archive/restore, stock change via InventoryService, order placement/status/
  cancel/refund, banner CRUD, homepage section CRUD, category CRUD, settings update each
  invalidate homepage (warm → mutate → fresh data); best sellers reflect order changes after
  invalidation; TTL expiry via time travel refreshes.
- Navigation: category/page changes invalidate nav data; TTL expiry works.
- Static pages: warm cache → admin page update/publish/unpublish/delete → public route reflects
  new title/body/404 accordingly; TTL expiry works; slug change invalidates old and new slug.
- Cache does not store/replay per-user data: cart count/wishlist/auth props remain user-specific
  when homepage/nav/page cached (two different users get their own shared props; guest vs auth
  cart counts differ).
- Cache values are plain arrays/scalars serializable with `database`/`file` store (test
  serialization via `json_encode`/actual file store smoke optional).

### Image delivery

- Product/card/wishlist/cart/listing components output `src` using thumb path when present, full
  path fallback; `loading="lazy"`, `decoding="async"` below fold; hero/main image eager +
  `fetchpriority="high"`; width/height attributes present when dimensions stored; alt present
  (component tests + feature prop assertions).
- Existing image upload tests still pass; thumbnail paths created by ImageProcessor.

### Security

- Route inventory test: every `/admin/*` route has `auth` + `verified` + admin/permission
  middleware (documented exceptions list empty or justified); account routes have `auth` +
  `verified`; checkout has `auth`,`verified`,`throttle:checkout`; cart public routes only.
- Authorization/IDOR: nested admin resources reject cross-parent access (image under wrong
  product, printing under wrong card, shipment under wrong order, import file access for other
  type? etc.); account/cart/checkout ownership re-tested (403/404, no data leakage).
- Validation: sweep tests for previously unvalidated endpoints/params; invalid search filters/
  sort/page/price/suggestions `q`; oversized `q`; LIKE wildcard `%`/`_` treated literally
  (search `%` does not return all records); raw SQLi payloads in search return safe empty/
  literal results without errors.
- Uploads: each upload endpoint rejects SVG, PHP, HTML, oversized, wrong mime, too many files;
  stored filenames are generated (not original client name); ImageProcessor re-encode verified
  (test double or output mime); old files removed on replace/delete.
- XSS: payloads in product name/description, category name, page markdown/body/title/meta,
  contact message, order customer note/refund reason (admin view), coupon code/description,
  banner title/subtitle/link_url, tracking_url: HTTP/print responses escape or strip dangerous
  content; `javascript:` links rejected; markdown script/onerror stripped; no unexpected `<script>`
  in storefront/admin HTML; CSP header present in non-local env.
- CSRF: config/code audit test asserting no `validateCsrfTokens(except)` entries (grep/inspection
  documented); manual 419 check recorded.
- Rate limits: contact 429 after 5/min; suggestions 30/min; checkout 10/min; product lookup
  60/min; Fortify login/reset throttles verified; limiter keys isolate users/IPs (another user
  not blocked); tests reset limiter/cache state.
- Security headers: responses include `X-Content-Type-Options: nosniff`,
  `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`,
  `Permissions-Policy`, `Cross-Origin-Opener-Policy`, CSP (non-local env); HSTS only
  production+HTTPS (unit-test middleware with both conditions true/false); JSON suggestions and
  error pages get headers too.
- Production CSP manual verification: built assets + `APP_ENV=production`/`APP_DEBUG=false`
  served locally; browser console shows zero CSP violations on home/catalog/product/cart/checkout/
  account/admin pages (record evidence); dev/local behavior documented.
- Error pages: 404 renders store-branded page; 403 renders for customer on admin; 429 renders
  rate-limited page; error pages contain no stack trace/debug info; `dontFlash` includes
  sensitive fields (test validation error bag session excludes password/token keys? assert
  config or old input behavior); 500/503 views exist and render with store fallback without DB.
- Log redaction: processor unit tests mask password/token/secret/cookie/authorization/card keys
  recursively in context/extra, preserve safe keys; logging integration test writes redacted
  output; grep audit confirms no sensitive logging in app code.
- Dependency audit: `composer audit`, `npm audit` executed; results recorded; no unresolved
  critical/high vulnerabilities (or documented mitigation/owner note); full suites/build pass
  after any updates.

### Security checklist & manual verification

- OWASP-oriented checklist complete (authn, authz/IDOR, validation/SQLi, XSS, CSRF, uploads,
  rate limits, headers/CSP, session/cookie config, dependency audit, error/log redaction, business
  logic). Evidence (test names/commands/manual notes) recorded in TECHNICAL_NOTES/TESTING.
- Manual checks: curl header inspection (prod-like), CSRF 419 without token, IDOR attempts on
  order/address/cart item IDs, privilege escalation attempt with staff role (assign admin role
  blocked), XSS payload through contact/admin forms, upload abuse attempts, verify
  `APP_DEBUG=false` error output.

## Acceptance Criteria

1. Benchmarks before/after documented (queries + ms, dataset 5k products/10k cards); query
   budget tests pass; no lazy-loading violations in non-production; index changes measured,
   reversible, documented.
2. Caching (settings, homepage, navigation, static pages) works with proven invalidation on all
   dependency mutations and TTL expiry; per-user data never cached.
3. Image optimization applied (thumbs, lazy/eager, fetchpriority, dimensions, alt).
4. Security audit fixes implemented with tests: validation, authorization/IDOR, uploads,
   XSS/markdown, CSRF audit, rate limit matrix, headers (incl. CSP verified with production
   build, HSTS prod-only), session config notes, error pages, log redaction; dependency audit
   clean of unresolved critical/high; checklist signed off.
5. All automated checks pass (`composer test`, lint, PHPStan, `npm run types:check`, `npm run
   check`, `npm run test:frontend`, `npm run build`, `composer ci:check`); docs updated; completion
   report delivered.
