# Database Design

> Status: Approved by owner 2026-12-30. Implementation begins in Phase 01 (`store_settings`),
> Phase 02 (RBAC/user fields), Phase 03 (catalog), and later phases as marked.
> Target: MySQL 8+ (production), SQLite (local/tests). Every migration must run on both.

## 1. Conventions

- **Primary keys**: `id` (`BIGINT UNSIGNED AUTO_INCREMENT`) for internal joins and FKs.
- **Public/business keys**: `ulid` (`CHAR(26)` unique) on `products`, `orders`, `carts`, `payments`,
  `cards`; human `order_number` on orders. Route model binding uses `ulid` for those models
  (`cards` and `card_sets` use `slug`; `pages` use `slug`).
- **Money**: integer minor units, column suffix `_cents` (`BIGINT UNSIGNED`/`BIGINT`). Never floats.
  Percentages stored in basis points (`1500` = 15.00%). Currency code `CHAR(3)` where multi-record.
- **Status/type columns**: `VARCHAR` backed by PHP enums (not MySQL ENUM) for portability and
  evolvability; validated by casts/Form Requests. Indexed when filterable.
- **Timestamps**: `created_at`, `updated_at`; nullable domain timestamps (`paid_at`, `shipped_at`,
  `placed_at`, …). `activity_logs` and `inventory_movements` are append-only (`created_at` only).
- **Soft deletes**: `products` (`deleted_at`), `team` existing; order history is preserved via
  snapshots and nullable FKs (`nullOnDelete`/`restrictOnDelete`) rather than soft delete.
- **FK delete policy**:
  - `cascadeOnDelete`: child data owned by parent (`product_images`, `deck_cards`, `cart_items`,
    `wishlist_items`, `order_addresses`, `order_items`, `payments`, `shipments`, `coupon_usages`
    when order deleted — orders are not normally deleted; admin cancellation is used instead).
  - `restrictOnDelete`: reference data used by catalog (`card_printings.card_id`, `card_set_id`,
    `rarity_id`, `language_id`, `condition_id`, `archetype_id`) and `inventory_movements.product_id`.
  - `nullOnDelete`: `order_items.product_id`, `orders.user_id`, `orders.coupon_id`,
    `product_single_details.card_printing_id`? (no — restrict, printing required) etc.
- **Indexes**: every FK indexed; composite indexes for the common catalog filters
  (`products(type,status)`, `products(category_id,status)`, `products(status,price_cents)`),
  order lists (`orders(user_id,created_at)`, `orders(status,created_at)`), and searchable names.
- **Charset**: `utf8mb4` / `utf8mb4_unicode_ci` on MySQL (Laravel default).
- **Enums**: see section 6.

## 2. Entity Relationship Overview

```mermaid
erDiagram
    USERS ||--o{ ROLE_USER : has
    ROLES ||--o{ ROLE_USER : assigned
    ROLES ||--o{ PERMISSION_ROLE : grants
    PERMISSIONS ||--o{ PERMISSION_ROLE : in
    USERS ||--o{ ADDRESSES : saves
    WILAYAS ||--o{ BALADIYAS : contains
    BALADIYAS ||--o{ ADDRESSES : located_in
    USERS ||--o{ ORDERS : places
    USERS ||--o{ CARTS : owns
    USERS ||--o{ WISHLISTS : owns
    USERS ||--o{ ACTIVITY_LOGS : performs
    USERS ||--o{ BULK_PRODUCT_BATCHES : submits

    ARCHETYPES ||--o{ CARDS : classifies
    CARD_SETS ||--o{ CARD_PRINTINGS : contains
    CARDS ||--o{ CARD_PRINTINGS : printed_as
    CARD_RARITIES ||--o{ CARD_PRINTINGS : rarity
    LANGUAGES ||--o{ CARD_PRINTINGS : language
    CARD_PRINTINGS ||--o{ PRODUCT_SINGLE_DETAILS : listed_as
    CARD_CONDITIONS ||--o{ PRODUCT_SINGLE_DETAILS : condition

    PRODUCT_CATEGORIES ||--o{ PRODUCTS : groups
    PRODUCTS ||--o{ PRODUCT_IMAGES : has
    PRODUCTS ||--o| PRODUCT_SINGLE_DETAILS : single
    PRODUCTS ||--o| DECKS : deck
    DECKS ||--o{ DECK_CARDS : contains
    CARDS ||--o{ DECK_CARDS : referenced
    PRODUCTS ||--o| PRODUCT_SET_DETAILS : set
    CARD_SETS ||--o{ PRODUCT_SET_DETAILS : linked
    PRODUCTS ||--o| SEALED_PRODUCT_DETAILS : sealed
    PRODUCTS ||--o| LOT_DETAILS : lot
    PRODUCTS ||--o{ LOT_ITEMS : includes
    PRODUCTS ||--o| ACCESSORY_DETAILS : accessory
    PRODUCTS ||--o{ INVENTORY_MOVEMENTS : ledger

    CARTS ||--o{ CART_ITEMS : has
    PRODUCTS ||--o{ CART_ITEMS : added
    WISHLISTS ||--o{ WISHLIST_ITEMS : has
    PRODUCTS ||--o{ WISHLIST_ITEMS : saved

    ORDERS ||--|{ ORDER_ITEMS : contains
    PRODUCTS ||--o{ ORDER_ITEMS : referenced
    ORDERS ||--o{ ORDER_ADDRESSES : snapshots
    ORDERS ||--o{ PAYMENTS : paid_by
    ORDERS ||--o{ SHIPMENTS : shipped_by
    SHIPPING_METHODS ||--o{ ORDERS : chosen
    COUPONS ||--o{ ORDERS : applied
    COUPONS ||--o{ COUPON_USAGES : redeemed
    ORDERS ||--o{ COUPON_USAGES : records
    COUPONS }o--o{ PRODUCTS : scoped_products
    COUPONS }o--o{ PRODUCT_CATEGORIES : scoped_categories
```

