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

(End of file)
