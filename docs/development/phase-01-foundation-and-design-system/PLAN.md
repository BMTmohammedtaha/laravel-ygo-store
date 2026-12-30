# Phase 01 — Foundation and Design System

## Objective

Establish the application foundation that every later phase builds on: typed store settings and
money formatting, shared Inertia props, brand design tokens, the three application layout shells
(storefront, account, admin), reusable base UI components, standardized flash/error handling and
frontend conventions — without adding any fake pages or feature placeholders.

## Scope

### In scope

- `store_settings` table + `StoreSetting` model + `StoreSettingService` (typed getters, defaults,
  cache, flush on save) + `StoreSettingSeeder`.
- `App\Support\Money` formatter (PHP) and `resources/js/lib/format.ts` `formatMoney` (TS),
  using integer cents + store currency.
- Extended shared Inertia props (`store`, standard `flash.toast` shape); preserve existing props
  (`name`, `auth`, `sidebarOpen`, `currentTeam`, `teams`).
- Brand design tokens in `resources/css/app.css` (primary, accent, semantic stock/status colors,
  chart colors) for light and dark themes; keep existing shadcn variable contract and appearance
  toggle.
- Layout components: `StoreLayout` (header with logo/category nav/search/account slots, footer,
  flash toast integration), `AccountLayout` (store shell + account navigation), `AdminLayout`
  (admin sidebar + topbar + breadcrumbs). Existing `AppLayout`, `AuthLayout`, `SettingsLayout`
  remain unchanged.
- Base reusable components: `PriceDisplay`, `ConditionBadge`, `RarityBadge`, `StockBadge`,
  `Pagination`, `SectionHeading`, `EmptyState`, store `Breadcrumbs`; skeleton/loading conventions.
- Exception rendering: Inertia error page for 403/404/419/429/500/503 (non-JSON), production-safe
  messages, structured logging conventions.
- `app.tsx` layout resolver extended with `storefront/*`, `cart/*`, `checkout/*`, `account/*`,
  `admin/*` cases (no pages yet).
- Frontend conventions documented (component props, money display, query-string filters, form
  patterns).

### Out of scope

- Domain models/migrations beyond `store_settings`, RBAC (Phase 02), catalog (Phase 03),
  admin pages (Phase 04), storefront pages (Phase 05), cart (Phase 06+).
- Storefront product components that need real data (built in Phases 05–06 with their data).
- New npm/composer packages (none required).

## Approach

1. Add `store_settings` migration/model/service/seeder with defaults; test typed values + caching.
2. Add `Money` helper and `formatMoney`; add `store` shared prop from cached settings.
3. Define brand tokens and base components using existing shadcn primitives (`Badge`, `Button`,
   `Card`, `Skeleton`); no new UI library.
4. Build layout components (presentational shells driven by props/Inertia shared data). They are
   not attached to any temporary routes; each layout is first rendered in the phase that introduces
   its first real page (AdminLayout → Phase 04 dashboard, StoreLayout → Phase 05 home, AccountLayout
   → Phase 08). Navigation entries are added only alongside real routes ("progressive navigation",
   no dead links).
5. Add exception rendering for HTML requests + an `errors/error.tsx` page; keep JSON rendering for
   `api/*`/`expectsJson`.
6. Verify existing pages/tests remain green, TypeScript builds, and document design tokens.

## Deliverables

- Migrations/models/services/seeders above + tests.
- `resources/js/layouts/store/store-layout.tsx`, `layouts/account/account-layout.tsx`,
  `layouts/admin/admin-layout.tsx`.
- `resources/js/components/store/{price-display,condition-badge,rarity-badge,stock-badge,pagination,section-heading,empty-state,breadcrumbs}.tsx`.
- `resources/js/pages/errors/error.tsx` (or equivalent), `resources/js/lib/format.ts`,
  `resources/js/types/common.ts` additions.
- Updated `app.tsx`, `HandleInertiaRequests`, `bootstrap/app.php` exceptions, `resources/css/app.css`.

## Dependencies

- Phase 00 approved and baseline tests green.

## Risks

- Token changes could hurt contrast in dark/light themes — verify WCAG AA contrast for text on
  badges/buttons.
- Layout resolver changes could affect existing pages — keep existing switch cases first.
- Cache invalidation bugs for settings — flush on every save path, test.
- Overbuilding store components now can cause rework when real data shapes land — keep base
  components data-agnostic and build product/cart components in their own phases.

## Exit Criteria

- `store_settings` service tests pass (defaults, typed casts, cache + flush), money formatting tests
  pass (cents → formatted string, zero, large values, currency).
- Shared `store` prop available on existing pages; all 96 existing tests + new tests pass.
- 403/404 error rendering returns Inertia error page for HTML and JSON for `expectsJson`; tests pass.
- `npm run build`, `npm run types:check`, `npm run check`, `composer lint:check`, `composer types:check`
  pass.
- Design tokens + component conventions documented in `TECHNICAL_NOTES.md`; completion report
  presented.