## 3. Existing Tables (Laravel starter — kept)

| Table | Notes |
|---|---|
| `users` | id, name, email unique, email_verified_at, password, remember_token, two_factor_*, current_team_id FK teams nullOnDelete, timestamps. **Phase 02 adds**: `phone` nullable, `avatar_path` nullable, `is_active` boolean default true, `last_login_at` nullable timestamp. **Phase 19 adds**: `locale` nullable string(5), restricted in application to `en`, `fr`, or `ar`. **OAuth addendum**: `is_oauth_user` boolean default false; true for accounts auto-created through OAuth until a password is set |
| `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` | Laravel defaults |
| `passkeys` | Fortify passkeys |
| `teams`, `team_members`, `team_invitations` | Starter Teams feature, retained unchanged |

## 4. New Tables by Domain

Each row lists: column — type/constraints/notes.

### 4.1 Access control (Phase 02)

**roles** — id; `name` string(50) unique (slug: `admin`, `customer`); `label` string; `description`
nullable text; `is_system` boolean default false; timestamps.

**permissions** — id; `name` string(100) unique (`products.manage`); `label` string; `group`
string(50) (products, orders, customers, marketing, content, settings, access); timestamps.

**permission_role** — `role_id` FK cascade; `permission_id` FK cascade; primary composite
`[role_id, permission_id]`.

**role_user** — `role_id` FK cascade; `user_id` FK cascade; primary composite `[role_id, user_id]`;
index `user_id`.

Seeded permissions: `admin.access`, `dashboard.view`, `products.view`, `products.manage`,
`inventory.manage`, `products.view_own`, `products.manage_own`, `inventory.manage_own`,
`owner_notifications.view`, `cards.manage`, `orders.view`, `orders.manage`, `orders.refund`,
`customers.view`, `customers.manage`, `marketing.manage`, `content.manage`, `shipping.manage`,
`tax.manage`, `settings.manage`, `users.manage`, `roles.manage`, `reports.view`, `activity.view`.
`product_owner` is a system role with admin access, dashboard, own-product read/manage, own inventory,
and own purchase notifications only. The global `admin` role retains its all-permissions bypass.
`admin` role: `is_system=true`, all permissions (and `Gate::before` super-admin bypass).
`customer`: `is_system=true`, no admin permissions.

### 4.2 Card reference data (Phase 03)

**archetypes** — id; `name` string unique; `slug` string unique; `description` nullable text;
timestamps.

**card_rarities** — id; `name` string(100) unique; `slug` unique; `abbreviation` nullable
string(20); `sort_order` unsigned smallint default 0; timestamps.

**card_conditions** — id; `name` string(50) unique; `slug` unique; `abbreviation` string(10)
(`NM`, `LP`, `MP`, `HP`, `DMG`); `sort_order` unsigned smallint default 0; timestamps.
Seed: Near Mint (NM), Lightly Played (LP), Moderately Played (MP), Heavily Played (HP), Damaged (DMG).

**languages** — id; `code` string(10) unique (`en`, `fr`, `de`, `it`, `pt`, `es`, `ja`, `ko`);
`name` string unique; `is_active` bool default true; `sort_order` unsigned smallint default 0;
timestamps.

**card_sets** — id; `name` string; `slug` unique; `code` string(20) unique (e.g. `LOB`);
`release_date` nullable date; `description` nullable text; `image_path` nullable string;
`image_thumb_path` nullable string;
`total_cards` unsigned smallint default 0; `is_active` bool default true; timestamps.
Index: `name`.

**cards** — id; `ulid` char(26) unique; `name` string index; `search_name` string index (lowercase,
maintained on save); `slug` string unique; `card_type` string(40) index (enum `CardType`);
`monster_type` nullable string(50) index (race, e.g. Dragon, Spellcaster);
`attribute` nullable string(20) index (enum `CardAttribute`);
`level` nullable unsigned tinyint; `rank` nullable unsigned tinyint; `link_rating` nullable
unsigned tinyint; `atk` nullable integer (null when undefined, e.g. `?`); `def` nullable integer
(null for Link monsters / not applicable); `archetype_id` nullable FK archetypes nullOnDelete;
`card_text` nullable text; `description` nullable text; `image_path` nullable string;
`image_thumb_path` nullable string; `image_source_url` nullable string(2048);
`ygoprodeck_id` nullable unsigned bigint unique (provider identity); `scale` nullable unsigned tinyint;
`link_markers` nullable JSON (provider link arrows);
`status` string(30) default `active` (`active`, `pending_purchase`, `archived`); timestamps.
Indexes: `[card_type, attribute]`, `[level]`, `[atk]`, `[def]`, `[archetype_id]`, `[status]`.
Unique card identity is not enforced by name (different card artworks/names could collide);
imports use `(name, card_type)` matching with explicit mapping.

