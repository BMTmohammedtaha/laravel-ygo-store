# Phase 04 — Technical Notes

## New schema (add to DATABASE_DESIGN §4.8)

**imports** — id; `ulid` char(26) unique; `user_id` nullable FK users nullOnDelete; `type`
string(20) (`products` | `cards`); `original_filename` string; `stored_path` nullable string;
`status` string(20) default `pending` (`pending|processing|completed|failed`); `total_rows`
unsignedInteger default 0; `processed_rows` unsignedInteger default 0; `imported_rows`
unsignedInteger default 0; `failed_rows` unsignedInteger default 0; `errors` json nullable
(array of `{row, field?, message}` capped); `started_at` nullable timestamp; `completed_at`
nullable timestamp; timestamps. Index `[type, status]`, `[user_id, created_at]`.
`CardImportSource` contract:

```php
interface CardImportSource {
    /** @return iterable<int, CardImportRow> */
    public function rows(string $absolutePath): iterable;
}
```

`CsvCardImportSource` parses CSV (and JSON variant) with a documented header:
`set_name,set_code,set_release_date,card_name,card_type,monster_type,attribute,level,rank,link_rating,atk,def,archetype,card_text,card_number,rarity,language,edition,set_code_printing,image_url`.
`CardImportService` upserts `card_sets` by code, `archetypes` by name, `card_rarities`/`languages`
with defaults/validation, `cards` by (name, card_type) or provided identity, `card_printings` by
unique combination. A future API adapter implements the same contract; no HTTP calls in v1.

## Admin routes (all inside `admin` group)

- Dashboard: `GET /admin` → `admin.dashboard`. Once this route exists, the Fortify auth response
  redirects send admins to `/admin` (approved O-05); customers continue to the storefront `/`.
- Products: resource `/admin/products`; `POST /admin/products/{product}/restore`;
  `POST /admin/products/bulk`; `POST /admin/products/{product}/images`;
  `PATCH /admin/products/{product}/images/{image}`; `DELETE /admin/products/{product}/images/{image}`;
  `POST /admin/products/{product}/stock`; `GET /admin/products/{product}/stock` (ledger);
  `GET /admin/products/export`; `GET /admin/products/import`; `POST /admin/products/import`.
  Define static routes (`bulk`, `export`, `import`, `create`) before `{product}` binding to avoid
  collisions. Product route binding by `ulid` via model route key.
- Cards: resource `/admin/cards`; nested `POST /admin/cards/{card}/printings`,
  `PATCH/DELETE /admin/cards/{card}/printings/{printing}`; `GET/POST /admin/cards/{card}/printings/create|edit`
  as needed (modal or page). `/admin/card-imports` (index/store) plus `GET /admin/imports/{import}/errors`
  download.
- Reference: resources `/admin/card-sets`, `/admin/archetypes`, `/admin/rarities`,
  `/admin/conditions`, `/admin/languages`, `/admin/categories`.
- Permission middleware per group: `can:products.view` for index/show/export,
  `can:products.manage` for create/store/update/archive/restore/bulk/import/images,
  `can:inventory.manage` for stock adjust (ledger view can be `products.view`), `can:cards.manage`
  for card/reference/import routes. Dashboard `can:dashboard.view`. `admin.access` alone does not
  automatically grant group routes unless role `admin` (Gate::before) — staff roles configured in
  Phase 09 get explicit permissions.

## Write architecture

- Controllers: validate via Form Request → call Action → `Inertia::flash('toast', ...)` → redirect.
- `CreateProduct` (transaction): create `Product` (price/original price cents, SKU, slug, status,
  category, text fields, featured, thresholds, meta); create detail row based on type; sync nested
  rows (`deckCards`, `lotItems`); if initial `stock_quantity > 0`, call
  `InventoryService::setStock(... type: initial, reference: product, user)`; create images through
  `ProductImageService`; log activity. Return product.
- `UpdateProduct` (transaction): update non-stock fields; stock differences via
  `InventoryService::adjust` (`adjustment`, reason "Admin product update") — never accept stock from
  generic update request on edit (stock field hidden/read-only; dedicated stock form); replace/sync
  deck cards/lot items (delete-and-recreate is acceptable within transaction; preserve ordering);
  sync images/primary; log activity.
- `ArchiveProduct`: soft delete; `RestoreProduct`: restore; both log activity; archived products
  not purchasable/visible.
- Type immutability: `UpdateProductRequest` rejects/ignores `type`; UI disables it.
- Slug: generated from name on create; not changed automatically on rename (keeps URLs); admin can
  see slug; uniqueness validated.
- SKU: uppercase/trim normalization helper; unique rule.

## Money input conversion

Admin forms submit major-unit decimal strings (e.g. `"12.50"`); Form Requests validate
`numeric|min:0|max:...` with up to 2 decimals and convert to integer cents in a `prepareForValidation`
or Action helper (`Money::toCents(string|int|float): int` using string math to avoid float drift —
`(int) round((float) $value * 100)` acceptable for validated 2-decimal input but prefer
`bcmath`? bcmath not guaranteed; use string split). Casts/Accessors can expose `price` decimal for
form defaults. Never trust client cents directly.

## Images

- `ProductImageService::storeMany(Product, UploadedFile[], ...)` → `ImageProcessor` to
  `products/{ulid}/`; creates `ProductImage` rows (`path`, `thumb_path`? schema only has `path` —
  store main path and derive thumb path by convention or add `thumb_path` column? DATABASE_DESIGN
  has `path`, width, height; add `thumb_path` nullable if thumbnails stored separately. Since
  ImageProcessor returns thumbnail, add column `thumb_path` nullable string to `product_images` and
  cards `image_path`/`image_thumb_path` as needed. Record this addition in DATABASE_DESIGN.)
