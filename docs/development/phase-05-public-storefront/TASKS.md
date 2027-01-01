# Phase 05 — Tasks

Status: In progress (core storefront implemented; manual responsive/accessibility review remains).
Legend: `[x]` complete · `[ ]` pending · `[~]` in progress · `[-]` deferred.

## A. Content schema & data

- [ ] Migration `create_content_tables`: `banners`, `homepage_sections`, `pages`,
      `contact_messages`; enums `BannerPlacement`, `HomepageSectionType`, `ContactMessageStatus`;
      models with casts/relations
- [ ] `ContentSeeder`: 6 published pages (About/FAQ copy + clearly-marked draft legal templates for
      shipping/returns/privacy/terms with owner/legal review notice per O-07) + default homepage
      sections
- [ ] Page renderer service (`MarkdownRenderer` using `Str::markdown` safe options)
- [ ] Tests: migration up/down, seeder idempotency, markdown sanitization

## B. Catalog query engine

- [ ] `ProductFilters` DTO: whitelist/parse query params (type, accessory subtype, q, category,
      price min/max, availability, condition, rarity, language, edition, card type, attribute,
      monster type, level min/max, archetype, card set, sealed type, deck format, featured, sort,
      page)
- [ ] `ProductQueryBuilder::forCatalog(ProductFilters)`: active-only scope, joins/`whereHas`,
      all 7 sorts, pagination 24, eager loads, `withQueryString`; helpers for min/max price bounds
- [ ] Facet option providers (categories tree, conditions, rarities, languages, editions, card
      types, attributes, archetypes, card sets, sealed types, accessory types)
- [ ] Unit/feature tests for every filter, sort, combination, pagination, empty params, invalid
      params ignored, draft/archived exclusion, active+0 stock visibility

## C. Storefront shell & homepage

- [ ] `routes/storefront.php` (public routes from ARCHITECTURE §2.4 incl. `/card-sets` addition)
      required from `web.php`; keep `/` route name `home`
- [ ] Storefront layout/header: logo/store name, nav, search bar w/ suggestions, account menu
      (auth state, admin link, legacy settings/teams links), mobile menu, footer links
- [ ] `HomeController`: scheduled banners (`home_hero`/`home_promo`), active sections in order,
      per-type resolvers (featured, new arrivals, popular cards, featured sets, sealed,
      accessories, category nav, custom products; `best_sellers` skipped until Phase 07),
      fallback sections; empty states
- [ ] Homepage React page: `HeroBanner`, `HomepageSection`, `ProductGrid`/`ProductCard`, category
      tiles, empty states
- [ ] Homepage tests: banner scheduling (starts_at/ends_at/is_active), section ordering,
      inactive skipped, custom product ids, best_sellers absent/not faked, empty DB state

## D. Catalog pages

- [ ] `CatalogController` + shared Inertia page; route configs for products, singles, decks, sets,
      sealed, lots, playmats, sleeves, accessories with type/subtype scoping
- [ ] Catalog UI: `FilterPanel` (desktop), mobile filter drawer, `ActiveFilterChips`, `SortSelect`,
      `ProductGrid`, `Pagination`, `EmptyState`; query sync via Inertia router
- [ ] Route-level tests per catalog: type/subtype scoping, filters, 7 sorts, pagination 24,
      query preservation, active-only, filter options props, empty state

## E. Product detail

- [ ] `ProductController@show` (route binding by ulid, active-only 404, eager load type detail,
      gallery, related products)
- [ ] React product page + components: gallery, price/discount, availability, breadcrumbs,
      single facts + card link, deck composition, set details + cards, sealed details, lot
      contents, accessory details, related products grid
- [ ] Tests: each type renders correct props; inactive/draft/archived 404; related excludes self
      and inactive; out-of-stock displays; no cart/wishlist actions rendered

## F. Card detail & card sets

- [ ] `CardController@show`: printings grouped, sellable active listings ordered in-stock first
      then price; props include conditions/rarity/edition/language/price/availability/product URL
- [ ] React card page: facts, printings, `ListingTable`, empty listings state, link to product
- [ ] `CardSetController@index` (`/card-sets`): active card sets with counts/images/release date
- [ ] Tests: listings only active products, all listings for card across printings, ordering,
      empty state, 404 unknown slug, card sets listing

## G. Search & advanced search

- [ ] `SearchService`: weighted SQL matching card name, set name, set code, card number, product
      name, archetype name, SKU; grouped results + per-group pagination; max term length
- [ ] `SearchSuggestionService` + `GET /search/suggestions` JSON controller; min 2 chars;
      `throttle:search-suggestions`; limit 8; includes type/name/subtitle/url
- [ ] Search page: `SearchBar` with debounce, abort stale requests, combobox keyboard nav;
      grouped tabs (All/Cards/Products/Sets); empty/no-results states; noindex meta
- [ ] `AdvancedSearchController` + page with full facet form, shareable query params, results via
      `ProductQueryBuilder`
- [ ] Tests: each search field match, relevance ordering basics, grouping, suggestions shape/limit/
      validation/throttle, advanced search filter combinations

## H. Static pages & contact

- [ ] `StaticPageController` for `/about`, `/faq`, `/shipping-policy`, `/return-policy`,
      `/privacy-policy`, `/terms`, `/pages/{page:slug}` (published only, 404 otherwise)
- [ ] React page with `MarkdownContent`
- [ ] `ContactController` (`show`/`store`): validation, honeypot, `throttle:contact`,
      `contact_messages` persistence, `ContactMessageReceived` queued notification to configured
      store email; prefilled auth fields; success flash
- [ ] Contact page React form with error/success states
- [ ] Tests: published/unpublished static pages, slugs, contact validation, honeypot rejection,
      persistence, notification sent, throttle (429 after limit)

## I. SEO, accessibility, quality

- [ ] `SeoHead` + meta props from controllers (title/description/OG/canonical); noindex for search
- [ ] Accessibility pass: labels, focus states, keyboard filters/drawer/suggestions, aria-expanded,
      alt text on images, heading order, color contrast, empty-state messaging
- [ ] Responsive check 375/768/1280; no horizontal overflow; mobile nav/filter drawer usable
- [ ] Update `ARCHITECTURE.md` (card-sets route), `TECHNICAL_NOTES.md`, `TESTING.md`,
      `DATABASE_DESIGN.md` if adjusted, `PROGRESS.md`
- [ ] Full checks: tests, lint, PHPStan, TS types, build, `npm run check`; completion report;
      wait for approval

## Implementation snapshot (2026-12-31)

### Public pagination follow-up (2027-01-01)
- [x] Add visible pagination to the card-set index.
- [x] Paginate global search result groups independently while preserving their page parameters.
- [x] Paginate card detail listings and printings independently.
- [x] Verify pagination behavior with feature tests and frontend type/targeted lint checks.

Implemented the content schema and seeder; homepage resolvers and scheduled banners; shared
responsive storefront navigation with debounced accessible suggestions; all product catalog paths
with whitelisted filters, sorts, and pagination; product/card/card-set detail pages; global and
advanced search; published Markdown pages; and a throttled, persisted, queued-notification contact
form. Automated feature tests and static/build checks pass. Manual browser review, exact search
ranking, full filter-matrix tests, and some deeper component accessibility checks remain open.