**card_printings** — id; `card_id` FK cards restrictOnDelete; `card_set_id` FK card_sets
restrictOnDelete; `set_code` string(30) index (e.g. `LOB-EN001`); `card_number` string(20)
(e.g. `001`); `rarity_id` FK card_rarities restrictOnDelete; `language_id` FK languages
restrictOnDelete; `edition` string(20) (enum `CardEdition`); `image_path` nullable string;
`image_thumb_path` nullable string; timestamps.
Unique: `[card_set_id, card_number, rarity_id, language_id, edition]`.
Indexes: `[card_id]`, `[set_code]`, `[rarity_id]`, `[language_id]`.
*Printing note*: a "printing" is a specific card + set + card number + rarity + language + edition
combination. Condition is a property of the sellable listing (`product_single_details`), not the
printing, so the same printing can be sold in NM/LP/etc.

### 4.3 Catalog (Phase 03)

**product_categories** — id; `parent_id` nullable FK product_categories nullOnDelete; `name`
string; `slug` unique; `description` nullable text; `image_path` nullable string; `product_type`
nullable string(20) (filter hint, enum `ProductType`); `sort_order` unsigned smallint default 0;
`is_active` bool default true; timestamps. Index: `[parent_id, sort_order]`.

**products** — id; `ulid` char(26) unique; `category_id` nullable FK product_categories
nullOnDelete; `owner_id` nullable FK users restrictOnDelete (null means platform-owned and only
the global admin can access it); `type` string(20) (enum `ProductType`); `name` string; `search_name` string index;
`slug` string unique; `sku` string(64) unique; `short_description` nullable string(500);
`description` nullable longText; `price_cents` unsignedBigInteger; `original_price_cents`
nullable unsignedBigInteger; `stock_quantity` unsignedInteger default 0; `low_stock_threshold`
nullable unsignedInteger; `status` string(20) default `draft` (enum `ProductStatus`);
`is_featured` bool default false; `weight_grams` nullable decimal(8,2);
`published_at` nullable timestamp; `meta_title` nullable string; `meta_description` nullable
string(500); timestamps; softDeletes.
Indexes: `[type, status]`, `[category_id, status]`, `[status, price_cents]`, `[is_featured,
status]`, `[created_at]`, `[stock_quantity]`, `[name]`, `[search_name]`, `[owner_id, status]`.
*Availability is derived (stock/status), not stored.*

**product_images** — id; `product_id` FK cascade; `path` string; `thumb_path` nullable string;
`alt` nullable string; `width`
nullable unsignedInteger; `height` nullable unsignedInteger; `is_primary` bool default false;
`sort_order` unsigned smallint default 0; timestamps. Index: `[product_id, sort_order]`.

**product_single_details** — `product_id` PK/FK products cascade; `card_printing_id` FK
card_printings restrictOnDelete; `condition_id` FK card_conditions restrictOnDelete; timestamps.
Unique: `[card_printing_id, condition_id]` (one sellable SKU per printing+condition; different
price points require a different printing/condition/edition/rarity/language combination).
Indexes: `[card_printing_id]`, `[condition_id]`.

**decks** — `product_id` PK/FK products cascade; `description` nullable text; `format` nullable
string(50); timestamps. (Deck name/price/stock/images live on `products`.)

**deck_cards** — id; `deck_id` FK decks cascade; `card_id` FK cards restrictOnDelete;
`card_printing_id` nullable FK card_printings nullOnDelete (optional specific printing);
`zone` string(10) (enum `DeckZone`: main/extra/side); `quantity` unsignedSmallInteger default 1;
`sort_order` unsigned smallint default 0; timestamps. Index: `[deck_id, zone]`, `[card_id]`.

**product_set_details** — `product_id` PK/FK products cascade; `card_set_id` FK card_sets
restrictOnDelete; `includes_full_set` bool default true; `notes` nullable text; timestamps.

**sealed_product_details** — `product_id` PK/FK products cascade; `card_set_id` nullable FK
card_sets nullOnDelete; `sealed_type` string(30) (enum `SealedType`); `language_id` FK languages
restrictOnDelete; `edition` string(20) (enum `CardEdition`); `release_date` nullable date;
`manufacturer` nullable string; timestamps. Index: `[sealed_type]`, `[card_set_id]`.

**lot_details** — `product_id` PK/FK products cascade; `card_count` nullable unsignedInteger;
`composition_description` nullable text; `condition_id` nullable FK card_conditions nullOnDelete;
`language_id` nullable FK languages nullOnDelete; timestamps.

**lot_items** — id; `product_id` FK products cascade (the lot product); `card_id` nullable FK
cards nullOnDelete; `description` nullable string (free-text line when no card record);
`quantity` unsignedInteger default 1; `sort_order` unsigned smallint default 0; timestamps.
Index: `[product_id]`.

**accessory_details** — `product_id` PK/FK products cascade; `accessory_type` string(20) (enum
`AccessoryType`: playmat/sleeves/deck_box/binder/dice/other) index; `brand` nullable string;
`model` nullable string; `color` nullable string(50); `dimensions` nullable string(100);
timestamps.

### 4.4 Inventory (Phase 03)

**inventory_movements** — id; `product_id` FK products restrictOnDelete; `quantity_delta`
integer (signed); `quantity_before` unsignedInteger; `quantity_after` unsignedInteger; `type`
string(20) (enum `InventoryMovementType`); `reason` nullable string(255); `reference_type`
nullable string(100); `reference_id` nullable unsignedBigInteger; `user_id` nullable FK users
nullOnDelete; `created_at` timestamp.
Indexes: `[product_id, created_at]`, `[type]`, `[reference_type, reference_id]`.
No updates/deletes in application code; corrections are compensating movements.

