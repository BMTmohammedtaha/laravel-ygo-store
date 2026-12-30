# Phase 01 — Tasks

Status: Implementation and automated checks complete; manual visual review remains pending.
Legend: `[x]` complete · `[ ]` pending · `[~]` in progress · `[-]` deferred.

## A. Store settings & money foundation

- [x] Create `store_settings` migration (key unique, value, type, group, timestamps)
- [x] Create `StoreSetting` model (fillable via attribute, casts/helpers)
- [x] Create `StoreSettingService` (typed `get/set`, defaults, all(), cache key, flush)
- [x] Create `StoreSettingSeeder` with defaults (store name/email, currency USD, tax disabled,
      low stock threshold 3, unpaid order expiry 48h, notification defaults, payment defaults)
- [x] Wire defaults seeding into `DatabaseSeeder` (idempotent)
- [x] Create `App\Support\Money::format(int $cents, ?string $currency = null): string` (intl)
- [x] Create `resources/js/lib/format.ts` `formatMoney` + `formatPercent` helpers
- [x] Add feature tests for settings defaults, typed values, cache hit/flush, and money formatting

## B. Shared Inertia props & exceptions

- [x] Extend `HandleInertiaRequests::share` with `store` (name, currency code/symbol/locale,
      tax display flags) from cached settings
- [x] Standardize flash toast shape consumed by `use-flash-toast` (verify existing Inertia flash)
- [x] Preserve existing shared props (`name`, `auth`, `sidebarOpen`, `currentTeam`, `teams`)
- [x] Configure exception rendering in `bootstrap/app.php`: Inertia `errors/error` for
      403/404/419/429/500/503 on HTML requests; JSON unchanged for `expectsJson`/`api/*`
- [x] Create error page component with status-specific title/message and back/home actions
- [x] Add tests for HTML and JSON 404/403 handling and
      production hides exception details

## C. Design tokens

- [x] Add brand tokens in `resources/css/app.css` (primary "Duel Violet", accent "Millennium Gold",
      success/warning/danger, stock in/low/out, info) for `:root` and `.dark`
- [x] Align chart tokens with brand palette; keep existing shadcn tokens/radius intact
- [x] Document token usage rules (no arbitrary hex in pages; semantic tokens for badges/prices)
- [ ] Verify contrast for badge/button text in light and dark (manual check + notes)

## D. Layout shells

- [x] `StoreLayout`: header (logo, nav slot, search slot, account slot, optional cart slot),
      main container, footer (catalog/help/company link groups; entries added with real routes),
      flash toast integration, mobile navigation sheet
- [x] `AccountLayout`: store shell + account sidebar/nav (entries added Phase 08 with routes)
- [x] `AdminLayout`: collapsible sidebar + topbar + breadcrumbs + user menu (entries added with
      real routes from Phase 04)
- [x] Extend `app.tsx` layout resolver for `storefront/*`, `cart/*`, `checkout/*`, `account/*`,
      `admin/*` while preserving existing cases
- [x] Progressive navigation rule: never render a nav link/button to a route that does not exist;
      add entries in the same phase as their routes
- [x] Shared TypeScript types (`StoreSettings`, `FlashToast`, `BreadcrumbItem` reuse)

## E. Base reusable components

- [x] `PriceDisplay` (cents, currency, compare-at/original price, size variants)
- [x] `ConditionBadge`, `RarityBadge`, `StockBadge` (in_stock/low_stock/out_of_stock + quantity option)
- [x] `Pagination` (Laravel paginator links props, preserves query string, accessible nav)
- [x] `SectionHeading`, `EmptyState`, store `Breadcrumbs`
- [x] Component prop contracts documented in `TECHNICAL_NOTES.md`

## F. Verification & documentation

- [x] Existing and new test suite passes (133 tests, 699 assertions)
- [x] `npm run build`, `npm run types:check`, `npm run check` pass
- [x] `composer lint:check`, `composer types:check` pass
- [x] `composer test` passes
- [x] Update `TECHNICAL_NOTES.md`, `TESTING.md` results, and `PROGRESS.md`
- [ ] Mark Phase 01 complete after the manual contrast review is recorded
- [x] Completion report + wait for approval before Phase 02 (Phase 02 work is now underway)
