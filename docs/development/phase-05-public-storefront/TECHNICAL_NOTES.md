# Phase 05 — Technical Notes

## Implemented storefront (2026-12-31)

### Public listing pagination follow-up (2027-01-01)

- Product, card, and card-set index queries are server-paginated. Card-set UI now renders the shared pagination control.
- Global search paginates products, cards, and sets independently with `products_page`, `cards_page`, and `sets_page` query parameters.
- Card detail pages paginate listings and printings independently with `listings_page` and `printings_page` instead of loading every row.
- Home sections and related-product rows remain intentionally capped as curated small collections.

- `2026_12_31_000004_create_content_tables` adds banners, ordered homepage sections, published
  Markdown pages, and contact messages. `ContentSeeder` uses `firstOrCreate` so reseeding does not
  overwrite content edited after setup. Legal pages are explicitly labeled as drafts for owner and
  legal review.
- `/` resolves only active banners inside their schedule and resolves each configured homepage
  section from active catalog data. Best sellers are skipped until orders exist. The no-section
  fallback uses current featured/new products and active top-level categories.
- `StorefrontController` owns catalog, product/card detail, card-set browse, global search, and
  suggestions. Catalog query values are validated and mapped into explicit `where` / `whereHas`
  clauses; categories include descendant IDs; all catalog routes use active products and paginate
  24 rows. Search covers product/card names, SKU, archetypes, card printing identifiers, and set
  names/codes. Suggestions return up to eight rows and use `throttle:30,1`.
- `StaticPageController` renders Markdown with HTML input stripped and unsafe links disabled.
  `ContactController` stores valid messages, rejects filled honeypots without persisting them, and
  queues `ContactMessageReceived` to the configured recipient or the store email fallback. The
  endpoint uses `throttle:5,1`.
- React pages share `StorefrontLayout`, including nav, account/admin links, keyboard-operable search
  suggestions, footer policy links, mobile navigation, catalog filters, and empty states. Product
  detail pages are read-only in this phase; purchase actions stay in the cart/checkout workflow.

The implementation currently keeps query assembly in `StorefrontController`; the proposed
standalone `ProductFilters` DTO and `ProductQueryBuilder` can be extracted when the filter matrix
grows or is shared with admin exports. Search result relevance is basic contains/prefix grouping;
the automated suite verifies representative search matching rather than a full ranking benchmark.

## Route additions/clarifications

- All public routes live in `routes/storefront.php`, no auth middleware (contact/search are
  guest-accessible), required before fallback routes in `web.php`.
- `/sets` is the **product type `set`** catalog (`sets.index`) per ARCHITECTURE §2.4. Card sets
  (reference data, releases) are browsed at **`GET /card-sets`** (`card-sets.index`, additive).
  This resolves the naming collision; card detail and set products link to card sets/filtered
  searches as appropriate.
- `/search/suggestions` is the only JSON endpoint in this phase: `{ data: [{ type: 'card'|'product'|'set', name, subtitle, url, image_url? }] }`.
  Rate limiter `search-suggestions` = 30 requests/min per IP (`RateLimiter::for` in
  `AppServiceProvider` or `routes/storefront.php` `throttle:` middleware).
- Route ordering: static routes (`/products/create` doesn't exist publicly; `/search/suggestions`
  before `/search`? distinct paths) and `/products/{product:ulid}` after `/products`; no conflicts.

## ProductQueryBuilder design

`app/Support/Catalog/ProductFilters.php` (readonly DTO) built via `ProductFilters::fromRequest(Request $request, array $fixed = [])`:

- `q` (string, trim, max 100)
- `category` (int; includes descendant category IDs via recursive/hierarchical map query)
- `min_price`, `max_price` (decimal major units → cents via `Money` helper; validated numeric >= 0)
- `availability` (`all` default | `in_stock` stock > 0 | `out_of_stock` stock = 0)
- `condition` (int id), `rarity` (int id), `language` (int id), `edition` (`CardEdition` value)
- `card_type` (`CardType`), `attribute` (`CardAttribute`), `monster_type` (string from card set
  distinct values? allow exact match), `level_min`/`level_max` (int)
- `archetype` (int id), `set` (int card_set id), `sealed_type` (`SealedType`),
  `accessory_type` (`AccessoryType`), `deck_format` (string exact), `featured` (bool)
