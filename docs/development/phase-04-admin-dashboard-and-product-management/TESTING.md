# Phase 04 — Testing & Acceptance

## Implementation verification (2026-12-31)

- `composer test`: pass — 147 tests, 803 assertions; includes product creation for all six types,
  type immutability, inventory movement, archive/restore, access control, and reference deletion.
- `npm run types:check`: pass.
- `npm run check`: pass — 117 files formatted, 111 linted.
- `npm run build`: pass. Vite reports the existing optional `fontaine` warning and an app chunk
  over 500 kB.
- `composer test` runs Pint and PHPStan; Pint passes and PHPStan reports 0 errors.

The implementation covers the primary Phase 04 flows, but this suite does not yet exercise every
acceptance bullet below. Manual browser checks, full image lifecycle tests, import/export row
fixtures, card/printing CRUD edge cases, and per-permission route matrix coverage remain open.
The card and product management screens also have narrower editing controls than the planned
full image/printing workflows. Keep Phase 04 in progress until those gaps are closed.

## Automated Tests (Feature unless noted)

### Access control

- Guest hits any admin route → redirect to login.
- Customer hits `/admin`, `/admin/products`, `/admin/products/create`, `/admin/cards`,
  `/admin/card-sets`, `/admin/categories`, import/export, stock, images → 403.
- Unverified admin → redirected to verification notice (group uses `verified`).
- Admin receives 200 on dashboard/products/cards/reference pages.
- Staff user without specific permission gets 403 on that group (create a role with only
  `products.view` in test; verify view allowed, manage denied).
- Nested ownership: `image` from product B cannot be modified via product A URL → 404/403;
  `printing` from card B via card A → 404.

### Dashboard

- With fixtures (products with varied status/stock, categories, users), dashboard props match
  exact counts: total, active, draft, out-of-stock, low-stock (using thresholds), customers,
  counts by type, recent products order; no order/revenue keys unless data structures exist.
- Empty DB state returns zero counts and empty lists without errors.

### Products (each type)

- Create valid single/deck/set/sealed/lot/accessory: product row + matching detail row + nested
  rows (deck_cards, lot_items) + initial inventory movement (`initial`) + activity log; redirect +
  toast.
- Invalid payloads per type → validation errors (missing SKU, bad price, invalid condition/rarity/
  printing mismatch, deck card not belonging to printing, lot item without card or description,
  negative quantity, invalid enum values); no DB rows created.
- Duplicate SKU / duplicate single printing+condition → validation error.
- Update: common fields + nested sync; detail type unchanged; stock only changes via stock endpoint;
  no extra movement on plain field edit; slug stable on rename.
- Archive sets `deleted_at`; restore clears it; archived excluded from default admin index but
  visible with archived filter; ledger remains.
- Product index filters (type, status incl. Out of Stock derived, category, featured, search by
  name/SKU) and pagination return correct result sets.

### Images

- Upload multiple images → rows + files exist; first becomes primary; update primary unsets prior;
  alt/sort update; delete removes file + row; deleting primary promotes another.
- Invalid file (text mime, > size limit) rejected; > max count rejected.
- Thumbnail variant stored (per ImageProcessor contract).

### Stock

- Adjust stock via admin endpoint → new stock + `adjustment` movement with reason/user; negative
  result rejected with validation error; ledger page lists movements newest-first.
- Stock adjustment authorization requires `inventory.manage`.

### Bulk actions

- activate/draft/archive change selected products only; category change validates category;
  price adjust fixed/percent updates price and original_price unchanged; invalid payloads rejected;
  activity logs recorded; wrapped in transaction (simulate failure rollback if feasible via
  invalid selected id).

### Import / export

- Export returns CSV with header + rows for all types (assert via response stream content).
- Product CSV import: valid file creates products with details/stock movements + import record
  `completed` counts; invalid rows produce errors + `failed_rows`, valid rows still imported;
  unreadable file marks failed; duplicate SKU updates existing product and adjusts stock through
  ledger.
- Card CSV/JSON import: creates sets/cards/printings, reuses existing reference rows, validates
  enums, reports invalid rows, idempotent re-import (no duplicates).
- Job dispatch test with `Queue::fake()`; job handle test with temp fixture files.

### Cards & reference data

- Card create/update with attributes/image URL/upload; slug auto; card index search/filter.
- Printing create/update/delete; duplicate combination rejected; deleting printing used by a
  single listing restricted (friendly error).
- Card set create/update/delete; deleting set used by printing/products restricted.
- Archetype/rarity/condition/language/category CRUD; category cycle/self-parent rejected;
  referenced reference rows cannot be deleted (validation error, row remains).

### Activity log

- Product create/update/archive/restore/stock adjust/bulk/import write expected `activity_logs`
  rows with user id, event, subject, safe properties (no secrets).

## Acceptance Criteria

1. All admin routes protected by auth + verified + admin + permission checks; verified by tests.
2. Admin dashboard displays accurate, real database metrics (no mock/fake values).
3. Admin can fully create, edit, archive, restore and bulk-manage all six product types with
   specialized forms, nested composition/items, images and stock ledger visibility.
4. All stock changes flow through `InventoryService`; ledger balanced; no negative stock.
5. Card database + reference data fully manageable; referential integrity enforced with friendly
   errors.
6. CSV product import/export, bulk update and card CSV/JSON import are functional and tested;
   import status/errors visible; no silent data loss.
7. Activity log captures catalog admin actions.
8. Full test suite + `composer lint:check`, `composer types:check`, `npm run build`,
   `npm run types:check`, `npm run check` pass.

## Manual Checks

- Walk through creating each product type in the browser with images; verify validation messages.
- Upload a small CSV product import and a card CSV; verify import history updates and error file.
- Verify primary image selection and gallery ordering in admin preview.
- Keyboard navigation of admin sidebar/tables/forms; responsive check at 375px/768px/1280px.
- Confirm no navigation links point to unbuilt Phase 05+/09 admin pages.
# Follow-up verification status (2026-12-31)

- Bulk card deletion and shared confirmation dialogs were added after the original phase checks.
- `BulkCardDeletionTest` now verifies success, atomic rejection for a referenced selected card,
  and guest/customer authorization. Invalid payload and browser dialog interaction coverage
  remain in the Phase 10 audit.
