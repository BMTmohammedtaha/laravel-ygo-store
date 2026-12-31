# Phase 03 — Technical Notes

## Migrations

Implementation note (2026-12-31): the reference, category, product, image, single-detail, and
inventory movement tables already existed in the repository migrations. To keep applied migration
history intact, Phase 03 added a new reversible migration for the six missing product detail tables
instead of editing the old products migration. Full SQLite `migrate:refresh` succeeds. MySQL was
not available for this run, so its portability check remains open.

Follow `DATABASE_DESIGN.md` §4.2–§4.4 and §9 exactly; any deviation must be recorded here and in
`DATABASE_DESIGN.md`. Key points:

- `products.stock_quantity` is `unsignedInteger` default 0; SQLite does not enforce unsigned —
  service-level guard is authoritative.
- `products.ulid`, `cards.ulid` are `char(26)` unique; generated in model `creating` hook via
  `HasUlid` (`(string) Str::ulid()`), never mass assignable.
- `product_single_details.product_id` is primary key + FK cascade; `decks.product_id` etc. same
  1:1 pattern.
- Unique: `card_printings [card_set_id, card_number, rarity_id, language_id, edition]`,
  `product_single_details [card_printing_id, condition_id]`, `products.sku`, `products.slug`.
- `inventory_movements` uses `created_at` only (`$timestamps = false` override or
  `const UPDATED_AT = null`).
- Foreign keys: `restrictOnDelete` for catalog reference links; `cascadeOnDelete` for owned detail
  rows/images/deck_cards/lot_items; `nullOnDelete` where optional.
- Composite indexes listed in DATABASE_DESIGN §4.3; add only those (plus FK indexes Laravel creates
  automatically; verify with `Schema::getIndexes` on SQLite or `SHOW INDEX` on MySQL).

## Model conventions

- Use Laravel 13 attributes `#[Fillable([...])]` like starter `User`; explicit fillable lists,
  never `$guarded = []`. Never fillable: `id`, `ulid`, `stock_quantity` (changed only via
  InventoryService), `order_number` etc.
- `Product` relations:
  - `category()`, `images()` (ordered by sort_order, id), `primaryImage()` (hasOne is_primary),
  - `singleDetail()`, `deck()`, `setDetail()`, `sealedDetail()`, `lotDetail()`, `accessoryDetail()`,
  - `inventoryMovements()`, `orderItems()`.
  - `resolveDetail()`/`detail()` accessor returning the relation for `type` if convenient for
    presentation; avoid polymorphic DB relations.
- `Card` relations: `archetype()`, `printings()`, `set()` via printings? (a card belongs to many sets
  through printings), `products()` via `product_single_details` if needed later.
- `CardPrinting`: `card()`, `set()` (FK `card_set_id` → `CardSet`), `rarity()`, `language()`,
  `singleDetail()`/`singleListing()` (hasOne ProductSingleDetail), `product()` (hasOneThrough or
  hasOne via detail — implement `product()` returning `hasOneThrough(Product::class, ProductSingleDetail::class, 'card_printing_id', 'id', 'id', 'product_id')` and verify with tests).
- `Product::availability()` returns `ProductAvailability` enum: `out_of_stock` when
  `stock_quantity <= 0`, `low_stock` when threshold !== null && stock ≤ threshold, else `in_stock`.
  Threshold = `low_stock_threshold ?? StoreSettingService::get('inventory.low_stock_threshold', 3)`.
  `isPurchasable()` = `status === active && stock_quantity > 0` (and not soft-deleted).
- Scopes: `scopeActive` (`status=active`), `scopeOfType(ProductType|string)`, `scopeInStock`
  (`stock_quantity > 0`), `scopeSearch(string)` (LIKE on `search_name`/sku fallback).
- Slugs: generate from name on create when empty; on rename keep existing slug unless empty
  (avoid breaking URLs/bookmarks) — document in admin behavior; ensure uniqueness with `-2` suffix.
- `Card::search_name` = lowercase name; `Product::search_name` = lowercase name; updated on save
  via model hooks/observers (also keep names with accents normalized with `Str::lower` only; later
  search handles SQLite/MySQL case behavior via lowercased columns).

