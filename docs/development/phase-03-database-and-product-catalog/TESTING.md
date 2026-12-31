# Phase 03 — Testing & Acceptance

## Automated Tests

### Schema & models (Feature, `RefreshDatabase`)

- All Phase 03 tables/columns/foreign keys exist; fresh `migrate` and `migrate:rollback` work on
  SQLite; MySQL run documented in TECHNICAL_NOTES results.
- Unique constraints: duplicate `products.sku`, duplicate `product_single_details
  (card_printing_id, condition_id)`, duplicate `card_printings` combination throw validation/query
  exceptions as expected.
- Relationships:
  - Card → printings → card/set/rarity/language; card → archetype; printing → single detail → product.
  - Product → category/images/type detail (each type); deck → deck_cards → cards; deck zones sum.
  - Lot → items → cards; accessory → details; product → inventory movements.
- `Product` route key `ulid`; `Card`/`CardSet`/`ProductCategory` route key `slug`; ULIDs unique.
- Casts: enums (`type`, `status`, `card_type`, `attribute`, `edition`, `zone`, `sealed_type`,
  `accessory_type`, movement `type`), booleans, JSON where present.

### InventoryService (Unit/Feature)

- `adjust` positive/negative updates stock and writes movement with correct before/delta/after,
  type, reason, reference, user.
- `setStock` up/down; `increment`/`decrement` wrappers; zero/negative quantity rejection where
  applicable.
- `decrement` beyond stock throws `InsufficientStockException`; product stock unchanged; no movement
  inserted; surrounding transaction rolls back.
- Multiple movements accumulate; deleting product restricted by FK (or fails with movements).
- Ledger invariant `quantity_before + quantity_delta === quantity_after` for every movement.
- Low-stock threshold resolution (per-product override vs store setting).
- Product creation helper with initial stock writes `initial` movement.

### Availability, scopes, enums (Unit)

- `availability()` matrix: draft/active/archived × stock 0 / low / normal.
- `isPurchasable()` only active + stock > 0.
- Scopes `active/ofType/inStock/search` return expected sets.
- Enum `options()`/labels comprehensive and stable (used by admin selects later).

### ImageProcessor (Feature, `Storage::fake('public')`)

- JPEG/PNG upload → WebP + thumbnail stored under requested directory; width/height returned reflect
  resized/original; random filename; no path traversal.
- Non-image content and oversized dimensions rejected with exception/validation error.
- Delete helper removes files and ignores missing paths.

### Seeders & factories (Feature)

- `ReferenceDataSeeder` creates expected counts and is idempotent (run twice, count unchanged).
- `DemoCatalogSeeder` runs twice idempotently; creates at least one active product of each type with
  matching detail rows and non-negative stock; valid printings/cards/sets.
- `ProductFactory` states create valid aggregates; `Product::factory()->single()->create()` etc.

## Acceptance Criteria

1. Schema matches `DATABASE_DESIGN.md` §4.2–4.4 and §9 (tables, columns, FKs, uniques, indexes).
2. Every model relationship above is covered by a passing test.
3. Stock can never become negative through `InventoryService`; every stock change writes a balanced
   ledger row; failure rolls back.
4. A single card can have multiple printings and multiple sellable listings (different
   condition/printing) while duplicate printing+condition listings are prevented.
5. Reference data + demo seeders are idempotent and local-only where appropriate.
6. ImageProcessor produces valid WebP output in tests and rejects invalid input.
7. Full test suite (`composer test`), `composer lint:check`, `composer types:check` pass.
8. No admin/storefront UI or placeholder routes introduced; no fake data in production seeder.

## Manual Checks

- `php artisan migrate:fresh --seed` on local SQLite: reference data exists; demo catalog only when
  explicitly invoked.
- `php artisan migrate:rollback --step=4` (or all Phase 03 migrations) succeeds and re-migrate works.
- `php artisan tinker`: inspect a demo single listing's card printing/set/rarity/condition chain and
  inventory movements.
- Optional: run migrations against local MySQL database to confirm portability (document result).

## Implementation Verification (2026-12-31)

- `composer test`: pass — 143 tests, 756 assertions; Pint and Larastan level 7 pass.
- `npm run types:check`, `npm run check`, `npm run build`: pass.
- `DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan migrate:refresh --force`: pass.
- MySQL compatibility was not checked because no MySQL service was available in this environment.
- Browser/tinker checks and the explicit local demo catalog invocation remain manual checks.