### 4.5 Cart & wishlist (Phase 06)

**carts** — id; `ulid` char(26) unique; `user_id` nullable FK users cascade, unique (one active
cart per user); `token` nullable string(64) unique (SHA-256 hash of the random guest token;
raw token lives only in the encrypted httpOnly `cart_token` cookie for 30 days); `currency`
char(3); timestamps. Index: `user_id`, `token`.

**cart_items** — id; `cart_id` FK carts cascade; `product_id` FK products restrictOnDelete;
`quantity` unsignedInteger; `unit_price_cents` nullable unsignedBigInteger (price when added, for
price-change notice only — never used for totals); timestamps. Unique: `[cart_id, product_id]`.
Index: `product_id`.

**wishlists** — id; `user_id` FK users cascade unique; timestamps.

**wishlist_items** — id; `wishlist_id` FK wishlists cascade; `product_id` FK products cascade;
timestamps. Unique: `[wishlist_id, product_id]`.

### 4.6 Orders, payments, shipping, coupons (Phase 07)

**addresses** — id; `user_id` FK users cascade; `label` nullable string(50); `first_name`;
`last_name`; `company` nullable; `phone` nullable string(30); `line_1`; `line_2` nullable;
`city`; `state` nullable string(100); `postal_code` string(20); `country` char(2);
`is_default_shipping` bool default false; `is_default_billing` bool default false; timestamps.
Index: `user_id`. **Phase 14 adds**: `baladiya_id` nullable FK `baladiyas` nullOnDelete (sets the
Algerian commune; `city`/`state` are still snapshotted on order addresses).

**shipping_methods** — id; `name` string unique; `code` string(50) unique; `description` nullable
string(255); `rate_cents` unsignedBigInteger default 0; `free_over_cents` nullable
unsignedBigInteger (merchandise subtotal after discounts threshold; null = never free);
`is_active` bool default true; `sort_order` unsigned smallint default 0; timestamps. Seeded
`zr-express` method uses live provider rates instead of `rate_cents`.

**coupons** — id; `code` string(50) unique (stored uppercase); `description` nullable string(255);
`type` string(20) (enum `CouponType`: fixed/percentage); `value` unsignedBigInteger (cents for
fixed; basis points for percentage, 1500 = 15%); `min_order_cents` nullable unsignedBigInteger;
`max_discount_cents` nullable unsignedBigInteger; `usage_limit` nullable unsignedInteger (global);
`per_user_limit` nullable unsignedInteger default 1; `scope` string(20) default `all` (enum
`CouponScope`: all/products/categories); `starts_at` nullable timestamp; `expires_at` nullable
timestamp; `is_active` bool default true; timestamps.
Index: `[is_active, starts_at, expires_at]`.

**coupon_product** — `coupon_id` FK cascade; `product_id` FK cascade; primary composite.

**coupon_category** — `coupon_id` FK cascade; `category_id` FK cascade; primary composite.

**coupon_usages** — id; `coupon_id` FK coupons cascade; `user_id` nullable FK users nullOnDelete;
`order_id` FK orders cascade; `discount_cents` unsignedBigInteger; `used_at` timestamp.
Indexes: `[coupon_id, user_id]`, unique `[order_id]` (one coupon per order).

**orders** — id; `ulid` char(26) unique; `order_number` string(30) unique (format
`YGO-YYMMDD-XXXXXX`); `user_id` nullable FK users nullOnDelete; `email` string; `phone` nullable
string(30); `status` string(20) default `pending` (enum `OrderStatus`); `payment_status` string(20)
default `pending` (enum `PaymentStatus`); `currency` char(3); `subtotal_cents` unsignedBigInteger;
`discount_total_cents` unsignedBigInteger default 0; `shipping_total_cents` unsignedBigInteger
default 0; `tax_total_cents` unsignedBigInteger default 0; `grand_total_cents` unsignedBigInteger;
`coupon_id` nullable FK coupons nullOnDelete; `coupon_code` nullable string(50);
`shipping_method_id` nullable FK shipping_methods nullOnDelete; `shipping_method_name` nullable
string(100) snapshot; `customer_note` nullable text; `admin_note` nullable text; `placed_at`
nullable timestamp; `confirmed_at` nullable timestamp; `processing_at` nullable timestamp;
`packed_at` nullable timestamp; `shipped_at` nullable timestamp; `delivered_at` nullable timestamp;
`cancelled_at` nullable timestamp; `refunded_at` nullable timestamp; `restocked_at` nullable
timestamp (set when stock was restored on cancellation/refund); timestamps.
Indexes: `[user_id, created_at]`, `[status, created_at]`, `[payment_status]`, `[order_number]`,
`[created_at]`.
Totals invariant: all values ≥ 0; `discount_total_cents <= subtotal_cents`.
- Tax-exclusive mode (`tax.prices_include_tax = false`) or tax disabled:
  `grand_total_cents = subtotal_cents - discount_total_cents + shipping_total_cents + tax_total_cents`.
- Tax-inclusive mode (`tax.prices_include_tax = true`): `tax_total_cents` is the included tax
  component (informational) and
  `grand_total_cents = subtotal_cents - discount_total_cents + shipping_total_cents`.

