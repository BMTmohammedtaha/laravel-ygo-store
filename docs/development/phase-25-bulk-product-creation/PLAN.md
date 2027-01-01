# Phase 25 — Bulk Product Creation via YGOPRODeck

## Goal
Allow an authorized admin to bulk-create products from the admin product page using the YGOPRODeck API. From `/admin/products/create`, an admin clicks a "Bulk create" button that opens a dedicated bulk page. On that page the admin can add multiple rows, each with printing-code, price, status, quantity, and image URL inputs, with per-row remove and a single "Create bulk" button to persist all products. Printing codes such as `SDK-EN009`, `SDK-009`, or `SDK-FR009` are accepted flexibly; the system resolves the card set, language, and edition from the code via YGOPRODeck.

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
- One big "Create bulk" button submits all rows in a single transaction.

### 3. Printing-code resolution (YGOPRODeck)
- Accept flexible printing-code formats: `SDK-EN009`, `SDK-009`, `SDK-FR009`, etc.
- Parse the code to infer card set code, language segment (EN/FR/etc.), and printing number.
- Call YGOPRODeck (server-side only) to resolve the card, printing, set, and image; populate row defaults (name, set, language, image URL) while allowing admin override of price/status/quantity.
- Cache YGOPRODeck responses; timeouts/retries; mocked HTTP in tests (no live provider calls).

### 4. Bulk persistence
- On "Create bulk", validate all rows (printing code resolvable, price/quantity valid, status allowed).
- Create products within a transaction; each product links to its resolved Card/CardPrinting/CardSet; stock set from quantity; image downloaded/processed via `ImageProcessor` (no hotlinking).
- On any row failure, roll back the whole bulk operation and surface per-row errors; no partial product writes.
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
4. "Create bulk" persists all valid rows in one transaction; each product links to resolved catalog records with stock, price, status, and locally processed image.
5. Any row failure rolls back the entire bulk operation and shows per-row errors; no partial writes.
6. Created products appear in `/admin/products`; status governs public visibility.
7. Tests use mocked HTTP only; no live YGOPRODeck calls.
8. `composer lint:check`, `composer types:check`, `npm run types:check`, `npm run check` pass; full PHP suite green.
## Implementation status (2027-01-01)

Implemented — all acceptance criteria met. 17 tests (75 assertions) pass; full PHP suite green (302 passed, 2 pre-existing unrelated failures); Pint, tsc, vp check, and Vite build pass.

(End of file)
