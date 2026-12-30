# Phase 03 — Tasks

Status: Not started (blocked by Phase 02 approval).
Legend: `[x]` complete · `[ ]` pending · `[~]` in progress · `[-]` deferred.

## A. Migrations

- [ ] `create_card_reference_tables` (archetypes, card_rarities, card_conditions, languages,
      card_sets, cards, card_printings) with indexes/uniques per DATABASE_DESIGN §4.2
- [ ] `create_product_categories_table`
- [ ] `create_products_tables` (products, product_images, product_single_details, decks, deck_cards,
      product_set_details, sealed_product_details, lot_details, lot_items, accessory_details)
- [ ] `create_inventory_movements_table`
- [ ] Verify reversible `down()` methods and SQLite + MySQL compatibility

## B. Enums & concerns

- [ ] `ProductType`, `ProductStatus`, `ProductAvailability`, `CardType`, `CardAttribute`,
      `CardEdition`, `DeckZone`, `SealedType`, `AccessoryType`, `InventoryMovementType`
- [ ] Labels/options helpers (for admin selects later: `options()`/`label()`)
- [ ] `HasUlid` concern (auto-generate unique ULID on create); slug helper for Card/CardSet/
      ProductCategory/Product (unique with suffix)

## C. Models

- [ ] Reference models + relations: `Archetype`, `CardRarity`, `CardCondition`, `Language`,
      `CardSet`, `Card`, `CardPrinting`, `ProductCategory`
- [ ] `Product` (casts, soft deletes, ULID route key, detail relations, `availability()`,
      `isPurchasable()`, scopes `active/ofType/inStock/search`, category/images relations)
- [ ] Detail models: `ProductSingleDetail`, `Deck`, `DeckCard`, `ProductSetDetail`,
      `SealedProductDetail`, `LotDetail`, `LotItem`, `AccessoryDetail`, `ProductImage`
- [ ] `InventoryMovement` (append-only, no updated_at, relations to product/user)
- [ ] `Card::displayName` / set relation helpers; `Product` helper to load presentation data
- [ ] PHPStan annotations/docblocks for relations and dynamic properties

## D. Services

- [ ] `InventoryService`: `adjust(Product, delta, type, ?reason, ?reference, ?user)`,
      `setStock`, `increment`, `decrement`, transactional + row lock + ledger; never negative;
      `InsufficientStockException` with product context
- [ ] `ProductAvailability`/stock helpers: low stock threshold resolution (product or setting)
- [ ] `ImageProcessor` (GD): validate, re-encode WebP, thumbnail variant, random filename, EXIF
      strip, delete old files helper; returns DTO (path, width, height)
- [ ] `ProductImageService` foundation if needed for attach/replace/delete ordering (used Phase 04)

## E. Factories & seeders

- [ ] Factories: `ArchetypeFactory`, `CardRarityFactory`, `CardConditionFactory`, `LanguageFactory`,
      `CardSetFactory`, `CardFactory`, `CardPrintingFactory`, `ProductCategoryFactory`,
      `ProductFactory` (+ states: single, deck, set, sealed, lot, accessory; active/draft/archived),
      detail factories as needed, `InventoryMovementFactory`
- [ ] `ReferenceDataSeeder`: conditions (NM/LP/MP/HP/DMG), rarities (full list), languages, sample
      archetypes; idempotent
- [ ] `DemoCatalogSeeder` (local/testing only): sets, cards, printings, products of each type,
      categories, shipping not included; idempotent; explicit invocation documented
- [ ] Wire `ReferenceDataSeeder` into `DatabaseSeeder`; keep `DatabaseSeeder` safe in production

## F. Tests & verification

- [ ] Feature tests: migrations/tables exist; relationships for card → printings → products →
      listings; deck composition; lot items; accessory details
- [ ] Unit tests: `InventoryService` (all operations, ledger rows, negative rejection, rollback),
      availability, scopes, enums, ULID/slug generation
- [ ] `ImageProcessor` tests with fake images (webp conversion, dimensions, invalid mime, path)
- [ ] Seeder idempotency tests
- [ ] `composer lint:check`, `composer types:check`, `composer test`; `npm` checks unaffected
- [ ] Update `TECHNICAL_NOTES.md`, `TESTING.md`, `PROGRESS.md`; completion report; wait for approval
