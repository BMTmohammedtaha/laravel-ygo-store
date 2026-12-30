# Phase 05 — Public Storefront

## Objective

Deliver the complete public-facing browsing experience: homepage driven by real content/data,
all catalog pages, unified product detail for every product type, card detail with all sellable
listings, faceted filters, 7 sort options, pagination, global search with suggestions and advanced
search, static pages, and a working contact form. Only real data; no fake content or dead actions.

## Scope

### In scope

- `create_content_tables` migration/models/enums: `banners`, `homepage_sections`, `pages`,
  `contact_messages` (enums `BannerPlacement`, `HomepageSectionType`, `ContactMessageStatus`).
- `ContentSeeder`: default published pages (`about`, `faq`, `shipping-policy`, `return-policy`,
  `privacy-policy`, `terms`) with real About/FAQ copy and clearly marked draft legal templates
  requiring owner/legal review (O-07; with draft/review notice), and default `homepage_sections` rows
  (`category_nav`, `featured_products`, `new_arrivals`, `popular_cards`, `featured_sets`,
  `sealed_promotions`, `accessories`). No fake products/banners seeded.
- `routes/storefront.php` required from `web.php`; existing `home` route name kept for `/`.
- Storefront layout: header with logo/store name (settings), primary nav (Shop: all/type catalogs;
  Singles, Decks, Sets, Sealed, Lots, Accessories; Cards? cards reachable via search/sets; include
  "Advanced Search"), search bar with debounced suggestions, account menu (login/register or
  account for admins/customers via existing auth state), footer (static policy links, contact,
  copyright). **Cart/wishlist UI is not rendered in Phase 05** (routes/actions arrive Phase 06);
  no dead buttons.
- Homepage: active scheduled banners (hero/promo), rendered homepage sections in order from
  `homepage_sections`, each resolved from real DB data:
  - `featured_products`: active featured products (in stock first);
  - `new_arrivals`: latest active products;
  - `popular_cards`: cards ranked by number of active in-stock single listings;
  - `featured_sets`: active card sets (with images/counts);
  - `sealed_promotions`: active sealed products;
  - `accessories`: active accessory products;
  - `category_nav`: active top-level categories with product counts;
  - `custom_products`: explicit `config.product_ids` (active only, ordered).
  - `best_sellers`: resolver added in Phase 07 once order data exists; seeded sections omit it
    and any `best_sellers` row is skipped (not faked) until then.
  - Fallback when no sections exist: featured + new arrivals + categories. Empty states when no
    products exist (clear message, no placeholder cards).
- Catalog pages (`ProductQueryBuilder` + `ProductFilters` DTO + `CatalogController`):
  `/products`, `/singles`, `/decks`, `/sets` (product type `set`, page title "Product Sets" to
  distinguish from Card Sets nav `/card-sets`? Route map fixes `/sets` = Sets catalog (products of
  type set) per ARCHITECTURE; card sets browsing is exposed as "Card Sets" filter/page — see
  technical notes), `/sealed`, `/lots`, `/playmats` (accessory + subtype playmat), `/sleeves`
  (accessory + subtype sleeves), `/accessories` (all accessories).
  - Active products only; active + stock 0 visible with "Out of Stock" badge; draft/archived never
    appear (404 on detail).
  - Facets: search `q`, category (including child categories), price min/max, availability
    (in stock / out of stock / all), condition, rarity, language, edition, card type, attribute,
    monster type, level range, archetype, card set, sealed type, accessory type, deck format,
    featured.
  - Sorts (7): `newest` (default), `price_asc`, `price_desc`, `name_asc`, `name_desc`,
    `featured` (featured first, then newest), `stock` (in stock first, then newest).
  - Pagination 24 per page, query string preserved; filter options loaded from DB; empty states;
    active-filter chips + clear all.
  - Mobile filter drawer + desktop sidebar; accessible controls; shareable URLs.
