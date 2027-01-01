# Phase 05 — Testing & Acceptance

## Pagination follow-up (2027-01-01)

- `StorefrontPhaseFiveTest`: 8 tests / 148 assertions passed.
- Covers card-set pagination, independent search result pagination, and preservation of each search group's current page and card-detail listing/printing pages.
- TypeScript passes; the changed public pages pass targeted `vp check`.

## Implementation verification (2026-12-31)

- `composer test`: pass — 153 tests, 882 assertions; includes six Phase 05 feature tests for
  scheduled homepage content, catalog filtering/visibility, product detail visibility, card
  listings, Markdown publication, and contact persistence/notification.
- `composer lint` and `composer types:check`: pass; PHPStan reports 0 errors.
- `npm run types:check`, `npm run check`, and `npm run build`: pass. Build reports the existing
  optional `fontaine` and large main-chunk notices.

The phase is still in progress. The current feature tests do not cover every facet/sort combination,
the search relevance matrix, all banner boundaries, every product-detail type, or automated browser
accessibility/responsive checks. Review those acceptance cases before calling Phase 05 complete.

## Automated Tests (Feature unless noted)

### Content & static pages

- Migration up/down runs cleanly on SQLite.
- `ContentSeeder` creates 6 published pages + default sections; re-running does not duplicate.
- `/about`, `/faq`, `/shipping-policy`, `/return-policy`, `/privacy-policy`, `/terms` return 200
  with page title/body for published pages.
- Unpublished or missing page → 404; `/pages/{slug}` works for custom published page, 404 for
  unknown/unpublished.
- Markdown HTML is sanitized: raw `<script>` / `onerror` stripped; unsafe links removed.

### Homepage

- Active hero/promo banners shown in sort order; inactive or out-of-window banners excluded
  (before `starts_at`, after `ends_at`).
- Sections rendered in `sort_order`; inactive skipped; empty resolver sections omitted.
- `featured_products` only active featured; `new_arrivals` latest active; `custom_products`
  preserves `product_ids` order and filters inactive; `category_nav` active top-level with counts;
  `popular_cards` ordered by active in-stock listing count; `featured_sets` active sets;
  `sealed_promotions`/`accessories` scoped correctly.
- `best_sellers` section is omitted and not faked.
- Empty database: homepage 200 with empty states; no errors.
- Fallback sections when no homepage_sections rows exist.

### Catalogs

- Each catalog route only returns products of its type (and accessory subtype for `/playmats`,
  `/sleeves`; `/accessories` all accessories).
- Active products shown; active+0 stock visible with out_of_stock status; draft and archived
  excluded from lists.
- Filters individually and combined: category (including child categories), price min/max,
  availability, condition, rarity, language, edition, card type, attribute, monster type, level
  range, archetype, card set, sealed type, accessory type, deck format, featured, `q`.
- Type-irrelevant filters exclude non-matching types (documented behavior).
- All 7 sorts produce correct order with deterministic tie-breaker; invalid sort falls back to
  newest.
- Pagination 24 per page; page 2 differs; links preserve query string; invalid page handled.
- Invalid filter values (non-numeric ids, negative price, huge q) ignored/validated without 500.
- Filter options props contain DB reference values; catalog page component + props structure.
- Empty result state returns zero items with 200.

### Product detail

- Each of six product types renders correct type-specific props (single card facts/printing;
  deck zones/counts; set summary/cards; sealed fields; lot items; accessory fields).
- Draft/archived/unknown ulid → 404.
- Out-of-stock active product still renders with out_of_stock status.
- Related products exclude current/inactive and are limited; empty when none.
- No add-to-cart/wishlist endpoints or buttons present in Phase 05 markup/props.

### Card detail & card sets

- Card detail shows attributes, printings grouped with set/code/number/rarity/language/edition.
- Listings include only active single products for that card's printings; draft/archived excluded.
- Listings sorted in-stock first then price asc; availability flags correct.
- Card with no listings shows empty state; unknown slug 404.
- `/card-sets` lists active card sets with card counts/release date; inactive hidden.

### Search

- Matching: card name (partial/case-insensitive), set name, set code exact/partial, card number,
  product name, archetype name, SKU exact/partial.
- Results grouped correctly (cards/products/sets); group tabs filter; totals accurate.
- Active-only for products; draft/archived products not in results.
- Relevance: exact SKU and exact name rank above contains; test representative ordering.
- Empty/too-short query returns prompt state, no results.
- Suggestions endpoint: returns ≤ 8 mixed items with type/name/subtitle/url; min 2 chars returns
  empty; q over max length rejected/trimmed; missing q returns 200 empty; rate limit returns 429
  after configured hits.
- Advanced search applies facets + sort + pagination and preserves params.

### Contact

- GET contact 200 with prefilled auth user name/email.
- Valid POST stores `contact_messages` with status new and user_id when auth; queued
  notification sent to configured store email; flash success.
- Validation errors for missing/invalid fields; no DB row.
- Honeypot filled → success response, no row stored, no notification.
- Rate limit → 429 after 5 requests/min from same IP.
- Message stored even when notification fails (test with notification throwing? at minimum assert
  notification is queued and DB row exists).

### SEO/accessibility

- Controller meta props include title/description/canonical; search pages flagged noindex.
- Manual keyboard walkthrough: mobile menu, search combobox, filter drawer, pagination, product
  gallery; visible focus; labels/aria present.

## Acceptance Criteria

1. Storefront routes per ARCHITECTURE §2.4 (+ `/card-sets`) are live and return correct Inertia
   pages for guests and authenticated users; `/` keeps route name `home`.
2. Homepage, catalogs, product detail, card detail, sets, search, advanced search, static pages
   and contact are all driven by real DB data with no placeholder/hardcoded products or stats.
3. Only active products are publicly listed; active+0 stock shows Out of Stock; draft/archived are
   hidden and 404 on detail.
4. All 7 sorts, all documented filters, pagination 24, and query-string preservation verified by
   tests.
5. Search covers every required field; suggestions JSON is rate-limited and validated.
6. Static pages render sanitized Markdown; contact form stores messages, throttles, honeypots, and
   notifies the store email.
7. No dead cart/wishlist buttons in Phase 05; header/footer links only target live routes.
8. Full checks pass (`composer test`, lint, PHPStan, `npm run types:check`, `npm run build`,
   `npm run check`); completion report delivered.

## Manual Checks

- Browse homepage/catalogs/product/card/search/static/contact on desktop + mobile widths.
- Test search suggestions keyboard navigation and stale-request cancellation.
- Verify browser back/forward restores filter state without full reloads.
- Submit contact form and confirm message row + queued notification (queue log/mail fake/manual).
- Keyboard-only pass over nav, filters, pagination, gallery.
- Check meta/title/canonical in page source for home/product/card/page/search.