## InventoryService contract

```php
adjust(Product $product, int $delta, InventoryMovementType $type, ?string $reason = null,
       ?Model $reference = null, ?User $user = null): InventoryMovement
setStock(Product $product, int $newStock, InventoryMovementType $type = Adjustment, ...): InventoryMovement
decrement(Product $product, int $quantity, InventoryMovementType $type, ?Model $reference = null, ...): InventoryMovement
increment(...)
```

- Each method runs in `DB::transaction` (or joins the caller's transaction), reloads product with
  `lockForUpdate()`, validates resulting stock ≥ 0 (throw `InsufficientStockException` with product
  id/name, requested, available), computes delta/before/after, updates product, inserts movement.
- `decrement` rejects quantity ≤ 0; `setStock` delta may be negative (validate final ≥ 0).
- Product creation workflows should call `setStock`/initial movement when stock > 0 so initial
  stock is recorded. The Phase 04 product actions own that workflow; the base factory does not
  silently mutate inventory history.
- Reference columns are generic (`reference_type` = morph alias or class string, `reference_id`);
  keep helper `reference` morphTo? Not required; store class/key strings and index.
- Never update/delete movements; corrections are new movements (tests assert count).

## ImageProcessor foundation

- `storeUploadedImage(UploadedFile $file, string $directory, array $options = []): ProcessedImage`
  using GD: validate mime via Laravel rule at request level + defensive `getimagesize`/`imagecreatefromstring`,
  max dimensions (e.g. 4000px) guard, re-encode WebP quality 82 + thumbnail 400px wide WebP,
  randomized filename (`Str::ulid()` / random), store on `public` disk, EXIF stripped by re-encode.
- Returns `ProcessedImage(path, thumbPath, width, height, mime, size)` DTO in `app/Data`.
- `delete(?string $path)` deletes relative public-disk paths; guard against path traversal.
- Default directories: `products`, `cards`, `sets`, `banners`, `pages`; caller passes `products/{ulid}`.
- Tests use `UploadedFile::fake()->image('card.jpg', 1200, 1700)` and `Storage::fake('public')`.
- Requires `gd` (verified present). If functions missing, throw `RuntimeException` with clear message.
- Verified in tests: fake JPEG becomes WebP plus thumbnail, dimensions are returned, invalid content
  and traversal directories are rejected. Oversized-dimension and MySQL runs were not performed.

## Seeders

- `ReferenceDataSeeder`: conditions (Near Mint/NM, Lightly Played/LP, Moderately Played/MP, Heavily
  Played/HP, Damaged/DMG with sort 1–5); 15 common rarities with abbreviations/sort; languages
  (en English, fr French, de German, it Italian, pt Portuguese, es Spanish, ja Japanese, ko Korean);
  sample archetypes include Blue-Eyes, Dark Magician, Elemental HERO, Cyber Dragon, Blackwing and
  Sky Striker. Uses idempotent natural keys.
- `DemoCatalogSeeder`: only for local/testing; creates a category and an idempotent sample product
  of every type using factories. It is not called from `DatabaseSeeder`; it throws outside
  local/testing. Catalog references are created by the product factories.
  Tests can call it directly. `ProductFactory` exposes `setProductSet()` because Laravel's base
  factory already reserves `set()` for factory state assignment.
- `DatabaseSeeder` wires roles/permissions, store settings, and reference data only; it creates no
  demo catalog or production admin credentials.

## PHPStan / Larastan notes

- Add generics docblocks on relations (`@return BelongsTo<Card, $this>`) as in starter models.
- Enum casts require `@property` docs or casts arrays; check Larastan level 7.
- `Product::detail` helpers should avoid union return types that confuse PHPStan; use explicit
  relation methods.

## Pitfalls

- `decks` table name vs `Deck` model is fine; `Product::deck()` hasOne.
- `CardPrinting::product()` `hasOneThrough` needs careful keys; verify in tests.
- SQLite `Schema::getIndexes` support exists in Laravel 13; use it for index assertions in tests if
  stable, otherwise assert via `Schema::hasColumn`/unique violation behavior.
- Do not seed via migrations; tests should build their own data via factories.
