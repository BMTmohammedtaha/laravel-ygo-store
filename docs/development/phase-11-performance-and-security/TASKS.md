# Phase 11 — Tasks

Status: In progress (security foundations and static-page cache slice implemented; profiling, broad cache invalidation, and remaining audit work are open).
Legend: `[x]` complete · `[ ]` pending · `[~]` in progress · `[-]` deferred.

## A. Performance dataset, benchmarking, N+1

- [ ] `PerformanceSeeder` (5,000+ products all types, 10,000+ cards/printings, categories,
      users/orders/payments/coupons; chunked inserts; non-production guard) + opt-in command/docs
- [ ] `BenchmarkStorefront` artisan command (query count via `DB::listen`, timing, cold/warm
      cache modes, routes: home, catalogs, product, card, search, cart, checkout, admin
      products/orders/dashboard/reports/activity); non-production guard
- [x] Enable `Model::preventLazyLoading(! app()->isProduction())`; fix the first violation exposed
      in guest-cart merge (`product.singleDetail.cardPrinting.card` eager load); continue the
      sweep as profiling work proceeds
- [ ] Baseline benchmark on seeded dataset (before fixes), record; implement fixes; re-run;
      record after (queries + ms per route)
- [ ] `PerformanceQueryBudgetTest`: query ceilings on key routes/services with fixtures;
      documented ceilings; passes consistently
- [ ] Index review with EXPLAIN/query plans; migration `add_performance_indexes` (only measured
      candidates; explicit names; reversible; SQLite test; DATABASE_DESIGN updated); re-measure
      with/without where meaningful
- [ ] Document methodology/before-after table/remaining notes in TECHNICAL_NOTES

## B. Caching + invalidation

- [x] `StoreSetting` cache already existed (load-all/cache invalidation on set/setMany)
- [~] `StorefrontCache` service caches homepage payload (300s) and static pages (3600s); homepage
      and page keys are currently direct keys rather than versioned keys
- [x] Integrate homepage and static page caches; per-user/cart/auth data stays outside these caches
- [~] Page, product, inventory movement, category, banner, homepage section, order, and settings
      observers/services invalidate applicable homepage/navigation/page keys. Product images/import,
      InventoryService stock changes, category CRUD, banner/homepage section CRUD, page
      create/update/delete/publish, order placement/status/cancel/refund/expiry, settings update;
      verify each dependency path
- [~] Tests cover warm page/home cache followed by mutation; TTL expiry and explicit cache
      hit/query-count assertions are still open
      assertions (DB query count or Cache spy); settings/page/nav/homepage invalidation per hook
- [ ] Document cache keys/TTL/invalidation matrix in TECHNICAL_NOTES

## C. Image delivery

- [ ] Use `thumb_path` in cards/cart/listing rows/detail gallery thumbs; full `path` on detail
      main image; fallback when thumb missing
- [ ] `loading="lazy"` + `decoding="async"` below-fold; hero/banner eager + `fetchpriority="high"`;
      width/height attributes from stored dimensions (CLS); alt text everywhere
- [ ] Tests/component assertions for image attributes/fallback; verify existing image tests pass

## D. Security audit & fixes

- [ ] Validation sweep: review all controllers/requests for `$request->all()`/unvalidated input;
      route filter/query validation; upload rules; add missing validation + tests
- [ ] Authorization sweep: route inventory test asserting admin routes have auth/verified/admin/
      permission middleware; account/cart/checkout route middleware check; nested ownership
      (image/printing/shipment/import/contact) IDOR tests; `resource` binding scope checks
- [ ] Upload hardening audit + tests: mime/size/count rejection (svg/php/html/oversized),
      GD re-encode, random filenames, cleanup; verify every upload path
- [ ] XSS/markdown audit + tests: payloads (`<script>`, `javascript:` URLs, `onerror`) in product
      names, order notes, contact messages, static markdown, banner link, tracking URL, page
      meta; sanitizer and escaping verified in HTTP/print responses and React props
- [ ] CSRF audit: verify web middleware/Inertia; no excluded URIs; document
- [ ] Rate limiter matrix implemented (contact, suggestions, checkout, product lookup, Fortify
      login/register/reset verified): named limiters in `AppServiceProvider`; tests hitting 429
      for each (IP/user isolation)
- [x] `SecurityHeaders` middleware: nosniff, frame options, referrer policy, permissions policy,
      COOP, CSP (prod-compatible; verify with built app + manual browser check; dev handling
      documented), HSTS prod+https only; register globally; tests for header presence/values and
      HSTS conditions
- [ ] Session/config hardening review; document required prod env keys; verify defaults
      (`http_only`, `same_site`, encrypt/secure guidance) 
- [ ] Dependency audit: `composer audit`, `npm audit`; remediate high/critical compatibly; rerun
      tests/build; record summary + any accepted residual advisories/mitigations
- [~] Existing Inertia error renderer retained; `dontFlash` now covers sensitive fields and
      Monolog context/extra redaction is configured. Store-branded Blade error-page deliverable is
      not applicable to the current Inertia renderer; status/error rendering audit remains open.
      Tests for 404/403/429 render; `dontFlash`
      sensitive fields in exception config; `RedactSensitiveData` Monolog tap + config + unit
      tests; audit code logging for secrets
- [ ] Security checklist (OWASP-oriented) completed/signed off in TECHNICAL_NOTES; manual
      verification notes (IDOR/priv-esc/XSS/upload/header curl checks)

## E. Verification & wrap-up

- [ ] Re-run benchmarks, query budget tests, full backend/frontend suites, lint/PHPStan/TS/
      build/CI (`composer ci:check`)
- [ ] Update `TECHNICAL_NOTES.md` (measurements, cache matrix, security checklist, dependency
      audit), `TESTING.md`, `DATABASE_DESIGN.md` (index migration row), `DECISIONS.md` (if new
      decisions: cache strategy, CSP policy), `PROGRESS.md`
- [ ] Completion report; wait for approval
