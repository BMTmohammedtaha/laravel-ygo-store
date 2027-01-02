# Phase 25 – Technical Notes

## Investigation findings (existing behavior)

### Admin product creation
- Phase 04/16/17 built `/admin/products/create` with specialized forms per product type, SKU/slug suggestions, defaults (50 DZD, 1.65 g), unique identifier generation.
- `ProductController@create`/`store` uses Form Requests and policies; admin routes under `/admin/*` with `can:admin.access`.

### YGOPRODeck integration (Phase 16)
- Existing server-side YGOPRODeck v7 client: name/card-ID/set-code lookup, English-normalized code search, cached responses, timeouts, retries, response size limit.
- Maps API set metadata to local `CardSet`/`CardPrinting`; local image processing via `ImageProcessor` (GD-only, O-04); no hotlinking.
- Phase 16 create-form stages card/printing/set/image data on single-card product submission.

### Image processing
- `ImageProcessor` validates/re-encodes uploads, enforces MIME/dimensions/size limits, stores non-executable files locally (WebP).
- Phase 16 downloads provider images to local storage and never hotlinks provider images.

### RBAC / policies
- Custom RBAC tables (`roles`, `permissions`, pivots); no Spatie package (O-03).
- `can:admin.access` guards admin routes; policies/Form Requests for authorization.

## Design decisions (Phase 25)

### Entry point
- "Bulk create" button lives on `/admin/products/create` and links (redirects) to `/admin/products/bulk-create`, a dedicated page — not a modal — to keep the row UI spacious.
- Permission: `products.bulk_create` (or reuse `products.create`); granted to admin roles only, not customer.

### Printing-code parsing
- Flexible parser accepts `SDK-EN009`, `SDK-009`, `SDK-FR009`, `SDKEN009`, etc.
- Segments: set prefix (`SDK`), optional language (`EN`/`FR`/default), printing number (`009`).
- When language omitted, default to the admin's/store default language or resolve via YGOPRODeck; record decision.
- Set/language/edition resolved via YGOPRODeck server-side; provider terms/attribution documented.

### Row model
- Each row: printing-code (resolved), price (cents, required), status (draft/active/archived enum), quantity (integer ≥ 0, stock), image URL (optional; if provided, download/process locally).
- Admin can override auto-populated name/set/language/image before submit.

### Persistence
- Single `POST /admin/products/bulk-create` handled in one database transaction.
- For each row: resolve Card/CardSet/CardPrinting (create if missing per Phase 16 rules), create Product, set stock, process image locally, generate unique SKU/slug (Phase 17 patterns).
- Atomic: any row failure → roll back all → return per-row errors → no partial products.
- Status governs public visibility per existing rules.

### Security / validation
- Server-side validation of every row (no client trust).
- YGOPRODeck calls server-side only; browser never calls provider directly.
- Image URLs validated/allow-listed; downloaded and re-encoded via `ImageProcessor`; no hotlinking.
- Rate limits, timeouts, retries, and response caching per Phase 16 client.

## Integration points (files to touch)

- `app/Policies/ProductPolicy.php` (add `bulkCreate`) or existing product policy
- `app/Http/Controllers/Admin/ProductBulkCreateController.php` (new)
- `app/Http/Requests/Admin/ProductBulkCreateRequest.php` (new Form Request)
- `app/Services/Ygoprodeck/...` client (extend Phase 16 client for printing-code resolution)
- `app/Services/PrintingCodeParser.php` (new — parse `SDK-EN009` variants)
- `app/Actions/BulkCreateProducts.php` (new — transactional bulk persist)
- `routes/web.php` or admin route file (`GET/POST /admin/products/bulk-create`)
- `resources/js/pages/admin/products/create.tsx` (add "Bulk create" button)
- `resources/js/pages/admin/products/bulk-create.tsx` (new page — rows, add/remove, submit)
- RBAC seeder (add `products.bulk_create` permission; grant to admin roles)
- Tests: `tests/Feature/AdminBulkProductCreateTest.php`, `tests/Unit/PrintingCodeParserTest.php`

## Schema changes (new migrations)
None expected: `products`, `cards`, `card_sets`, `card_printings`, inventory tables already exist (Phases 03/16/17). No new columns unless owner wants `bulk_batch_id`/`created_via_bulk` attribution on products (record as optional ADR).

## Open checks / assumptions
- Whether language defaults to store locale or is required in the code — decide before implementation.
- Whether to create missing Card/CardSet/CardPrinting records automatically during bulk (Phase 16 pattern) or require them to exist — recommend auto-create.
- Whether image URL is optional per row (fallback to provider/default image) — recommend optional.
- `composer lint:check`, `composer types:check`, `npm run types:check`, `npm run check` must pass; `composer ci:check` from Phase 01 onward.

## Revision 2027-01-02 — root causes, fixes, and queued execution