- `sort`: `newest|price_asc|price_desc|name_asc|name_desc|featured|stock`
- `page` (int >= 1 via `paginate()`); `per_page` fixed 24 publicly.

`ProductQueryBuilder::forCatalog(ProductFilters $f, ?ProductType $type = null, ?AccessoryType $subtype = null)`:

- Base: `Product::query()->where('status', ProductStatus::Active)`; fixed type/subtype applied by
  catalog route (cannot be overridden by query string).
- Filters on own columns for `products` (price, availability, featured, search name, category).
- Join-based filters for single: `whereHas('singleDetail', ...)` joining `card_printings` / `cards`
  for condition/rarity/language/edition/card_type/attribute/level/archetype/set; sealed:
  `whereHas('sealedDetail', ...)` for sealed_type/set/language/edition; deck: `decks.format`;
  accessory: `accessoryDetail.accessory_type`; set/lot via detail FKs. When a filter applies only to
  some types, non-matching product types are excluded (e.g. `rarity` on `/products` returns only
  singles with that rarity) — documented behavior; filter UI only shows relevant facets per catalog.
- Sort mapping:
  - `newest` → `products.created_at DESC, products.id DESC`
  - `price_asc` → `price_cents ASC, id DESC`; `price_desc` → `price_cents DESC, id DESC`
  - `name_asc` → `name ASC`; `name_desc` → `name DESC`
  - `featured` → `is_featured DESC, created_at DESC`
  - `stock` → `(stock_quantity > 0) DESC, created_at DESC`
  - Tie-breakers always deterministic (`products.id DESC`).
- `with(['images' => primary-first scope, 'category', detail relation(s), ...])`; use
  `withCount` sparingly; transform via `ProductCardResource` (plain array) so React gets minimal
  typed props.
- Pagination: `->paginate(24)->withQueryString()`; Inertia pagination props: `data`, `links`,
  `meta` (`current_page`, `last_page`, `per_page`, `total`, `from`, `to`). Component uses
  `links` URLs (already query-preserved).
- Search `q` in catalog: match `search_name` prefix/contains on product; for single catalogs also
  card name/set code/card number via whereHas. Sort by relevance? Catalog `q` keeps chosen sort;
  global search handles relevance.

### Category descendants

Load category tree once (`ProductCategory::activeTree()` cached per request), compute
descendant ID list in PHP; `whereIn('category_id', $ids)`. Validate requested category exists.

### Facets / filter options

Controller passes `filters` (applied values) and `options`:
`categories` (flat list with depth or nested tree), `conditions`, `rarities`, `languages`,
`editions` (DB order), `cardTypes`, `attributes`, `archetypes`, `cardSets` (active, id/name/code),
`sealedTypes`, `accessoryTypes`, `deckFormats` (distinct existing values), price bounds
(global min/max active price for range placeholders). Only relevant options per catalog route to
avoid huge payloads. Facets do not need counts in v1 (optional; skip to keep queries bounded).

## Product card payload

`{ id, ulid, type, name, slug, url, price_cents, price_formatted, original_price_cents,
discount_percent, stock_status: 'in_stock'|'low_stock'|'out_of_stock', stock_quantity (only when
low stock? expose boolean `low_stock`), image: {url, alt}|null, category, type_badges: {set_code?,
rarity?, condition?, language?, edition?} }`. Formatted price computed server-side with currency
setting (`$X.XX`); React `PriceDisplay` accepts cents + formatted to avoid locale drift.

## Product detail props

Common + discriminated `details` object by type; resources under `app/Http/Resources/Storefront/`:
`ProductDetailResource`, `CardResource`, `CardSetResource`, `ListingResource`. Only expose needed
fields. Related: `Product::active()->where('type', $product->type)->whereKeyNot($id)` (fallback to
same category if fewer than 4? keep same type only, limit 8).

- Deck composition: eager load `deck.deckCards.card` + `cardPrinting.cardSet/rarity/language`;
  expose zone-grouped arrays + counts computed server-side (main/extra/side).
- Lot: eager load `lotItems.card` + lot condition/language.
- Set product: load `setDetail.cardSet` + cards in set via `CardPrinting::where('card_set_id', ...)`
  distinct cards with rarity info (limit 60 + total count), link to `/advanced-search?set={id}`.
