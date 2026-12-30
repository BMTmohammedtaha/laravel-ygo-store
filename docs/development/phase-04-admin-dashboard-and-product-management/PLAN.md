# Phase 04 — Admin Dashboard and Product Management

## Objective

Deliver a working, permission-protected administration area: dashboard with real catalog/customer/
inventory metrics, complete product management for all six product types, image management,
inventory adjustments with ledger, bulk/import/export tools, card database and reference-data
management, and activity logging. No placeholder screens or simulated actions.

## Scope

### In scope

- Switch the authenticated admin landing redirect to `/admin` now that the route exists (approved
  O-05; customers keep landing on the storefront).
- `routes/admin.php` (loaded from `web.php`): prefix `/admin`, name `admin.*`, middleware
  `auth`, `verified`, `admin`; per-group permission middleware (`can:products.manage`,
  `can:cards.manage`, etc.).
- Admin layout wired with permission-aware navigation (only implemented routes; entries added as
  phases land). New components: `AdminDataTable`, `DashboardStatCard`, `FilterBar`, `FormField`,
  `ConfirmDialog`, `ImageUploader`, `StockAdjuster`, `DeckBuilder`, `CardPicker`, product form
  sections per type.
- Admin dashboard (`GET /admin`): total products, active/draft counts, low-stock, out-of-stock,
  total customers (non-admin users), product counts by type, recent products, recent activity
  (orders/revenue widgets are added when order data exists in Phases 07/09 — never fake numbers).
- Product management:
  - Index: filters (type, status including derived Out of Stock, category, featured, search by
    name/SKU), sort, pagination; row actions edit/view/archive/restore/stock; bulk actions.
  - Create/edit forms specialized per type:
    - Single: card + card printing selection (searchable), condition, SKU, price, original price,
      stock (create/initial; updates via inventory adjustment), status, category, shorts/description,
      featured, low-stock threshold, images, meta.
    - Deck: deck composition builder (main/extra/side; card + optional printing + quantity rows);
      composition preview/totals.
    - Set: link to `card_sets`, includes full set flag, notes; set info shown from linked set.
    - Sealed: set, sealed type, language, edition, release date, manufacturer.
    - Lot: card count, composition description, condition, language, lot items (card/description/
      quantity).
    - Accessory: accessory type (playmat/sleeves/deck_box/binder/dice/other), brand, model, color,
      dimensions.
  - Common: name, slug handling, SKU, category, short/full description, price/original price (major
    unit input → cents), status, featured, low-stock threshold, weight, meta fields, images.
  - Product type is immutable after creation (changing type would orphan detail data); UI shows
    type read-only on edit.
  - Archive (soft delete) + restore; archived products excluded from storefront, detail data and
    inventory movements retained.
  - Image management: multi-upload, primary flag, alt text, sort order, delete; graceful fallback
    primary image.
  - Inventory: adjust stock (delta with type `adjustment` + reason), view product ledger.
  - Bulk update: selected products → activate, draft, archive, change category, price adjust
    (fixed/percent with preview/validation); transactional, ledger not affected by price changes.
  - Product CSV export (streamed download, all types, documented columns).
  - Product CSV import: upload → queued `ImportProductsJob` tracked in `imports` table (status,
    counts, row errors report); upsert by SKU; validation per row; supports all product types;
    errors downloadable; no partial silent failures (valid rows committed, invalid reported).
- Card database management:
  - Cards CRUD (all card attributes, image upload or external URL, archetype, active implied via
    printings/listings), auto slug; nested card printings CRUD (set, set code, card number, rarity,
    language, edition, optional image) with uniqueness validation.
  - Card sets CRUD (name, code, release date, description, image, total cards, active).
  - Reference CRUD: archetypes, rarities, conditions, languages, categories (tree parent, type hint,
    sort, active); deletion blocked with clear message when referenced (FK restrict).
  - Card import: upload CSV/JSON → queued job via `CardImportSource` contract +
    `CsvCardImportSource` + `CardImportService` (upsert sets/cards/printings, validation report,
    tracked in `imports` type `cards`). Contract designed for a future external API adapter; no
    external calls in this phase.
- `imports` table migration/model (see TECHNICAL_NOTES — added to DATABASE_DESIGN §4.8).
- `activity_logs` migration/model + `ActivityLogger` service; log product create/update/archive/
  restore/stock/bulk/import, card/reference CRUD; no secrets in properties.
- Policies/authorization: route permission middleware + Form Requests; tests for every admin route.

### Out of scope

- Storefront (Phase 05), cart/orders (Phases 06–07), customer management UI, coupon/banner/page/
  settings UI, roles/users UI, activity log viewer, reports (Phase 09). Dashboard shows only
  metrics backed by existing data.

## Approach

1. Add `imports` + `activity_logs` migrations/models; update `DATABASE_DESIGN.md`.
2. Build admin route file + middleware/permission guards; AdminLayout + nav; dashboard controller
   with aggregate queries.
3. Implement product write layer: `CreateProduct`, `UpdateProduct`, `ArchiveProduct`,
   `RestoreProduct`, `BulkUpdateProducts`, `SyncDeckCards`, `SyncLotItems` actions + Form Requests;
   all stock changes via `InventoryService`.
4. Implement image upload/edit/delete using `ImageProcessor`/`ProductImageService`; storage disk
   `public`.
5. Build React admin pages/forms per type; shared admin components; query-string filters; server
   validation error display.
6. Implement card/reference CRUD + card import pipeline (`CardImportSource`, CSV/JSON source,
   service, job, import status pages).
7. Add CSV product export/import + bulk actions; tests for all paths; static analysis.

## Deliverables

- Admin routes/controllers/requests/actions/policies/services, React admin pages/components,
  migrations (`imports`, `activity_logs`), `ActivityLogger`, `CardImportSource` contract + CSV
  implementation, `ImportProductsJob`, `ProductExport`, tests.

## Dependencies

- Phase 03 catalog schema/models/services; Phase 02 RBAC/middleware.

## Risks

- Form complexity per product type — share common sections; strongly typed per-type payloads;
  server-side validation mirrors UI; avoid dynamic unvalidated arrays (validate nested arrays).
- Type/detail consistency on update — never change `type`; sync detail rows transactionally.
- Image storage/disk — use `Storage::fake('public')` in tests; cleanup files on delete; enforce
  limits (count/size/mime) to prevent abuse.
- CSV import edge cases (encoding, duplicate SKUs, invalid card references) — per-row validation,
  clear error report, bounded file size, queued to avoid timeouts.
- Large product lists / N+1 — eager load presentation relations; paginate; filter in SQL.
- Archive vs delete — soft delete only, restore supported; no hard deletes of catalog products.
- Permission granularity — route-level permission middleware plus Form Requests; avoid relying on
  UI hiding.

## Exit Criteria

- Admin group is inaccessible to guests (redirect) and customers (403); admin sees dashboard with
  correct real counts (tested with seeded fixtures).
- CRUD for all six product types works end-to-end (create → list → edit → archive → restore) with
  type-specific validation, detail rows and inventory ledger entries.
- Images upload/reorder/primary/delete work with validation and cleanup; primary fallback works.
- Card/card set/printing/reference CRUD works; deleting referenced reference data is blocked with
  a clear error.
- Product CSV export/import, bulk update, and card CSV/JSON import are functional, validated,
  authorized, and tested (queue fakes + real small imports).
- Activity log rows written for admin catalog actions.
- `composer lint:check`, `composer types:check`, `composer test`, `npm run build`,
  `npm run types:check`, `npm run check` pass; completion report presented.
