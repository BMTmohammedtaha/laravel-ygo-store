# Phase 03 — Database and Product Catalog

## Objective

Implement the complete catalog, card database and inventory foundation described in
`docs/DATABASE_DESIGN.md`: portable migrations, enums, Eloquent models with relationships/scopes,
the transactional inventory service, image-processing foundation, factories and idempotent
reference/demo seeders — with thorough unit/feature tests. No admin or storefront UI in this phase.

## Scope

### In scope

- Migrations (Phase 03 row in `DATABASE_DESIGN.md` §9):
  - `create_card_reference_tables`: `archetypes`, `card_rarities`, `card_conditions`, `languages`,
    `card_sets`, `cards`, `card_printings`.
  - `create_product_categories_table`.
  - `create_products_tables`: `products`, `product_images`, `product_single_details`, `decks`,
    `deck_cards`, `product_set_details`, `sealed_product_details`, `lot_details`, `lot_items`,
    `accessory_details`.
  - `create_inventory_movements_table`.
- Enums: `ProductType`, `ProductStatus`, `CardType`, `CardAttribute`, `CardEdition`, `DeckZone`,
  `SealedType`, `AccessoryType`, `InventoryMovementType`; availability helper
  (`ProductAvailability` computed values via `Product::availability()`).
- Models (with `#[Fillable]`/casts/relations/scopes/route keys): `Archetype`, `CardRarity`,
  `CardCondition`, `Language`, `CardSet`, `Card`, `CardPrinting`, `ProductCategory`, `Product`,
  `ProductImage`, `ProductSingleDetail`, `Deck`, `DeckCard`, `ProductSetDetail`,
  `SealedProductDetail`, `LotDetail`, `LotItem`, `AccessoryDetail`, `InventoryMovement`.
- `HasUlid` concern and slug helpers; `Product::getRouteKeyName() = 'ulid'`, `Card`/`CardSet`/
  `ProductCategory` use `slug`.
- `InventoryService` (`adjust`, `set`, `increment`, `decrement`, ledger writing, lock helpers,
  `InsufficientStockException`); all stock changes produce `inventory_movements`.
- `ImageProcessor` (GD): validate/re-encode uploads to WebP + thumbnails, randomized names, EXIF
  stripping, returns stored path/dimensions; not wired to UI until Phase 04.
- Factories for all models needed by future tests (at minimum `ProductFactory` with per-type states,
  `CardFactory`, `CardSetFactory`, `CardPrintingFactory`, reference data factories,
  `ProductCategoryFactory`).
- Seeders: `ReferenceDataSeeder` (conditions, rarities, languages, archetypes) and
  `DemoCatalogSeeder` (local/testing only, clearly separated) + `DatabaseSeeder` wiring.
- Tests for schema/relations, inventory invariants/ledger, scopes/availability, ULID/slugs, enums,
  factories, seeders, image processing.

### Out of scope

- Admin controllers/forms/routes (Phase 04), storefront pages (Phase 05), carts/orders (Phases 06–07),
  CSV card import service (Phase 04), product import/export (Phase 04), activity logs (Phase 04).

## Approach

1. Write migrations in the documented order with reversible `down()`, indexes and FKs per
   `DATABASE_DESIGN.md`; run fresh migrations on SQLite and verify `migrate:rollback` works.
2. Implement enums first, then models with typed relations/casts and query scopes
   (`scopeActive`, `scopeOfType`, `scopeInStock`, `scopeSearch`), then services.
3. Implement `InventoryService` with transactions, `lockForUpdate`, before/after validation, ledger
   rows; `Product` creation should set initial stock through the service (used by Phase 04 actions).
4. Implement `ImageProcessor` with GD and feature tests using fake uploaded images.
5. Add factories + seeders; make reference seeders idempotent by natural keys.
6. Add feature/unit tests; verify Larastan level 7 passes for all new models/services.

## Deliverables

- All Phase 03 migrations, enums, models, services, factories, seeders, tests.
- Updated `DATABASE_DESIGN.md` if any column/index changes during implementation (with ADR if
  architectural).

## Dependencies

- Phase 02 (users/auth tables exist for `inventory_movements.user_id`, RBAC for later admin usage).

## Risks

- SQLite vs MySQL FK/unsigned/rollback differences — test fresh migrate + rollback on SQLite; keep
  syntax portable.
- Type/detail consistency (product type vs detail table) cannot be enforced by DB portably — enforce
  in actions + tests; add helper relation for detail resolution.
- Inventory race conditions — service contract must require row locks for decrements; guard
  `quantity_before`/`quantity_after`; test negative rejection.
- Unique `(card_printing_id, condition_id)` may reject intentional duplicates; documented and
  surfaced as validation error in Phase 04.
- GD may be unavailable in some environments; Phase 00 verified it is available; fail with clear
  exception if missing.
- Demo seeder must never run implicitly in production — explicit separate seeder/flag only.

## Exit Criteria

- Fresh `php artisan migrate` (SQLite and MySQL) and `migrate:rollback` succeed; all tables, FKs,
  indexes, unique constraints match `DATABASE_DESIGN.md`.
- All models resolve relations correctly; factories create valid type-consistent aggregates.
- `InventoryService` tests pass: adjust/set/increment/decrement, ledger before/after, rejection of
  negative stock and missing product, atomic rollback on failure.
- `Product::availability()` returns correct values for draft/active/archived and stock thresholds.
- Reference + demo seeders are idempotent and create valid catalog data.
- `ImageProcessor` converts an uploaded test image to WebP/thumbnail with expected dimensions and
  safe storage path; rejects non-images/oversized files.
- `composer lint:check`, `composer types:check`, full test suite pass; completion report presented.