**order_addresses** — id; `order_id` FK orders cascade; `type` string(10) (enum `AddressType`:
shipping/billing); `first_name`; `last_name`; `company` nullable; `phone` nullable; `line_1`;
`line_2` nullable; `city`; `state` nullable; `postal_code`; `country` char(2); timestamps.
Unique: `[order_id, type]`.

**order_items** — id; `order_id` FK orders cascade; `product_id` nullable FK products
nullOnDelete; `product_name` string (snapshot); `product_slug` nullable string (snapshot);
`sku` string(64) (snapshot); `product_type` string(20) (snapshot); `unit_price_cents`
unsignedBigInteger; `quantity` unsignedInteger; `line_total_cents` unsignedBigInteger
(`unit_price_cents * quantity`); `product_snapshot` json nullable (image, condition, rarity,
edition, language, set name/code, card number, deck composition summary, accessory info);
nullable purchase-time `owner_name_snapshot`, `owner_email_snapshot`, and `owner_user_id_snapshot`;
`created_at` timestamp. Indexes: `[order_id]`, `[product_id]`, `[product_type]`,
`[owner_user_id_snapshot]`.

**notifications** — Laravel database notifications: UUID `id`, `type`, polymorphic notifiable,
JSON `data`, nullable `read_at`, timestamps.

**order_owner_notifications** — id; `order_id` FK orders cascade; `owner_key` string (user id or
`platform`); nullable `owner_user_id` FK users nullOnDelete; recipient email/name; nullable
`dashboard_notified_at` and `email_sent_at`; `created_at`. Unique: `[order_id, owner_key]` for
per-order/per-owner notification idempotency.

**payments** — id; `ulid` char(26) unique; `order_id` FK orders cascade; `method` string(30)
(gateway key: `manual`, `cash_on_delivery`, future keys); `gateway` nullable string(50);
`gateway_reference` nullable string(255); `status` string(25) default `pending` (enum
`PaymentStatus`); `amount_cents` unsignedBigInteger; `refunded_amount_cents` unsignedBigInteger
default 0 (cumulative refunds); `currency` char(3); `paid_at` nullable timestamp; `refunded_at`
nullable timestamp; `notes` nullable text; timestamps.
Indexes: `[order_id]`, `[status]`, unique `[gateway, gateway_reference]`? (nullable; skip to avoid
SQLite/MySQL partial-index issues; index `[gateway, gateway_reference]` non-unique).

**shipments** — id; `order_id` FK orders cascade; `carrier` nullable string(100); `service`
nullable string(100); `tracking_number` nullable string(100); `tracking_url` nullable
string(2048); `status` string(20) default `pending` (enum `ShipmentStatus`: pending/shipped/
delivered/returned); `shipped_at` nullable timestamp; `delivered_at` nullable timestamp; `notes`
nullable text; timestamps. Index: `[order_id]`, index `[tracking_number]`.

### 4.7 Content & settings