- Product detail (`GET /products/{product:ulid}`): active only; gallery (primary first, alt text),
  breadcrumbs, name, SKU (for admin? public SKU optional — hide SKU publicly to avoid leaking
  supplier codes; show "Item #" only if desired: hide), price/original price/discount %, availability
  badge, low-stock hint, description, meta. Type-specific sections:
  - Single: card facts (type/attribute/level/rank/link/atk/def/card text/archetype), set name/code,
    set code, card number, rarity, edition, language, condition, link to card detail.
  - Deck: deck list grouped by zone (main/extra/side) with card image/name/set code/quantity and
    zone counts; format; description.
  - Product Set: linked card set summary (code, release date, total cards, image) + includes full
    set flag + notes + list of cards in that set (from printings) when available.
  - Sealed: sealed type, set, language, edition, release date, manufacturer.
  - Lot: card count, composition description, condition, language, item lines (card link or text +
    quantity).
  - Accessory: type, brand, model, color, dimensions.
  - Related products: active products same type (or category) excluding current, limit 8.
  - **No add-to-cart/wishlist buttons or buy box actions in Phase 05** (added Phase 06 with real
    behavior); stock status shown read-only.
- Card detail (`GET /cards/{card:slug}`): card image, attributes, card text, archetype, description;
  printings grouped (set, set code, card number, rarity, language, edition); sellable listings =
  active `single` products for any printing of the card: condition, set code, rarity, edition,
  language, price, availability, link to product detail; in-stock listings first then price asc;
  out-of-stock shown as Out of Stock (not linkable to buy; still links to product page). Empty
  state when no active listings.
- Card sets browsing (`GET /card-sets`? Route map §2.4 does not list it; `/sets` is product type
  set). Decision: add `GET /sets/card-sets`? Keep route map stable: card sets are browsable via
  `GET /sets?view=card-sets`? Cleaner: add `GET /card-sets` named `card-sets.index` (additive,
  documented in TECHNICAL_NOTES) listing active card sets with images, code, release date,
  card count, linking to `/advanced-search?set={id}`. This satisfies "Sets catalog" without
  conflicting; `/sets` remains product type `set`. Update ARCHITECTURE route map.
- Search:
  - `SearchService::search(string $term)`: matches card name, card set name, set code, card number,
    product name, archetype name, product SKU; ranked (exact/prefix/contains, SKU exact highest);
    returns cards/products/card sets groups + total; pagination 24 across combined results or
    per-group tabs (document: grouped results with per-group "view all" filters `type=cards`/
    `products`/`sets`, 24 per page per group).
  - `GET /search` page with input, tabs, empty/no-results state, suggestions.
  - `GET /search/suggestions?q=` JSON: top 8 mixed suggestions (type card/product/set, name,
    subtitle, url); min 2 chars; rate limited (`search-suggestions`); abort stale; keyboard
    combobox accessibility.
  - `GET /advanced-search`: complete product facet form + results using `ProductQueryBuilder`;
    deep-linkable query params; shares filter components with catalogs.
- Static pages: `/about`, `/faq`, `/shipping-policy`, `/return-policy`, `/privacy-policy`, `/terms`
  resolve published `pages` by slug from `StaticPageController` (404 when unpublished/missing);
  `/pages/{page:slug}` for other published pages; Markdown rendered server-side with
  `Str::markdown` (`html_input => strip`, `allow_unsafe_links => false`) and safe HTML passed to
  React `MarkdownContent`; page title/meta from page; published_at respected.
- Contact (`GET/POST /contact`): name, email (prefilled for auth), subject, message; validation;
  honeypot field; `throttle:contact` (5/min/IP); stores `contact_messages` (`new`); sends queued
  `ContactMessageReceived` notification to the store contact recipient (`store.contact_recipient`
  setting, falling back to `store.email`, then `config('mail.from.address')`); success flash +
  reset. No admin inbox yet (Phase 09 reads rows).
- SEO: server-provided `meta` props (title, description) rendered via `<Head>`; product/card/page
  titles; Open Graph title/description/type; canonical URL string; noindex for search results?
  (search results noindex; document).