- Primary image: first uploaded if none primary; setting a new primary unsets others in transaction;
  deleting primary promotes next by sort_order/id.
- Limits: max 10 images/product, 5 MB each, mimes jpg/jpeg/png/webp; alt max 255.
- Card images: `cards.image_path` (+ `image_thumb_path`), `card_printings.image_path` optional;
  cards can alternatively keep `image_source_url`. Card set images: `card_sets.image_path`.
- Use `Storage::disk('public')`; ensure `storage:link` (Phase 00/01).

## Deck builder payload

```
deck_cards: [{ card_id: int, card_printing_id?: int|null, zone: 'main'|'extra'|'side', quantity: int }]
```
Validation: card exists; printing (if given) belongs to card; zone in enum; quantity 1..99; max
rows 200; duplicates allowed only if distinct printing or zone (or merge in action); server
recomputes totals. Display preview groups by zone with card names (eager load cards).

## Lot items payload

```
lot_items: [{ card_id?: int|null, description?: string|null, quantity: int }]
```
Validation: either `card_id` or non-empty `description`; quantity 1..99999; max 500 rows.

## Bulk update

`POST /admin/products/bulk` payload: `ids[]` (product IDs), `action` in
`activate|draft|archive|change_category|adjust_price`, plus action fields (`category_id`,
`adjustment_type: fixed|percent`, `adjustment_value`, direction). Apply in transaction via actions
with InventoryService untouched (price only); log one activity per product or summary; return
counts flash message. Reject archived products for price changes? Allow; document.

## Import/export formats

- Product export columns: `sku,type,name,slug,status,category,price,original_price,stock,low_stock_threshold,is_featured,short_description,description,weight_grams,meta_title,meta_description` +
  type columns: single (`card_set_code,card_number,rarity,language,edition,set_code_printing,condition`),
  deck (`deck_composition` e.g. `MAIN:LOB-EN001 x3; EXTRA:...` or JSON), set (`card_set_code,includes_full_set,notes`),
  sealed (`card_set_code,sealed_type,language,edition,release_date,manufacturer`),
  lot (`card_count,composition_description,condition,language`), accessory (`accessory_type,brand,model,color,dimensions`).
  CSV value is major units for price columns. Document in admin UI + TECHNICAL_NOTES.
- Product import: same columns; upsert by SKU; product type required; for singles resolves card
  printing by set code/card number/rarity/language/edition (must exist); stock changes for existing
  products via InventoryService adjustment with reason "Import"; new products initial stock.
  Queued job with chunking (`LazyCollection`), `imports` updates; errors array limited (e.g. 200
  entries) with first rows; status failed only on unrecoverable error (e.g. unreadable file).
- Exports are streamed synchronously (`response()->streamDownload`) with filename
  `products-YYYYMMDD-HHMMSS.csv`; no queue needed.

## Activity logging

`ActivityLogger::log(string $event, ?string $description, ?Model $subject, array $properties = [])`
writes `activity_logs` with current user, request IP/user agent. Events: `product.created`,
`product.updated`, `product.archived`, `product.restored`, `product.stock_adjusted`,
`product.bulk_updated`, `product.imported`, `card.created/updated/deleted`,
`card_set.*`, `reference.*`, `import.completed/failed`. Properties hold changed field names/old-new
for key fields only (price, status, stock, name, sku) — size-capped, no secrets.

## Dashboard queries

Use single aggregate queries where possible:
- `Product::query()->selectRaw('COUNT(*) total, SUM(status = "active") active, ...')` — use
  driver-safe conditional sums (`SUM(CASE WHEN ... THEN 1 ELSE 0 END)`).
- Low stock/out-of-stock counts respect soft deletes (`whereNull('deleted_at')`).
- Customers count = users without `admin.access` permission via roles (Phase 09 updates this
  from the initial "not assigned admin role" definition; keep a shared scope/helper so dashboard
  and customer list agree).
- Recent products: latest 8 with type/category; recent activity: latest 10 logs.
- Order/revenue/order-status cards are added in Phase 09 once orders exist.

## Testing with Storage/Queue

- Use `Storage::fake('public')`, `UploadedFile::fake()->image(...)`; assert DB rows + storage
  existence/absence.
- For queued imports: `Queue::fake()` asserting job dispatched with import id, then execute job
  handle directly against a temp CSV file fixture to verify row results; avoid relying on worker in
  tests (phpunit `QUEUE_CONNECTION=sync`).
- `activity_logs` assertions: `assertDatabaseHas`.

## Pitfalls

- Route model binding for `{product}` uses `ulid`; ensure nested `{image}` belongs to product
  (scope bindings or manual check) to prevent IDOR.
- Ensure `{printing}` belongs to `{card}` similarly.
- Categories tree: prevent self-parent/cycles (validation: parent cannot be self or descendant).
- Reference deletion: catch `QueryException` FK violation and return validation error with message.
- `imports.errors` JSON size cap; stream CSV with `fgetcsv` and `stream_get_line` BOM handling.
# Admin deletion follow-up

- `POST /admin/cards/bulk-delete` accepts selected card IDs and uses the existing admin card
  permission boundary. Cards with dependent printings/products are rejected rather than
  silently cascading catalog data.
- Admin deletion flows use the shared `ConfirmDialog` component; destructive actions should be
  invoked only from its confirmation callback. Regression tests for the new bulk route remain a
  Phase 10 task.
