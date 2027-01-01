# Phase 25 – Task list

## Planning
- [ ] Review Phase 04 (admin product create page), Phase 16 (YGOPRODeck client/card/set/printing/image), Phase 17 (SKU/slug/defaults), Phase 02 (RBAC) as templates.
- [ ] Confirm `ProductController@create` page and admin route group for adding `/admin/products/bulk-create`.
- [ ] Confirm YGOPRODeck client patterns (timeouts, retries, caching, mocked HTTP) from Phase 16.
- [ ] Confirm `ImageProcessor` flow for downloading/processing image URLs into local WebP.
- [ ] Confirm `PlaceOrder`/product creation transactional patterns for atomic bulk write.
- [ ] Confirm the working tree is clean and no Phase 25 documentation exists yet.
- [ ] Document Phase 25 plan, acceptance criteria, technical notes, and testing approach.

## Implementation

### 1. Bulk create entry
- [ ] Add `products.bulk_create` permission to RBAC; seed and grant to admin roles (not customer).
- [ ] Add policy check `ProductPolicy@bulkCreate` (or extend) gating `/admin/products/bulk-create`.
- [ ] Add "Bulk create" button on `/admin/products/create` redirecting to `/admin/products/bulk-create`.
- [ ] Add `GET /admin/products/bulk-create` and `POST /admin/products/bulk-create` routes in admin group.

### 2. Bulk create page UI
- [ ] Build `/admin/products/bulk-create` React page: dynamic rows table.
- [ ] "Add" button appends a new row; per-row "Remove" button removes its own row.
- [ ] Row inputs: printing-code, price, status, quantity, image URL.
- [ ] One big "Create bulk" submit button with loading state and result feedback.
- [ ] Inline validation errors per row and global error summary.

### 3. Printing-code resolution (YGOPRODeck)
- [ ] Add printing-code parser accepting `SDK-EN009`, `SDK-009`, `SDK-FR009`, etc.; infer set code, language, printing number.
- [ ] Server-side YGOPRODeck lookup (card/printing/set/image) with caching, timeouts, retries.
- [ ] Populate row defaults (name, set, language, image URL) from provider; allow admin override.
- [ ] Validate resolvability before persist; surface resolution errors per row.

### 4. Bulk persistence
- [ ] Form Request validation for all rows (price, quantity, status, printing-code).
- [ ] `POST /admin/products/bulk-create` controller action runs in a transaction.
- [ ] For each row: resolve catalog records, create product, set stock from quantity, download/process image via `ImageProcessor` (local storage, no hotlink).
- [ ] On any row failure: roll back transaction, return per-row errors; no partial product writes.
- [ ] Redirect to `/admin/products` with success count on completion.

### 5. Docs & verification
- [ ] Update Phase 25 docs and `PROGRESS.md`; record any schema/settings changes.
- [ ] Add feature/unit tests with mocked YGOPRODeck HTTP only.
- [ ] Run PHP/frontend quality checks; repository-wide failures recorded in `TESTING.md`.

## Verification
- [ ] Run focused Phase 25 tests.
- [ ] Run the full PHP test suite.
- [ ] Run production build.
- [ ] Complete the manual acceptance checklist in `TESTING.md`.

(End of file)
