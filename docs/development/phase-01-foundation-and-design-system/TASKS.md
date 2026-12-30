# Phase 01 — Tasks

Status: Not started (blocked by Phase 00 approval).
Legend: `[x]` complete · `[ ]` pending · `[~]` in progress · `[-]` deferred.

## A. Store settings & money foundation

- [ ] Create `store_settings` migration (key unique, value, type, group, timestamps)
- [ ] Create `StoreSetting` model (fillable via attribute, casts/helpers)
- [ ] Create `StoreSettingService` (typed `get/set`, defaults, all(), cache key, flush)
- [ ] Create `StoreSettingSeeder` with defaults (store name/email, currency USD, tax disabled,
      low stock threshold 3, unpaid order expiry 48h, notification defaults, payment defaults)
- [ ] Wire defaults seeding into `DatabaseSeeder` (idempotent)
- [ ] Create `App\Support\Money::format(int $cents, ?string $currency = null): string` (intl)
- [ ] Create `resources/js/lib/format.ts` `formatMoney` + `formatPercent` helpers
- [ ] Feature/unit tests: settings defaults, typed values, cache hit/flush, money formatting

## B. Shared Inertia props & exceptions

- [ ] Extend `HandleInertiaRequests::share` with `store` (name, currency code/symbol/locale,
      tax display flags) from cached settings
- [ ] Standardize flash toast shape consumed by `use-flash-toast` (verify existing Inertia flash)
- [ ] Preserve existing shared props (`name`, `auth`, `sidebarOpen`, `currentTeam`, `teams`)
- [ ] Configure exception rendering in `bootstrap/app.php`: Inertia `errors/error` for
      403/404/419/429/500/503 on HTML requests; JSON unchanged for `expectsJson`/`api/*`
- [ ] Create error page component with status-specific title/message and back/home actions
- [ ] Test: 404/403 render error component for HTML and JSON for `Accept: application/json`;
      production hides exception details

## C. Design tokens

- [ ] Add brand tokens in `resources/css/app.css` (primary "Duel Violet", accent "Millennium Gold",
      success/warning/danger, stock in/low/out, info) for `:root` and `.dark`
- [ ] Align chart tokens with brand palette; keep existing shadcn tokens/radius intact
- [ ] Document token usage rules (no arbitrary hex in pages; semantic tokens for badges/prices)
- [ ] Verify contrast for badge/button text in light and dark (manual check + notes)

## D. Layout shells

- [ ] `StoreLayout`: header (logo, nav slot, search slot, account slot, optional cart slot),
      main container, footer (catalog/help/company link groups; entries added with real routes),
      flash toast integration, mobile navigation sheet
- [ ] `AccountLayout`: store shell + account sidebar/nav (entries added Phase 08 with routes)
- [ ] `AdminLayout`: collapsible sidebar + topbar + breadcrumbs + user menu (entries added with
      real routes from Phase 04)
- [ ] Extend `app.tsx` layout resolver for `storefront/*`, `cart/*`, `checkout/*`, `account/*`,
      `admin/*` while preserving existing cases
- [ ] Progressive navigation rule: never render a nav link/button to a route that does not exist;
      add entries in the same phase as their routes
- [ ] Shared TypeScript types (`StoreSettings`, `FlashToast`, `BreadcrumbItem` reuse)

## E. Base reusable components

- [ ] `PriceDisplay` (cents, currency, compare-at/original price, size variants)
- [ ] `ConditionBadge`, `RarityBadge`, `StockBadge` (in_stock/low_stock/out_of_stock + quantity option)
- [ ] `Pagination` (Laravel paginator links props, preserves query string, accessible nav)
- [ ] `SectionHeading`, `EmptyState`, store `Breadcrumbs`
- [ ] Component prop contracts documented in `TECHNICAL_NOTES.md`

## F. Verification & documentation

- [ ] Existing test suite green (96 tests) + new tests pass
- [ ] `npm run build`, `npm run types:check`, `npm run check` pass
- [ ] `composer lint:check`, `composer types:check`, `composer test` pass
- [ ] Update `TECHNICAL_NOTES.md`, `TESTING.md` results, `PROGRESS.md`; mark Phase 01 complete only
      after acceptance criteria pass
- [ ] Completion report + wait for approval before Phase 02
