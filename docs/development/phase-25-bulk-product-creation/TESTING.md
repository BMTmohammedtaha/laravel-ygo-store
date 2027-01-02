# Phase 25 – Testing checklist

## Verification (2027-01-02)

| Check | Result | Notes |
|---|---|---|
| Focused Phase 25 tests | **Pass** | `php artisan test tests/Feature/AdminBulkProductCreateTest.php tests/Unit/PrintingCodeParserTest.php` — 18 tests, 97 assertions (10 feature tests + 8 parser tests) |
| Full PHP suite | **Failed (2 unrelated)** | 312 tests, 2,554 assertions; 310 passed, 2 failures: `ErrorPageTest::test_unknown_url_renders_inertia_error_page_for_html_requests` ("Page Not Found" vs "Page not found") and `StoreSettingServiceTest::test_money_formats_integer_cents` ("0 DA" vs "DZD 0"). Both are pre-existing baseline failures outside Phase 25. |
| Phase 25 PHP formatting | **Pass** | Changed Phase 25 PHP files pass Pint (`vendor/bin/pint --dirty` ran cleanly; repo-wide check reports no Phase 25 files). |
| Repo-wide `composer lint:check` | **Failed (pre-existing)** | Fails on 4 unrelated existing files: `HandleInertiaRequests.php`, `Actions/Checkout/PlaceOrder.php`, `Storefront/ProductController.php`, `Checkout/CheckoutController.php`. |
| TypeScript | **Pass** | `npm run types:check` |
| Phase 25 frontend check | **Pass** | `npx vp check resources/js/pages/admin/products/bulk-create.tsx` (format + lint). |
| Repo-wide `npm run check` | **Failed (pre-existing)** | Reports formatting issues in 4 unrelated storefront/layout files (`storefront-layout.tsx`, `storefront/card-sets/index.tsx`, `storefront/home.tsx`, `storefront/products/show.tsx`). |
| Production build | **Pass** | `npm run build` succeeds (existing large-chunk warning remains non-blocking). |
| Larastan | **No new errors** | 25 pre-existing errors across unrelated files; none in Phase 25 files. |
| Frontend Vitest | **Failed (pre-existing)** | 13 tests: 7 passed, 6 failed in unrelated tests due to missing Inertia `usePage` context in `QuantitySelector`/i18n tests. |
| Local migration | **Pass** | `php artisan migrate --force` applied `bulk_product_batches`. |
| Local live-provider smoke | **Pass** | Transaction-wrapped local call with `LCKC-EN008` resolved "Blue-Eyes Shining Dragon" and rolled back; no persistent rows or test dependency on live APIs. |
| Manual worker/browser acceptance | **Pending** | Run a local database queue worker, submit a batch through the UI, and verify pending → processing → completed/failed status and product links in a browser. |

## Automated coverage added

### Feature tests — `tests/Feature/AdminBulkProductCreateTest.php` (10 tests)
1. Admin can access bulk-create page (statuses, languages, batches props).
2. Non-admin customer receives 403.
3. Guest redirects to login.
4. Bulk create from `SDK-EN009` with seeded lowercase `en`: queued job runs, creates product/printing/card with active card status, full provider metadata, provider image on public storage, stock/price/status, `YGO-` SKU, completed batch.
5. Flexible codes (`SDK-EN009` explicit language, `SDK-010` default language) create multiple products with distinct SKUs/prices/statuses and completed batch.
6. `Queue::fake()` verifies pending batch fields/owner, no synchronous products, and `BulkCreateProductsJob` dispatched with batch ID.
7. Row failure (`INVALID-CODE` alongside a valid row) rolls back all products/cards/printings and records failed batch with row error key.
8. Invalid row fields return per-field errors and create no batch/products.
9. Empty rows rejected.
10. Optional empty row name defaults to provider card name; draft status and zero quantity supported; completed batch recorded.

### Unit tests — `tests/Unit/PrintingCodeParserTest.php` (8 tests)
- Parses explicit/default language variants and set/language/number segments.

### Mocked-only guarantee
- `Http::fake()` mocks YGOPRODeck set/card endpoints and card image downloads; tests never call live APIs.
- `Storage::fake('public')` isolates image writes.

## Acceptance-criteria matrix

| Feature | Coverage | Pass criteria |
|---|---|---|
| Authorization & entry | Feature 1–3 | Permission-gated; admin-only; guests redirected |
| Row validation & UI payload | Feature 8–9; frontend page | Per-field validation and 0-based row errors; add/remove rows; optional name override |
| Printing-code resolution | Feature 4–5, 7; unit tests | Flexible codes resolve with lowercase language support; wrong-set codes rejected; unresolvable rows fail batch atomically |
| Queued execution & status tracking | Feature 4–6, 10 | Pending batch created; job dispatched; completed/failed transitions, counts, errors, created-product summaries stored |
| Transactional persistence | Feature 4–5, 7, 10 | Products, catalog records, stock ledger, images created; any failure rolls back all writes |
| Local images | Feature 4, 8 | Provider card images stored via `YgoProDeckCatalogService::downloadCardImage()`; row `image_url` validation covered by row-field validation and valid URLs delegate to `ProductImageService::storeFromUrl()`; no hotlinked storage |

## Manual acceptance checklist

- [ ] Configure `QUEUE_CONNECTION=database` and run `php artisan queue:work`; submit a multi-row batch from `/admin/products/bulk-create`.
- [ ] Confirm the batch appears as pending, then completed/failed after clicking "Refresh statuses"; counts, errors, and product links display correctly.
- [ ] Submit a row with an invalid printing code and confirm the batch fails with the row error while no partial products are created.
- [ ] Verify a created product appears in `/admin/products` and its public visibility follows the selected status.
- [ ] Confirm add/remove row controls and inline validation messages behave correctly in a browser.

Run `composer test` when the unrelated baseline failures and formatting issues are resolved; Phase 25's focused tests and affected file checks must remain green.