- React components: `ProductCard`, `PriceDisplay`, `AvailabilityBadge`, `ProductGrid`,
  `Pagination`, `FilterSidebar`/`FilterPanel` (desktop + mobile drawer), `SortSelect`, `SearchBar`
  + `SearchSuggestions`, `EmptyState`, `HeroBanner`, `HomepageSection`, `ProductGallery`,
  `DeckComposition`, `LotContents`, `ListingTable`, `Breadcrumbs`, `MarkdownContent`,
  `ContactForm`, `SeoHead`, `ActiveFilterChips`.
- Shared frontend types in `resources/js/types/storefront.ts`; Wayfinder controllers for routes.

### Out of scope

- Cart/wishlist actions, checkout, account pages (Phases 06–08), admin CRUD for content/settings
  (Phase 09; seeded content + data only), best sellers (Phase 07), sitemap.xml/robots (Phase 11/12).

## Approach

1. Content migration/models/enums/seeder; update DATABASE_DESIGN indexes if needed (already listed).
2. `ProductQueryBuilder` + `ProductFilters` DTO (whitelisted params, facet option loaders,
   active-only scope, eager-load map per context) with unit/feature tests first (filters/sorts/
   pagination on seeded fixtures).
3. `CardListingService` / controllers: Home, Catalog, Product, Card, CardSet, Search, StaticPage,
   Contact; `SearchService`, `SearchSuggestionService`.
4. Storefront layout/nav/footer + shared components; pages built with Inertia props; query param
   sync via router.get with preserved filters.
5. Static pages/contact/SEO; accessibility pass; empty states.
6. Tests (feature + component-critical logic), TS/build/lint/PHPStan; docs update.

## Deliverables

- Migration `create_content_tables`, models, enums, `ContentSeeder`, storefront routes/controllers,
  query/search services, Inertia pages/components, notification, tests.

## Dependencies

- Phase 00 layout shell/design system; Phase 03 products/cards/inventory schema + services;
  Phase 04 admin catalog data (for real content); Phase 01 settings for store name/contact email.

## Risks

- Facet query complexity / N+1 — single query with `whereHas`/joins; eager-load `images` + detail
  chain; facet options cached later (Phase 11); SQLite/MySQL-compatible SQL (no MySQL-only
  functions; test both syntax where used).
- Search relevance vs indexing — weighted SQL `LIKE` across columns with `CASE` ordering; join
  through printings for set/code/card number; avoid full table scans on huge data (acceptable v1,
  indexed `search_name`; revisit in Phase 11).
- `/sets` ambiguity (product sets vs card sets) — document clearly; `/sets` = product type set,
  `/card-sets` = card sets browse.
- Markdown XSS — sanitize with CommonMark safe mode server-side; never `dangerouslySetInnerHTML`
  on raw user/admin text; contact messages not rendered publicly.
- Query param handling — whitelist sort/filter keys; ignore invalid; never pass raw params to
  queries; cap `q` length (100), price bounds (>=0 numeric), page >= 1.
- Header auth menu across Teams routes — use existing shared auth user + role info; keep legacy
  `/settings/*` and `/{team}/dashboard` reachable; admin link only for admins.
- Suggestions endpoint abuse — throttle + min length + limit 8 + max query length.
- Homepage empty DB — fallback layout with empty states; tests for zero products.

## Exit Criteria

- Homepage renders hero banners (when active/scheduled) and DB-driven sections from real data;
  empty catalog shows honest empty states; best sellers not faked.
- All catalog routes filter/sort/paginate correctly with 24/page; only active products appear;
  active+0 stock shown Out of Stock; draft/archived hidden and detail 404.
- Product detail renders all six types correctly with related products; no dead buy/wishlist
  controls.
- Card detail lists all active listings with prices/conditions/availability; printings shown.
- Search covers card name, set name, set code, card number, product name, archetype, SKU;
  suggestions JSON works and is rate-limited.
- Static pages load from DB (404 unpublished); contact form stores messages, is throttled, and
  notifies store email; tests cover validation/throttle/notification.
- SEO meta present per page; responsive + keyboard accessible; full checks pass; completion report
  delivered for approval.