- Single: `singleDetail` with `cardPrinting.card`, `.cardSet`, `.rarity`, `.language`,
  `.condition`, condition. Link to `cards.show`.

## Card detail

`Card::where('slug', $slug)`; printings eager `cardSet`, `rarity`, `language`; listings query:

```php
Product::query()->where('status', ProductStatus::Active)
  ->where('type', ProductType::Single)
  ->whereHas('singleDetail', fn ($q) => $q->whereIn('card_printing_id', $card->printings->pluck('id')))
  ->with(['singleDetail.cardPrinting.cardSet', 'singleDetail.cardPrinting.rarity',
          'singleDetail.cardPrinting.language', 'singleDetail.condition'])
  ->get()
  ->sortBy([['in_stock', 'desc'], ['price_cents', 'asc']]);
```

Expose listing rows: condition, set code, card number, rarity, edition, language, price formatted,
availability, product URL; group by printing optional (flat table sorted is fine, with printing
labels). Do not expose stock quantity exact (only availability/low-stock badge).

## Search design

`SearchService::search(string $term, string $group = 'all', int $page = 1)`:

- Normalize term: trim, collapse whitespace, lowercase → `%term%`; `prefix = term%`.
- Cards: `cards.search_name LIKE %term%` OR archetype name match OR exists printing with
  `set_code = term`/`card_number = term` OR card set name/code match; score via `CASE` (exact
  search_name = 100, prefix = 80, contains = 50, set code exact + printing match = 70, archetype
  match = 40); order score desc, name asc; paginate 24 when group=cards.
- Products: `products.search_name LIKE` OR `sku = term` (uppercase) OR single detail card
  name/set code/card number match; active only; score SKU exact 100, name exact 90, prefix 70,
  contains 50; order score desc, created_at desc.
- Card sets: name/code match; score code exact 100, name prefix 70, contains 40.
- `all` tab: first 8 per group + totals; group tabs paginate 24. Response props:
  `{ query, group, cards: {data,total}, products: {...}, sets: {...} }` (for `all`, each group
  limited 8 with `total` and `see_all_url`).
- Empty term → prompt state, no query.
- SQLite/MySQL: avoid `ILIKE`; rely on lowercase `search_name` and `LOWER()` for joined names
  (`LOWER(cards.name)` / stored `search_name`; archetype/card_set `name` use `LOWER(name)` — fine
  for v1). No raw user interpolation — bindings only.
- `SearchSuggestionService::suggest(term)`: cards (top 4 by score), products (top 3), card sets
  (top 1); total ≤ 8; shape `{type, name, subtitle, url, image_url}`; `subtitle`: card → set
  code/type, product → formatted price + availability, set → code + release year. Query min
  length 2 validated by controller; `q` max 100; returns `{data: []}` for short/empty q (200).

## Frontend conventions

- `resources/js/pages/storefront/`: `home.tsx`, `catalog.tsx` (shared by all catalog routes;
  prop `catalog` describes title/type/subtype/base route), `products/show.tsx`,
  `cards/show.tsx`, `card-sets/index.tsx`, `search/index.tsx`, `search/advanced.tsx`,
  `pages/show.tsx`, `contact.tsx`.
- Filter state read from `usePage().props.filters`; updates via
  `router.get(window.location.pathname, nextParams, { preserveState: true, preserveScroll: true,
  replace: true })`; debounce text/price inputs (300 ms), immediate for selects; reset page to 1
  on filter change; drop empty params for clean URLs.
- `SearchBar`: debounce 250 ms; `AbortController` cancels in-flight fetch; combobox roles
  (`role="combobox"`, `aria-expanded`, `aria-activedescendant`, listbox/option); Enter navigates
  to `/search?q=`; Escape closes; click-outside closes.
- `MarkdownContent`: receives sanitized HTML from server (`body_html`) — plain
  `dangerouslySetInnerHTML` allowed only for this server-generated sanitized string, styled via
  `.prose` typography classes (Tailwind typography plugin may not be installed — use explicit
  utility classes on `.markdown-body` in `app.css`; do not add a dependency unless needed).
- Header account menu: uses shared auth user + roles; guests see Sign in / Register; customers
  see account links (only routes existing at the time: settings/security? In Phase 05 account
  area not built yet — show user menu with logout + link to existing settings/profile or team
  dashboard as in starter; Phase 08 adds `/account`); admins get Admin link. No links to
  unbuilt routes.
