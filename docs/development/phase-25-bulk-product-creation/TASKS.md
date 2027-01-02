# Phase 25 – Task list

## Planning
- [x] Review Phase 04 (admin product create page), Phase 16 (YGOPRODeck client/card/set/printing/image), Phase 17 (SKU/slug/defaults), Phase 02 (RBAC) as templates.
- [x] Confirm `ProductController@create` page and admin route group for adding `/admin/products/bulk-create`.
- [x] Confirm YGOPRODeck client patterns (timeouts, retries, caching, mocked HTTP) from Phase 16.
- [x] Confirm `ImageProcessor` flow for downloading/processing image URLs into local WebP.
- [x] Confirm `PlaceOrder`/product creation transactional patterns for atomic bulk write.
- [x] Confirm the working tree is clean and no Phase 25 documentation exists yet.
- [x] Document Phase 25 plan, acceptance criteria, technical notes, and testing approach.

## Implementation

### 1. Bulk create entry
- [x] Add `products.bulk_create` permission to RBAC; seed and grant to admin roles (not customer).
- [x] Add policy check `ProductPolicy@bulkCreate` (or extend) gating `/admin/products/bulk-create`.
- [x] Add "Bulk create" button on `/admin/products/create` redirecting to `/admin/products/bulk-create`.
- [x] Add `GET /admin/products/bulk-create` and `POST /admin/products/bulk-create` routes in admin group.

### 2. Bulk create page UI
- [x] Build `/admin/products/bulk-create` React page: dynamic rows table.
- [x] "Add" button appends a new row; per-row "Remove" button removes its own row.
- [x] Row inputs: printing-code, price, status, quantity, image URL.
- [x] One big "Queue bulk create" submit button with loading state and result feedback.
- [x] Inline validation errors per row and global error summary.

### 3. Printing-code resolution (YGOPRODeck)
- [x] Add printing-code parser accepting `SDK-EN009`, `SDK-009`, `SDK-FR009`, etc.; infer set code, language, printing number.
- [x] Server-side YGOPRODeck lookup (card/printing/set/image) with caching, timeouts, retries.
- [x] Populate row defaults (name, set, language, image URL) from provider; allow admin override.
- [x] Validate resolvability before persist; surface resolution errors per row.

### 4. Bulk persistence
- [x] Form Request validation for all rows (price, quantity, status, printing-code).
- [x] `POST /admin/products/bulk-create` controller action creates a pending batch and dispatches `BulkCreateProductsJob`; the job runs product persistence in a transaction.
- [x] For each row: resolve catalog records, create product, set stock from quantity, download/process image via `ImageProcessor` (local storage, no hotlink).
- [x] On any row failure: roll back transaction, return per-row errors; no partial product writes.
- [x] Redirect to `/admin/products/bulk-create` with queued feedback; show batch status/results on the bulk page.

### 5. Docs & verification
- [x] Update Phase 25 docs and `PROGRESS.md`; record any schema/settings changes.
- [x] Add feature/unit tests with mocked YGOPRODeck HTTP only.
- [x] Run PHP/frontend quality checks; repository-wide failures recorded in `TESTING.md`.

## Verification
- [x] Run focused Phase 25 tests.
- [x] Run the full PHP test suite.
- [x] Run production build.
- [ ] Complete the manual acceptance checklist in `TESTING.md` (automated coverage passes; local worker/browser smoke remains).

## 2027-01-02 — Bug fixes and queued execution
- [x] Fix case-insensitive language resolution against seeded lowercase `languages.code` values; add `en` fallback and clear missing-language error.
- [x] Fix printing-code resolver to match set prefix and card number, rejecting mismatched set codes.
- [x] Create cards as active with complete metadata and provider imagery; store provided row image URLs as product images.
- [x] Guard duplicate single-card listings and generate collision-safe `YGO-` SKUs with exact cents parsing.
- [x] Add `bulk_product_batches` migration/model and `BulkCreateProductsJob` (single attempt, 1800s timeout, atomic transaction, status/errors/created-product summaries).
- [x] Change controller to dispatch the queued job and pass the submitter's latest 10 batches to the bulk page; redirect back to the bulk page with queued flash.
- [x] Fix frontend error source (`usePage().props.errors`), 0-based row error mapping, per-field errors, optional name field, and add recent-batches status/results UI with refresh.
- [x] Update/add tests for lowercase languages, queued dispatch, batch completion/failure, provider image storage, row validation, and flexible codes.
- [x] Update Phase 25 docs, `docs/PROGRESS.md`, `docs/DEVELOPMENT_ROADMAP.md`, `docs/ARCHITECTURE.md`, `docs/DATABASE_DESIGN.md`, and `docs/DECISIONS.md` (ADR-030).
- [x] Run focused/full PHP tests, Pint on changed files, TypeScript, targeted frontend check, Larastan (no new errors), and production build; record baseline unrelated failures in `TESTING.md`.

(End of file)
