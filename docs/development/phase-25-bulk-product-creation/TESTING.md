# Phase 25 – Testing checklist

## Verification

- Focused Phase 25 feature/unit tests: N tests / M assertions passed (to be filled on implementation).
- Full PHP suite: baseline + new tests must pass (no regressions in existing product/admin tests).
- Phase 25 PHP files pass Pint; `composer lint:check` passes.
- TypeScript passes; targeted `vp check` on new/changed admin pages passes.
- `npm run build` passes.
- `composer types:check` reports no new errors; Larastan level maintained.
- The PHP CLI Redis module API mismatch warning is pre-existing and non-blocking.

## Existing baseline (must still pass)
- **233 feature/unit tests**, **2,052 assertions** (historical baseline; re-verify after additions).
- **Vitest**: 3 files / 6 tests.
- **Pint** PHP formatting; `composer lint:check` passes.
- Frontend checks: historical baseline; current run outcomes recorded in Verification.

## New tests to add (suggested)

### Authorization & entry
1. Admin with `products.bulk_create` (or `products.create`) permission can access `GET /admin/products/bulk-create` (200) and sees the "Bulk create" button on `/admin/products/create`.
2. Admin without permission receives 403 on bulk-create page and store endpoint.
3. Customer/unauthenticated requests rejected (403/401).

### UI behavior
4. "Add" button appends a new empty row with printing-code, price, status, quantity, image URL inputs.
5. Per-row "Remove" button removes its own row without affecting others.
6. "Create bulk" submit shows loading state and success/error feedback.

### Printing-code resolution (mocked YGOPRODeck only — no live calls)
7. `SDK-EN009` resolves set, language EN, printing number via mocked YGOPRODeck; row defaults populated.
8. `SDK-009` (no language) resolves using default language / provider fallback.
9. `SDK-FR009` resolves language FR.
10. Unresolvable printing code returns a per-row error; bulk blocked until fixed.

### Bulk persistence (transactional)
11. Valid rows create products in one transaction; each product links to resolved Card/CardSet/CardPrinting, stock set from quantity, price/status saved.
12. Image URL downloaded and processed locally via `ImageProcessor`; no hotlinked provider URL stored.
13. Created products appear in `/admin/products` list; status governs visibility.
14. Unique SKU/slug generated per product (Phase 17 patterns).
15. Any row failure rolls back the entire bulk; no partial products persisted; per-row errors returned.
16. Invalid price/quantity/status on a row is rejected with inline error; no order created for that row.

## Suggested test structure
```
tests/Feature/AdminBulkProductCreateTest.php   (new — authorization, UI rows, resolution, transactional persist, rollback)
tests/Unit/PrintingCodeParserTest.php          (new — SDK-EN009/SDK-009/SDK-FR009 parsing)
tests/Unit/YgoprodeckPrintingResolutionTest.php (optional — mocked provider resolution)
```

## Acceptance-criteria matrix (summary)

| Feature | Test # | Pass criteria |
|---|---|---|
| Authorization & entry | 1–3 | Permission-gated; button present; 403 otherwise |
| UI behavior | 4–6 | Add/remove rows; submit feedback |
| Printing-code resolution | 7–10 | EN/FR/no-lang variants resolved; unresolvable → error |
| Bulk persistence | 11–16 | Transactional; local image; SKU/slug; appears in admin; rollback on failure |

Run the full suite with `composer test` after adding new tests; all existing and new tests must pass alongside the baseline.

(End of file)
