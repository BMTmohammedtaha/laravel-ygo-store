# Phase 03 — Tasks

Status: Implemented; automated checks pass. MySQL portability verification remains manual.
Legend: `[x]` complete · `[ ]` pending · `[~]` in progress · `[-]` deferred.

## A. Migrations

- [x] `create_card_reference_tables` (archetypes, card_rarities, card_conditions, languages,
      card_sets, cards, card_printings) with indexes/uniques per DATABASE_DESIGN §4.2
- [x] `create_product_categories_table`
- [x] `create_products_tables` (core tables pre-existed; remaining detail tables added additively:
      decks, deck_cards, product_set_details, sealed_product_details, lot_details, lot_items,
      accessory_details)
- [x] `create_inventory_movements_table` (already present in the existing products migration)
- [x] Verify reversible migrations and SQLite compatibility; MySQL remains unverified locally

## B. Enums & concerns

- [x] `ProductType`, `ProductStatus`, `ProductAvailability`, `CardType`, `CardAttribute`,
      `CardEdition`, `DeckZone`, `SealedType`, `AccessoryType`, `InventoryMovementType`
- [x] Labels/options helpers (for admin selects later: `options()`/`label()`)
- [x] `HasUlid` concern (auto-generate unique ULID on create); slug helper for Card/CardSet/
      ProductCategory/Product (unique with suffix)

## C. Models

- [x] Reference models + relations: `Archetype`, `CardRarity`, `CardCondition`, `Language`,
      `CardSet`, `Card`, `CardPrinting`, `ProductCategory`
- [x] `Product` (casts, soft deletes, ULID route key, detail relations, `availability()`,
      `isPurchasable()`, scopes `active/ofType/inStock/search`, category/images relations)
- [x] Detail models: `ProductSingleDetail`, `Deck`, `DeckCard`, `ProductSetDetail`,
      `SealedProductDetail`, `LotDetail`, `LotItem`, `AccessoryDetail`, `ProductImage`
- [x] `InventoryMovement` (append-only, no updated_at, relations to product/user)
- [x] `Card::displayName` / set relation helpers; `Product` helper to load presentation data
- [x] PHPStan annotations/docblocks for relations and dynamic properties

## D. Services

- [x] `InventoryService`: `adjust(Product, delta, type, ?reason, ?reference, ?user)`,
      `setStock`, `increment`, `decrement`, transactional + row lock + ledger; never negative;
      `InsufficientStockException` with product context
- [x] `ProductAvailability`/stock helpers: low stock threshold resolution (product or setting)
- [x] `ImageProcessor` (GD): validate, re-encode WebP, thumbnail variant, random filename, EXIF
      strip, delete old files helper; returns DTO (path, width, height)
- [-] `ProductImageService` deferred; Phase 04 owns product image attachment and ordering workflows

## E. Factories & seeders

- [x] Factories: `ArchetypeFactory`, `CardRarityFactory`, `CardConditionFactory`, `LanguageFactory`,
      `CardSetFactory`, `CardFactory`, `CardPrintingFactory`, `ProductCategoryFactory`,
      `ProductFactory` (+ states: single, deck, `setProductSet`, sealed, lot, accessory;
      active/draft/archived),
      detail factories as needed, `InventoryMovementFactory`
- [x] `ReferenceDataSeeder`: conditions (NM/LP/MP/HP/DMG), rarities, languages, sample archetypes;
      idempotent
- [x] `DemoCatalogSeeder` (local/testing only): catalog products for each type, category included,
      shipping not included; idempotent and explicitly invoked
- [x] Wire `ReferenceDataSeeder` into `DatabaseSeeder`; no demo catalog or credentials seeded

## F. Tests & verification

- [x] Feature tests: catalog type aggregates, deck composition, lot items, inventory, image
      processing and seeders
- [x] Unit tests: `InventoryService` operations, balanced ledger rows and negative rejection;
      availability and product scopes; slug generation
- [x] `ImageProcessor` tests with fake images (WebP conversion, dimensions, invalid mime, path)
- [x] Seeder idempotency tests
- [x] PHP and frontend checks; manual MySQL verification remains outstanding
- [x] Update `TECHNICAL_NOTES.md`, `TESTING.md`, and `PROGRESS.md`