- Images: `storage` disk public URLs via `Storage::url($path)` server-side (or `/storage/...`);
  `loading="lazy"` for below-fold; `width`/`height` from DB to avoid layout shift; alt fallback
  product name.

## Static pages & contact

- `StaticPageController::showBySlug($slug)` / dedicated route methods map route names to slugs:
  `about→about`, `faq→faq`, `shipping→shipping-policy`, `returns→return-policy`,
  `privacy→privacy-policy`, `terms→terms`. Query `Page::published()` (`is_published = true` and
  `published_at` null or <= now); 404 otherwise. `shipping-policy`, `return-policy`,
  `privacy-policy` and `terms` seed as clearly-marked draft legal templates with a prominent
  "review required" notice (O-07); `about`/`faq` get real store copy. Final copy is editable in
  admin (Phase 09) and must be reviewed before launch (Phase 12).
- `MarkdownRenderer::render(?string $md): string` → `Str::markdown($md ?? '', ['html_input' => 'strip', 'allow_unsafe_links' => false, 'max_nesting_level' => 20])`.
- `pages.show` route `/pages/{page:slug}`: published only; no reserved slugs excluded (dedicated
  routes match first anyway; canonical dedicated routes unaffected).
- Contact: Form Request `StoreContactMessageRequest` (name required max 120, email required email
  max 255, subject required max 200, message required max 5000, `website` honeypot must be empty);
  if honeypot filled → return success without storing (anti-spam). Controller stores message
  (`user_id` if auth), dispatches `ContactMessageReceived` notification to the store contact
  recipient (`store.contact_recipient` → `store.email` → `config('mail.from.address')`; queued,
  via `Notification::route('mail', $email)` or a notifiable config recipient);
  `throttle:contact` = 5/min per IP defined in `AppServiceProvider`. Flash toast + redirect back
  to contact with cleared form. Even if mail fails, message persists (queued notification handles
  failure in queue; message is source of truth).

## SEO

Controller passes `meta: { title, description, canonical, type, noindex? }`; `SeoHead` sets
`<title>`, meta description, og:title/description/type/url, canonical link (`<link rel="canonical">`),
robots noindex when flagged (search pages). Title format: `"{page} — {store name}"` (home uses
tagline). Store name from `StoreSetting` (Phase 01 service) with `config('app.name')` fallback.

## Homepage sections

`HomepageSectionService::resolve(Collection $sections)`:

- Query active sections ordered by `sort_order, id`.
- Each type → data resolver returning items; if resolver empty → section omitted from render (no
  empty shell). `config` JSON cast; custom_products uses `product_ids` (active/in-stock first?
  preserve given order, filter active).
- Banners: active = `is_active` and (`starts_at` null or <= now) and (`ends_at` null or >= now),
  placement `home_hero` / `home_promo`, ordered sort_order.
- `best_sellers`: return empty and skip in Phase 05 (no order data); Phase 07 enables resolver.
- Hidden sections still returned? No — only renderable sections passed to React, reducing payload.
- Homepage payload: `banners`, `sections` (each `{type, title, subtitle, data}`), `meta`.

## Testing notes

- Fixtures factorories for products across types (Phase 03/04 factories) + categories, cards,
  printings, sets, settings, pages, banners, sections.
- For SQLite, `CASE WHEN` ordering and `whereHas` work; avoid `REGEXP`/`FULLTEXT`.
- Suggestions throttle test: hit endpoint > limit in same test with distinct IP? `throttle` uses
  request IP; use `withServerVariables(['REMOTE_ADDR' => '1.2.3.4'])` and call repeatedly; assert
  429 after limit.
- Contact notification `Notification::fake()`; assert sent on demand to configured address; test
  no notification when honeypot filled; throttle test similar.
- Inertia assertions: `assertInertia(fn (Assert $page) => $page->component('storefront/catalog')->where('...', ...))`;
  `assertRedirect`, `assertNotFound`.
- No test requires built assets if `withoutVite()` in base TestCase (Phase 00).
# Storefront follow-up notes (2026-12-31)

- The singles catalog has a card-specific presentation with printing condition details and
  add-to-cart behavior. Rarity badges use the shared rarity component across card and product
  views; storefront prices use the configured DZD currency/DA display by default.
- Automated rendering/regression coverage for these updates is part of the Phase 10 audit.