### Root causes fixed
- **Language lookup failure:** `BulkCreateProducts` queried `languages.code` with the uppercase parsed language (`EN`) and a `firstOrFail()` fallback, while seeded `languages.code` values are lowercase (`en`, `fr`, ...). Every real submission threw `No query results for model [App\Models\Language].` The lookup is now case-insensitive (`whereRaw('LOWER(code) = ?', ...)`) with an `en` fallback and an explicit validation error if neither exists.
- **Printing-code resolution:** `YgoProDeckCatalogService::resolvePrintingCode()` previously matched only the number suffix, allowing codes from the wrong set to resolve. It now requires the parsed set prefix and card number to match.
- **Card persistence:** bulk-created cards were saved with the product "draft" status value (invalid for card visibility) and incomplete provider metadata. Cards are now created/updated with `Card::STATUS_ACTIVE`, complete provider fields (archetype, attribute, level/rank, link rating/markers, scale, ATK/DEF, text, image source), and locally downloaded provider images via the now-public `downloadCardImage()` method (`image_path`, `image_thumb_path`, `image_source_url`).
- **Product images and duplicates:** row `image_url` values are imported through `ProductImageService::storeFromUrl()`; duplicate single-card listings for the same printing and default condition are rejected; prices are parsed exactly from decimal strings to cents; SKUs use collision-safe `YGO-` + 10 random uppercase characters.
- **Frontend errors:** the page read a non-existent `router.errors` value and mapped errors with a one-off row index. It now reads `usePage().props.errors`, maps 0-based `rows.{index}.{field}` keys, shows per-field and global errors, and supports the optional row name override.

### Queued execution and batch tracking
- `ProductBulkCreateController@store()` validates with `ProductBulkCreateRequest`, creates a `BulkProductBatch` (`pending`, submitted rows, total rows, submitting user), dispatches `BulkCreateProductsJob($batch->id)`, and redirects to `admin.products.bulk_create` with queued feedback. `create()` passes statuses, active languages, the default status, and the current user's latest 10 batches.
- `BulkCreateProductsJob` implements `ShouldQueue` with `$tries = 1` and `$timeout = 1800`. It marks the batch `processing` with `started_at`, calls `BulkCreateProducts::handle()`, and on success stores `completed` status, created/failed counts, created-product summaries (`row`, `ulid`, `name`, `sku`), and `completed_at`. `ValidationException` errors are persisted in `errors`; unexpected throwables are stored as `general` errors and logged via `product.bulk_create_failed` activity. Product writes remain all-or-nothing inside one database transaction.
- Batch ownership is the submitting admin (`user_id` nullable with `nullOnDelete`). Global admins create unowned products (`owner_id = null`); product-owner admins create products owned by themselves. If the batch owner was deleted before processing, the job marks the batch failed without writing products.
- Local/production queue uses the database driver, so a worker (`php artisan queue:work`) is required for batches to leave `pending`; tests use the `sync` queue. The UI reloads batch statuses via `router.reload({ only: ['batches'] })` and links each created product to its admin detail page.

### Implemented schema
Migration `2027_01_02_000002_create_bulk_product_batches_table.php` creates
**bulk_product_batches**: `id`; `user_id` nullable FK → `users.id` (`nullOnDelete`); `status` string(20)
default `pending`; `rows` JSON; `total_rows`, `created_rows`, `failed_rows` unsigned integers
default 0; `errors` nullable JSON; `created_products` nullable JSON; `started_at`/`completed_at`
nullable timestamps; timestamps; indexes `(user_id, created_at)` and `(status, created_at)`.
`BulkProductBatch` defines `STATUS_PENDING`, `STATUS_PROCESSING`, `STATUS_COMPLETED`, `STATUS_FAILED`
and casts JSON/integer/datetime fields. The migration is additive, reversible, and SQLite-compatible.

### Implemented file map
- `app/Actions/Products/BulkCreateProducts.php` — resolution, validation, atomic catalog/product/stock/image persistence.
- `app/Jobs/BulkCreateProductsJob.php` — queued processing, status transitions, error capture, activity logging.
- `app/Models/BulkProductBatch.php` — batch model, statuses, casts, owner relation.
- `database/migrations/2027_01_02_000002_create_bulk_product_batches_table.php` — new batch table.
- `app/Http/Controllers/Admin/ProductBulkCreateController.php` — queue dispatch and batch serialization.
- `app/Http/Requests/Admin/ProductBulkCreateRequest.php` — request validation/authorization.
- `app/Services/Cards/YgoProDeckCatalogService.php` — prefix+number printing resolution and public image download.
- `resources/js/pages/admin/products/bulk-create.tsx` — rows, field errors, batch status/results UI.
- `routes/admin.php` — permission-gated bulk-create routes.
- `tests/Feature/AdminBulkProductCreateTest.php` and `tests/Unit/PrintingCodeParserTest.php` — coverage.

### Verification notes
- The migration was applied to the local database; a transaction-wrapped local smoke call for `LCKC-EN008` resolved "Blue-Eyes Shining Dragon" and was rolled back afterward.
- Automated tests use mocked YGOPRODeck and image responses only; no live provider calls occur in tests.
- Repository-wide pre-existing check failures are recorded in `TESTING.md`; none are in Phase 25 files.

(End of file)