**store_settings** (Phase 01) — id; `key` string(100) unique (dot notation: `store.name`,
`currency.code`, `currency.symbol`, `currency.locale`, `tax.enabled`, `tax.rate_bps`,
`tax.prices_include_tax`, `tax.apply_to_shipping`, `shipping.free_threshold_enabled`? (per-method),
`inventory.low_stock_threshold`, `orders.unpaid_expiry_hours`, `checkout.require_account`,
`notifications.admin_email`, `notifications.low_stock_enabled`, `payments.enabled_methods`,
`payments.manual.instructions`, `store.email`, `store.phone`, `store.address`,
`store.contact_recipient`, `store.default_locale` (Phase 19; `en`/`fr`/`ar`, default `en`); `value` text nullable (JSON-encoded for non-strings); `type`
string(20) default `string` (string/bool/int/json); `group` string(50) index (general, currency,
tax, checkout, notifications, payments, oauth); timestamps. Phase 23 OAuth settings use
`oauth.{provider}.enabled`, `oauth.{provider}.client_id`, and `oauth.{provider}.client_secret`;
client secrets are Laravel-encrypted ciphertext in `value` and decrypted only by the server-side
OAuth service. The settings page returns only a masked secret suffix.

**oauth_accounts** (Phase 23) — id; `user_id` FK users cascade; `provider` string(32)
(`google`/`facebook`/`tiktok`); `provider_subject_id` string; `email` string; timestamps. Unique
index `[provider, provider_subject_id]`; index `[user_id]`. Provider access and refresh tokens are
not retained. Deleting a user removes their provider links.

**banners** (Phase 05) — id; `title` nullable string; `subtitle` nullable string; `image_path`
string; `link_url` nullable string; `link_label` nullable string; `placement` string(30) (enum
`BannerPlacement`: home_hero/home_promo/category/sidebar) index; `sort_order` unsigned smallint
default 0; `is_active` bool default true; `starts_at` nullable timestamp; `ends_at` nullable
timestamp; timestamps.

**homepage_sections** (Phase 05) — id; `type` string(30) (enum `HomepageSectionType`:
featured_products/new_arrivals/best_sellers/popular_cards/featured_sets/sealed_promotions/
accessories/category_nav/custom_products); `title` nullable string; `subtitle` nullable string;
`config` json nullable (e.g. `{"limit": 8, "product_ids": [...], "category": "..."}`);
`sort_order` unsigned smallint default 0; `is_active` bool default true; timestamps.

**pages** (Phase 05) — id; `slug` string(100) unique; `title` string; `excerpt` nullable
string(500); `body` longText (Markdown); `meta_title` nullable string; `meta_description`
nullable string(500); `is_published` bool default false; `published_at` nullable timestamp;
timestamps. Seeded slugs: `about`, `faq`, `shipping-policy`, `return-policy`, `privacy-policy`,
`terms`. Contact page is a dedicated form page.

**contact_messages** (Phase 05) — id; `user_id` nullable FK users nullOnDelete; `name` string;
`email` string; `subject` string; `message` text; `status` string(20) default `new` (enum
`ContactMessageStatus`: new/read/replied); `read_at` nullable timestamp; timestamps. Index:
`[status, created_at]`.

**imports** (Phase 04) — id; `ulid` char(26) unique; `user_id` nullable FK users nullOnDelete;
`type` string(20) (`products` | `cards`); `original_filename` string; `stored_path` nullable
string; `status` string(20) default `pending` (`pending|processing|completed|failed`); `total_rows`
unsignedInteger default 0; `processed_rows` unsignedInteger default 0; `imported_rows`
unsignedInteger default 0; `failed_rows` unsignedInteger default 0; `errors` json nullable
(`[{row, field?, message}]`, capped at 200 entries); `started_at` nullable timestamp;
`completed_at` nullable timestamp; timestamps. Indexes: `[type, status]`, `[user_id, created_at]`.

**activity_logs** (Phase 04) — id; `user_id` nullable FK users nullOnDelete; `event` string(100)
index (e.g. `product.updated`, `order.status_changed`, `role.updated`); `description` nullable
string(500); `subject_type` nullable string(100); `subject_id` nullable unsignedBigInteger;
`properties` json nullable (old/new values summary, no secrets); `ip_address` nullable string(45);
`user_agent` nullable string(500); `created_at` timestamp.
Indexes: `[user_id, created_at]`, `[subject_type, subject_id]`, `[event]`.

### 4.8 Algerian locations (Phase 14)

**wilayas** — id; `code` char(2) unique (official wilaya code); `name_fr` string(120); `name_ar`
nullable string(120); `zr_territory_id` nullable uuid unique (ZR Express wilaya-level territory
mapping from sync); timestamps. Seeded with 69 wilayas from
`database/seeders/data/algeria-wilayas-2026.json`.

**baladiyas** — id; `code` char(6) unique (wilaya code + commune sequence); `wilaya_id` FK
`wilayas` cascadeOnDelete; `name_fr` string(160); `name_ar` nullable string(160);
`zr_territory_id` nullable uuid unique (direct provider commune mapping);
`zr_parent_territory_id` nullable uuid (provider parent wilaya/local parent territory used for
rate fallback; multiple baladiyas may share a parent, added 2027-01-01); timestamps.
Indexes: `[wilaya_id, name_fr]`, `[wilaya_id, name_ar]`. Seeded with 1541 baladiyas from the same
source.

### 4.9 Phase 21 planned additions

**store_settings** — add settings row/columns for Phase 21:
- `free_wilaya_ids` (JSON array of wilaya IDs) for free‑shipping wilayas.
- `store_wilaya_id` (integer, nullable) for the store origin wilaya.

**products** — add column `release_date` (date, nullable) with index `idx_products_on_release_date` for the new `pre-release` status.

**orders** — add columns:
- `delivery_type` (enum `home_delivery`, `stopdesk`; nullable for legacy rows, required for new orders).
- `zr_stopdesk_snapshot` (JSON) storing the immutable stop‑desk snapshot for `stopdesk` orders.

**zr_desks** (new table) — id; `zr_hub_id`; `pickup_point_name`; `wilaya_id` FK; `baladiya_id` nullable FK; `active` boolean; `synced_at` timestamp. Used to resolve stop‑desk options for checkout; the selected desk is snapshotted on `orders.zr_stopdesk_snapshot`.

### 4.10 Bulk product creation batches (Phase 25)

**bulk_product_batches** — id; `user_id` nullable FK → `users.id` (`nullOnDelete`); `status`
string(20) default `pending` (`pending`, `processing`, `completed`, `failed`); `rows` JSON of
submitted row payloads (`printing_code`, optional `name`, `price`, `status`, `quantity`,
`image_url`); `total_rows` unsigned integer default 0; `created_rows` unsigned integer default 0;
`failed_rows` unsigned integer default 0; `errors` nullable JSON keyed by validation error key
(e.g. `rows.0.printing_code` or `general`); `created_products` nullable JSON list of summaries
(`row`, `ulid`, `name`, `sku`); `started_at` nullable timestamp; `completed_at` nullable timestamp;
timestamps. Indexes: `(user_id, created_at)` for the submitting admin's recent-batch list and
`(status, created_at)` for queue/failure inspection. Rows are processed by
`BulkCreateProductsJob`; product/catalog/stock/image writes remain atomic in one DB transaction, and
a failed batch leaves no partial product writes.

## 5. Key Relationships

- `Card` 1─* `CardPrinting` *─1 `CardSet`, `CardRarity`, `Language`; `Card` *─1 `Archetype`.
- `Product` 1─0..1 each detail depending on `type`: `product_single_details` (via `card_printing_id`
  + `condition_id`), `decks`, `product_set_details`, `sealed_product_details`, `lot_details` (+
  `lot_items`), `accessory_details`.
- `Product` 1─* `ProductImage`, 1─* `InventoryMovement`, 1─* `CartItem`, 1─* `WishlistItem`,
  1─* `OrderItem` (nullable link).
- `Order` 1─* `OrderItem`, 1─* `OrderAddress` (max 2, one per type), 1─* `Payment`, 1─* `Shipment`,
  0..1 `CouponUsage`.
- `Coupon` *─* `Product` / `ProductCategory` (scope), 1─* `CouponUsage`.
- `Wilaya` 1─* `Baladiya`; `Baladiya` 1─* `Address` (nullable, `nullOnDelete`); checkout and
  address forms validate `baladiya_id` against this reference data.
- `User` 1─* `BulkProductBatch` (nullable owner, deleted with `nullOnDelete`); batches record
  queued bulk-creation requests, their status/counts/errors, and created-product summaries.

## 6. Enum Reference

| Enum | Values |
|---|---|
| `ProductType` | single, deck, set, sealed, lot, accessory |
| `ProductStatus` | draft, active, archived |
| `BulkProductBatch` status | pending, processing, completed, failed |
| `ProductAvailability` (computed, not stored) | in_stock, low_stock, out_of_stock |
| `CardType` | normal_monster, effect_monster, ritual_monster, fusion_monster, synchro_monster, xyz_monster, link_monster, spell, trap |
| `CardAttribute` | light, dark, earth, water, fire, wind, divine |
| `CardEdition` | first_edition, unlimited, limited |
| `DeckZone` | main, extra, side |
| `SealedType` | booster_box, booster_pack, tin, structure_deck, special_edition, other |
| `AccessoryType` | playmat, sleeves, deck_box, binder, dice, other |
| `InventoryMovementType` | initial, purchase, import, sale, return, cancellation, adjustment, damage |
| `OrderStatus` | pending, confirmed, processing, packed, shipped, delivered, cancelled, refunded |
| `PaymentStatus` | pending, authorized, paid, failed, partially_refunded, refunded |
| `PaymentMethod` (gateway keys) | manual, cash_on_delivery (+ future gateways) |
| `ShipmentStatus` | pending, shipped, delivered, returned |
| `CouponType` | fixed, percentage |
| `CouponScope` | all, products, categories |
| `AddressType` | shipping, billing |
| `BannerPlacement` | home_hero, home_promo, category, sidebar |
| `HomepageSectionType` | featured_products, new_arrivals, best_sellers, popular_cards, featured_sets, sealed_promotions, accessories, category_nav, custom_products |
| `ContactMessageStatus` | new, read, replied |
| Reference tables | `card_conditions` (NM/LP/MP/HP/DMG), `card_rarities`, `languages`, `archetypes` |

## 7. Business Invariants

1. `products.stock_quantity >= 0` always; stock changes only through `InventoryService` with an
   `inventory_movements` row whose `quantity_before + quantity_delta = quantity_after`.
2. Order totals satisfy the invariant in §4.6; all values ≥ 0; `discount_total_cents <= subtotal_cents`.
3. `order_items.line_total_cents = unit_price_cents * quantity`; snapshots are never recalculated
   from `products` after creation.
4. One coupon per order (`coupon_usages.order_id` unique); usage counts computed from
   `coupon_usages` + active orders (`cancelled` orders excluded from usage limits; `.used_at` still
   kept for audit).
5. A product must have exactly one matching detail row according to `type` (enforced by validation
   + action code in the same transaction; DB cannot express cross-table XOR portably).
6. `product_single_details` unique per `(card_printing_id, condition_id)` prevents duplicate SKUs.
7. Default shipping address per user is at most one (enforced in address action within transaction);
   same for billing.
8. `products.ulid`, `orders.ulid`, `carts.ulid`, `payments.ulid`, `cards.ulid` are unique and
   generated on create; slugs unique and regenerated/validated on rename.
9. `order_addresses` has at most one `shipping` and one `billing` row; billing row is only created
   when billing differs from shipping (policy in `PlaceOrder`).
10. A pending-purchase order hides its card and linked products publicly (`cards.status =
    pending_purchase`, `products.status = pending_purchase`) until the order is approved or
    cancelled; only active cards/products are publicly visible (ADR-024).
11. ZR Express territory mappings are one-to-one per provider ID (unique nullable columns); a
    baladiya may share a provider parent via `zr_parent_territory_id`. Territory sync clears old
    mappings and repopulates them transactionally so removed provider coverage does not leave
    stale IDs.
12. `bulk_product_batches.status` follows `pending → processing → completed|failed`. Processing
    writes products/catalog/stock/images in one transaction; failure (including validation errors
    during provider resolution) marks the batch `failed` with error details and zero created rows,
    leaving no partial products.

## 8. Query & Index Strategy

- Catalog lists start from `products` with `status = active` + type/category scope, eager-load
  `images`, type detail → card printing → card/set/rarity/language/condition; filtering on single
  attributes uses `whereHas`/joins on indexed FKs; price range and sorting use `products.price_cents`.
- Full-text-style search uses indexed `search_name` + `LIKE` patterns (`name LIKE 'term%'` ranked
  above `%term%`); composite indexes above cover catalog; MySQL FULLTEXT optional later.
- Admin order/customer lists use `[status, created_at]`, `[user_id, created_at]`; inventory ledger
  `[product_id, created_at]`.
- Pagination: 24 per page storefront, 20–50 admin (per page param capped at 100).
- Avoid N+1: controllers/services eager load relations; `Model::preventLazyLoading()` enabled in
  non-production after Phase 11.

## 9. Migration Order & Ownership

| Phase | Migrations (tables) |
|---|---|
| 01 | `create_store_settings_table` (`store_settings`) |
| 02 | `create_roles_and_permissions_tables` (`roles`, `permissions`, `permission_role`, `role_user`); `add_store_fields_to_users_table` (`users.phone`, `avatar_path`, `is_active`, `last_login_at`) |
| 03 | `create_card_reference_tables` (`archetypes`, `card_rarities`, `card_conditions`, `languages`, `card_sets`, `cards`, `card_printings`); `create_product_categories_table`; `create_products_tables` (`products`, `product_images`, `product_single_details`, `decks`, `deck_cards`, `product_set_details`, `sealed_product_details`, `lot_details`, `lot_items`, `accessory_details`); `create_inventory_movements_table` |
| 04 | `create_activity_logs_table`; `create_imports_table` |
| 05 | `create_content_tables` (`banners`, `homepage_sections`, `pages`, `contact_messages`) |
| 06 | `create_carts_tables` (`carts`, `cart_items`); `create_wishlists_tables` (`wishlists`, `wishlist_items`) |
| 07 | `create_addresses_table`; `create_shipping_methods_table`; `create_coupons_tables` (`coupons`, `coupon_product`, `coupon_category`, `coupon_usages`); `create_orders_tables` (`orders`, `order_addresses`, `order_items`, `payments`, `shipments`) |
| 08–12 | No new core tables (reporting uses existing data; indexes added only if profiling requires) |
| 14 | `create_algerian_locations_tables` (`wilayas`, `baladiyas`); `add_baladiya_to_addresses` (`addresses.baladiya_id`); `set_primary_currency_to_dzd` (DZD defaults + active cart currency); `add_zr_parent_territory_id_to_baladiyas` (`baladiyas.zr_parent_territory_id`) |
| 16 | `add_ygoprodeck_id_to_cards` (`cards.ygoprodeck_id`, unique nullable provider ID); `add_ygoprodeck_card_fields` (`cards.scale`, `cards.link_markers`) |
| 17 | `change_product_weight_grams_to_decimal` (`products.weight_grams`: nullable decimal(8,2), previously unsigned integer) |
| 18 | `add_product_ownership_and_order_owner_snapshots` (`products.owner_id`, order-item owner snapshots, `order_owner_notifications`); `create_notifications_table` (database notifications) |
| 21 | `add_phase_21_shipping_and_pre_release` (`orders.delivery_type`, `orders.zr_stopdesk_snapshot`, `products.release_date`, `idx_products_on_release_date`, `zr_desks` destination registry); shipping settings use existing `store_settings` key/value rows |
| 23 | `create_oauth_accounts_table` (`oauth_accounts`); provider credentials are encrypted values in existing `store_settings` rows |
| 25 | `create_bulk_product_batches_table` (`bulk_product_batches`) |

Migrations must be reversible (`down()` drops FKs/tables in reverse order) and SQLite-compatible
(no raw `ALTER` statements, no MySQL-only syntax outside conditional driver checks).

## 10. Seeders & Reference Data

- `RolePermissionSeeder`: roles + permissions + admin/customer mapping (Phase 02).
- `ReferenceDataSeeder`: conditions, rarities (Common, Rare, Super Rare, Ultra Rare, Secret Rare,
  Ultimate Rare, Ghost Rare, Gold Rare, Platinum Secret Rare, Quarter Century Secret Rare,
  Starlight Rare, Collector's Rare), languages, sample archetypes (Phase 03/04).
- `StoreSettingSeeder`: default settings (store name from `config('app.name')`, currency DZD with
  `DA`/`fr_DZ`, tax disabled, low stock threshold 3, unpaid expiry 48h, notifications defaults)
  (Phase 01; currency updated Phase 14).
- `AlgerianLocationSeeder`: 69 wilayas and 1541 baladiyas from
  `database/seeders/data/algeria-wilayas-2026.json`, idempotent by code (Phase 14).
- `ShippingMethodSeeder`: seeds standard/express methods plus the `zr-express` method using live provider rating (Phase 14).
- `PageSeeder`: default Markdown content for about/FAQ/shipping/returns/privacy/terms with
  "draft/review required" notices for legal text (Phase 05).
- `DemoCatalogSeeder` (local/testing only, explicit flag / separate seeder): realistic sample
  cards, sets, printings, products, images placeholder metadata, shipping methods (not run in
  production by default). Reference data seeders are idempotent (`updateOrCreate` by natural key).
- `CardImportService` imports cards/sets/printings from admin-uploaded CSV/JSON; external API
  adapters (e.g. YGOPRODeck) implement `CardImportSource` but are not wired to live calls by
  default and require explicit admin action.

## 11. SQLite vs MySQL Notes

- SQLite has no unsigned enforcement and limited `ALTER TABLE`; Laravel's schema builder handles
  most changes, but migrations must avoid dropping/renaming columns in complex ways on SQLite.
- Row-level locking (`lockForUpdate`) is a no-op on SQLite; oversell protection is verified on
  MySQL (documented concurrency test) and enforced by conditional updates/transactions in both.
- `whereLike` is case-insensitive for ASCII on SQLite only depending on collation; always compare
  against lowercase `search_name` columns to keep behavior identical.
- Fulltext indexes (`fullText`) are MySQL-only; any such migration must guard on
  `DB::connection()->getDriverName() === 'mysql'`.
- JSON columns work on both (SQLite stores as text); no JSON path queries required for v1.
- Foreign key enforcement is enabled by default in Laravel's SQLite configuration (`foreign_key_constraints`).
