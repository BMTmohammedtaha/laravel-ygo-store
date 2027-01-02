# Phase 25 — Bulk Product Creation via YGOPRODeck

## Goal
Allow an authorized admin to bulk-create products from the admin product page using the YGOPRODeck API. From `/admin/products/create`, an admin clicks a "Bulk create" button that opens a dedicated bulk page. On that page the admin can add multiple rows, each with printing-code, optional name, price, status, quantity, and image URL inputs, with per-row remove and a single "Queue bulk create" button to queue all products as one batch. Printing codes such as `SDK-EN009`, `SDK-009`, or `SDK-FR009` are accepted flexibly; the system resolves the card set, language, and edition from the code via YGOPRODeck. Resolution, catalog writes, stock, images, and product creation run asynchronously in `BulkCreateProductsJob`, tracked per submission in a `bulk_product_batches` record with pending → processing → completed/failed status, error details, and created-product links shown on the bulk page.

## Reported problems / gaps
- Admins create single-card products one at a time (Phase 16/17); importing a print run or several printings requires repetitive manual entry.
- No bulk product creation surface exists in the admin panel.
- No flexible printing-code parser that infers set/language/edition from variants like `SDK-EN009`, `SDK-009`, `SDK-FR009`.

## Scope

### 1. Bulk create entry
- Add a "Bulk create" button on the admin product create page (`/admin/products/create`) that redirects to `/admin/products/bulk-create`.
- Access is permission-gated (`products.create` / `products.bulk_create`); unauthorized admins receive 403.

### 2. Bulk create page UI
- Page supports adding/removing rows dynamically.
- Each row inputs: printing-code, price, status, quantity, image URL.
- "Add" button appends a new empty row; "Remove" button removes its own row.
- One big "Queue bulk create" button queues all rows as one atomic batch; creation runs in the queued job.

### 3. Printing-code resolution (YGOPRODeck)
- Accept flexible printing-code formats: `SDK-EN009`, `SDK-009`, `SDK-FR009`, etc.
- Parse the code to infer card set code, language segment (EN/FR/etc.), and printing number.
- Call YGOPRODeck (server-side only) to resolve the card, printing, set, and image; populate row defaults (name, set, language, image URL) while allowing admin override of price/status/quantity.
- Cache YGOPRODeck responses; timeouts/retries; mocked HTTP in tests (no live provider calls).

### 4. Bulk persistence
- On "Queue bulk create", validate row fields and queue the batch; the job resolves printing codes via YGOPRODeck, rejects unresolvable rows, and records status/errors on the batch.
- Create products within one transaction; each product links to its resolved active Card/CardPrinting/CardSet, stock set from quantity, unique `YGO-` SKU/slug, and provider/row images downloaded/processed locally (no hotlinking).
- On any row failure, roll back the whole bulk operation, mark the batch failed, and surface errors on the batch; no partial product writes.
- Created products appear in `/admin/products` and are visible per existing status rules.

### 5. Out of scope
- Editing/updating existing products in bulk (bulk create only in v1).
- Bulk delete/archive.
- CSV/JSON import (separate flow).
- Admin bulk create for non-card product types (v1 card/single-card focus).

## Dependencies
- Phase 04 (admin product create page), Phase 16 (YGOPRODeck client, card/set/printing resolution, image processing), Phase 17 (SKU/slug suggestions, defaults), Phase 02 (RBAC/permissions).

## Acceptance criteria
1. Admin with product-create permission can reach `/admin/products/bulk-create` from `/admin/products/create`; unauthorized admins receive 403.
2. Bulk page supports add/remove rows; each row has printing-code, price, status, quantity, image URL inputs.
3. Flexible printing codes (`SDK-EN009`, `SDK-009`, `SDK-FR009`) resolve set/language/edition via YGOPRODeck (server-side, mocked in tests).
4. "Queue bulk create" persists a pending batch and dispatches `BulkCreateProductsJob`; the job creates all valid rows in one transaction, and each product links to resolved catalog records with stock, price, status, and locally processed image.
5. Any row failure rolls back the entire bulk operation, marks the batch failed, and exposes errors on the batch; no partial writes.
6. Created products appear in `/admin/products`; status governs public visibility.
7. Tests use mocked HTTP only; no live YGOPRODeck calls.
8. Affected PHP/frontend lint, type, build, and focused test checks pass; repository-wide baseline failures are recorded in `TESTING.md`.
9. Each submission is tracked as a `BulkProductBatch` with `pending`, `processing`, `completed`, or `failed` status, counts, errors, and created-product summaries; the bulk page lists the latest 10 batches owned by the submitting admin and allows refreshing statuses.
10. Printing codes containing lowercase language segments and existing seeded lowercase language rows (`en`, `fr`, etc.) resolve correctly, with an English (`en`) fallback when a requested language is not configured.

## Implementation status (2027-01-02)

Implemented and revised — all acceptance criteria covered by automated tests. The original synchronous implementation had runtime bugs (case-sensitive language lookup against lowercase `languages.code`, invalid card status `draft`, incomplete card metadata/images, suffix-only printing-code matching, unattached image URLs, and frontend error-propagation/index bugs); these were fixed and creation was moved to a queued batch workflow. Phase 25 has 10 feature tests plus 8 parser tests (18 tests / 97 assertions passing). Repository-wide checks retain pre-existing failures unrelated to Phase 25, recorded in `TESTING.md`.

(End of file)
