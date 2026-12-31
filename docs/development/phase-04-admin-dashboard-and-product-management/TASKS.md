# Phase 04 — Tasks

Status: In progress (core admin workflows implemented; acceptance gaps are recorded in TESTING.md).
Legend: `[x]` complete · `[ ]` pending · `[~]` in progress · `[-]` deferred.

## A. Schema & services

- [ ] Migration/models: `imports` (tracking), `activity_logs`; update DATABASE_DESIGN
- [ ] `ActivityLogger` service (`log(event, description, subject?, properties?, user?)`; no secrets)
- [ ] Permission middleware wiring for admin route groups + `ProductPolicy`/`CardPolicy` (or route
      `can:` middleware consistently; document choice)
- [ ] `ProductImageService` (upload/store variants, primary handling, delete files)
- [ ] `ImportStatus`/`Import` model casts + helpers

## B. Admin shell & dashboard

- [ ] `routes/admin.php` required from `web.php` (prefix `/admin`, name `admin.*`, middleware
      `auth`,`verified`,`admin`)
- [ ] Redirect authenticated admins to `/admin` after login/verification per approved O-05; keep
      customer landing on the storefront; add tests for both
- [ ] `AdminLayout` wired; nav config filtered by permission and only for existing routes
- [ ] Admin shared components: `AdminDataTable`, `DashboardStatCard`, `FilterBar`, `FormField`,
      `ConfirmDialog`, `ImageUploader`, `StockAdjuster`, `DeckBuilder`, `CardPicker`
- [ ] `Admin\DashboardController`: products total/active/draft/low/out-of-stock, customers count,
      counts by type, recent products, recent activity; Inertia page with stat cards/tables
- [ ] Dashboard tests with fixtures (verify exact counts; no hardcoded/fake numbers)

## C. Product management (all types)

- [ ] `Admin\ProductController` resource (index/create/store/show/edit/update/destroy=archive) +
      `restore` action
- [ ] `StoreProductRequest`/`UpdateProductRequest` common + type-specific validation rules
      (nested arrays for decks/lot items validated; SKU unique; price cents conversion)
- [ ] Actions: `CreateProduct`, `UpdateProduct`, `ArchiveProduct`, `RestoreProduct` (transactions,
      detail rows, initial stock via InventoryService, slug/SKU rules, activity log)
- [ ] Product index: filters type/status(+Out of Stock)/category/featured/search, sort, pagination,
      eager loading; archived filter
- [ ] Product show page (admin preview with type details, stock, images, ledger link)
- [ ] React product form: common fields + type selector (create) / read-only type (edit) + per-type
      sections: single (printing/condition), deck (builder), set, sealed, lot (items), accessory
- [ ] Single form: card + printing picker (search endpoint limited to admin, rate-limited), condition,
      price/original price, SKU, stock, status
- [ ] Deck builder: rows (card, optional printing, zone, quantity), add/remove/reorder, totals
- [ ] Lot items rows (card or free-text description, quantity)
- [ ] `ProductImageController`: upload multiple, update alt/sort/primary, delete; validation
- [ ] `ProductStockController`: adjustment form (delta, reason), product ledger page
- [ ] Bulk update: `POST /admin/products/bulk` (activate/draft/archive/change category/price adjust),
      confirmation, validation, activity log
- [ ] Product restore route + UI for archived products

## D. Card database & reference management

- [ ] `Admin\CardController` resource (index filters, create/edit, cards attributes, image upload
      or URL, archetype, slug)
- [ ] `Admin\CardPrintingController` nested CRUD under cards (set, set code, card number, rarity,
      language, edition, image; uniqueness validation)
- [ ] `Admin\CardSetController` resource (code, release date, image, total cards, active)
- [ ] `Admin\ArchetypeController`, `RarityController`, `ConditionController`, `LanguageController`,
      `ProductCategoryController` (tree select, type hint, sort, active, image optional)
- [ ] Reference delete guard: restrict when referenced; friendly validation error
- [ ] `CardImportSource` contract + normalized row DTO; `CsvCardImportSource` (CSV/JSON)
- [ ] `CardImportService`: validate/upsert sets/cards/printings, collect per-row errors
- [ ] `Admin\CardImportController`: upload, dispatch queued job, list imports/status/errors
- [ ] `ImportCardsJob` with `imports` tracking (`cards` type)

## E. Product import/export

- [ ] `ProductExport`: streamed CSV with documented columns (all types + detail fields)
- [ ] Product CSV import: upload validation, `ImportProductsJob`, per-row validation/upsert by SKU,
      error report download, `imports` tracking
- [ ] Import status index page (products + cards) with refresh and error download

## F. Tests & verification

- [ ] Authorization tests: guest/customer/admin across admin routes; permission-specific denials
- [ ] Product CRUD tests per type (valid + invalid payloads); type immutability; archive/restore
- [ ] Image tests (upload multiple, primary, delete, invalid mime/size, file cleanup)
- [ ] Inventory adjustment + ledger tests through admin routes
- [ ] Bulk update tests (each action, validation, transactions)
- [ ] Import/export tests (CSV export content, import valid/invalid rows, queued job handling,
      card import upserts + errors, import status)
- [ ] Card/set/printing/reference CRUD tests + delete restrictions
- [ ] Activity log assertions for key actions
- [ ] Existing tests + full suite, lint, PHPStan, TS/build checks pass
- [ ] Update docs (`TECHNICAL_NOTES.md`, `TESTING.md`, `DATABASE_DESIGN.md`, `PROGRESS.md`);
      completion report; wait for approval

## Implementation snapshot (2026-12-31)

Implemented: admin dashboard and permission-filtered shell; product CRUD, type details, image
upload/delete, inventory adjustment and ledger, archive/restore, bulk actions, CSV import/export;
card/printing/set/reference management; card CSV/JSON imports; import tracking and activity logs.
The remaining `[ ]` / `[~]` items above need additional UI coverage or automated acceptance tests
before this phase can be marked complete.
# Follow-up admin UX work (2026-12-31)

- [x] Add authorized bulk card deletion with per-card dependency checks.
- [x] Replace native browser confirmations on destructive admin actions with the shared
  accessible `ConfirmDialog`.
- [ ] Add regression coverage for bulk-delete selection, authorization, and protected cards in
  Phase 10's coverage audit.
